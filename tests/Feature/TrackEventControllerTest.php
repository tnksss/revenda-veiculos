<?php

declare(strict_types=1);

use App\Http\Controllers\TrackEventController;
use App\Models\Vehicle;
use App\Services\AnalyticsTracker;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;

uses(RefreshDatabase::class);

it('validates track event payloads', function () {
    $this->postJson(action(TrackEventController::class), [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['event_type']);

    $this->postJson(action(TrackEventController::class), [
        'event_type' => 'invalid_event',
        'vehicle_id' => 999999,
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['event_type', 'vehicle_id']);
});

it('tracks valid events and returns 202 accepted', function () {
    $vehicle = Vehicle::factory()->create();

    $this->mock(AnalyticsTracker::class)
        ->shouldReceive('track')
        ->once()
        ->withArgs(function (Request $request, string $eventType, ?int $vehicleId, ?string $customPath) use ($vehicle): bool {
            return $eventType === 'whatsapp_click'
                && $vehicleId === $vehicle->id
                && $customPath === '/veiculos/' . $vehicle->slug;
        });

    $this->postJson(action(TrackEventController::class), [
        'event_type' => 'whatsapp_click',
        'vehicle_id' => $vehicle->id,
        'path' => '/veiculos/' . $vehicle->slug,
    ])
        ->assertStatus(202)
        ->assertExactJson(['ok' => true]);
});
