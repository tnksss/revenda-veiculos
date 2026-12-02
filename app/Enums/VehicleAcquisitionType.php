<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;

enum VehicleAcquisitionType: string implements HasColor, HasIcon, HasLabel
{
    case Own = 'own';
    case Consigned = 'consigned';

    public function getLabel(): string
    {
        return match ($this) {
            self::Own => 'Estoque Próprio',
            self::Consigned => 'Consignado',
        };
    }

    public function getColor(): string|array|null
    {
        return match ($this) {
            self::Own => 'primary',
            self::Consigned => 'warning',
        };
    }

    public function getIcon(): ?string
    {
        return match ($this) {
            self::Own => 'heroicon-m-building-storefront',
            self::Consigned => 'heroicon-m-user-group',
        };
    }
}
