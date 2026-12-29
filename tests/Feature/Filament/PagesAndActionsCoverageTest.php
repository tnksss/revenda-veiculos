<?php

declare(strict_types=1);

use App\Enums\UserRole;
use App\Enums\VehicleStatus;
use App\Filament\Actions\ViewVehicleMinimumPriceAction;
use App\Filament\Pages\AnalyticsPage;
use App\Filament\Pages\StoreSettings;
use App\Models\Lead;
use App\Models\SiteEvent;
use App\Models\StoreSetting;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Livewire\Livewire;

uses(RefreshDatabase::class);

it('restricts StoreSettings access to admins and creates/updates settings', function () {
    $seller = User::factory()->create(['role' => UserRole::Seller, 'is_active' => true]);
    $admin = User::factory()->create(['role' => UserRole::Admin, 'is_active' => true]);

    $this->actingAs($seller);
    expect(StoreSettings::canAccess())->toBeFalse();

    $this->actingAs($admin);
    expect(StoreSettings::canAccess())->toBeTrue();

    // Cria primeiro registro
    Livewire::test(StoreSettings::class)
        ->fillForm([
            'name' => 'AutoGestor Matriz',
            'email' => 'contato@autogestor.test',
            'phone' => '(42) 3333-4444',
            'whatsapp' => '42999998888',
            'city_state' => 'Guarapuava - PR',
        ])
        ->call('save')
        ->assertHasNoFormErrors()
        ->assertNotified('Configurações da loja atualizadas!');

    expect(StoreSetting::query()->count())->toBe(1)
        ->and(StoreSetting::query()->first()->name)->toBe('AutoGestor Matriz');

    // Atualiza registro existente
    Livewire::test(StoreSettings::class)
        ->fillForm([
            'name' => 'AutoGestor Filial',
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(StoreSetting::query()->count())->toBe(1)
        ->and(StoreSetting::query()->first()->name)->toBe('AutoGestor Filial');
});

it('restricts AnalyticsPage access to admins and computes metrics, deltas, and stock intelligence', function () {
    Cache::flush();

    $seller = User::factory()->create(['role' => UserRole::Seller, 'is_active' => true]);
    $admin = User::factory()->create(['role' => UserRole::Admin, 'is_active' => true]);

    $this->actingAs($seller);
    expect(AnalyticsPage::canAccess())->toBeFalse();

    $this->actingAs($admin);
    expect(AnalyticsPage::canAccess())->toBeTrue();

    // Veículo quente sem contatos (1 simulação, 0 leads/whatsapp)
    $hotVehicle = Vehicle::factory()->create([
        'status' => VehicleStatus::Available,
        'brand' => 'Honda',
        'model' => 'Civic',
    ]);

    // Veículo invisível (20 dias de estoque, 0 views)
    $invisibleVehicle = Vehicle::factory()->create([
        'status' => VehicleStatus::Available,
        'brand' => 'Fiat',
        'model' => 'Mobi',
        'created_at' => now()->subDays(20),
    ]);

    // Eventos no período atual (últimos 7 dias)
    SiteEvent::create([
        'event_type' => 'page_view',
        'ip_hash' => 'hash-1',
        'path' => '/',
        'created_at' => now()->subDay(),
    ]);
    SiteEvent::create([
        'event_type' => 'vehicle_view',
        'vehicle_id' => $hotVehicle->id,
        'ip_hash' => 'hash-1',
        'path' => '/veiculos/'.$hotVehicle->slug,
        'created_at' => now()->subDay(),
    ]);
    SiteEvent::create([
        'event_type' => 'financing_simulate',
        'vehicle_id' => $hotVehicle->id,
        'ip_hash' => 'hash-1',
        'path' => '/veiculos/'.$hotVehicle->slug,
        'created_at' => now()->subHours(5),
    ]);

    // Lead no período anterior para testar cálculo de delta
    Lead::factory()->create([
        'vehicle_id' => $invisibleVehicle->id,
        'created_at' => now()->subDays(10),
    ]);

    $component = Livewire::test(AnalyticsPage::class)
        ->call('setPeriod', '7')
        ->assertSet('period', '7');

    // Período inválido é ignorado
    $component->call('setPeriod', '999')
        ->assertSet('period', '7');

    /** @var AnalyticsPage $instance */
    $instance = $component->instance();
    $data = $instance->getAnalyticsData();

    expect($data['current']['unique_visitors'])->toBe(1)
        ->and($data['current']['vehicle_views'])->toBe(1)
        ->and($data['current']['simulations'])->toBe(1)
        ->and($data['hotWithoutLeads']->pluck('id')->all())->toContain($hotVehicle->id)
        ->and($data['lowVisibilityVehicles']->pluck('id')->all())->toContain($invisibleVehicle->id)
        ->and($data['topPaths']->count())->toBeGreaterThanOrEqual(1);

    // Refresh limpa o cache sem erros
    $component->call('refreshAnalytics');
});

it('builds ViewVehicleMinimumPriceAction visibility for null vs vehicle with and without minimum price', function () {
    $nullAction = ViewVehicleMinimumPriceAction::make(fn () => null);
    expect($nullAction->isVisible())->toBeFalse();

    $vehicleWithMin = Vehicle::factory()->create([
        'price' => 100000,
        'minimum_price' => 92000,
    ]);
    $actionWithMin = ViewVehicleMinimumPriceAction::make(fn () => $vehicleWithMin, 'test_ctx');
    expect($actionWithMin->isVisible())->toBeTrue();

    $vehicleWithoutMin = Vehicle::factory()->create([
        'price' => 80000,
        'minimum_price' => null,
    ]);
    $actionWithoutMin = ViewVehicleMinimumPriceAction::make(fn () => $vehicleWithoutMin);
    expect($actionWithoutMin->isVisible())->toBeTrue();
});
