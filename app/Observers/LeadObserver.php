<?php

declare(strict_types=1);

namespace App\Observers;

use App\Filament\Resources\LeadResource;
use App\Jobs\SendLeadWhatsappWebhookJob;
use App\Mail\NewLeadAlertMail;
use App\Models\Lead;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\Leads\LeadDistributionService;
use App\Support\StoreContact;
use Filament\Notifications\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Mail;

class LeadObserver
{
    public function creating(Lead $lead): void
    {
        if (array_key_exists('assigned_to', $lead->getAttributes())) {
            return;
        }

        $vehicle = $lead->vehicle_id !== null ? Vehicle::query()->find($lead->vehicle_id) : null;
        $nextSeller = app(LeadDistributionService::class)->resolveNextAssignee($vehicle);

        if ($nextSeller !== null) {
            $lead->assigned_to = max(0, $nextSeller->id);
        }
    }

    public function created(Lead $lead): void
    {
        $recipients = User::query()
            ->where('is_active', true)
            ->get();

        if ($recipients->isNotEmpty()) {
            $vehicleTitle = $this->formatVehicleTitle($lead);
            $details = ["Cliente: {$lead->name} ({$lead->phone})", "Interesse: {$vehicleTitle}"];

            if ($lead->assignedUser !== null) {
                $details[] = "Consultor (Rodízio): {$lead->assignedUser->name}";
            }

            if ($lead->wants_financing) {
                $details[] = 'Solicitou simulação de financiamento';
            }

            if ($lead->has_trade_in) {
                $details[] = 'Possui veículo na troca';
            }

            Notification::make()
                ->title('Novo lead recebido na vitrine!')
                ->icon('heroicon-o-bell-alert')
                ->iconColor('warning')
                ->body(implode(' • ', $details))
                ->actions([
                    Action::make('viewLead')
                        ->label('Atender Lead')
                        ->url(LeadResource::getUrl('edit', ['record' => $lead]))
                        ->markAsRead(),
                ])
                ->sendToDatabase($recipients);
        }

        $alertEmail = (string) (config('store.notification_email') ?? config('services.store_alerts.notification_email') ?? '');

        if ($alertEmail !== '' && filter_var($alertEmail, FILTER_VALIDATE_EMAIL)) {
            Mail::to($alertEmail)->queue(new NewLeadAlertMail($lead, $lead->assignedUser));
        }

        if ($lead->assigned_to !== null) {
            $this->notifyAssignedUser($lead, $alertEmail, skipDatabaseNotification: true);
        }
    }

    public function updated(Lead $lead): void
    {
        if (! $lead->wasChanged('assigned_to') || $lead->assigned_to === null) {
            return;
        }

        $alertEmail = (string) (config('store.notification_email') ?? config('services.store_alerts.notification_email') ?? '');
        $this->notifyAssignedUser($lead, $alertEmail, skipDatabaseNotification: false);
    }

    private function notifyAssignedUser(Lead $lead, string $storeAlertEmail = '', bool $skipDatabaseNotification = false): void
    {
        /** @var User|null $assignee */
        $assignee = $lead->assignedUser()->first();

        if ($assignee === null || ! $assignee->is_active) {
            return;
        }

        if (filled($assignee->email)
            && filter_var($assignee->email, FILTER_VALIDATE_EMAIL)
            && strcasecmp($assignee->email, $storeAlertEmail) !== 0) {
            Mail::to($assignee->email)->queue(new NewLeadAlertMail($lead, $assignee));
        }

        if (filled(config('services.whatsapp_webhook.url'))) {
            SendLeadWhatsappWebhookJob::dispatch($lead, $assignee);
        }

        $whatsappUrl = StoreContact::leadAssignmentWhatsappUrl($lead, $assignee);

        if (auth()->check() && auth()->id() !== $assignee->id) {
            if ($whatsappUrl !== null) {
                Notification::make()
                    ->title("Lead atribuído para {$assignee->name}")
                    ->icon('heroicon-o-chat-bubble-left-right')
                    ->success()
                    ->persistent()
                    ->body('Clique abaixo para enviar os dados deste lead no WhatsApp do consultor.')
                    ->actions([
                        Action::make('sendWhatsapp')
                            ->label("Avisar {$assignee->name} no WhatsApp")
                            ->url($whatsappUrl)
                            ->openUrlInNewTab()
                            ->button()
                            ->close(),
                    ])
                    ->send();
            } else {
                Notification::make()
                    ->title("Lead atribuído para {$assignee->name}")
                    ->warning()
                    ->body('Cadastre o WhatsApp deste consultor em Equipe & Usuários para habilitar o envio rápido.')
                    ->send();
            }
        }

        if ($skipDatabaseNotification || auth()->id() === $assignee->id) {
            return;
        }

        $vehicleTitle = $this->formatVehicleTitle($lead);

        Notification::make()
            ->title('Você foi definido como responsável por um lead')
            ->icon('heroicon-o-user-plus')
            ->iconColor('info')
            ->body("Cliente: {$lead->name} ({$lead->phone}) • Interesse: {$vehicleTitle}")
            ->actions([
                Action::make('viewLead')
                    ->label('Abrir Lead')
                    ->url(LeadResource::getUrl('edit', ['record' => $lead]))
                    ->markAsRead(),
            ])
            ->sendToDatabase($assignee);
    }

    private function formatVehicleTitle(Lead $lead): string
    {
        return $lead->vehicle !== null
            ? "{$lead->vehicle->brand} {$lead->vehicle->model} ({$lead->vehicle->year_model})"
            : 'Contato Geral';
    }
}
