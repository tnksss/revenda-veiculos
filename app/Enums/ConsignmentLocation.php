<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum ConsignmentLocation: string implements HasColor, HasLabel
{
    case OnSite = 'on_site';
    case WithOwner = 'with_owner';

    public function getLabel(): string
    {
        return match ($this) {
            self::OnSite => 'Físico no Pátio da Loja',
            self::WithOwner => 'Virtual (Com o Proprietário — Agendar Visita)',
        };
    }

    public function getColor(): string|array|null
    {
        return match ($this) {
            self::OnSite => 'success',
            self::WithOwner => 'info',
        };
    }
}
