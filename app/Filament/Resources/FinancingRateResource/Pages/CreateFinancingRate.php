<?php

declare(strict_types=1);

namespace App\Filament\Resources\FinancingRateResource\Pages;

use App\Filament\Resources\FinancingRateResource;
use Filament\Resources\Pages\CreateRecord;

class CreateFinancingRate extends CreateRecord
{
    protected static string $resource = FinancingRateResource::class;
}
