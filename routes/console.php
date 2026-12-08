<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

\Illuminate\Support\Facades\Schedule::call(function () {
    \App\Models\SiteEvent::where('created_at', '<', now()->subDays(90))->delete();
})->dailyAt('04:00')->name('prune-old-site-events')->withoutOverlapping();

\Illuminate\Support\Facades\Schedule::command('financing:sync-rates')->dailyAt('05:30')->withoutOverlapping();
