<?php

declare(strict_types=1);

namespace App\Services\Financing;

use App\Models\FinancingInstitutionRate;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class OpenFinanceFinancingService
{
    private const DIRECTORY_URL = 'https://data.directory.openbankingbrasil.org.br/participants';

    /**
     * Mapeia trechos do nome da organização no diretório Open Finance para os códigos COMPE locais.
     *
     * @var array<int|string, string>
     */
    private const BANK_MATCHERS = [
        '341' => 'itau',
        '033' => 'santander',
        '655' => 'votorantim',
        '623' => 'banco pan',
        '237' => 'bradesco',
        '001' => 'banco do brasil',
        '104' => 'caixa economica',
        '336' => 'c6',
    ];

    /**
     * Sincroniza taxas públicas de financiamento de veículos a partir do Open Finance Brasil.
     *
     * @return array{updated: int, checked: int, errors: array<int, string>}
     */
    public function syncFromOpenFinance(): array
    {
        $updated = 0;
        $checked = 0;
        $errors = [];

        try {
            $response = Http::timeout(15)
                ->withHeaders(['Accept' => 'application/json'])
                ->get(self::DIRECTORY_URL);

            if (! $response->successful()) {
                return [
                    'updated' => 0,
                    'checked' => 0,
                    'errors' => ['Diretório Open Finance respondeu HTTP '.$response->status()],
                ];
            }

            $participants = $response->json();
            if (! is_array($participants)) {
                return ['updated' => 0, 'checked' => 0, 'errors' => ['Resposta inválida do diretório Open Finance']];
            }

            $endpointsByBankCode = $this->extractPersonalFinancingEndpoints($participants);

            foreach ($endpointsByBankCode as $bankCode => $endpointUrl) {
                $checked++;
                $rateModel = FinancingInstitutionRate::where('bank_code', $bankCode)->first();

                if (! $rateModel || $rateModel->source === 'manual') {
                    continue;
                }

                $parsed = $this->fetchAndParseBankRates($endpointUrl);

                if ($parsed === null) {
                    $errors[] = "{$rateModel->bank_name}: endpoint indisponível ou sem modalidade veículos.";

                    continue;
                }

                $rateModel->update([
                    'min_monthly_rate' => $parsed['min_monthly_rate'],
                    'avg_monthly_rate' => $parsed['avg_monthly_rate'],
                    'max_monthly_rate' => $parsed['max_monthly_rate'],
                    'tac_amount' => $parsed['tac_amount'] ?? $rateModel->tac_amount,
                    'synced_at' => now(),
                ]);

                $updated++;
            }
        } catch (Throwable $e) {
            Log::warning('OpenFinance sync falhou', ['message' => $e->getMessage()]);
            $errors[] = $e->getMessage();
        }

        return [
            'updated' => $updated,
            'checked' => $checked,
            'errors' => $errors,
        ];
    }

    /**
     * @param  array<int, mixed>  $participants
     * @return array<int|string, string>
     */
    private function extractPersonalFinancingEndpoints(array $participants): array
    {
        $found = [];

        foreach ($participants as $org) {
            if (! is_array($org)) {
                continue;
            }

            $orgName = mb_strtolower((string) ($org['OrganisationName'] ?? $org['RegisteredName'] ?? ''));
            $matchedCode = null;

            foreach (self::BANK_MATCHERS as $code => $needle) {
                if (str_contains($orgName, $needle) || ((string) $code === '655' && str_contains($orgName, 'bv '))) {
                    $matchedCode = $code;
                    break;
                }
            }

            if ($matchedCode === null || isset($found[$matchedCode])) {
                continue;
            }

            $servers = $org['AuthorisationServers'] ?? [];
            if (! is_array($servers)) {
                continue;
            }

            foreach ($servers as $server) {
                $resources = $server['ApiResources'] ?? [];
                if (! is_array($resources)) {
                    continue;
                }

                foreach ($resources as $resource) {
                    $family = mb_strtolower((string) ($resource['ApiFamilyType'] ?? ''));
                    if (! str_contains($family, 'products-services')) {
                        continue;
                    }

                    foreach (($resource['ApiDiscoveryEndpoints'] ?? []) as $ep) {
                        $uri = (string) ($ep['ApiEndpoint'] ?? '');
                        if (str_contains($uri, 'personal-financings')) {
                            $found[$matchedCode] = $uri;
                            break 3;
                        }
                    }
                }
            }
        }

        return $found;
    }

    /**
     * @return array{min_monthly_rate: float, avg_monthly_rate: float, max_monthly_rate: float, tac_amount: ?float}|null
     */
    private function fetchAndParseBankRates(string $url): ?array
    {
        try {
            $res = Http::timeout(10)
                ->withHeaders(['Accept' => 'application/json'])
                ->get($url);

            if (! $res->successful()) {
                return null;
            }

            $data = $res->json('data.brand.companies') ?? $res->json('data') ?? [];
            if (! is_array($data)) {
                return null;
            }

            $minRates = [];
            $maxRates = [];
            $tacValues = [];

            foreach ($data as $company) {
                $financings = $company['personalFinancings'] ?? [];
                if (! is_array($financings)) {
                    continue;
                }

                foreach ($financings as $item) {
                    $type = strtoupper((string) ($item['type'] ?? ''));
                    if ($type !== '' && ! str_contains($type, 'VEICULOS')) {
                        continue;
                    }

                    foreach (($item['interestRates'] ?? []) as $rateBlock) {
                        $minAnnual = (float) ($rateBlock['minimumRate'] ?? 0);
                        $maxAnnual = (float) ($rateBlock['maximumRate'] ?? 0);

                        if ($minAnnual > 0 && $minAnnual < 2.0) {
                            $minRates[] = (pow(1 + $minAnnual, 1 / 12) - 1) * 100;
                        }
                        if ($maxAnnual > 0 && $maxAnnual < 3.0) {
                            $maxRates[] = (pow(1 + $maxAnnual, 1 / 12) - 1) * 100;
                        }
                    }

                    foreach (($item['fees']['services'] ?? []) as $fee) {
                        $code = strtoupper((string) ($fee['code'] ?? ''));
                        $price = (float) ($fee['prices'][0]['value'] ?? $fee['maximum']['value'] ?? 0);
                        if (str_contains($code, 'CADASTRO') && $price >= 200 && $price <= 2500) {
                            $tacValues[] = $price;
                        }
                    }
                }
            }

            if ($minRates === [] || $maxRates === []) {
                return null;
            }

            $minMonthly = max(0.89, min($minRates));
            $maxMonthly = min(3.99, max($maxRates));
            if ($maxMonthly < $minMonthly) {
                $maxMonthly = $minMonthly + 0.65;
            }

            $avgMonthly = ($minMonthly + $maxMonthly) / 2;

            return [
                'min_monthly_rate' => round($minMonthly, 4),
                'avg_monthly_rate' => round($avgMonthly, 4),
                'max_monthly_rate' => round($maxMonthly, 4),
                'tac_amount' => $tacValues !== [] ? round(array_sum($tacValues) / count($tacValues), 2) : null,
            ];
        } catch (Throwable) {
            return null;
        }
    }
}
