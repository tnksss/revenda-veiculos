<?php

declare(strict_types=1);

use App\Models\FinancingInstitutionRate;
use App\Models\Vehicle;
use App\Services\Financing\OpenFinanceFinancingService;
use App\Services\Financing\VehicleFinancingCalculator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

it('simulates vehicle financing and builds catalog payload', function () {
    FinancingInstitutionRate::query()->delete();
    FinancingInstitutionRate::create([
        'bank_code' => '341',
        'bank_name' => 'Itaú',
        'min_monthly_rate' => 1.2,
        'avg_monthly_rate' => 1.5,
        'max_monthly_rate' => 2.1,
        'tac_amount' => 890,
        'is_active' => true,
        'source' => 'open_finance',
    ]);

    $vehicle = Vehicle::factory()->create(['year_model' => now()->year - 2]);
    $calc = new VehicleFinancingCalculator();

    $result = $calc->simulate(
        vehiclePrice: 100000,
        downPayment: 20000,
        installments: 48,
        monthlyRatePercent: 1.5,
        tacAmount: 890,
    );

    expect($result['installments'])->toBe(48)
        ->and($result['vehicle_price'])->toBe(100000.0)
        ->and($result['down_payment'])->toBe(20000.0)
        ->and($result['iof_amount'])->toBeGreaterThan(0)
        ->and($result['installment_amount'])->toBeGreaterThan(0)
        ->and($result['total_payable'])->toBeGreaterThan($result['financed_principal']);

    $clamped = $calc->simulate(50000, 99999, 2, 0.0);
    expect($clamped['installments'])->toBe(6)
        ->and($clamped['down_payment'])->toBe(45000.0);

    $payload = $calc->buildCatalogPayload($vehicle);
    expect($payload)->toHaveCount(1)
        ->and($payload[0]['bank_code'])->toBe('341')
        ->and($payload[0]['effective_rate'])->toBe(1.5);
});

it('syncs rates from OpenFinanceFinancingService and skips manual or unavailable banks', function () {
    FinancingInstitutionRate::query()->delete();
    FinancingInstitutionRate::create([
        'bank_code' => '341',
        'bank_name' => 'Itaú',
        'min_monthly_rate' => 1.1,
        'avg_monthly_rate' => 1.4,
        'max_monthly_rate' => 2.0,
        'tac_amount' => 800,
        'is_active' => true,
        'source' => 'open_finance',
    ]);
    FinancingInstitutionRate::create([
        'bank_code' => '033',
        'bank_name' => 'Santander',
        'min_monthly_rate' => 1.1,
        'avg_monthly_rate' => 1.4,
        'max_monthly_rate' => 2.0,
        'tac_amount' => 800,
        'is_active' => true,
        'source' => 'manual',
    ]);
    FinancingInstitutionRate::create([
        'bank_code' => '237',
        'bank_name' => 'Bradesco',
        'min_monthly_rate' => 1.1,
        'avg_monthly_rate' => 1.4,
        'max_monthly_rate' => 2.0,
        'tac_amount' => 800,
        'is_active' => true,
        'source' => 'open_finance',
    ]);

    Http::fake([
        'https://data.directory.openbankingbrasil.org.br/participants' => Http::response([
            [
                'OrganisationName' => 'Banco Itau Unibanco',
                'AuthorisationServers' => [
                    [
                        'ApiResources' => [
                            [
                                'ApiFamilyType' => 'products-services',
                                'ApiDiscoveryEndpoints' => [
                                    ['ApiEndpoint' => 'https://api.itau.test/personal-financings'],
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
            [
                'OrganisationName' => 'Banco Bradesco',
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
        ], 200),
        'https://api.itau.test/personal-financings' => Http::response([
            'data' => [
                'brand' => [
                    'companies' => [
                        [
                            'personalFinancings' => [
                                [
                                    'type' => 'FINANCIAMENTO_VEICULOS',
                                    'interestRates' => [
                                        ['minimumRate' => 0.18, 'maximumRate' => 0.30],
                                    ],
                                    'fees' => [
                                        'services' => [
                                            ['code' => 'CADASTRO', 'prices' => [['value' => 950]]],
                                        ],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ], 200),
        'https://api.bradesco.test/personal-financings' => Http::response([], 500),
    ]);

    $service = new OpenFinanceFinancingService();
    $summary = $service->syncFromOpenFinance();

    expect($summary['checked'])->toBe(3)
        ->and($summary['updated'])->toBe(1)
        ->and($summary['errors'])->toHaveCount(1)
        ->and((float) FinancingInstitutionRate::where('bank_code', '341')->value('tac_amount'))->toBe(950.0);
});

it('handles HTTP error from Open Finance directory', function () {
    Http::fake([
        'https://data.directory.openbankingbrasil.org.br/participants' => Http::response('erro', 503),
    ]);

    $fail = (new OpenFinanceFinancingService())->syncFromOpenFinance();

    expect($fail['updated'])->toBe(0)
        ->and($fail['errors'])->not->toBeEmpty();
});

it('handles invalid non-array response from Open Finance directory', function () {
    Http::fake([
        'https://data.directory.openbankingbrasil.org.br/participants' => Http::response('texto-invalido', 200),
    ]);

    $invalid = (new OpenFinanceFinancingService())->syncFromOpenFinance();

    expect($invalid['updated'])->toBe(0)
        ->and($invalid['errors'])->toBe(['Resposta inválida do diretório Open Finance']);
});
