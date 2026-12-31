<?php

declare(strict_types=1);

use App\Actions\Reports\ExportLeadsCsvAction;
use App\Enums\LeadStatus;
use App\Filament\Resources\LeadResource;
use App\Filament\Resources\LeadResource\Pages\CreateLead;
use App\Filament\Resources\LeadResource\Pages\EditLead;
use App\Filament\Resources\LeadResource\Pages\ListLeads;
use App\Models\Lead;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Symfony\Component\HttpFoundation\StreamedResponse;

uses(RefreshDatabase::class);

it('returns navigation badge count only when there are new leads', function () {
    expect(LeadResource::getNavigationBadge())->toBeNull()
        ->and(LeadResource::getNavigationBadgeColor())->toBe('warning');

    Lead::factory()->create(['status' => LeadStatus::New]);
    Lead::factory()->create(['status' => LeadStatus::New]);
    Lead::factory()->create(['status' => LeadStatus::Contacted]);

    expect(LeadResource::getNavigationBadge())->toBe('2');
});

it('lists leads, filters unassigned and mine, and allows claiming an unassigned lead', function () {
    $seller = User::factory()->create(['role' => 'seller', 'phone' => '42999998888']);
    $otherSeller = User::factory()->create(['role' => 'seller', 'phone' => '42988887777']);

    $unassigned = Lead::factory()->create([
        'name' => 'Cliente Sem Consultor',
        'status' => LeadStatus::New,
        'assigned_to' => null,
        'vehicle_id' => null,
    ]);

    $mine = Lead::factory()->create([
        'name' => 'Meu Cliente',
        'status' => LeadStatus::Contacted,
        'assigned_to' => $seller->id,
    ]);

    $others = Lead::factory()->create([
        'name' => 'Cliente Do Colega',
        'status' => LeadStatus::Contacted,
        'assigned_to' => $otherSeller->id,
    ]);

    $this->actingAs($seller);

    Livewire::test(ListLeads::class)
        ->assertSuccessful()
        ->assertCanSeeTableRecords([$unassigned, $mine, $others])
        ->filterTable('unassigned')
        ->assertCanSeeTableRecords([$unassigned])
        ->assertCanNotSeeTableRecords([$mine, $others])
        ->resetTableFilters()
        ->filterTable('mine')
        ->assertCanSeeTableRecords([$mine])
        ->assertCanNotSeeTableRecords([$unassigned, $others])
        ->resetTableFilters()
        ->assertTableActionVisible('claim', $unassigned)
        ->assertTableActionHidden('claim', $mine)
        ->assertTableActionVisible('notifyAssigneeWhatsapp', $mine)
        ->callTableAction('claim', $unassigned)
        ->assertNotified('Atendimento assumido com sucesso!');

    expect($unassigned->fresh()->assigned_to)->toBe($seller->id);
});

it('triggers exportCsv header action using ExportLeadsCsvAction', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    Lead::factory()->create(['name' => 'Lead Export']);

    $this->mock(ExportLeadsCsvAction::class)
        ->shouldReceive('execute')
        ->once()
        ->withArgs(fn (Builder $query): bool => $query->count() === 1)
        ->andReturn(response()->streamDownload(fn () => print ("nome,telefone\nLead Export,42999998888"), 'leads.csv'));

    $this->actingAs($admin);

    $component = Livewire::test(ListLeads::class)->assertSuccessful();
    $livewire = $component->instance();
    $action = collect($livewire->getTable()->getHeaderActions())->first(fn ($a) => $a->getName() === 'exportCsv');

    expect($action)->not->toBeNull();

    $response = $action->call(['livewire' => $livewire]);

    expect($response)->toBeInstanceOf(StreamedResponse::class);
});

it('creates and edits a lead record', function () {
    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
    $vehicle = Vehicle::factory()->available()->create([
        'brand' => 'Honda',
        'model' => 'HR-V',
        'year_model' => 2024,
    ]);

    $this->actingAs($admin);

    Livewire::test(CreateLead::class)
        ->fillForm([
            'vehicle_id' => $vehicle->id,
            'status' => LeadStatus::New->value,
            'name' => 'Carlos Eduardo',
            'phone' => '42999887766',
            'email' => 'carlos@example.com',
            'assigned_to' => $admin->id,
            'wants_financing' => true,
            'has_trade_in' => false,
            'message' => 'Quero simular financiamento.',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $lead = Lead::query()->where('email', 'carlos@example.com')->firstOrFail();

    expect($lead->name)->toBe('Carlos Eduardo')
        ->and($lead->vehicle_id)->toBe($vehicle->id)
        ->and($lead->wants_financing)->toBeTrue();

    Livewire::test(EditLead::class, ['record' => $lead->getRouteKey()])
        ->assertFormSet([
            'name' => 'Carlos Eduardo',
            'email' => 'carlos@example.com',
        ])
        ->fillForm([
            'status' => LeadStatus::Contacted->value,
            'internal_notes' => 'Primeiro contato realizado via WhatsApp.',
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($lead->fresh()->status)->toBe(LeadStatus::Contacted)
        ->and($lead->fresh()->internal_notes)->toBe('Primeiro contato realizado via WhatsApp.');
});
