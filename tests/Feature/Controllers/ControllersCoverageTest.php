<?php

declare(strict_types=1);

use App\Enums\VehicleStatus;
use App\Http\Controllers\Admin\VehiclePrintSheetController;
use App\Http\Controllers\Admin\VehicleShareKitController;
use App\Http\Controllers\Public\VehicleWhatsappRedirectController;
use App\Http\Controllers\TrackEventController;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\AnalyticsTracker;
use App\Services\Leads\LeadDistributionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

it('tracks valid events in TrackEventController and validates invalid payloads', function () {
    $vehicle = Vehicle::factory()->create();

    $tracker = Mockery::mock(AnalyticsTracker::class);
    $tracker->shouldReceive('track')
        ->once()
        ->withArgs(fn (Request $req, string $eventType, ?int $vehicleId, ?string $customPath): bool => $eventType === 'whatsapp_click'
            && $vehicleId === $vehicle->id
            && $customPath === '/veiculos/teste')
        ->andReturnTrue();

    $controller = new TrackEventController();

    $request = Request::create('/track-event', 'POST', [
        'event_type' => 'whatsapp_click',
        'vehicle_id' => $vehicle->id,
        'path' => '/veiculos/teste',
    ]);

    $response = $controller($request, $tracker);
    expect($response->getStatusCode())->toBe(202)
        ->and($response->getData(true))->toBe(['ok' => true]);

    $invalidRequest = Request::create('/track-event', 'POST', [
        'event_type' => 'invalid_event',
    ]);

    expect(fn () => $controller($invalidRequest, $tracker))
        ->toThrow(ValidationException::class);
});

it('redirects to assignee phone or store fallback in VehicleWhatsappRedirectController', function () {
    $vehicle = Vehicle::factory()->create([
        'brand' => 'Toyota',
        'model' => 'Corolla',
        'status' => VehicleStatus::Available,
    ]);
    $seller = User::factory()->create(['phone' => '(42) 99999-8888']);

    $serviceWithSeller = Mockery::mock(LeadDistributionService::class);
    $serviceWithSeller->shouldReceive('resolveAndAdvanceWhatsappAssignee')
        ->once()
        ->andReturn($seller);

    $controller = new VehicleWhatsappRedirectController();
    $responseSeller = $controller($vehicle->slug, $serviceWithSeller);

    expect($responseSeller->getStatusCode())->toBe(302)
        ->and($responseSeller->getTargetUrl())->toContain('42999998888');

    $serviceFallback = Mockery::mock(LeadDistributionService::class);
    $serviceFallback->shouldReceive('resolveAndAdvanceWhatsappAssignee')
        ->once()
        ->andReturnNull();

    $responseFallback = $controller($vehicle->slug, $serviceFallback);

    expect($responseFallback->getStatusCode())->toBe(302)
        ->and($responseFallback->getTargetUrl())->toContain('wa.me');
});

it('returns print sheet and share kit views with expected payload', function () {
    $vehicle = Vehicle::factory()->create([
        'brand' => 'Honda',
        'model' => 'Civic',
        'version' => 'EXL',
        'year_manufacture' => 2023,
        'year_model' => 2024,
        'mileage' => 15000,
        'price' => 145000,
    ]);

    $printView = (new VehiclePrintSheetController())($vehicle);
    $printData = $printView->getData();

    expect($printView->name())->toBe('admin.vehicles.print-sheet')
        ->and($printData['vehicle']->id)->toBe($vehicle->id)
        ->and($printData['publicUrl'])->toContain($vehicle->slug);

    $shareView = (new VehicleShareKitController())($vehicle);
    $shareData = $shareView->getData();

    expect($shareView->name())->toBe('admin.vehicles.share-kit')
        ->and($shareData['title'])->toBe('Honda Civic EXL')
        ->and($shareData['whatsappText'])->toContain('Honda Civic EXL')
        ->and($shareData['instagramText'])->toContain('#tobiasveiculos')
        ->and($shareData['qrUrl'])->toContain('api.qrserver.com')
        ->and($shareData['fileSlug'])->toBe('honda-civic-2024');
});
