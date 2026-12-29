<?php

declare(strict_types=1);

use App\Jobs\RecordSiteEventJob;
use App\Services\AnalyticsTracker;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Queue;

it('ignores empty user agents, bots, and internal paths', function () {
    Queue::fake();
    $tracker = app(AnalyticsTracker::class);

    $emptyUa = Request::create('/veiculos', 'GET', [], [], [], ['HTTP_USER_AGENT' => '']);
    $botUa = Request::create('/veiculos', 'GET', [], [], [], ['HTTP_USER_AGENT' => 'Googlebot/2.1']);
    $adminPath = Request::create('/admin/leads', 'GET', [], [], [], ['HTTP_USER_AGENT' => 'Mozilla/5.0']);
    $livewirePath = Request::create('/livewire/update', 'POST', [], [], [], ['HTTP_USER_AGENT' => 'Mozilla/5.0']);

    expect($tracker->track($emptyUa, 'page_view'))->toBeFalse()
        ->and($tracker->track($botUa, 'page_view'))->toBeFalse()
        ->and($tracker->track($adminPath, 'page_view'))->toBeFalse()
        ->and($tracker->track($livewirePath, 'page_view'))->toBeFalse();

    Queue::assertNothingPushed();
});

it('detects device types and dispatches RecordSiteEventJob with utm and referer', function () {
    Queue::fake();
    $tracker = app(AnalyticsTracker::class);

    $tabletReq = Request::create('/estoque?utm_source=ig&utm_medium=social&utm_campaign=feirao', 'GET', [], [], [], [
        'HTTP_USER_AGENT' => 'Mozilla/5.0 (iPad; CPU OS 16_0 like Mac OS X)',
        'HTTP_REFERER' => 'https://instagram.com/',
    ]);

    $mobileReq = Request::create('/estoque', 'GET', [], [], [], [
        'HTTP_USER_AGENT' => 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) Mobile',
    ]);

    $desktopReq = Request::create('/estoque', 'GET', [], [], [], [
        'HTTP_USER_AGENT' => 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36',
    ]);

    expect($tracker->track($tabletReq, 'page_view'))->toBeTrue()
        ->and($tracker->track($mobileReq, 'vehicle_view', 42))->toBeTrue()
        ->and($tracker->track($desktopReq, 'whatsapp_click', 42, '/contato'))->toBeTrue();

    Queue::assertPushed(RecordSiteEventJob::class, 3);
    Queue::assertPushed(RecordSiteEventJob::class, function (RecordSiteEventJob $job): bool {
        $ref = new ReflectionObject($job);
        $data = [];

        foreach ($ref->getProperties() as $prop) {
            $value = $prop->getValue($job);
            if (is_array($value) && array_key_exists('device_type', $value)) {
                $data = $value;
                break;
            }
        }

        return ($data['device_type'] ?? null) === 'tablet'
            && ($data['utm_source'] ?? null) === 'ig'
            && ($data['referer'] ?? null) === 'https://instagram.com/';
    });
});
