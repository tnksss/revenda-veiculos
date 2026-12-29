<?php

declare(strict_types=1);

use App\Jobs\BlurVehiclePlateJob;
use App\Models\Vehicle;
use App\Services\Financing\OpenFinanceFinancingService;
use App\Services\Media\PlateBlurService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

uses(RefreshDatabase::class);

it('handles BlurVehiclePlateJob early returns and processes gallery media', function () {
    Storage::fake('public');

    $service = Mockery::mock(PlateBlurService::class);
    $service->shouldNotReceive('processMedia');

    // 1. Mídia inexistente
    (new BlurVehiclePlateJob(999999))->handle($service);

    // 2. Mídia fora da coleção gallery
    $vehicle = Vehicle::factory()->create();
    $otherMedia = $vehicle
        ->addMedia(UploadedFile::fake()->image('doc.jpg', 100, 100))
        ->toMediaCollection('documents');

    (new BlurVehiclePlateJob($otherMedia->id))->handle($service);

    // 3. Mídia na coleção gallery chama processMedia
    $galleryMedia = $vehicle
        ->addMedia(UploadedFile::fake()->image('front.jpg', 100, 100))
        ->toMediaCollection('gallery');

    $serviceWithCall = Mockery::mock(PlateBlurService::class);
    $serviceWithCall->shouldReceive('processMedia')
        ->once()
        ->with(Mockery::on(fn (Media $m): bool => $m->id === $galleryMedia->id));

    (new BlurVehiclePlateJob($galleryMedia->id))->handle($serviceWithCall);
});

it('runs financing:sync-rates command and prints summary and errors', function () {
    $mock = Mockery::mock(OpenFinanceFinancingService::class);
    $mock->shouldReceive('syncFromOpenFinance')
        ->once()
        ->andReturn([
            'checked' => 3,
            'updated' => 2,
            'errors' => ['Banco X indisponível'],
        ]);

    $this->app->instance(OpenFinanceFinancingService::class, $mock);

    $this->artisan('financing:sync-rates')
        ->expectsOutput('Consultando diretório público do Open Finance Brasil...')
        ->expectsOutput('Bancos verificados: 3 | Atualizados: 2')
        ->expectsOutput(' - Banco X indisponível')
        ->assertSuccessful();
});
