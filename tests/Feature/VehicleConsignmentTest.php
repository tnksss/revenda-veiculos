<?php

declare(strict_types=1);

use App\Actions\Vehicles\MarkVehicleAsSoldAction;
use App\Enums\ConsignmentCommissionType;
use App\Enums\ConsignmentLocation;
use App\Enums\ConsignmentPayoutStatus;
use App\Enums\UserRole;
use App\Enums\VehicleAcquisitionType;
use App\Enums\VehicleStatus;
use App\Filament\Resources\VehicleResource\Pages\EditVehicle;
use App\Filament\Widgets\InventoryOverviewWidget;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

it('calculates store commission accurately across percentage, fixed fee, and net-to-owner modes', function () {
    $percentageCar = Vehicle::factory()->create([
        'price' => 80000,
        'acquisition_type' => VehicleAcquisitionType::Consigned,
        'consignment_commission_type' => ConsignmentCommissionType::Percentage,
        'consignment_commission_value' => 5,
    ]);

    $fixedCar = Vehicle::factory()->create([
        'price' => 65000,
        'acquisition_type' => VehicleAcquisitionType::Consigned,
        'consignment_commission_type' => ConsignmentCommissionType::FixedFee,
        'consignment_commission_value' => 3500,
    ]);

    $overpriceCar = Vehicle::factory()->create([
        'price' => 72000,
        'acquisition_type' => VehicleAcquisitionType::Consigned,
        'consignment_commission_type' => ConsignmentCommissionType::NetToOwner,
        'consignor_net_amount' => 67500,
    ]);

    expect($percentageCar->calculateEstimatedStoreMargin())->toBe(4000.0)
        ->and($fixedCar->calculateEstimatedStoreMargin())->toBe(3500.0)
        ->and($overpriceCar->calculateEstimatedStoreMargin())->toBe(4500.0);
});

it('transitions consigned vehicle payout status to awaiting transfer when marked as sold', function () {
    $vehicle = Vehicle::factory()->create([
        'status' => VehicleStatus::Available,
        'acquisition_type' => VehicleAcquisitionType::Consigned,
        'consignment_location' => ConsignmentLocation::OnSite,
        'consignor_name' => 'João da Silva',
        'consignment_payout_status' => ConsignmentPayoutStatus::PendingSale,
    ]);

    $sold = app(MarkVehicleAsSoldAction::class)->execute($vehicle);

    expect($sold->status)->toBe(VehicleStatus::Sold)
        ->and($sold->consignment_payout_status)->toBe(ConsignmentPayoutStatus::AwaitingTransfer);
});

it('excludes consigned vehicles from own immobilized capital KPI and never exposes consignor data publicly', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin, 'is_active' => true]);

    Vehicle::factory()->create([
        'status' => VehicleStatus::Available,
        'acquisition_type' => VehicleAcquisitionType::Own,
        'cost_price' => 50000,
        'price' => 60000,
    ]);

    $consigned = Vehicle::factory()->create([
        'status' => VehicleStatus::Available,
        'acquisition_type' => VehicleAcquisitionType::Consigned,
        'cost_price' => 90000,
        'price' => 100000,
        'consignor_name' => 'Maria Proprietaria Confidencial',
        'consignor_pix_key' => 'pix-secreto@banco.com',
        'consignment_commission_type' => ConsignmentCommissionType::FixedFee,
        'consignment_commission_value' => 5000,
    ]);

    $serialized = $consigned->toArray();
    expect($serialized)->not->toHaveKeys([
        'consignor_name',
        'consignor_pix_key',
        'consignor_document',
        'consignor_phone',
        'consignor_net_amount',
    ]);

    $this->get(route('catalog.show', $consigned->slug))
        ->assertOk()
        ->assertDontSee('Maria Proprietaria Confidencial')
        ->assertDontSee('pix-secreto@banco.com');

    $this->actingAs($admin);

    Livewire::test(InventoryOverviewWidget::class)
        ->assertSee('50.000,00')
        ->assertDontSee('140.000,00');
});

it('saves vehicle edits in Filament even when transient FIPE helper fields are present in form state', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin, 'is_active' => true]);

    $vehicle = Vehicle::factory()->create([
        'status' => VehicleStatus::Preparation,
        'acquisition_type' => VehicleAcquisitionType::Own,
    ]);

    $this->actingAs($admin);

    Livewire::test(EditVehicle::class, [
        'record' => $vehicle->getRouteKey(),
    ])
        ->set('data.fipe_brand_code', '25')
        ->set('data.fipe_model_code', '5500')
        ->set('data.fipe_year_code', '2022-5')
        ->fillForm([
            'acquisition_type' => VehicleAcquisitionType::Consigned->value,
            'consignment_location' => ConsignmentLocation::OnSite->value,
            'consignor_name' => 'Carlos Consignante',
            'consignment_commission_type' => ConsignmentCommissionType::Percentage->value,
            'consignment_commission_value' => 6,
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($vehicle->refresh())
        ->acquisition_type->toBe(VehicleAcquisitionType::Consigned)
        ->consignor_name->toBe('Carlos Consignante');
});
