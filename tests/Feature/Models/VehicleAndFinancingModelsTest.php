<?php

declare(strict_types=1);

use App\Enums\ConsignmentCommissionType;
use App\Enums\VehicleAcquisitionType;
use App\Models\FinancingInstitutionRate;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('calculates Vehicle estimated store margin across all acquisition and commission types', function () {
    $ownWithCost = Vehicle::factory()->create([
        'acquisition_type' => VehicleAcquisitionType::Own,
        'price' => 100000,
        'cost_price' => 85000,
    ]);
    $ownWithoutCost = Vehicle::factory()->create([
        'acquisition_type' => VehicleAcquisitionType::Own,
        'price' => 100000,
        'cost_price' => null,
    ]);
    $consignedPct = Vehicle::factory()->create([
        'acquisition_type' => VehicleAcquisitionType::Consigned,
        'price' => 100000,
        'consignment_commission_type' => ConsignmentCommissionType::Percentage,
        'consignment_commission_value' => 5,
    ]);
    $consignedFixed = Vehicle::factory()->create([
        'acquisition_type' => VehicleAcquisitionType::Consigned,
        'price' => 100000,
        'consignment_commission_type' => ConsignmentCommissionType::FixedFee,
        'consignment_commission_value' => 3500,
    ]);
    $consignedNet = Vehicle::factory()->create([
        'acquisition_type' => VehicleAcquisitionType::Consigned,
        'price' => 100000,
        'consignment_commission_type' => ConsignmentCommissionType::NetToOwner,
        'consignor_net_amount' => 92000,
    ]);
    $consignedDefault = Vehicle::factory()->create([
        'acquisition_type' => VehicleAcquisitionType::Consigned,
        'price' => 100000,
        'consignment_commission_type' => null,
    ]);

    expect($ownWithCost->calculateEstimatedStoreMargin())->toBe(15000.0)
        ->and($ownWithoutCost->calculateEstimatedStoreMargin())->toBe(0.0)
        ->and($consignedPct->calculateEstimatedStoreMargin())->toBe(5000.0)
        ->and($consignedFixed->calculateEstimatedStoreMargin())->toBe(3500.0)
        ->and($consignedNet->calculateEstimatedStoreMargin())->toBe(8000.0)
        ->and($consignedDefault->calculateEstimatedStoreMargin())->toBe(0.0);
});

it('handles Vehicle plate mutator, plateEnding, cover_url, relations, and minimum price log', function () {
    $user = User::factory()->create(['name' => 'Consultor Teste']);
    $vehicle = Vehicle::factory()->create([
        'plate' => 'abc-1d23',
        'minimum_price' => 95000,
    ]);

    expect($vehicle->plate)->toBe('ABC1D23')
        ->and($vehicle->plate_ending)->toBe('3')
        ->and($vehicle->cover_url)->toBeNull()
        ->and($vehicle->creator())->toBeInstanceOf(BelongsTo::class)
        ->and($vehicle->consignmentSeller())->toBeInstanceOf(BelongsTo::class)
        ->and($vehicle->logs())->toBeInstanceOf(HasMany::class)
        ->and($vehicle->leads())->toBeInstanceOf(HasMany::class)
        ->and($vehicle->siteEvents())->toBeInstanceOf(HasMany::class);

    $vehicle->plate = null;
    expect($vehicle->plate_ending)->toBe('*');

    $vehicle->recordMinimumPriceConsultation($user, 'tela-detalhes');
    expect($vehicle->logs()->where('action', 'minimum_price_consulted')->exists())->toBeTrue();

    $vehicle->minimum_price = null;
    $vehicle->recordMinimumPriceConsultation(null);
    expect($vehicle->logs()->where('action', 'minimum_price_consulted')->count())->toBe(2);
});

it('filters active FinancingInstitutionRate and computes effectiveRateForVehicleYear branches', function () {
    FinancingInstitutionRate::query()->delete();

    FinancingInstitutionRate::create([
        'bank_code' => '001',
        'bank_name' => 'Banco Ativo',
        'min_monthly_rate' => 1.2,
        'avg_monthly_rate' => 1.5,
        'max_monthly_rate' => 2.5,
        'tac_amount' => 890,
        'is_active' => true,
    ]);
    FinancingInstitutionRate::create([
        'bank_code' => '999',
        'bank_name' => 'Banco Inativo',
        'min_monthly_rate' => 1.0,
        'avg_monthly_rate' => 1.2,
        'max_monthly_rate' => 2.0,
        'tac_amount' => 500,
        'is_active' => false,
    ]);

    $active = FinancingInstitutionRate::query()->active()->get();
    expect($active)->toHaveCount(1);

    $rate = $active->first();
    $currentYear = now()->year;

    expect($rate->effectiveRateForVehicleYear(null))->toBe(1.5)
        ->and($rate->effectiveRateForVehicleYear($currentYear - 2))->toBe(1.5)
        ->and($rate->effectiveRateForVehicleYear($currentYear - 7))->toBe(2.0)
        ->and($rate->effectiveRateForVehicleYear($currentYear - 12))->toBe(2.15);
});
