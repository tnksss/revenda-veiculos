<?php

declare(strict_types=1);

namespace App\Support;

use App\Filament\Resources\LeadResource;
use App\Models\Lead;
use App\Models\StoreSetting;
use App\Models\User;
use App\Models\Vehicle;

class StoreContact
{
    public static function settings(): StoreSetting
    {
        return StoreSetting::current();
    }

    public static function whatsappUrl(?string $message = null): string
    {
        $whatsapp = self::settings()->whatsapp ?: (string) config('store.whatsapp');

        return self::whatsappUrlTo($whatsapp, $message);
    }

    public static function vehicleWhatsappUrl(Vehicle $vehicle, ?string $message = null): string
    {
        if (
            $vehicle->isConsigned()
            && $vehicle->consignment_lead_routing === 'direct'
            && $vehicle->consignmentSeller !== null
            && $vehicle->consignmentSeller->is_active
            && filled($vehicle->consignmentSeller->phone)
        ) {
            return self::whatsappUrlTo($vehicle->consignmentSeller->phone, $message);
        }

        return self::whatsappUrl($message);
    }

    public static function whatsappUrlTo(?string $rawPhone, ?string $message = null): string
    {
        $digits = preg_replace('/\D+/', '', (string) $rawPhone) ?? '';

        if ($digits !== '' && ! str_starts_with($digits, '55') && strlen($digits) <= 11) {
            $digits = '55'.$digits;
        }

        $baseUrl = "https://wa.me/{$digits}";

        if ($message !== null && $message !== '') {
            return $baseUrl.'?text='.rawurlencode($message);
        }

        return $baseUrl;
    }

    public static function leadAssignmentWhatsappUrl(Lead $lead, User $assignee): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $assignee->phone) ?? '';

        if ($digits === '') {
            return null;
        }

        $storeName = self::settings()->name ?: 'Tobias Veículos';
        $vehicleTitle = $lead->vehicle !== null
            ? "{$lead->vehicle->brand} {$lead->vehicle->model} ({$lead->vehicle->year_model})"
            : 'Contato Geral';

        $lines = [
            "Olá, *{$assignee->name}*! Você foi definido como responsável por um lead na *{$storeName}*:",
            '',
            "• *Cliente:* {$lead->name}",
            "• *Telefone/WhatsApp:* {$lead->phone}",
            "• *Veículo:* {$vehicleTitle}",
        ];

        if ($lead->wants_financing) {
            $lines[] = '• *Financiamento:* Sim, solicitou simulação';
        }

        if ($lead->has_trade_in) {
            $lines[] = '• *Troca:* Sim, possui veículo na troca';
        }

        if ($lead->message !== null && trim($lead->message) !== '') {
            $lines[] = "• *Mensagem:* \"{$lead->message}\"";
        }

        $lines[] = '';
        $lines[] = 'Acesse no painel: '.LeadResource::getUrl('edit', ['record' => $lead]);

        return self::whatsappUrlTo($digits, implode("\n", $lines));
    }
}
