<?php

declare(strict_types=1);

namespace App\Providers;

use App\Jobs\BlurVehiclePlateJob;
use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Spatie\MediaLibrary\MediaCollections\Events\MediaHasBeenAddedEvent;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Model::shouldBeStrict(! $this->app->isProduction());

        if ($this->app->isProduction()) {
            URL::forceScheme('https');
        }

        Event::listen(MediaHasBeenAddedEvent::class, function (MediaHasBeenAddedEvent $event): void {
            $media = $event->media;

            if ($media->model_type === Vehicle::class && $media->collection_name === 'gallery') {
                BlurVehiclePlateJob::dispatch($media->id)->afterCommit();
            }
        });
    }
}
