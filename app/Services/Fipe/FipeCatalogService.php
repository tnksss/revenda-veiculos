<?php

declare(strict_types=1);

namespace App\Services\Fipe;

use App\Enums\FuelType;
use App\Enums\TransmissionType;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

class FipeCatalogService
{
    private const BASE_URL = 'https://fipe.parallelum.com.br/api/v2';

    /**
     * @return array<string, string> [code => name]
     */
    public function getBrands(string $vehicleType = 'cars'): array
    {
        return Cache::remember("fipe:{$vehicleType}:brands", now()->addDay(), function () use ($vehicleType): array {
            try {
                $response = Http::timeout(6)
                    ->acceptJson()
                    ->get(self::BASE_URL."/{$vehicleType}/brands");

                if (! $response->successful()) {
                    return [];
                }

                $brands = [];
                foreach ($response->json() as $item) {
                    if (isset($item['code'], $item['name'])) {
                        $brands[(string) $item['code']] = (string) $item['name'];
                    }
                }

                return $brands;
            } catch (Throwable) {
                return [];
            }
        });
    }

    /**
     * @return array<string, string> [code => name]
     */
    /**
     * @return array<string, string> [code => name]
     */
    public function getYearsByBrand(string $brandCode, string $vehicleType = 'cars'): array
    {
        if ($brandCode === '') {
            return [];
        }

        return Cache::remember("fipe:{$vehicleType}:brand:{$brandCode}:years", now()->addDay(), function () use ($brandCode, $vehicleType): array {
            try {
                $response = Http::timeout(6)
                    ->acceptJson()
                    ->get(self::BASE_URL."/{$vehicleType}/brands/{$brandCode}/years");

                if (! $response->successful()) {
                    return [];
                }

                $years = [];
                foreach ($response->json() as $item) {
                    if (isset($item['code'], $item['name'])) {
                        $years[(string) $item['code']] = (string) $item['name'];
                    }
                }

                return $years;
            } catch (Throwable) {
                return [];
            }
        });
    }

    /**
     * @return array<string, string> [code => name]
     */
    public function getModelsByBrandAndYear(string $brandCode, string $yearCode, string $vehicleType = 'cars'): array
    {
        if ($brandCode === '' || $yearCode === '') {
            return [];
        }

        return Cache::remember("fipe:{$vehicleType}:brand:{$brandCode}:year:{$yearCode}:models", now()->addDay(), function () use ($brandCode, $yearCode, $vehicleType): array {
            try {
                $response = Http::timeout(6)
                    ->acceptJson()
                    ->get(self::BASE_URL."/{$vehicleType}/brands/{$brandCode}/years/{$yearCode}/models");

                if (! $response->successful()) {
                    return [];
                }

                $models = [];
                foreach ($response->json() as $item) {
                    if (isset($item['code'], $item['name'])) {
                        $models[(string) $item['code']] = (string) $item['name'];
                    }
                }

                return $models;
            } catch (Throwable) {
                return [];
            }
        });
    }

    /** @return array<int|string, mixed> */
    public function getModels(string $brandCode, string $vehicleType = 'cars'): array
    {
        if ($brandCode === '') {
            return [];
        }

        return Cache::remember("fipe:{$vehicleType}:brand:{$brandCode}:models", now()->addDay(), function () use ($brandCode, $vehicleType): array {
            try {
                $response = Http::timeout(6)
                    ->acceptJson()
                    ->get(self::BASE_URL."/{$vehicleType}/brands/{$brandCode}/models");

                if (! $response->successful()) {
                    return [];
                }

                $models = [];
                foreach ($response->json() as $item) {
                    if (isset($item['code'], $item['name'])) {
                        $models[(string) $item['code']] = (string) $item['name'];
                    }
                }

                return $models;
            } catch (Throwable) {
                return [];
            }
        });
    }

    /**
     * @return array<string, string> [code => name]
     */
    public function getYears(string $brandCode, string $modelCode, string $vehicleType = 'cars'): array
    {
        if ($brandCode === '' || $modelCode === '') {
            return [];
        }

        return Cache::remember("fipe:{$vehicleType}:brand:{$brandCode}:model:{$modelCode}:years", now()->addDay(), function () use ($brandCode, $modelCode, $vehicleType): array {
            try {
                $response = Http::timeout(6)
                    ->acceptJson()
                    ->get(self::BASE_URL."/{$vehicleType}/brands/{$brandCode}/models/{$modelCode}/years");

                if (! $response->successful()) {
                    return [];
                }

                $years = [];
                foreach ($response->json() as $item) {
                    if (isset($item['code'], $item['name'])) {
                        $years[(string) $item['code']] = (string) $item['name'];
                    }
                }

                return $years;
            } catch (Throwable) {
                return [];
            }
        });
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getVehicleDetails(string $brandCode, string $modelCode, string $yearCode, string $vehicleType = 'cars'): ?array
    {
        if ($brandCode === '' || $modelCode === '' || $yearCode === '') {
            return null;
        }

        return Cache::remember("fipe:{$vehicleType}:brand:{$brandCode}:model:{$modelCode}:year:{$yearCode}", now()->addHours(12), function () use ($brandCode, $modelCode, $yearCode, $vehicleType): ?array {
            try {
                $response = Http::timeout(6)
                    ->acceptJson()
                    ->get(self::BASE_URL."/{$vehicleType}/brands/{$brandCode}/models/{$modelCode}/years/{$yearCode}");

                if (! $response->successful()) {
                    return null;
                }

                $data = $response->json();

                return is_array($data) ? $data : null;
            } catch (Throwable) {
                return null;
            }
        });
    }

    /**
     * Separa o nome completo do modelo FIPE em [model, version] e infere câmbio/combustível.
     *
     * @return array{model: string, version: string, transmission: ?TransmissionType, fuel_type: ?FuelType}
     */
    public function parseModelAndVersion(string $fipeModelName): array
    {
        $clean = trim($fipeModelName);
        $parts = preg_split('/\s+/', $clean, 2) ?: [$clean];

        $model = $parts[0];
        $version = $parts[1] ?? $clean;

        $lower = Str::lower($clean);

        $transmission = match (true) {
            str_contains($lower, 'cvt') => TransmissionType::Cvt,
            str_contains($lower, 'aut.') || str_contains($lower, 'automatico') || str_contains($lower, 'automático') => TransmissionType::Automatic,
            str_contains($lower, 'automatizado') || str_contains($lower, 'i-motion') || str_contains($lower, 'dualogic') => TransmissionType::Automated,
            str_contains($lower, 'mec.') || str_contains($lower, 'manual') => TransmissionType::Manual,
            default => null,
        };

        $fuelType = match (true) {
            str_contains($lower, 'flex') => FuelType::Flex,
            str_contains($lower, 'híbrido') || str_contains($lower, 'hibrido') || str_contains($lower, 'hybrid') => FuelType::Hybrid,
            str_contains($lower, 'elétrico') || str_contains($lower, 'eletrico') || str_contains($lower, 'electric') => FuelType::Electric,
            str_contains($lower, 'diesel') => FuelType::Diesel,
            default => null,
        };

        return [
            'model' => $model,
            'version' => $version,
            'transmission' => $transmission,
            'fuel_type' => $fuelType,
        ];
    }

    public function mapFipeFuelToEnum(?string $fipeFuel): ?FuelType
    {
        if ($fipeFuel === null || $fipeFuel === '') {
            return null;
        }

        $lower = Str::lower($fipeFuel);

        return match (true) {
            str_contains($lower, 'flex') => FuelType::Flex,
            str_contains($lower, 'híbrido') || str_contains($lower, 'hibrido') => FuelType::Hybrid,
            str_contains($lower, 'elétrico') || str_contains($lower, 'eletrico') => FuelType::Electric,
            str_contains($lower, 'diesel') => FuelType::Diesel,
            str_contains($lower, 'álcool') || str_contains($lower, 'alcool') || str_contains($lower, 'etanol') => FuelType::Ethanol,
            str_contains($lower, 'gasolina') => FuelType::Gasoline,
            default => null,
        };
    }

    public function normalizeBrandName(string $fipeBrand): string
    {
        $map = [
            'VW - VolksWagen' => 'Volkswagen',
            'GM - Chevrolet' => 'Chevrolet',
            'Caoa Chery/Chery' => 'Caoa Chery',
            'Caoa Chery' => 'Caoa Chery',
            'Mercedes-Benz' => 'Mercedes-Benz',
            'BMW' => 'BMW',
            'BYD' => 'BYD',
            'GWM' => 'GWM',
            'RAM' => 'RAM',
        ];

        if (isset($map[$fipeBrand])) {
            return $map[$fipeBrand];
        }

        return Str::title(Str::lower(trim($fipeBrand)));
    }
}
