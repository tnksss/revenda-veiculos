<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Services\Media\PlateBlurService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class BlurVehiclePlateJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $backoff = 5;

    public function __construct(
        public readonly int $mediaId,
    ) {}

    public function handle(PlateBlurService $service): void
    {
        $media = Media::query()->find($this->mediaId);

        if ($media === null || $media->collection_name !== 'gallery') {
            return;
        }

        $service->processMedia($media);

        if (! app()->runningUnitTests()) {
            usleep(1_100_000);
        }
    }
}
