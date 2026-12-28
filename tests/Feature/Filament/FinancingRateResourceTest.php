<?php

declare(strict_types=1);

use App\Filament\Resources\FinancingRateResource;
use App\Filament\Resources\FinancingRateResource\Pages\CreateFinancingRate;
use App\Filament\Resources\FinancingRateResource\Pages\EditFinancingRate;
use App\Filament\Resources\FinancingRateResource\Pages\ListFinancingRates;
use App\Models\FinancingInstitutionRate;
use App\Models\User;
use App\Services\Financing\OpenFinanceFinancingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

it('denies access to financing rates resource for non-admin users', function () {
    $seller = User::factory()->create(['role' => 'seller']);

    $this->actingAs($seller);

    expect(FinancingRateResource::canAccess())->toBeFalse();
});

it('lists financing rates and runs syncOpenFinance header action for admins', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $rate = FinancingInstitutionRate::query()->updateOrCreate(
        ['bank_code' => '341'],
        [
            'bank_name' => 'Itaú Unibanco',
            'min_monthly_rate' => 1.49,
            'avg_monthly_rate' => 1.89,
            'max_monthly_rate' => 2.29,
            'tac_amount' => 890.00,
            'source' => 'open_finance',
            'is_active' => true,
        ]
    );

    $this->mock(OpenFinanceFinancingService::class)
        ->shouldReceive('syncFromOpenFinance')
        ->once()
        ->andReturn(['checked' => 3, 'updated' => 2, 'errors' => []]);

    $this->actingAs($admin);

    Livewire::test(ListFinancingRates::class)
        ->assertSuccessful()
        ->assertCanSeeTableRecords([$rate])
        ->callTableAction('syncOpenFinance')
        ->assertNotified('Sincronização Open Finance concluída');
});

it('creates and edits a financing rate record', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $this->actingAs($admin);

    Livewire::test(CreateFinancingRate::class)
        ->fillForm([
            'bank_code' => '999',
            'bank_name' => 'Banco Teste',
            'min_monthly_rate' => 1.35,
            'avg_monthly_rate' => 1.75,
            'max_monthly_rate' => 2.15,
            'tac_amount' => 950.00,
            'source' => 'manual',
            'is_active' => true,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $created = FinancingInstitutionRate::query()->where('bank_code', '999')->firstOrFail();

    expect($created->bank_name)->toBe('Banco Teste')
        ->and($created->source)->toBe('manual');

    Livewire::test(EditFinancingRate::class, ['record' => $created->getRouteKey()])
        ->assertFormSet([
            'bank_code' => '999',
            'bank_name' => 'Banco Teste',
        ])
        ->fillForm([
            'bank_name' => 'Banco Teste Financiamentos',
            'avg_monthly_rate' => 1.80,
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($created->fresh()->bank_name)->toBe('Banco Teste Financiamentos');
});
