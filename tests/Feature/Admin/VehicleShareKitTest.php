<?php

declare(strict_types=1);

use App\Enums\FuelType;
use App\Enums\TransmissionType;
use App\Enums\VehicleStatus;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('redirects guests away from the vehicle share kit page', function () {
    $vehicle = Vehicle::factory()->create([
        'status' => VehicleStatus::Available,
    ]);

    $this->get("/admin/veiculos/{$vehicle->id}/kit-divulgacao")
        ->assertRedirect();
});

it('renders the vehicle share kit with formatted details for authenticated users', function () {
    $user = User::factory()->create();
    $vehicle = Vehicle::factory()->create([
        'brand' => 'Honda',
        'model' => 'Civic',
        'version' => '2.0 EXL',
        'year_manufacture' => 2022,
        'year_model' => 2023,
        'mileage' => 35000,
        'price' => 125900,
        'transmission' => TransmissionType::Automatic,
        'fuel_type' => FuelType::Flex,
        'status' => VehicleStatus::Available,
    ]);

    $this->actingAs($user)
        ->get("/admin/veiculos/{$vehicle->id}/kit-divulgacao")
        ->assertOk()
        ->assertViewIs('admin.vehicles.share-kit')
        ->assertSee('Honda Civic 2.0 EXL')
        ->assertSee('2022/2023')
        ->assertSee('35.000 km')
        ->assertSee('125.900,00')
        ->assertSee('utm_source=whatsapp_share')
        ->assertSee('#tobiasveiculos')
        ->assertSee('#honda')
        ->assertSee('#civic');
});
