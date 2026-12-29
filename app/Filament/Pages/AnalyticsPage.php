<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Services\Analytics\AnalyticsService;
use Filament\Pages\Page;

class AnalyticsPage extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-chart-bar-square';

    protected static ?string $navigationGroup = 'Relatórios & BI';

    protected static ?string $navigationLabel = 'Analytics & Audiência';

    protected static ?string $title = 'Analytics & Audiência da Vitrine';

    protected static ?int $navigationSort = 10;

    protected static string $view = 'filament.pages.analytics-page';

    public string $period = '30';

    public static function canAccess(): bool
    {
        return auth()->user()?->isAdmin() ?? false;
    }

    public function setPeriod(string $period): void
    {
        if (in_array($period, ['1', '7', '30', '90'], true)) {
            $this->period = $period;
        }
    }

    public function refreshAnalytics(): void
    {
        app(AnalyticsService::class)->forgetCache($this->period);
    }

    /**
     * @return array<string, mixed>
     */
    public function getAnalyticsData(): array
    {
        return app(AnalyticsService::class)->getAnalyticsData($this->period);
    }
}
