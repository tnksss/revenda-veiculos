<?php

declare(strict_types=1);

namespace App\Filament\Resources\FinancingRateResource\Pages;

use App\Filament\Resources\FinancingRateResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListFinancingRates extends ListRecords
{
    protected static string $resource = FinancingRateResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()->label('Adicionar Banco'),
        ];
    }
}
