<?php

declare(strict_types=1);

namespace App\Services\Media;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Spatie\MediaLibrary\Conversions\FileManipulator;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Throwable;

class PlateBlurService
{
    private const API_URL = 'https://api.platerecognizer.com/v1/plate-reader/';

    private const MAX_API_WIDTH = 1600;

    public function processMedia(Media $media): bool
    {
        $token = (string) config('services.plate_recognizer.token', '');
        if ($token === '') {
            return false;
        }

        if (app()->runningUnitTests() && $token !== 'fake-test-token') {
            return false;
        }

        $path = $media->getPath();
        if (! is_file($path) || ! is_readable($path)) {
            return false;
        }

        $boxes = $this->detectPlateBoxes($path, $token);
        if ($boxes === []) {
            return false;
        }

        $modified = $this->maskBoxesInImage($path, $boxes);
        if (! $modified) {
            return false;
        }

        try {
            app(FileManipulator::class)->createDerivedFiles($media);
        } catch (Throwable $e) {
            Log::warning('PlateBlurService: falha ao regenerar conversões da mídia.', [
                'media_id' => $media->id,
                'error' => $e->getMessage(),
            ]);
        }

        return true;
    }

    /**
     * @return array<int, array{xmin: int, ymin: int, xmax: int, ymax: int}>
     */
    public function detectPlateBoxes(string $imagePath, string $token): array
    {
        $regions = (string) config('services.plate_recognizer.regions', 'br');
        [$uploadPath, $scaleX, $scaleY, $isTemp] = $this->prepareUploadFile($imagePath);

        try {
            for ($attempt = 1; $attempt <= 3; $attempt++) {
                try {
                    $stream = fopen($uploadPath, 'r');
                    if ($stream === false) {
                        return [];
                    }

                    $response = Http::withHeaders([
                        'Authorization' => "Token {$token}",
                    ])
                        ->timeout(20)
                        ->attach('upload', $stream, basename($uploadPath))
                        ->post(self::API_URL, [
                            'regions' => $regions,
                        ]);

                    if (is_resource($stream)) {
                        fclose($stream);
                    }

                    if ($response->status() === 429 && $attempt < 3) {
                        usleep(1_250_000);
                        continue;
                    }

                    if (! $response->successful()) {
                        Log::warning('PlateRecognizer API retornou erro.', [
                            'status' => $response->status(),
                            'body' => $response->body(),
                        ]);

                        return [];
                    }

                    $results = $response->json('results', []);
                    if (! is_array($results)) {
                        return [];
                    }

                    $boxes = [];
                    foreach ($results as $result) {
                        $box = $result['box'] ?? null;
                        if (is_array($box) && isset($box['xmin'], $box['ymin'], $box['xmax'], $box['ymax'])) {
                            $boxes[] = [
                                'xmin' => (int) round(((int) $box['xmin']) * $scaleX),
                                'ymin' => (int) round(((int) $box['ymin']) * $scaleY),
                                'xmax' => (int) round(((int) $box['xmax']) * $scaleX),
                                'ymax' => (int) round(((int) $box['ymax']) * $scaleY),
                            ];
                        }
                    }

                    return $boxes;
                } catch (Throwable $e) {
                    Log::warning('PlateRecognizer API falhou.', [
                        'error' => $e->getMessage(),
                    ]);

                    return [];
                }
            }

            return [];
        } finally {
            if ($isTemp && is_file($uploadPath)) {
                @unlink($uploadPath);
            }
        }
    }

    /**
     * Garante que a imagem enviada à API respeite o limite gratuito (< 3 MB / 1600px)
     * mantendo a escala exata para mapear as coordenadas na imagem original.
     *
     * @return array{0: string, 1: float, 2: float, 3: bool}
     */
    private function prepareUploadFile(string $imagePath): array
    {
        $info = @getimagesize($imagePath);
        $fileSize = @filesize($imagePath) ?: 0;

        if ($info === false) {
            return [$imagePath, 1.0, 1.0, false];
        }

        [$origW, $origH, $type] = $info;

        if ($origW <= self::MAX_API_WIDTH && $fileSize < 2_400_000) {
            return [$imagePath, 1.0, 1.0, false];
        }

        $source = match ($type) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($imagePath),
            IMAGETYPE_PNG => @imagecreatefrompng($imagePath),
            IMAGETYPE_WEBP => @imagecreatefromwebp($imagePath),
            default => false,
        };

        if ($source === false) {
            return [$imagePath, 1.0, 1.0, false];
        }

        if ($type === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
            $exif = @exif_read_data($imagePath);
            $orientation = (int) ($exif['Orientation'] ?? 1);
            $source = match ($orientation) {
                3 => imagerotate($source, 180, 0) ?: $source,
                6 => imagerotate($source, -90, 0) ?: $source,
                8 => imagerotate($source, 90, 0) ?: $source,
                default => $source,
            };
            $origW = imagesx($source);
            $origH = imagesy($source);
        }

        $targetW = max(1, min($origW, self::MAX_API_WIDTH));
        $targetH = max(1, (int) round($origH * ($targetW / max(1, $origW))));

        $resized = imagecreatetruecolor($targetW, $targetH);
        imagecopyresampled($resized, $source, 0, 0, 0, 0, $targetW, $targetH, $origW, $origH);

        $tmpFile = sys_get_temp_dir() . '/fipe_plate_' . uniqid('', true) . '.jpg';
        $saved = imagejpeg($resized, $tmpFile, 82);

        imagedestroy($resized);
        imagedestroy($source);

        if (! $saved) {
            return [$imagePath, 1.0, 1.0, false];
        }

        return [$tmpFile, $origW / $targetW, $origH / $targetH, true];
    }

    /**
     * @param array<int, array{xmin: int, ymin: int, xmax: int, ymax: int}> $boxes
     */
    public function maskBoxesInImage(string $imagePath, array $boxes): bool
    {
        $info = @getimagesize($imagePath);
        if ($info === false) {
            return false;
        }

        [$width, $height, $type] = $info;

        $image = match ($type) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($imagePath),
            IMAGETYPE_PNG => @imagecreatefrompng($imagePath),
            IMAGETYPE_WEBP => @imagecreatefromwebp($imagePath),
            default => false,
        };

        if ($image === false) {
            return false;
        }

        if ($type === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
            $exif = @exif_read_data($imagePath);
            $orientation = (int) ($exif['Orientation'] ?? 1);
            $image = match ($orientation) {
                3 => imagerotate($image, 180, 0) ?: $image,
                6 => imagerotate($image, -90, 0) ?: $image,
                8 => imagerotate($image, 90, 0) ?: $image,
                default => $image,
            };
            $width = imagesx($image);
            $height = imagesy($image);
        }

        $mode = (string) config('services.plate_recognizer.mode', 'cover');

        foreach ($boxes as $box) {
            $padX = max(4, (int) round(($box['xmax'] - $box['xmin']) * 0.06));
            $padY = max(4, (int) round(($box['ymax'] - $box['ymin']) * 0.08));

            $x1 = max(0, $box['xmin'] - $padX);
            $y1 = max(0, $box['ymin'] - $padY);
            $x2 = min($width - 1, $box['xmax'] + $padX);
            $y2 = min($height - 1, $box['ymax'] + $padY);

            $boxW = max(1, $x2 - $x1);
            $boxH = max(1, $y2 - $y1);

            if ($mode === 'blur') {
                $crop = imagecrop($image, ['x' => $x1, 'y' => $y1, 'width' => $boxW, 'height' => $boxH]);
                if ($crop !== false) {
                    $smallW = max(4, (int) round($boxW / 14));
                    $smallH = max(2, (int) round($boxH / 10));
                    $tiny = imagecreatetruecolor($smallW, $smallH);
                    imagecopyresampled($tiny, $crop, 0, 0, 0, 0, $smallW, $smallH, $boxW, $boxH);
                    imagecopyresampled($crop, $tiny, 0, 0, 0, 0, $boxW, $boxH, $smallW, $smallH);
                    imagefilter($crop, IMG_FILTER_GAUSSIAN_BLUR);
                    imagecopy($image, $crop, $x1, $y1, 0, 0, $boxW, $boxH);
                    imagedestroy($tiny);
                    imagedestroy($crop);
                }
            } else {
                $dark = imagecolorallocate($image, 17, 24, 39);
                $border = imagecolorallocate($image, 55, 65, 81);
                if ($dark !== false && $border !== false) {
                    imagefilledrectangle($image, $x1, $y1, $x2, $y2, $dark);
                    imagerectangle($image, $x1, $y1, $x2, $y2, $border);
                }
            }
        }

        $saved = match ($type) {
            IMAGETYPE_JPEG => imagejpeg($image, $imagePath, 90),
            IMAGETYPE_PNG => imagepng($image, $imagePath, 6),
            default => imagewebp($image, $imagePath, 90),
        };

        imagedestroy($image);

        return $saved;
    }
}
