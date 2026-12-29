<?php

declare(strict_types=1);

namespace App\Services\Analytics;

use App\Enums\VehicleStatus;
use App\Models\Lead;
use App\Models\SiteEvent;
use App\Models\Vehicle;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class AnalyticsService
{
    public function cacheKey(string $period): string
    {
        return "filament_analytics_v1_period_{$period}";
    }

    public function forgetCache(string $period): void
    {
        Cache::forget($this->cacheKey($period));
    }

    /**
     * @return array<string, mixed>
     */
    public function getAnalyticsData(string $period): array
    {
        $data = Cache::remember($this->cacheKey($period), now()->addMinutes(5), function () use ($period): array {
            $days = (int) $period;
            $since = $days === 1 ? now()->startOfDay() : now()->subDays($days)->startOfDay();
            $prevSince = $days === 1
                ? now()->subDay()->startOfDay()
                : now()->subDays($days * 2)->startOfDay();

            $currentMetrics = $this->computePeriodMetrics($since, now());
            $previousMetrics = $this->computePeriodMetrics($prevSince, $since);

            $rawEvents = SiteEvent::query()
                ->where('created_at', '>=', $since)
                ->select(['event_type', 'created_at', 'path'])
                ->get();

            $dailyMap = [];
            $cursor = $since->copy();
            $todayEnd = now()->endOfDay();
            while ($cursor->lte($todayEnd)) {
                $key = $cursor->format('Y-m-d');
                $dailyMap[$key] = [
                    'date' => $cursor->format('d/m'),
                    'views' => 0,
                    'simulations' => 0,
                    'contacts' => 0,
                ];
                $cursor->addDay();
            }

            $hourlyCounts = array_fill(0, 24, 0);

            foreach ($rawEvents as $event) {
                $dt = Carbon::parse($event->created_at);
                $dayKey = $dt->format('Y-m-d');
                $hour = (int) $dt->format('G');

                if (in_array($event->event_type, ['page_view', 'vehicle_view'], true)) {
                    $hourlyCounts[$hour]++;
                }

                if (! isset($dailyMap[$dayKey])) {
                    continue;
                }

                if ($event->event_type === 'vehicle_view') {
                    $dailyMap[$dayKey]['views']++;
                } elseif ($event->event_type === 'financing_simulate') {
                    $dailyMap[$dayKey]['simulations']++;
                } elseif ($event->event_type === 'whatsapp_click') {
                    $dailyMap[$dayKey]['contacts']++;
                }
            }

            $dailySeries = array_values($dailyMap);
            $maxDailyViews = max(1, collect($dailySeries)->max('views') ?? 1);
            $maxHourlyCount = max(1, max($hourlyCounts));

            $vehicles = Vehicle::query()
                ->where('status', VehicleStatus::Available)
                ->withCount([
                    'siteEvents as views_count' => fn ($q) => $q
                        ->where('event_type', 'vehicle_view')
                        ->where('created_at', '>=', $since),
                    'siteEvents as simulations_count' => fn ($q) => $q
                        ->where('event_type', 'financing_simulate')
                        ->where('created_at', '>=', $since),
                    'siteEvents as whatsapp_count' => fn ($q) => $q
                        ->where('event_type', 'whatsapp_click')
                        ->where('created_at', '>=', $since),
                    'leads as leads_count' => fn ($q) => $q
                        ->where('created_at', '>=', $since),
                ])
                ->get()
                ->map(function (Vehicle $v): array {
                    $totalContacts = (int) $v->getAttribute('whatsapp_count') + (int) $v->leads_count;
                    $views = (int) $v->getAttribute('views_count');
                    $simulations = (int) $v->getAttribute('simulations_count');
                    $conversion = $views > 0 ? round(($totalContacts / $views) * 100, 1) : 0.0;

                    return [
                        'id' => $v->id,
                        'title' => trim("{$v->brand} {$v->model}"),
                        'version' => (string) ($v->version ?? ''),
                        'year' => "{$v->year_manufacture}/{$v->year_model}",
                        'price' => (float) $v->price,
                        'views' => $views,
                        'simulations' => $simulations,
                        'whatsapp' => (int) $v->getAttribute('whatsapp_count'),
                        'leads' => (int) $v->leads_count,
                        'total_contacts' => $totalContacts,
                        'conversion' => $conversion,
                        'days_in_stock' => $v->created_at ? (int) $v->created_at->diffInDays(now()) : 0,
                        'edit_url' => route('filament.admin.resources.vehicles.edit', ['record' => $v->id]),
                        'public_url' => route('catalog.show', ['slug' => $v->slug]),
                    ];
                });

            $topVehicles = $vehicles
                ->sortByDesc('views')
                ->take(12)
                ->values();

            $hotWithoutLeads = $vehicles
                ->filter(fn (array $v): bool => ($v['views'] >= 5 || $v['simulations'] >= 1) && $v['total_contacts'] === 0)
                ->sortByDesc('views')
                ->take(6)
                ->values();

            $lowVisibilityVehicles = $vehicles
                ->filter(fn (array $v): bool => $v['days_in_stock'] >= 15 && $v['views'] <= 2)
                ->sortByDesc('days_in_stock')
                ->take(6)
                ->values();

            $topPaths = SiteEvent::query()
                ->where('created_at', '>=', $since)
                ->whereIn('event_type', ['page_view', 'vehicle_view'])
                ->whereNotNull('path')
                ->select('path', DB::raw('COUNT(*) as hits'))
                ->groupBy('path')
                ->orderByDesc('hits')
                ->limit(8)
                ->get()
                ->map(fn ($row): array => [
                    'path' => (string) $row->path,
                    'hits' => (int) $row->getAttribute('hits'),
                ]);

            return [
                'current' => $currentMetrics,
                'previous' => $previousMetrics,
                'deltas' => [
                    'visitors' => $this->calcDelta($currentMetrics['unique_visitors'], $previousMetrics['unique_visitors']),
                    'views' => $this->calcDelta($currentMetrics['vehicle_views'], $previousMetrics['vehicle_views']),
                    'simulations' => $this->calcDelta($currentMetrics['simulations'], $previousMetrics['simulations']),
                    'contacts' => $this->calcDelta($currentMetrics['total_contacts'], $previousMetrics['total_contacts']),
                ],
                'dailySeries' => $dailySeries,
                'maxDailyViews' => $maxDailyViews,
                'hourlyCounts' => $hourlyCounts,
                'maxHourlyCount' => $maxHourlyCount,
                'topVehicles' => $topVehicles->all(),
                'hotWithoutLeads' => $hotWithoutLeads->all(),
                'lowVisibilityVehicles' => $lowVisibilityVehicles->all(),
                'topPaths' => $topPaths->all(),
                'generatedAt' => now()->format('H:i'),
            ];
        });

        foreach (['topVehicles', 'hotWithoutLeads', 'lowVisibilityVehicles', 'topPaths'] as $key) {
            $data[$key] = collect($data[$key]);
        }

        return $data;
    }

    /**
     * @return array{
     *     unique_visitors: int,
     *     vehicle_views: int,
     *     simulations: int,
     *     whatsapp_clicks: int,
     *     form_leads: int,
     *     total_contacts: int,
     *     view_rate: float,
     *     sim_rate: float,
     *     conversion_rate: float
     * }
     */
    private function computePeriodMetrics(Carbon $from, Carbon $to): array
    {
        $uniqueVisitors = SiteEvent::query()
            ->where('created_at', '>=', $from)
            ->where('created_at', '<', $to)
            ->whereIn('event_type', ['page_view', 'vehicle_view'])
            ->distinct('ip_hash')
            ->count('ip_hash');

        $vehicleViews = SiteEvent::query()
            ->where('created_at', '>=', $from)
            ->where('created_at', '<', $to)
            ->where('event_type', 'vehicle_view')
            ->count();

        $simulations = SiteEvent::query()
            ->where('created_at', '>=', $from)
            ->where('created_at', '<', $to)
            ->where('event_type', 'financing_simulate')
            ->count();

        $whatsappClicks = SiteEvent::query()
            ->where('created_at', '>=', $from)
            ->where('created_at', '<', $to)
            ->where('event_type', 'whatsapp_click')
            ->count();

        $formLeads = Lead::query()
            ->where('created_at', '>=', $from)
            ->where('created_at', '<', $to)
            ->count();

        $totalContacts = $whatsappClicks + $formLeads;

        return [
            'unique_visitors' => $uniqueVisitors,
            'vehicle_views' => $vehicleViews,
            'simulations' => $simulations,
            'whatsapp_clicks' => $whatsappClicks,
            'form_leads' => $formLeads,
            'total_contacts' => $totalContacts,
            'view_rate' => $uniqueVisitors > 0 ? round(($vehicleViews / $uniqueVisitors) * 100, 1) : 0.0,
            'sim_rate' => $vehicleViews > 0 ? round(($simulations / $vehicleViews) * 100, 1) : 0.0,
            'conversion_rate' => $vehicleViews > 0 ? round(($totalContacts / $vehicleViews) * 100, 1) : 0.0,
        ];
    }

    private function calcDelta(int $current, int $previous): ?float
    {
        if ($previous === 0) {
            return $current > 0 ? 100.0 : null;
        }

        return round((($current - $previous) / $previous) * 100, 1);
    }
}
