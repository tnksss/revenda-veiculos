<?php

declare(strict_types=1);

use App\Enums\UserRole;
use App\Enums\VehicleAcquisitionType;
use App\Jobs\RecordSiteEventJob;
use App\Jobs\SendLeadWhatsappWebhookJob;
use App\Mail\NewLeadAlertMail;
use App\Models\Lead;
use App\Models\SiteEvent;
use App\Models\User;
use App\Models\Vehicle;
use App\Support\StoreContact;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

uses(RefreshDatabase::class);

it('covers StoreContact helpers for store, consigned direct seller, and lead assignment urls', function () {
    $seller = User::factory()->create([
        'role' => UserRole::Seller,
        'is_active' => true,
        'phone' => '(42) 99999-1111',
    ]);
    $noPhoneSeller = User::factory()->create([
        'role' => UserRole::Seller,
        'is_active' => true,
        'phone' => null,
    ]);

    $consigned = Vehicle::factory()->create([
        'acquisition_type' => VehicleAcquisitionType::Consigned,
        'consignment_lead_routing' => 'direct',
        'consignment_seller_id' => $seller->id,
    ]);
    $own = Vehicle::factory()->create([
        'acquisition_type' => VehicleAcquisitionType::Own,
    ]);

    expect(StoreContact::whatsappUrlTo('42999992222'))->toBe('https://wa.me/5542999992222')
        ->and(StoreContact::whatsappUrlTo('5542999992222', 'Olá!'))->toContain('?text=')
        ->and(StoreContact::vehicleWhatsappUrl($consigned, 'Oi'))->toContain('5542999991111')
        ->and(StoreContact::vehicleWhatsappUrl($own, 'Oi'))->toContain('wa.me/');

    $lead = Lead::factory()->create([
        'vehicle_id' => $own->id,
        'assigned_to' => $seller->id,
        'wants_financing' => true,
        'has_trade_in' => true,
        'message' => 'Tenho interesse',
    ]);

    expect(StoreContact::leadAssignmentWhatsappUrl($lead, $noPhoneSeller))->toBeNull()
        ->and(StoreContact::leadAssignmentWhatsappUrl($lead, $seller))
        ->toContain('5542999991111')
        ->toContain(rawurlencode('Tenho interesse'));
});

it('covers SendLeadWhatsappWebhookJob across providers, early returns, and HTTP failures', function () {
    Http::fake([
        'https://webhook.test/*' => Http::sequence()
            ->push(['ok' => true], 200)
            ->push(['ok' => true], 200)
            ->push('error', 500),
    ]);
    Log::shouldReceive('warning')->once();

    $vehicle = Vehicle::factory()->create();
    $seller = User::factory()->create(['phone' => '42999993333']);
    $lead = Lead::factory()->create([
        'vehicle_id' => $vehicle->id,
        'assigned_to' => $seller->id,
        'message' => 'Pode ligar hoje?',
    ]);

    // Early return sem URL
    config()->set('services.whatsapp_webhook.url', '');
    (new SendLeadWhatsappWebhookJob($lead, $seller))->handle();
    Http::assertNothingSent();

    // Evolution com token
    config()->set('services.whatsapp_webhook.url', 'https://webhook.test/send');
    config()->set('services.whatsapp_webhook.provider', 'evolution');
    config()->set('services.whatsapp_webhook.token', 'secret-token');
    (new SendLeadWhatsappWebhookJob($lead, $seller))->handle();

    // Z-API
    config()->set('services.whatsapp_webhook.provider', 'zapi');
    (new SendLeadWhatsappWebhookJob($lead, $seller))->handle();

    // Generic com falha HTTP (loga warning)
    config()->set('services.whatsapp_webhook.provider', 'generic');
    (new SendLeadWhatsappWebhookJob($lead, $seller))->handle();

    Http::assertSentCount(3);
});

it('covers RecordSiteEventJob and NewLeadAlertMail envelope/content', function () {
    $vehicle = Vehicle::factory()->create(['brand' => 'VW', 'model' => 'Nivus']);
    $seller = User::factory()->create(['name' => 'Ana']);
    $lead = Lead::factory()->create([
        'vehicle_id' => $vehicle->id,
        'assigned_to' => $seller->id,
        'name' => 'Pedro',
    ]);

    (new RecordSiteEventJob([
        'event_type' => 'vehicle_view',
        'vehicle_id' => $vehicle->id,
        'path' => '/veiculos/nivus',
    ]))->handle();

    expect(SiteEvent::query()->where('path', '/veiculos/nivus')->exists())->toBeTrue();

    $withAssignee = new NewLeadAlertMail($lead, $seller);
    expect($withAssignee->envelope()->subject)->toContain('Ana')
        ->and($withAssignee->envelope()->subject)->toContain('VW Nivus')
        ->and($withAssignee->content()->markdown)->toBe('emails.leads.new-lead-alert');

    $generalLead = Lead::factory()->create(['vehicle_id' => null, 'assigned_to' => null]);
    $withoutAssignee = new NewLeadAlertMail($generalLead, null);
    expect($withoutAssignee->envelope()->subject)->toContain('Contato Geral')
        ->and($withoutAssignee->envelope()->subject)->toContain('Nova proposta na vitrine');
});
