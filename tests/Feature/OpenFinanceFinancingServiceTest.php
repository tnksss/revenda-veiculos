<?php

declare(strict_types=1);

use App\Models\FinancingInstitutionRate;
use App\Services\Financing\OpenFinanceFinancingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

uses(RefreshDatabase::class);

it('returns error when open finance directory responds with http error', function () {
    Http::fake([
        'https://data.directory.openbankingbrasil.org.br/participants' => Http::response([], 503),
    ]);

    $result = (new OpenFinanceFinancingService())->syncFromOpenFinance();

    expect($result['updated'])->toBe(0)
        ->and($result['checked'])->toBe(0)
        ->and($result['errors'][0])->toContain('HTTP 503');
});

it('returns error when open finance directory returns invalid json', function () {
    Http::fake([
        'https://data.directory.openbankingbrasil.org.br/participants' => Http::response('not-an-array', 200),
    ]);

    $result = (new OpenFinanceFinancingService())->syncFromOpenFinance();

    expect($result['updated'])->toBe(0)
        ->and($result['errors'][0])->toContain('Resposta inválida');
});

it('catches and logs exceptions thrown during directory sync', function () {
    Http::fake([
        'https://data.directory.openbankingbrasil.org.br/participants' => fn () => throw new RuntimeException('network down'),
    ]);

    Log::shouldReceive('warning')
        ->once()
        ->withArgs(fn (string $msg, array $ctx): bool => str_contains($msg, 'OpenFinance sync falhou') && $ctx['message'] === 'network down');

    $result = (new OpenFinanceFinancingService())->syncFromOpenFinance();

    expect($result['updated'])->toBe(0)
        ->and($result['errors'])->toContain('network down');
});

it('syncs vehicle financing rates, skips manual banks, and reports unavailable endpoints', function () {
    $itau = FinancingInstitutionRate::query()->updateOrCreate(
        ['bank_code' => '341'],
        [
            'bank_name' => 'Itaú',
            'source' => 'open_finance',
            'min_monthly_rate' => 1.50,
            'avg_monthly_rate' => 1.90,
            'max_monthly_rate' => 2.30,
            'tac_amount' => 500,
        ]
    );

    FinancingInstitutionRate::query()->updateOrCreate(
        ['bank_code' => '237'],
        [
            'bank_name' => 'Bradesco',
            'source' => 'manual',
            'min_monthly_rate' => 1.20,
            'avg_monthly_rate' => 1.50,
            'max_monthly_rate' => 1.80,
            'tac_amount' => 400,
        ]
    );

    FinancingInstitutionRate::query()->updateOrCreate(
        ['bank_code' => '033'],
        [
            'bank_name' => 'Santander',
            'source' => 'open_finance',
            'min_monthly_rate' => 1.60,
            'avg_monthly_rate' => 2.00,
            'max_monthly_rate' => 2.40,
            'tac_amount' => 600,
        ]
    );

    Http::fake([
        'https://data.directory.openbankingbrasil.org.br/participants' => Http::response([
            'not-an-array-entry',
            [
                'OrganisationName' => 'Banco Itau Unibanco',
                'AuthorisationServers' => [
                    [
                        'ApiResources' => [
                            [
                                'ApiFamilyType' => 'products-services',
                                'ApiDiscoveryEndpoints' => [
                                    ['ApiEndpoint' => 'https://api.itau.test/open-banking/products-services/v1/personal-financings'],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
            [
                'OrganisationName' => 'Banco Bradesco S.A.',
                'AuthorisationServers' => [
                    [
                        'ApiResources' => [
                            [
                                'ApiFamilyType' => 'products-services',
                                'ApiDiscoveryEndpoints' => [
                                    ['ApiEndpoint' => 'https://api.bradesco.test/personal-financings'],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
            [
                'OrganisationName' => 'Banco Santander Brasil',
                'AuthorisationServers' => [
                    [
                        'ApiResources' => [
                            [
                                'ApiFamilyType' => 'products-services',
                                'ApiDiscoveryEndpoints' => [
                                    ['ApiEndpoint' => 'https://api.santander.test/personal-financings'],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ], 200),
        'https://api.itau.test/*' => Http::response([
            'data' => [
                'brand' => [
                    'companies' => [
                        [
                            'personalFinancings' => [
                                [
                                    'type' => 'FINANCIAMENTO_IMOVEIS',
                                    'interestRates' => [['minimumRate' => 0.10, 'maximumRate' => 0.15]],
                                ],
                                [
                                    'type' => 'FINANCIAMENTO_AQUISICAO_BENS_VEICULOS_AUTOMOTORES',
                                    'interestRates' => [
                                        ['minimumRate' => 0.18, 'maximumRate' => 0.30],
                                    ],
                                    'fees' => [
                                        'services' => [
                                            ['code' => 'CADASTRO', 'prices' => [['value' => 850.00]]],
                                        ],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ], 200),
        'https://api.santander.test/*' => Http::response([], 500),
    ]);

    $result = (new OpenFinanceFinancingService())->syncFromOpenFinance();

    expect($result['checked'])->toBe(3)
        ->and($result['updated'])->toBe(1)
        ->and($result['errors'])->toHaveCount(1)
        ->and($result['errors'][0])->toContain('Santander');

    $itau->refresh();
    expect((float) $itau->tac_amount)->toBe(850.0)
        ->and((float) $itau->min_monthly_rate)->toBeGreaterThan(0.89)
        ->and((float) $itau->max_monthly_rate)->toBeGreaterThan((float) $itau->min_monthly_rate)
        ->and($itau->synced_at)->not->toBeNull();
});
