<?php

declare(strict_types=1);

namespace Tests\Feature\Public;

use App\Enums\VehicleStatus;
use App\Models\FinancingInstitutionRate;
use App\Models\Vehicle;
use App\Services\Financing\OpenFinanceFinancingService;
use App\Services\Financing\VehicleFinancingCalculator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class VehicleFinancingSimulatorTest extends TestCase
{
    use RefreshDatabase;

    public function test_calculator_computes_price_installment_with_tac_and_iof(): void
    {
        $calculator = new VehicleFinancingCalculator();

        $result = $calculator->simulate(
            vehiclePrice: 60000.00,
            downPayment: 18000.00,
            installments: 48,
            monthlyRatePercent: 1.89,
            tacAmount: 890.00
        );

        $this->assertSame(60000.0, $result['vehicle_price']);
        $this->assertSame(18000.0, $result['down_payment']);
        $this->assertGreaterThan(150.0, $result['iof_amount']);
        $this->assertGreaterThan(43000.0, $result['financed_principal']);
        $this->assertGreaterThan(1300.0, $result['installment_amount']);
        $this->assertLessThan(1550.0, $result['installment_amount']);
    }

    public function test_older_vehicle_uses_higher_effective_rate_band(): void
    {
        $rate = FinancingInstitutionRate::where('bank_code', '341')->firstOrFail();

        $recentRate = $rate->effectiveRateForVehicleYear(now()->year - 2);
        $olderRate = $rate->effectiveRateForVehicleYear(now()->year - 12);

        $this->assertEqualsWithDelta(1.89, $recentRate, 0.001);
        $this->assertGreaterThan($recentRate, $olderRate);
    }

    public function test_open_finance_sync_updates_automatic_rates_and_preserves_manual(): void
    {
        FinancingInstitutionRate::where('bank_code', '001')->update([
            'source' => 'manual',
            'avg_monthly_rate' => 1.5000,
        ]);

        Http::fake([
            'https://data.directory.openbankingbrasil.org.br/participants' => Http::response([
                [
                    'OrganisationName' => 'ITAU UNIBANCO S.A.',
                    'AuthorisationServers' => [[
                        'ApiResources' => [[
                            'ApiFamilyType' => 'products-services',
                            'ApiDiscoveryEndpoints' => [[
                                'ApiEndpoint' => 'https://api.itau.example/open-banking/products-services/v1/personal-financings',
                            ]],
                        ]],
                    ]],
                ],
                [
                    'OrganisationName' => 'BANCO DO BRASIL S.A.',
                    'AuthorisationServers' => [[
                        'ApiResources' => [[
                            'ApiFamilyType' => 'products-services',
                            'ApiDiscoveryEndpoints' => [[
                                'ApiEndpoint' => 'https://api.bb.example/open-banking/products-services/v1/personal-financings',
                            ]],
                        ]],
                    ]],
                ],
            ], 200),
            'https://api.itau.example/*' => Http::response([
                'data' => [
                    'brand' => [
                        'companies' => [[
                            'personalFinancings' => [[
                                'type' => 'FINANCIAMENTO_AQUISICAO_VEICULOS_AUTOMOTORES',
                                'interestRates' => [[
                                    'minimumRate' => '0.1800',
                                    'maximumRate' => '0.3200',
                                ]],
                                'fees' => [
                                    'services' => [[
                                        'code' => 'CADASTRO',
                                        'prices' => [['value' => '910.00']],
                                    ]],
                                ],
                            ]],
                        ]],
                    ],
                ],
            ], 200),
        ]);

        $result = app(OpenFinanceFinancingService::class)->syncFromOpenFinance();

        $this->assertSame(1, $result['updated']);
        $this->assertDatabaseHas('financing_institution_rates', [
            'bank_code' => '341',
            'tac_amount' => 910.00,
        ]);
        $this->assertDatabaseHas('financing_institution_rates', [
            'bank_code' => '001',
            'avg_monthly_rate' => 1.5000,
        ]);
    }

    public function test_vehicle_show_page_renders_financing_simulator_and_disclaimer(): void
    {
        $vehicle = Vehicle::factory()->create([
            'status' => VehicleStatus::Available,
            'price' => 75000,
            'year_model' => 2023,
        ]);

        $this->get(route('catalog.show', $vehicle->slug))
            ->assertOk()
            ->assertSee('Simule seu financiamento')
            ->assertSee('Taxas Open Finance')
            ->assertSee('Consultar condições reais para o meu CPF')
            ->assertSee('Simulação meramente estimativa calculada pela Tabela Price');
    }
}
