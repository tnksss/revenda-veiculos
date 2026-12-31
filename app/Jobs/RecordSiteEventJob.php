<?php

namespace App\Jobs;

use App\Models\SiteEvent;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class RecordSiteEventJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    /**
     * @param  array<string, mixed>  $payload
     */
    public function __construct(
        public readonly array $payload
    ) {}

    public function handle(): void
    {
        SiteEvent::create([
            ...$this->payload,
            'created_at' => now(),
        ]);
    }
}
