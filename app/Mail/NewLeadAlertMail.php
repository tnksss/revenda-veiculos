<?php

declare(strict_types=1);

namespace App\Mail;

use App\Filament\Resources\LeadResource;
use App\Models\Lead;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class NewLeadAlertMail extends Mailable implements ShouldQueue
{
    use Queueable;
    use SerializesModels;

    public int $tries = 3;

    public int $backoff = 10;

    public function __construct(
        public readonly Lead $lead,
    ) {
        $this->afterCommit();
    }

    public function envelope(): Envelope
    {
        $vehicleLabel = $this->lead->vehicle !== null
            ? "{$this->lead->vehicle->brand} {$this->lead->vehicle->model}"
            : 'Contato Geral';

        return new Envelope(
            subject: "Nova proposta na vitrine: {$vehicleLabel} - {$this->lead->name}",
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.leads.new-lead-alert',
            with: [
                'lead' => $this->lead,
                'vehicle' => $this->lead->vehicle,
                'adminUrl' => LeadResource::getUrl('edit', ['record' => $this->lead]),
                'whatsappUrl' => $this->lead->whatsapp_url,
            ],
        );
    }
}
