<?php

declare(strict_types=1);

namespace App\Services\Financing;

use App\Models\FinancingInstitutionRate;
use App\Models\Vehicle;

class VehicleFinancingCalculator
{
    public const IOF_ADDITIONAL_RATE = 0.0038;

    public const IOF_DAILY_RATE = 0.000082;

    /**
     * Calcula parcela pela Tabela Price contemplando TAC e IOF (adicional 0,38% + diário 0,0082%/dia até 365 dias).
     *
     * @return array{
     *     vehicle_price: float,
     *     down_payment: float,
     *     tac_amount: float,
     *     iof_amount: float,
     *     financed_principal: float,
     *     installments: int,
     *     monthly_rate: float,
     *     installment_amount: float,
     *     total_payable: float
     * }
     */
    public function simulate(
        float $vehiclePrice,
        float $downPayment,
        int $installments,
        float $monthlyRatePercent,
        float $tacAmount = 890.00
    ): array {
        $installments = max(6, min(60, $installments));
        $downPayment = max(0.0, min($vehiclePrice * 0.90, $downPayment));
        $basePrincipal = max(1000.0, ($vehiclePrice - $downPayment) + $tacAmount);
        $i = max(0.001, $monthlyRatePercent / 100.0);

        // Fator Tabela Price unitário
        $factor = ($i * pow(1 + $i, $installments)) / (pow(1 + $i, $installments) - 1);

        // Estima o IOF proporcional sobre as amortizações de cada parcela (máx. 365 dias)
        $iofRatio = self::IOF_ADDITIONAL_RATE;
        $balanceRatio = 1.0;

        for ($month = 1; $month <= $installments; $month++) {
            $interestRatio = $balanceRatio * $i;
            $amortizationRatio = max(0.0, $factor - $interestRatio);
            $days = min(365, $month * 30);
            $iofRatio += $amortizationRatio * self::IOF_DAILY_RATE * $days;
            $balanceRatio = max(0.0, $balanceRatio - $amortizationRatio);
        }

        // Limita teto regulatório prático de IOF (~3,38%)
        $iofRatio = min(0.0338, $iofRatio);
        $iofAmount = round($basePrincipal * $iofRatio, 2);
        $financedPrincipal = round($basePrincipal + $iofAmount, 2);
        $installmentAmount = round($financedPrincipal * $factor, 2);

        return [
            'vehicle_price' => round($vehiclePrice, 2),
            'down_payment' => round($downPayment, 2),
            'tac_amount' => round($tacAmount, 2),
            'iof_amount' => $iofAmount,
            'financed_principal' => $financedPrincipal,
            'installments' => $installments,
            'monthly_rate' => round($monthlyRatePercent, 4),
            'installment_amount' => $installmentAmount,
            'total_payable' => round($installmentAmount * $installments, 2),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function buildCatalogPayload(Vehicle $vehicle): array
    {
        $rates = FinancingInstitutionRate::query()
            ->active()
            ->orderBy('avg_monthly_rate')
            ->get();

        return $rates->map(fn (FinancingInstitutionRate $rate): array => [
            'bank_code' => $rate->bank_code,
            'bank_name' => $rate->bank_name,
            'min_rate' => $rate->min_monthly_rate,
            'avg_rate' => $rate->avg_monthly_rate,
            'max_rate' => $rate->max_monthly_rate,
            'effective_rate' => $rate->effectiveRateForVehicleYear($vehicle->year_model),
            'tac_amount' => $rate->tac_amount,
        ])->values()->all();
    }
}
