<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Filament\Resources\LeadResource;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SendLeadWhatsappWebhookJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 3;

    public int $backoff = 15;

    public function __construct(
        public readonly Lead $lead,
        public readonly User $assignee,
    ) {
        $this->afterCommit();
    }

    public function handle(): void
    {
        $webhookUrl = trim((string) config('services.whatsapp_webhook.url', ''));

        if ($webhookUrl === '' || blank($this->assignee->phone)) {
            return;
        }

        $sellerDigits = preg_replace('/\D+/', '', (string) $this->assignee->phone) ?? '';
        if ($sellerDigits !== '' && ! str_starts_with($sellerDigits, '55') && strlen($sellerDigits) <= 11) {
            $sellerDigits = '55'.$sellerDigits;
        }

        $vehicleTitle = $this->lead->vehicle !== null
            ? "{$this->lead->vehicle->brand} {$this->lead->vehicle->model} ({$this->lead->vehicle->year_model})"
            : 'Contato Geral';

        $lines = [
            "🚗 *Novo Lead Atribuído — Tobias Veículos*",
            "Olá, *{$this->assignee->name}*! Um novo cliente aguarda seu atendimento:",
            '',
            "• *Cliente:* {$this->lead->name}",
            "• *WhatsApp:* {$this->lead->phone}",
            "• *Veículo:* {$vehicleTitle}",
            '• *Financiamento:* '.($this->lead->wants_financing ? 'Sim' : 'Não'),
            '• *Troca:* '.($this->lead->has_trade_in ? 'Sim' : 'Não'),
        ];

        if (filled($this->lead->message)) {
            $lines[] = "• *Mensagem:* \"{$this->lead->message}\"";
        }

        $lines[] = '';
        $lines[] = "👉 *Chamar cliente no WhatsApp:* {$this->lead->whatsapp_url}";
        $lines[] = '📋 *Painel:* '.LeadResource::getUrl('edit', ['record' => $this->lead]);

        $messageText = implode("\n", $lines);
        $provider = (string) config('services.whatsapp_webhook.provider', 'generic');
        $token = trim((string) config('services.whatsapp_webhook.token', ''));

        $payload = match ($provider) {
            'evolution' => [
                'number' => $sellerDigits,
                'text' => $messageText,
            ],
            'zapi' => [
                'phone' => $sellerDigits,
                'message' => $messageText,
            ],
            default => [
                'event' => 'lead.assigned',
                'seller_name' => $this->assignee->name,
                'seller_phone' => $sellerDigits,
                'lead_id' => $this->lead->id,
                'customer_name' => $this->lead->name,
                'customer_phone' => $this->lead->phone,
                'vehicle' => $vehicleTitle,
                'customer_whatsapp_url' => $this->lead->whatsapp_url,
                'text' => $messageText,
            ],
        };

        $request = Http::timeout(10)->acceptJson();

        if ($token !== '') {
            $request = $request->withHeaders([
                'Authorization' => "Bearer {$token}",
                'apikey' => $token,
                'Client-Token' => $token,
            ]);
        }

        $response = $request->post($webhookUrl, $payload);

        if ($response->failed()) {
            Log::warning('Falha ao enviar alerta de lead via Webhook WhatsApp.', [
                'lead_id' => $this->lead->id,
                'seller_id' => $this->assignee->id,
                'status' => $response->status(),
                'body' => $response->body(),
            ]);
        }
    }
}
