<?php

declare(strict_types=1);

use App\Services\Financing\OpenFinanceFinancingService;

it('syncs open finance rates and prints summary and errors', function () {
    $this->mock(OpenFinanceFinancingService::class)
        ->shouldReceive('syncFromOpenFinance')
        ->once()
        ->andReturn([
            'checked' => 4,
            'updated' => 2,
            'errors' => ['Banco X: timeout na consulta'],
        ]);

    $this->artisan('financing:sync-rates')
        ->expectsOutputToContain('Consultando diretório público do Open Finance Brasil...')
        ->expectsOutputToContain('Bancos verificados: 4 | Atualizados: 2')
        ->expectsOutputToContain('Banco X: timeout na consulta')
        ->assertSuccessful();
});
