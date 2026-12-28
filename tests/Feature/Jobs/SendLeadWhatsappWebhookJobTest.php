<?php

declare(strict_types=1);

use App\Jobs\SendLeadWhatsappWebhookJob;
use App\Models\Lead;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

uses(RefreshDatabase::class);

it('does nothing when webhook url is empty or assignee has no phone', function () {
    Http::fake();

    $lead = Lead::factory()->create();
    $seller = User::factory()->create(['phone' => '42999998888']);

    config(['services.whatsapp_webhook.url' => '']);
    (new SendLeadWhatsappWebhookJob($lead, $seller))->handle();

    config(['services.whatsapp_webhook.url' => 'https://webhook.test/send']);
    $sellerWithoutPhone = User::factory()->create(['phone' => '']);
    (new SendLeadWhatsappWebhookJob($lead, $sellerWithoutPhone))->handle();

    Http::assertNothingSent();
});

it('sends payload for evolution provider with auth headers and normalizes brazil phone', function () {
    Http::fake([
        'https://webhook.test/evolution' => Http::response(['ok' => true], 200),
    ]);

    config([
        'services.whatsapp_webhook.url' => 'https://webhook.test/evolution',
        'services.whatsapp_webhook.provider' => 'evolution',
        'services.whatsapp_webhook.token' => 'secret-token-123',
    ]);

    $vehicle = Vehicle::factory()->create([
        'brand' => 'Honda',
        'model' => 'Civic',
        'year_model' => 2023,
    ]);
    $lead = Lead::factory()->create([
        'vehicle_id' => $vehicle->id,
        'name' => 'João Cliente',
        'phone' => '42988887777',
        'wants_financing' => true,
        'has_trade_in' => false,
        'message' => 'Tenho interesse!',
    ]);
    $seller = User::factory()->create([
        'name' => 'Carlos Vendedor',
        'phone' => '(42) 99999-8888',
    ]);

    (new SendLeadWhatsappWebhookJob($lead, $seller))->handle();

    Http::assertSent(function (Request $request): bool {
        return $request->url() === 'https://webhook.test/evolution'
            && $request->hasHeader('Authorization', 'Bearer secret-token-123')
            && $request->hasHeader('apikey', 'secret-token-123')
            && $request->hasHeader('Client-Token', 'secret-token-123')
            && $request['number'] === '5542999998888'
            && str_contains($request['text'], 'Honda Civic (2023)')
            && str_contains($request['text'], 'Tenho interesse!');
    });
});

it('sends payload for zapi provider', function () {
    Http::fake([
        'https://webhook.test/zapi' => Http::response(['ok' => true], 200),
    ]);

    config([
        'services.whatsapp_webhook.url' => 'https://webhook.test/zapi',
        'services.whatsapp_webhook.provider' => 'zapi',
        'services.whatsapp_webhook.token' => '',
    ]);

    $lead = Lead::factory()->create(['vehicle_id' => null]);
    $seller = User::factory()->create(['phone' => '5542999998888']);

    (new SendLeadWhatsappWebhookJob($lead, $seller))->handle();

    Http::assertSent(function (Request $request): bool {
        return $request->url() === 'https://webhook.test/zapi'
            && ! $request->hasHeader('Authorization')
            && $request['phone'] === '5542999998888'
            && str_contains($request['message'], 'Contato Geral');
    });
});

it('sends generic payload and logs warning when webhook request fails', function () {
    Http::fake([
        'https://webhook.test/generic' => Http::response('server error', 500),
    ]);

    Log::shouldReceive('warning')
        ->once()
        ->withArgs(fn (string $message, array $context): bool => str_contains($message, 'Falha ao enviar alerta') && $context['status'] === 500);

    config([
        'services.whatsapp_webhook.url' => 'https://webhook.test/generic',
        'services.whatsapp_webhook.provider' => 'generic',
        'services.whatsapp_webhook.token' => '',
    ]);

    $lead = Lead::factory()->create([
        'name' => 'Maria Cliente',
        'phone' => '42977776666',
    ]);
    $seller = User::factory()->create([
        'name' => 'Ana Vendedora',
        'phone' => '42999991111',
    ]);

    (new SendLeadWhatsappWebhookJob($lead, $seller))->handle();

    Http::assertSent(function (Request $request) use ($lead): bool {
        return $request['event'] === 'lead.assigned'
            && $request['lead_id'] === $lead->id
            && $request['seller_phone'] === '5542999991111'
            && $request['customer_name'] === 'Maria Cliente';
    });
});
