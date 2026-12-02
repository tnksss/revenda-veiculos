<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Enums\ConsignmentPayoutStatus;
use App\Enums\LeadStatus;
use App\Enums\VehicleAcquisitionType;
use App\Enums\VehicleStatus;
use App\Models\Lead;
use App\Models\User;
use App\Models\Vehicle;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class InventoryOverviewWidget extends BaseWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        /** @var User|null $user */
        $user = auth()->user();

        $activeStatuses = [
            VehicleStatus::Available,
            VehicleStatus::Reserved,
            VehicleStatus::Preparation,
        ];

        $totalInYard = Vehicle::query()->whereIn('status', $activeStatuses)->count();
        $availableCount = Vehicle::query()->where('status', VehicleStatus::Available)->count();
        $consignedActiveCount = Vehicle::query()
            ->whereIn('status', $activeStatuses)
            ->where('acquisition_type', VehicleAcquisitionType::Consigned)
            ->count();

        $newLeadsCount = Lead::query()->where('status', LeadStatus::New)->count();
        $unassignedLeadsCount = Lead::query()->whereNull('assigned_to')->count();

        $soldThisMonthQuery = Vehicle::query()
            ->where('status', VehicleStatus::Sold)
            ->whereBetween('updated_at', [now()->startOfMonth(), now()->endOfMonth()]);

        $soldThisMonthCount = (clone $soldThisMonthQuery)->count();
        $soldThisMonthRevenue = (float) (clone $soldThisMonthQuery)->sum('price');

        $stats = [
            Stat::make('Veículos em Pátio', (string) $totalInYard)
                ->description("{$availableCount} na vitrine • {$consignedActiveCount} consignados")
                ->descriptionIcon('heroicon-m-truck')
                ->color('primary'),

            Stat::make('Leads Novos', (string) $newLeadsCount)
                ->description("{$unassignedLeadsCount} aguardando consultor")
                ->descriptionIcon('heroicon-m-chat-bubble-left-right')
                ->color($newLeadsCount > 0 ? 'warning' : 'success'),

            Stat::make('Vendas no Mês', (string) $soldThisMonthCount)
                ->description('Faturamento: R$ '.number_format($soldThisMonthRevenue, 2, ',', '.'))
                ->descriptionIcon('heroicon-m-banknotes')
                ->color('success'),
        ];

        if ($user?->isAdmin() === true) {
            $activeVehicles = Vehicle::query()
                ->whereIn('status', $activeStatuses)
                ->get();

            $ownCapitalCost = (float) $activeVehicles
                ->where('acquisition_type', VehicleAcquisitionType::Own)
                ->sum('cost_price');

            $potentialMargin = (float) $activeVehicles
                ->sum(fn (Vehicle $v): float => $v->calculateEstimatedStoreMargin());

            $pendingPayoutsCount = Vehicle::query()
                ->where('acquisition_type', VehicleAcquisitionType::Consigned)
                ->where('consignment_payout_status', ConsignmentPayoutStatus::AwaitingTransfer)
                ->count();

            $desc = 'Receita/comissão est.: R$ '.number_format($potentialMargin, 2, ',', '.');
            if ($pendingPayoutsCount > 0) {
                $desc .= " • {$pendingPayoutsCount} repasse(s) pendente(s)";
            }

            $stats[] = Stat::make('Capital Imobilizado (Custo)', 'R$ '.number_format($ownCapitalCost, 2, ',', '.'))
                ->description($desc)
                ->descriptionIcon('heroicon-m-chart-bar')
                ->color($pendingPayoutsCount > 0 ? 'warning' : 'info');
        }

        return $stats;
    }
}
