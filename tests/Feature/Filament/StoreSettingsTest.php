<?php

declare(strict_types=1);

use App\Filament\Pages\StoreSettings;
use App\Models\StoreSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

it('denies access to store settings page for non-admin users', function () {
    $seller = User::factory()->create(['role' => 'seller']);

    $this->actingAs($seller);

    expect(StoreSettings::canAccess())->toBeFalse();
});

it('creates store settings record when none exists yet', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $this->actingAs($admin);

    expect(StoreSetting::query()->count())->toBe(0);

    Livewire::test(StoreSettings::class)
        ->assertSuccessful()
        ->fillForm([
            'name' => 'Tobias Veículos Guarapuava',
            'email' => 'contato@tobiasveiculos.com.br',
            'phone' => '(42) 3035-0000',
            'whatsapp' => '42999998888',
            'city_state' => 'Guarapuava - PR',
        ])
        ->call('save')
        ->assertHasNoFormErrors()
        ->assertNotified('Configurações da loja atualizadas!');

    $setting = StoreSetting::query()->first();

    expect($setting)->not->toBeNull()
        ->and($setting->name)->toBe('Tobias Veículos Guarapuava')
        ->and($setting->whatsapp)->toBe('42999998888');
});

it('updates existing store settings record', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $setting = StoreSetting::query()->create([
        'name' => 'Nome Antigo',
        'email' => 'antigo@tobias.com.br',
        'whatsapp' => '42988887777',
    ]);

    $this->actingAs($admin);

    Livewire::test(StoreSettings::class)
        ->assertFormSet([
            'name' => 'Nome Antigo',
        ])
        ->fillForm([
            'name' => 'Tobias Veículos Atualizado',
            'address' => 'Av. Manoel Ribas, 1000',
        ])
        ->call('save')
        ->assertHasNoFormErrors()
        ->assertNotified('Configurações da loja atualizadas!');

    expect(StoreSetting::query()->count())->toBe(1)
        ->and($setting->fresh()->name)->toBe('Tobias Veículos Atualizado')
        ->and($setting->fresh()->address)->toBe('Av. Manoel Ribas, 1000');
});
