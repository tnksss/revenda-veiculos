<?php

declare(strict_types=1);

use App\Jobs\BlurVehiclePlateJob;
use App\Models\Vehicle;
use App\Services\Media\PlateBlurService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;

uses(RefreshDatabase::class);

it('dispatches BlurVehiclePlateJob when a photo is added to vehicle gallery', function () {
    Queue::fake();

    $vehicle = Vehicle::factory()->create();
    $file = UploadedFile::fake()->image('frente.jpg', 800, 600);

    $media = $vehicle->addMedia($file)->toMediaCollection('gallery');

    Queue::assertPushed(BlurVehiclePlateJob::class, fn (BlurVehiclePlateJob $job): bool => $job->mediaId === $media->id);
});

it('masks detected license plate area using Plate Recognizer coordinates', function () {
    config()->set('services.plate_recognizer.token', 'fake-test-token');
    config()->set('services.plate_recognizer.mode', 'cover');

    Http::fake([
        'https://api.platerecognizer.com/v1/plate-reader/' => Http::response([
            'results' => [
                [
                    'plate' => 'abc1d23',
                    'box' => [
                        'xmin' => 100,
                        'ymin' => 100,
                        'xmax' => 260,
                        'ymax' => 160,
                    ],
                ],
            ],
        ], 200),
    ]);

    $tmpPath = sys_get_temp_dir() . '/test_plate_' . uniqid() . '.png';
    $img = imagecreatetruecolor(400, 300);
    $white = imagecolorallocate($img, 255, 255, 255);
    imagefill($img, 0, 0, $white);
    imagepng($img, $tmpPath);
    imagedestroy($img);

    $service = app(PlateBlurService::class);
    $boxes = $service->detectPlateBoxes($tmpPath, 'fake-test-token');
    $masked = $service->maskBoxesInImage($tmpPath, $boxes);

    expect($masked)->toBeTrue();

    $resultImg = imagecreatefrompng($tmpPath);
    $platePixel = imagecolorat($resultImg, 180, 130);
    $outsidePixel = imagecolorat($resultImg, 20, 20);
    imagedestroy($resultImg);
    @unlink($tmpPath);

    expect($platePixel)->not->toBe($outsidePixel);
});
