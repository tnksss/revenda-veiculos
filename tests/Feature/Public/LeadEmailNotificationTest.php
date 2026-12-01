<?php

declare(strict_types=1);

use App\Enums\VehicleStatus;
use App\Mail\NewLeadAlertMail;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

it('queues an alert email to the store notification address when a storefront lead is submitted', function () {
    Mail::fake();

    config()->set('store.notification_email', 'vendas@tobiasveiculos.com.br');
    config()->set('services.store_alerts.notification_email', 'vendas@tobiasveiculos.com.br');

    $vehicle = Vehicle::factory()->create([
        'brand' => 'Honda',
        'model' => 'Civic',
        'year_model' => 2022,
        'status' => VehicleStatus::Available,
    ]);

    $this->post(route('catalog.leads.store', $vehicle->slug), [
        'name' => 'Carlos Pereira',
        'phone' => '(42) 99988-7766',
        'email' => 'carlos@exemplo.com',
        'wants_financing' => true,
        'has_trade_in' => false,
        'message' => 'Tenho interesse no Civic, aceita entrada?',
    ])->assertSessionHasNoErrors();

    Mail::assertQueued(NewLeadAlertMail::class, function (NewLeadAlertMail $mail): bool {
        return $mail->hasTo('vendas@tobiasveiculos.com.br')
            && $mail->lead->name === 'Carlos Pereira';
    });
});
