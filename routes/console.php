<?php

use App\Models\SiteEvent;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::call(function () {
    SiteEvent::where('created_at', '<', now()->subDays(90))->delete();
})->dailyAt('04:00')->name('prune-old-site-events')->withoutOverlapping();

Schedule::command('financing:sync-rates')->dailyAt('05:30')->withoutOverlapping();
