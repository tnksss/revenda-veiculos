<?php

declare(strict_types=1);

use App\Enums\VehicleStatus;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('redirects guests away from the vehicle print sheet page', function () {
    $vehicle = Vehicle::factory()->create([
        'status' => VehicleStatus::Available,
    ]);

    $this->get("/admin/veiculos/{$vehicle->id}/ficha-patio")
        ->assertRedirect();
});

it('renders the vehicle print sheet with public url for authenticated users', function () {
    $user = User::factory()->create();
    $vehicle = Vehicle::factory()->create([
        'brand' => 'Toyota',
        'model' => 'Corolla',
        'version' => '2.0 XEi',
        'year_manufacture' => 2021,
        'year_model' => 2022,
        'status' => VehicleStatus::Available,
    ]);

    $this->actingAs($user)
        ->get("/admin/veiculos/{$vehicle->id}/ficha-patio")
        ->assertOk()
        ->assertViewIs('admin.vehicles.print-sheet')
        ->assertViewHas('publicUrl', route('catalog.show', $vehicle->slug))
        ->assertSee('Toyota')
        ->assertSee('Corolla');
});
