<?php

declare(strict_types=1);

use App\Enums\FuelType;
use App\Enums\TransmissionType;
use App\Enums\UserRole;
use App\Enums\VehicleAcquisitionType;
use App\Enums\VehicleStatus;
use App\Models\Lead;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\Fipe\FipeCatalogService;
use App\Services\Leads\LeadDistributionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

it('covers FipeCatalogService API methods with Http::fake and empty/error fallbacks', function () {
    Cache::flush();

    Http::fake([
        '*/brands/*/years/*/models' => Http::response([['code' => '100', 'name' => 'Corolla XEi 2.0']], 200),
        '*/brands/*/models/*/years/*' => Http::response(['price' => 'R$ 120.000,00'], 200),
        '*/brands/*/models/*/years' => Http::response([['code' => '2024-1', 'name' => '2024 Gasolina']], 200),
        '*/brands/*/models' => Http::response([['code' => '5940', 'name' => 'Corolla']], 200),
        '*/brands/*/years' => Http::response([['code' => '2024-1', 'name' => '2024']], 200),
        '*/brands' => Http::response([['code' => '59', 'name' => 'Toyota']], 200),
    ]);

    $service = new FipeCatalogService();

    expect($service->getBrands())->toBe(['59' => 'Toyota'])
        ->and($service->getYearsByBrand(''))->toBe([])
        ->and($service->getYearsByBrand('59'))->toBe(['2024-1' => '2024'])
        ->and($service->getModelsByBrandAndYear('', '2024-1'))->toBe([])
        ->and($service->getModelsByBrandAndYear('59', '2024-1'))->toBe(['100' => 'Corolla XEi 2.0'])
        ->and($service->getModels(''))->toBe([])
        ->and($service->getModels('59'))->toBe(['5940' => 'Corolla'])
        ->and($service->getYears('', '5940'))->toBe([])
        ->and($service->getYears('59', '5940'))->toBe(['2024-1' => '2024 Gasolina'])
        ->and($service->getVehicleDetails('', '5940', '2024-1'))->toBeNull()
        ->and($service->getVehicleDetails('59', '5940', '2024-1'))->toBe(['price' => 'R$ 120.000,00']);

    // Testa parsing e normalização
    $parsed = $service->parseModelAndVersion('Corolla XEi 2.0 CVT Flex');
    expect($parsed['model'])->toBe('Corolla')
        ->and($parsed['transmission'])->toBe(TransmissionType::Cvt)
        ->and($parsed['fuel_type'])->toBe(FuelType::Flex);

    expect($service->parseModelAndVersion('Civic Aut. Hybrid')['transmission'])->toBe(TransmissionType::Automatic)
        ->and($service->parseModelAndVersion('Fox i-Motion')['transmission'])->toBe(TransmissionType::Automated)
        ->and($service->parseModelAndVersion('Uno Mec. Diesel')['transmission'])->toBe(TransmissionType::Manual)
        ->and($service->parseModelAndVersion('Dolphin Elétrico')['fuel_type'])->toBe(FuelType::Electric)
        ->and($service->mapFipeFuelToEnum(null))->toBeNull()
        ->and($service->mapFipeFuelToEnum('Flex'))->toBe(FuelType::Flex)
        ->and($service->mapFipeFuelToEnum('Híbrido'))->toBe(FuelType::Hybrid)
        ->and($service->mapFipeFuelToEnum('Elétrico'))->toBe(FuelType::Electric)
        ->and($service->mapFipeFuelToEnum('Diesel'))->toBe(FuelType::Diesel)
        ->and($service->mapFipeFuelToEnum('Etanol'))->toBe(FuelType::Ethanol)
        ->and($service->mapFipeFuelToEnum('Gasolina'))->toBe(FuelType::Gasoline)
        ->and($service->mapFipeFuelToEnum('Outro'))->toBeNull()
        ->and($service->normalizeBrandName('VW - VolksWagen'))->toBe('Volkswagen')
        ->and($service->normalizeBrandName('fiat'))->toBe('Fiat');
});

it('covers LeadObserver creating/updated and VehicleObserver status/price logs', function () {
    Mail::fake();
    config()->set('store.notification_email', 'alertas@tobiasveiculos.com.br');

    $admin = User::factory()->create(['role' => UserRole::Admin, 'is_active' => true, 'email' => 'admin@example.com']);
    $seller = User::factory()->create([
        'role' => UserRole::Seller,
        'is_active' => true,
        'receives_leads' => true,
        'phone' => '42999998888',
        'email' => 'seller@example.com',
    ]);

    $this->actingAs($admin);

    Cache::put('seo:sitemap:xml', '<xml/>', 60);
    $vehicle = Vehicle::factory()->create([
        'status' => VehicleStatus::Available,
        'price' => 100000,
    ]);
    expect(Cache::has('seo:sitemap:xml'))->toBeFalse();

    $vehicle->update([
        'status' => VehicleStatus::Reserved,
        'price' => 95000,
    ]);
    expect($vehicle->logs()->where('action', 'status_changed')->exists())->toBeTrue()
        ->and($vehicle->logs()->where('action', 'price_updated')->exists())->toBeTrue();

    $lead = Lead::factory()->create([
        'vehicle_id' => $vehicle->id,
        'assigned_to' => $seller->id,
        'wants_financing' => true,
        'has_trade_in' => true,
    ]);

    // Reatribui para disparar updated()
    $otherSeller = User::factory()->create([
        'role' => UserRole::Seller,
        'is_active' => true,
        'receives_leads' => true,
        'phone' => null,
        'email' => 'other@example.com',
    ]);
    $lead->update(['assigned_to' => $otherSeller->id]);

    Mail::assertQueuedCount(3);
});

it('covers LeadDistributionService direct consignment routing and whatsapp round-robin', function () {
    Cache::forget('leads:last_whatsapp_seller_id');
    config()->set('services.leads.distribution_mode', 'round_robin');

    $directSeller = User::factory()->create([
        'role' => UserRole::Seller,
        'is_active' => true,
        'receives_leads' => true,
        'phone' => '42999990001',
    ]);
    $queueSeller = User::factory()->create([
        'role' => UserRole::Seller,
        'is_active' => true,
        'receives_leads' => true,
        'phone' => '42999990002',
    ]);

    $consigned = Vehicle::factory()->create([
        'acquisition_type' => VehicleAcquisitionType::Consigned,
        'consignment_lead_routing' => 'direct',
        'consignment_seller_id' => $directSeller->id,
    ]);

    $service = new LeadDistributionService();

    expect($service->resolveNextAssignee($consigned)?->id)->toBe($directSeller->id)
        ->and($service->resolveAndAdvanceWhatsappAssignee($consigned)?->id)->toBe($directSeller->id);

    $normal = Vehicle::factory()->create([
        'acquisition_type' => VehicleAcquisitionType::Own,
    ]);

    $first = $service->resolveAndAdvanceWhatsappAssignee($normal);
    $second = $service->resolveAndAdvanceWhatsappAssignee($normal);
    expect($first)->not->toBeNull()
        ->and($second)->not->toBeNull()
        ->and($first->id)->not->toBe($second->id);

    config()->set('services.leads.distribution_mode', 'manual');
    expect($service->resolveNextAssignee($normal))->toBeNull()
        ->and($service->resolveAndAdvanceWhatsappAssignee($normal))->toBeNull();
});
