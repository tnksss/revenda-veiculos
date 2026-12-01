<?php

namespace Tests\Feature;

use App\Jobs\RecordSiteEventJob;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class SiteAnalyticsTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_page_view_dispatches_tracking_job_for_human_browser(): void
    {
        Queue::fake();

        $this->withHeaders([
            'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/131.0.0.0',
        ])->get('/?utm_source=instagram&utm_campaign=feirao');

        Queue::assertPushed(RecordSiteEventJob::class, function (RecordSiteEventJob $job) {
            return $job->payload['event_type'] === 'page_view'
                && $job->payload['utm_source'] === 'instagram'
                && $job->payload['utm_campaign'] === 'feirao'
                && $job->payload['device_type'] === 'desktop';
        });
    }

    public function test_bot_requests_are_ignored(): void
    {
        Queue::fake();

        $this->withHeaders([
            'User-Agent' => 'Googlebot/2.1 (+http://www.google.com/bot.html)',
        ])->get('/');

        Queue::assertNothingPushed();
    }

    public function test_whatsapp_click_endpoint_records_event(): void
    {
        Queue::fake();

        $response = $this->withHeaders([
            'User-Agent' => 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X) Mobile/15E148',
        ])->postJson('/track-event', [
            'event_type' => 'whatsapp_click',
            'path' => '/veiculos/civic-touring',
        ]);

        $response->assertStatus(202);

        Queue::assertPushed(RecordSiteEventJob::class, function (RecordSiteEventJob $job) {
            return $job->payload['event_type'] === 'whatsapp_click'
                && $job->payload['device_type'] === 'mobile';
        });
    }
}
