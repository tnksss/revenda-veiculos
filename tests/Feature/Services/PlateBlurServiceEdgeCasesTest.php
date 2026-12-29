<?php

declare(strict_types=1);

use App\Services\Media\PlateBlurService;
use Illuminate\Support\Facades\Http;

it('handles 429 retry, API failure, and exceptions in detectPlateBoxes', function () {
    $tmp = tempnam(sys_get_temp_dir(), 'plate_test_') . '.jpg';
    $img = imagecreatetruecolor(200, 100);
    imagejpeg($img, $tmp, 90);
    imagedestroy($img);

    try {
        Http::fake([
            'api.platerecognizer.com/*' => Http::sequence()
                ->push(['detail' => 'throttled'], 429)
                ->push(['results' => [['box' => ['xmin' => 10, 'ymin' => 20, 'xmax' => 80, 'ymax' => 50]]]], 200),
        ]);

        $service = app(PlateBlurService::class);
        $boxes = $service->detectPlateBoxes($tmp, 'fake-test-token');

        expect($boxes)->toHaveCount(1)
            ->and($boxes[0])->toBe(['xmin' => 10, 'ymin' => 20, 'xmax' => 80, 'ymax' => 50]);

        Http::fake([
            'api.platerecognizer.com/*' => Http::response(['error' => 'server error'], 500),
        ]);

        expect($service->detectPlateBoxes($tmp, 'fake-test-token'))->toBe([]);
    } finally {
        @unlink($tmp);
    }
});

it('masks boxes in blur mode and cover mode and returns false for invalid files', function () {
    $service = app(PlateBlurService::class);
    expect($service->maskBoxesInImage('/tmp/arquivo-inexistente-12345.jpg', []))->toBeFalse();

    $tmp = tempnam(sys_get_temp_dir(), 'plate_mask_') . '.png';
    $img = imagecreatetruecolor(300, 150);
    imagepng($img, $tmp);
    imagedestroy($img);

    try {
        config()->set('services.plate_recognizer.mode', 'blur');
        expect($service->maskBoxesInImage($tmp, [['xmin' => 50, 'ymin' => 40, 'xmax' => 150, 'ymax' => 80]]))->toBeTrue();

        config()->set('services.plate_recognizer.mode', 'cover');
        expect($service->maskBoxesInImage($tmp, [['xmin' => 50, 'ymin' => 40, 'xmax' => 150, 'ymax' => 80]]))->toBeTrue();
    } finally {
        @unlink($tmp);
    }
});

it('resizes large images before uploading to plate recognizer and scales coordinates back', function () {
    $tmp = tempnam(sys_get_temp_dir(), 'plate_large_') . '.jpg';
    $img = imagecreatetruecolor(2000, 1000);
    imagejpeg($img, $tmp, 70);
    imagedestroy($img);

    try {
        Http::fake([
            'api.platerecognizer.com/*' => Http::response([
                'results' => [['box' => ['xmin' => 160, 'ymin' => 80, 'xmax' => 320, 'ymax' => 160]]],
            ], 200),
        ]);

        $boxes = app(PlateBlurService::class)->detectPlateBoxes($tmp, 'fake-test-token');

        expect($boxes)->toHaveCount(1)
            ->and($boxes[0]['xmin'])->toBe(200)
            ->and($boxes[0]['xmax'])->toBe(400);
    } finally {
        @unlink($tmp);
    }
});
