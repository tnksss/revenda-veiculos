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

it('renders InventoryOverviewWidget for seller and with capital stat for admin', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $seller = User::factory()->create(['role' => UserRole::Seller]);

    Vehicle::factory()->create([
        'status' => VehicleStatus::Available,
        'acquisition_type' => VehicleAcquisitionType::Own,
        'cost_price' => 50000,
        'price' => 65000,
    ]);

    Vehicle::factory()->create([
        'status' => VehicleStatus::Available,
        'acquisition_type' => VehicleAcquisitionType::Consigned,
        'consignment_payout_status' => ConsignmentPayoutStatus::AwaitingTransfer,
        'price' => 80000,
    ]);

    Vehicle::factory()->create([
        'status' => VehicleStatus::Sold,
        'price' => 70000,
        'updated_at' => now(),
    ]);

    Lead::factory()->create(['status' => LeadStatus::New, 'assigned_to' => null]);

    $this->actingAs($seller);
    Livewire::test(InventoryOverviewWidget::class)
        ->assertSuccessful()
        ->assertSee('Veículos em Pátio')
        ->assertDontSee('Capital Imobilizado (Custo)');

    $this->actingAs($admin);
    Livewire::test(InventoryOverviewWidget::class)
        ->assertSuccessful()
        ->assertSee('Capital Imobilizado (Custo)')
        ->assertSee('repasse(s) pendente(s)');
});

it('lists only unassigned active leads in LatestUnassignedLeadsWidget and allows claiming', function () {
    $seller = User::factory()->create(['role' => UserRole::Seller]);

    $unassigned = Lead::factory()->create([
        'name' => 'Lead Na Fila',
        'status' => LeadStatus::New,
        'assigned_to' => null,
    ]);

    $assigned = Lead::factory()->create([
        'name' => 'Lead Ja Atribuido',
        'status' => LeadStatus::Contacted,
        'assigned_to' => $seller->id,
    ]);

    $converted = Lead::factory()->create([
        'name' => 'Lead Convertido',
        'status' => LeadStatus::Converted,
        'assigned_to' => null,
    ]);

    $this->actingAs($seller);

    Livewire::test(LatestUnassignedLeadsWidget::class)
        ->assertSuccessful()
        ->assertCanSeeTableRecords([$unassigned])
        ->assertCanNotSeeTableRecords([$assigned, $converted])
        ->callTableAction('claim', $unassigned)
        ->assertNotified('Atendimento assumido! O lead agora está na sua carteira.');

    $unassigned->refresh();
    expect($unassigned->assigned_to)->toBe($seller->id)
        ->and($unassigned->status)->toBe(LeadStatus::Contacted);
});

it('restricts TeamPerformanceWidget to admins and lists active users with lead counts', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin, 'is_active' => true]);
    $seller = User::factory()->create(['role' => UserRole::Seller, 'is_active' => true]);
    $inactive = User::factory()->create(['role' => UserRole::Seller, 'is_active' => false]);

    Lead::factory()->create(['assigned_to' => $seller->id, 'status' => LeadStatus::Converted]);
    Lead::factory()->create(['assigned_to' => $seller->id, 'status' => LeadStatus::Contacted]);

    $this->actingAs($seller);
    expect(TeamPerformanceWidget::canView())->toBeFalse();

    $this->actingAs($admin);
    expect(TeamPerformanceWidget::canView())->toBeTrue();

    Livewire::test(TeamPerformanceWidget::class)
        ->assertSuccessful()
        ->assertCanSeeTableRecords([$admin, $seller])
        ->assertCanNotSeeTableRecords([$inactive]);
});

it('renders TopVehiclesTable and TrafficStatsOverview with recent site events', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $vehicle = Vehicle::factory()->available()->create();

    SiteEvent::create([
        'event_type' => 'vehicle_view',
        'vehicle_id' => $vehicle->id,
        'ip_hash' => 'hash-1',
        'path' => '/veiculos/' . $vehicle->slug,
        'created_at' => now(),
    ]);

    SiteEvent::create([
        'event_type' => 'whatsapp_click',
        'vehicle_id' => $vehicle->id,
        'ip_hash' => 'hash-1',
        'path' => '/veiculos/' . $vehicle->slug,
        'created_at' => now(),
    ]);

    $this->actingAs($admin);

    Livewire::test(TopVehiclesTable::class)
        ->assertSuccessful()
        ->assertCanSeeTableRecords([$vehicle]);

    Livewire::test(TrafficStatsOverview::class)
        ->assertSuccessful()
        ->assertSee('Visitantes Únicos (30d)')
        ->assertSee('100,0%');
});

it('renders VehicleStatsOverview with stock counts and formatted total value', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin]);

    Vehicle::factory()->create(['status' => VehicleStatus::Available, 'price' => 50000]);
    Vehicle::factory()->create(['status' => VehicleStatus::Reserved, 'price' => 30000]);
    Vehicle::factory()->create(['status' => VehicleStatus::Preparation, 'price' => 20000]);

    $this->actingAs($admin);

    Livewire::test(VehicleStatsOverview::class)
        ->assertSuccessful()
        ->assertSee('Disponíveis na Vitrine')
        ->assertSee('R$ 80.000,00');
});
