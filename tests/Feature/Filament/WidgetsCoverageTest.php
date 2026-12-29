<?php

declare(strict_types=1);

use App\Enums\ConsignmentPayoutStatus;
use App\Enums\LeadStatus;
use App\Enums\UserRole;
use App\Enums\VehicleAcquisitionType;
use App\Enums\VehicleStatus;
use App\Filament\Widgets\InventoryOverviewWidget;
use App\Filament\Widgets\LatestUnassignedLeadsWidget;
use App\Filament\Widgets\TeamPerformanceWidget;
use App\Filament\Widgets\TopVehiclesTable;
use App\Filament\Widgets\TrafficStatsOverview;
use App\Filament\Widgets\VehicleStatsOverview;
use App\Models\Lead;
use App\Models\SiteEvent;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

it('renders InventoryOverviewWidget for sellers and includes financial KPI for admins', function () {
    $seller = User::factory()->create(['role' => UserRole::Seller, 'is_active' => true]);
    $admin = User::factory()->create(['role' => UserRole::Admin, 'is_active' => true]);

    Vehicle::factory()->create([
        'status' => VehicleStatus::Available,
        'acquisition_type' => VehicleAcquisitionType::Own,
        'cost_price' => 50000,
        'price' => 65000,
    ]);
    Vehicle::factory()->create([
        'status' => VehicleStatus::Sold,
        'acquisition_type' => VehicleAcquisitionType::Consigned,
        'consignment_payout_status' => ConsignmentPayoutStatus::AwaitingTransfer,
        'price' => 80000,
        'updated_at' => now(),
    ]);

    $this->actingAs($seller);
    Livewire::test(InventoryOverviewWidget::class)
        ->assertSuccessful()
        ->assertSee('Veículos em Pátio')
        ->assertSee('Leads Novos')
        ->assertSee('Vendas no Mês')
        ->assertDontSee('Capital Imobilizado (Custo)');

    $this->actingAs($admin);
    Livewire::test(InventoryOverviewWidget::class)
        ->assertSuccessful()
        ->assertSee('Capital Imobilizado (Custo)')
        ->assertSee('repasse(s) pendente(s)');
});

it('lists unassigned active leads and allows claiming one in LatestUnassignedLeadsWidget', function () {
    $seller = User::factory()->create(['role' => UserRole::Seller, 'is_active' => true]);
    $vehicle = Vehicle::factory()->create(['brand' => 'Toyota', 'model' => 'Corolla', 'year_model' => 2023]);

    $unassigned = Lead::factory()->create([
        'assigned_to' => null,
        'status' => LeadStatus::New,
        'vehicle_id' => $vehicle->id,
        'name' => 'Cliente Na Fila',
    ]);

    $alreadyConverted = Lead::factory()->create([
        'assigned_to' => null,
        'status' => LeadStatus::Converted,
        'name' => 'Cliente Convertido',
    ]);

    $this->actingAs($seller);

    Livewire::test(LatestUnassignedLeadsWidget::class)
        ->assertCanSeeTableRecords([$unassigned])
        ->assertCanNotSeeTableRecords([$alreadyConverted])
        ->callTableAction('claim', $unassigned)
        ->assertNotified('Atendimento assumido! O lead agora está na sua carteira.');

    $unassigned->refresh();
    expect($unassigned->assigned_to)->toBe($seller->id)
        ->and($unassigned->status)->toBe(LeadStatus::Contacted);
});

it('restricts TeamPerformanceWidget to admins and lists active users with lead counts', function () {
    $seller = User::factory()->create(['role' => UserRole::Seller, 'is_active' => true, 'name' => 'Consultor João']);
    $admin = User::factory()->create(['role' => UserRole::Admin, 'is_active' => true]);

    Lead::factory()->create(['assigned_to' => $seller->id, 'status' => LeadStatus::New]);
    Lead::factory()->create(['assigned_to' => $seller->id, 'status' => LeadStatus::Converted]);

    $this->actingAs($seller);
    expect(TeamPerformanceWidget::canView())->toBeFalse();

    $this->actingAs($admin);
    expect(TeamPerformanceWidget::canView())->toBeTrue();

    Livewire::test(TeamPerformanceWidget::class)
        ->assertSuccessful()
        ->assertCanSeeTableRecords([$seller, $admin]);
});

it('renders TopVehiclesTable and TrafficStatsOverview with recent site events', function () {
    $vehicle = Vehicle::factory()->create(['brand' => 'Honda', 'model' => 'HR-V']);

    SiteEvent::create([
        'event_type' => 'page_view',
        'ip_hash' => 'visitor-1',
        'path' => '/',
        'created_at' => now()->subDay(),
    ]);
    SiteEvent::create([
        'event_type' => 'vehicle_view',
        'vehicle_id' => $vehicle->id,
        'ip_hash' => 'visitor-1',
        'path' => '/veiculos/'.$vehicle->slug,
        'created_at' => now()->subDay(),
    ]);
    SiteEvent::create([
        'event_type' => 'whatsapp_click',
        'vehicle_id' => $vehicle->id,
        'ip_hash' => 'visitor-1',
        'path' => '/veiculos/'.$vehicle->slug,
        'created_at' => now()->subHours(2),
    ]);

    Livewire::test(TopVehiclesTable::class)
        ->assertSuccessful()
        ->assertCanSeeTableRecords([$vehicle]);

    Livewire::test(TrafficStatsOverview::class)
        ->assertSuccessful()
        ->assertSee('Visitantes Únicos (30d)')
        ->assertSee('Visualizações de Veículos (30d)')
        ->assertSee('Cliques no WhatsApp (30d)')
        ->assertSee('100,0%');
});

it('renders VehicleStatsOverview with counts and total stock value', function () {
    Vehicle::factory()->create(['status' => VehicleStatus::Available, 'price' => 100000]);
    Vehicle::factory()->create(['status' => VehicleStatus::Reserved, 'price' => 50000]);
    Vehicle::factory()->create(['status' => VehicleStatus::Preparation, 'price' => 40000]);

    Livewire::test(VehicleStatsOverview::class)
        ->assertSuccessful()
        ->assertSee('Disponíveis na Vitrine')
        ->assertSee('Em Preparação')
        ->assertSee('Reservados')
        ->assertSee('R$ 150.000,00');
});
