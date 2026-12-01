<?php

namespace App\Services;

use App\Jobs\RecordSiteEventJob;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AnalyticsTracker
{
    private const BOT_PATTERNS = [
        'bot', 'crawl', 'spider', 'slurp', 'mediapartners',
        'curl', 'wget', 'python', 'headless', 'lighthouse',
        'pingdom', 'uptime', 'facebookexternalhit', 'whatsapp',
    ];

    public function track(
        Request $request,
        string $eventType,
        ?int $vehicleId = null,
        ?string $customPath = null
    ): bool {
        $userAgent = strtolower((string) $request->userAgent());

        if ($userAgent === '' || Str::contains($userAgent, self::BOT_PATTERNS)) {
            return false;
        }

        // Ignora painel administrativo e rotas internas do Livewire/assets
        $path = $customPath ?? '/' . ltrim($request->path(), '/');
        if (Str::startsWith($path, ['/admin', '/livewire', '/_debugbar'])) {
            return false;
        }

        $ipHash = hash('sha256', ($request->ip() ?? '0.0.0.0') . '|' . now()->toDateString() . '|' . config('app.key'));

        RecordSiteEventJob::dispatch([
            'vehicle_id' => $vehicleId,
            'event_type' => $eventType,
            'path' => Str::limit($path, 255, ''),
            'ip_hash' => $ipHash,
            'device_type' => $this->detectDevice($userAgent),
            'utm_source' => Str::limit((string) ($request->query('utm_source') ?? $request->input('utm_source')), 100, '') ?: null,
            'utm_medium' => Str::limit((string) ($request->query('utm_medium') ?? $request->input('utm_medium')), 100, '') ?: null,
            'utm_campaign' => Str::limit((string) ($request->query('utm_campaign') ?? $request->input('utm_campaign')), 100, '') ?: null,
            'referer' => Str::limit((string) $request->headers->get('referer'), 255, '') ?: null,
        ]);

        return true;
    }

    private function detectDevice(string $userAgent): string
    {
        if (Str::contains($userAgent, ['ipad', 'tablet'])) {
            return 'tablet';
        }

        if (Str::contains($userAgent, ['mobile', 'android', 'iphone'])) {
            return 'mobile';
        }

        return 'desktop';
    }
}