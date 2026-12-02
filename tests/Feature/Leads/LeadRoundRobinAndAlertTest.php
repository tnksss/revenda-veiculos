<?php

declare(strict_types=1);

use App\Enums\UserRole;
use App\Enums\VehicleStatus;
use App\Mail\NewLeadAlertMail;
use App\Models\Lead;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

it('distributes storefront leads automatically in round-robin order among active sellers and emails the assigned seller', function () {
    Mail::fake();
    Http::fake();

    config()->set('services.leads.distribution_mode', 'round_robin');
    config()->set('store.notification_email', 'gerencia@tobiasveiculos.com.br');
    config()->set('services.whatsapp_webhook.url', 'https://api.whatsapp.exemplo/messages');
    config()->set('services.whatsapp_webhook.provider', 'evolution');

    User::factory()->create(['role' => UserRole::Admin, 'is_active' => true]);
    $seller1 = User::factory()->create([
        'name' => 'Vendedor Um',
        'email' => 'vendedor1@tobiasveiculos.com.br',
        'phone' => '42999001111',
        'role' => UserRole::Seller,
        'is_active' => true,
    ]);
    User::factory()->create([
        'name' => 'Vendedor Inativo',
        'email' => 'inativo@tobiasveiculos.com.br',
        'role' => UserRole::Seller,
        'is_active' => false,
    ]);
    $seller2 = User::factory()->create([
        'name' => 'Vendedor Dois',
        'email' => 'vendedor2@tobiasveiculos.com.br',
        'phone' => '42999002222',
        'role' => UserRole::Seller,
        'is_active' => true,
    ]);

    $vehicle = Vehicle::factory()->create([
        'brand' => 'Toyota',
        'model' => 'Hilux',
        'year_model' => 2024,
        'status' => VehicleStatus::Available,
    ]);

    $this->post(route('catalog.leads.store', $vehicle->slug), [
        'name' => 'Cliente 1',
        'phone' => '42988111111',
    ])->assertRedirect();

    $lead1 = Lead::query()->where('name', 'Cliente 1')->firstOrFail();
    expect($lead1->assigned_to)->toBe($seller1->id);

    Mail::assertQueued(NewLeadAlertMail::class, fn (NewLeadAlertMail $mail): bool => $mail->hasTo('vendedor1@tobiasveiculos.com.br'));

    $this->post(route('catalog.leads.store', $vehicle->slug), [
        'name' => 'Cliente 2',
        'phone' => '42988222222',
    ])->assertRedirect();

    $lead2 = Lead::query()->where('name', 'Cliente 2')->firstOrFail();
    expect($lead2->assigned_to)->toBe($seller2->id);

    Mail::assertQueued(NewLeadAlertMail::class, fn (NewLeadAlertMail $mail): bool => $mail->hasTo('vendedor2@tobiasveiculos.com.br'));

    $this->post(route('catalog.leads.store', $vehicle->slug), [
        'name' => 'Cliente 3',
        'phone' => '42988333333',
    ])->assertRedirect();

    $lead3 = Lead::query()->where('name', 'Cliente 3')->firstOrFail();
    expect($lead3->assigned_to)->toBe($seller1->id);

    Http::assertSent(function ($request): bool {
        return $request->url() === 'https://api.whatsapp.exemplo/messages'
            && $request['number'] === '5542999001111'
            && str_contains((string) $request['text'], 'Cliente 1');
    });
});
