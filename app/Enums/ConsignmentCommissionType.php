<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum ConsignmentCommissionType: string implements HasLabel
{
    case Percentage = 'percentage';
    case FixedFee = 'fixed_fee';
    case NetToOwner = 'net_to_owner';

    public function getLabel(): string
    {
        return match ($this) {
            self::Percentage => 'Comissão Percentual (%) sobre a venda',
            self::FixedFee => 'Taxa Fixa da Loja (R$)',
            self::NetToOwner => 'Valor Líquido Garantido ao Proprietário (Overprice)',
        };
    }
}
