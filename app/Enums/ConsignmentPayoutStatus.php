<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum ConsignmentPayoutStatus: string implements HasColor, HasLabel
{
    case PendingSale = 'pending_sale';
    case AwaitingTransfer = 'awaiting_transfer';
    case Paid = 'paid';

    public function getLabel(): string
    {
        return match ($this) {
            self::PendingSale => 'Aguardando Venda',
            self::AwaitingTransfer => 'Vendido — Repasse Pendente ao Proprietário',
            self::Paid => 'Repasse Pago ao Proprietário',
        };
    }

    public function getColor(): string|array|null
    {
        return match ($this) {
            self::PendingSale => 'gray',
            self::AwaitingTransfer => 'danger',
            self::Paid => 'success',
        };
    }
}
