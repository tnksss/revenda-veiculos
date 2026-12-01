<?php

namespace App\Filament\Widgets;

use App\Models\SiteEvent;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class TrafficStatsOverview extends BaseWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $since = now()->subDays(30);

        $uniqueVisitors = SiteEvent::where('created_at', '>=',$since)
            ->whereIn('event_type', ['page_view', 'vehicle_view'])
            ->distinct('ip_hash')
            ->count('ip_hash');

        $vehicleViews = SiteEvent::where('created_at', '>=',$since)
            ->where('event_type', 'vehicle_view')
            ->count();

        $whatsappClicks = SiteEvent::where('created_at', '>=',$since)
            ->where('event_type', 'whatsapp_click')
            ->count();

        $conversionRate =$vehicleViews > 0
            ? number_format(($whatsappClicks / $vehicleViews) * 100, 1, ',', '.') . '%'
            : '0,0%';

        return [
            Stat::make('Visitantes Únicos (30d)', number_format($uniqueVisitors, 0, ',', '.'))
                ->description('Acessos reais (robôs filtrados)')
                ->color('primary'),

            Stat::make('Visualizações de Veículos (30d)', number_format($vehicleViews, 0, ',', '.'))
                ->description('Páginas internas de estoque')
                ->color('info'),

            Stat::make('Cliques no WhatsApp (30d)', number_format($whatsappClicks, 0, ',', '.'))
                ->description("Conversão sobre views: {$conversionRate}")
                ->color('success'),
        ];
    }
}
