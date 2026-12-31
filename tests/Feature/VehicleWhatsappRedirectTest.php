<?php

declare(strict_types=1);

use App\Enums\VehicleStatus;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\Leads\LeadDistributionService;
use App\Support\StoreContact;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('redirects to the store whatsapp url when no assignee with phone is resolved', function () {
    $vehicle = Vehicle::factory()->available()->create([
        'brand' => 'Honda',
        'model' => 'Civic',
        'year_manufacture' => 2022,
        'year_model' => 2023,
    ]);

    $this->mock(LeadDistributionService::class)
        ->shouldReceive('resolveAndAdvanceWhatsappAssignee')
        ->once()
        ->withArgs(fn (Vehicle $arg): bool => $arg->is($vehicle))
        ->andReturn(null);

    $expectedMessage = 'Olá! Tenho interesse no Honda Civic (2022/2023) anunciado no site.';

    $this->get(route('catalog.whatsapp', ['slug' => $vehicle->slug]))
        ->assertRedirect(StoreContact::whatsappUrl($expectedMessage));
});

it('redirects to the assigned seller whatsapp url when assignee has a phone', function () {
    $vehicle = Vehicle::factory()->available()->create([
        'brand' => 'Toyota',
        'model' => 'Corolla',
        'year_manufacture' => 2021,
        'year_model' => 2022,
    ]);

    $seller = User::factory()->create([
        'phone' => '42999998888',
    ]);

    $this->mock(LeadDistributionService::class)
        ->shouldReceive('resolveAndAdvanceWhatsappAssignee')
        ->once()
        ->withArgs(fn (Vehicle $arg): bool => $arg->is($vehicle))
        ->andReturn($seller);

    $expectedMessage = 'Olá! Tenho interesse no Toyota Corolla (2021/2022) anunciado no site.';

    $this->get(route('catalog.whatsapp', ['slug' => $vehicle->slug]))
        ->assertRedirect(StoreContact::whatsappUrlTo('42999998888', $expectedMessage));
});

it('returns 404 when trying to open whatsapp redirect for a non visible vehicle', function () {
    $sold = Vehicle::factory()->create([
        'status' => VehicleStatus::Sold,
    ]);

    $this->get(route('catalog.whatsapp', ['slug' => $sold->slug]))
        ->assertNotFound();
});
