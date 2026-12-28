<?php

declare(strict_types=1);

use App\Jobs\BlurVehiclePlateJob;
use App\Models\Vehicle;
use App\Services\Media\PlateBlurService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

uses(RefreshDatabase::class);

it('does nothing when media record does not exist', function () {
    $service = $this->mock(PlateBlurService::class);
    $service->shouldNotReceive('processMedia');

    (new BlurVehiclePlateJob(999999))->handle($service);
});

it('does nothing when media is not in the gallery collection', function () {
    $vehicle = Vehicle::factory()->create();

    $media = new Media();
    $media->model_type = $vehicle->getMorphClass();
    $media->model_id = $vehicle->id;
    $media->collection_name = 'documents';
    $media->name = 'doc';
    $media->file_name = 'doc.jpg';
    $media->mime_type = 'image/jpeg';
    $media->disk = 'public';
    $media->size = 1024;
    $media->manipulations = [];
    $media->custom_properties = [];
    $media->generated_conversions = [];
    $media->responsive_images = [];
    $media->save();

    $service = $this->mock(PlateBlurService::class);
    $service->shouldNotReceive('processMedia');

    (new BlurVehiclePlateJob($media->id))->handle($service);
});

it('calls PlateBlurService processMedia when media is in the gallery collection', function () {
    $vehicle = Vehicle::factory()->create();

    $media = new Media();
    $media->model_type = $vehicle->getMorphClass();
    $media->model_id = $vehicle->id;
    $media->collection_name = 'gallery';
    $media->name = 'front';
    $media->file_name = 'front.jpg';
    $media->mime_type = 'image/jpeg';
    $media->disk = 'public';
    $media->size = 2048;
    $media->manipulations = [];
    $media->custom_properties = [];
    $media->generated_conversions = [];
    $media->responsive_images = [];
    $media->save();

    $service = $this->mock(PlateBlurService::class);
    $service->shouldReceive('processMedia')
        ->once()
        ->withArgs(fn (Media $arg): bool => $arg->is($media));

    (new BlurVehiclePlateJob($media->id))->handle($service);
});
