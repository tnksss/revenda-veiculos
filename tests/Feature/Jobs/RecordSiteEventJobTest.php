<?php

declare(strict_types=1);

use App\Jobs\RecordSiteEventJob;
use App\Models\SiteEvent;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('persists a site event record from payload with created_at timestamp', function () {
    $vehicle = Vehicle::factory()->create();

    $job = new RecordSiteEventJob([
        'event_type' => 'whatsapp_click',
        'vehicle_id' => $vehicle->id,
        'path' => '/veiculos/' . $vehicle->slug,
    ]);

    $job->handle();

    $event = SiteEvent::query()->first();

    expect($event)->not->toBeNull()
        ->and($event->event_type)->toBe('whatsapp_click')
        ->and($event->vehicle_id)->toBe($vehicle->id)
        ->and($event->path)->toBe('/veiculos/' . $vehicle->slug)
        ->and($event->created_at)->not->toBeNull();
});
