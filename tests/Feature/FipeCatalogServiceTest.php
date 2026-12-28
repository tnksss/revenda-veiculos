<?php

declare(strict_types=1);

use App\Enums\FuelType;
use App\Enums\TransmissionType;
use App\Services\Fipe\FipeCatalogService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    Cache::flush();
    $this->service = new FipeCatalogService();
});

it('fetches and caches brands from fipe api', function () {
    Http::fake([
        'https://fipe.parallelum.com.br/api/v2/cars/brands' => Http::response([
            ['code' => '25', 'name' => 'Honda'],
            ['code' => '56', 'name' => 'Toyota'],
            ['invalid' => 'ignored'],
        ], 200),
    ]);

    expect($this->service->getBrands())->toBe([
        '25' => 'Honda',
        '56' => 'Toyota',
    ]);

    // Segunda chamada deve vir do cache
    $this->service->getBrands();
    Http::assertSentCount(1);
});

it('returns empty array when fipe api fails or throws for brands', function () {
    Http::fake([
        'https://fipe.parallelum.com.br/api/v2/cars/brands' => Http::response([], 500),
    ]);

    expect($this->service->getBrands())->toBe([]);

    Cache::flush();
    Http::fake([
        'https://fipe.parallelum.com.br/api/v2/cars/brands' => fn () => throw new RuntimeException('timeout'),
    ]);

    expect($this->service->getBrands())->toBe([]);
});

it('fetches years by brand and handles empty code or failure', function () {
    expect($this->service->getYearsByBrand(''))->toBe([]);

    Http::fake([
        'https://fipe.parallelum.com.br/api/v2/cars/brands/25/years' => Http::response([
            ['code' => '2022-5', 'name' => '2022 Flex'],
        ], 200),
    ]);

    expect($this->service->getYearsByBrand('25'))->toBe(['2022-5' => '2022 Flex']);

    Cache::flush();
    Http::fake([
        'https://fipe.parallelum.com.br/api/v2/cars/brands/99/years' => Http::response([], 404),
    ]);

    expect($this->service->getYearsByBrand('99'))->toBe([]);
});

it('fetches models by brand and year and handles empty code or failure', function () {
    expect($this->service->getModelsByBrandAndYear('', '2022-5'))->toBe([]);
    expect($this->service->getModelsByBrandAndYear('25', ''))->toBe([]);

    Http::fake([
        'https://fipe.parallelum.com.br/api/v2/cars/brands/25/years/2022-5/models' => Http::response([
            ['code' => '100', 'name' => 'Civic 2.0 EXL Aut.'],
        ], 200),
    ]);

    expect($this->service->getModelsByBrandAndYear('25', '2022-5'))->toBe([
        '100' => 'Civic 2.0 EXL Aut.',
    ]);

    Cache::flush();
    Http::fake([
        'https://fipe.parallelum.com.br/api/v2/cars/brands/25/years/9999-1/models' => Http::response([], 500),
    ]);

    expect($this->service->getModelsByBrandAndYear('25', '9999-1'))->toBe([]);
});

it('fetches models and years legacy endpoints and handles empty code or failure', function () {
    expect($this->service->getModels(''))->toBe([]);
    expect($this->service->getYears('', '100'))->toBe([]);
    expect($this->service->getYears('25', ''))->toBe([]);

    Http::fake([
        'https://fipe.parallelum.com.br/api/v2/cars/brands/25/models' => Http::response([
            ['code' => '100', 'name' => 'Civic'],
        ], 200),
        'https://fipe.parallelum.com.br/api/v2/cars/brands/25/models/100/years' => Http::response([
            ['code' => '2022-5', 'name' => '2022 Flex'],
        ], 200),
    ]);

    expect($this->service->getModels('25'))->toBe(['100' => 'Civic']);
    expect($this->service->getYears('25', '100'))->toBe(['2022-5' => '2022 Flex']);
});

it('fetches vehicle details and returns null on empty params or failure', function () {
    expect($this->service->getVehicleDetails('', '100', '2022-5'))->toBeNull();
    expect($this->service->getVehicleDetails('25', '', '2022-5'))->toBeNull();
    expect($this->service->getVehicleDetails('25', '100', ''))->toBeNull();

    Http::fake([
        'https://fipe.parallelum.com.br/api/v2/cars/brands/25/models/100/years/2022-5' => Http::response([
            'price' => 'R$ 125.000,00',
            'brand' => 'Honda',
        ], 200),
        'https://fipe.parallelum.com.br/api/v2/cars/brands/25/models/100/years/bad' => Http::response([], 500),
    ]);

    expect($this->service->getVehicleDetails('25', '100', '2022-5'))->toBe([
        'price' => 'R$ 125.000,00',
        'brand' => 'Honda',
    ]);
    expect($this->service->getVehicleDetails('25', '100', 'bad'))->toBeNull();
});

it('parses model, version, transmission and fuel type from fipe model name', function () {
    expect($this->service->parseModelAndVersion('Civic 2.0 EXL CVT Flex'))->toBe([
        'model' => 'Civic',
        'version' => '2.0 EXL CVT Flex',
        'transmission' => TransmissionType::Cvt,
        'fuel_type' => FuelType::Flex,
    ]);

    expect($this->service->parseModelAndVersion('Corolla Cross Híbrido Aut.'))->toMatchArray([
        'model' => 'Corolla',
        'transmission' => TransmissionType::Automatic,
        'fuel_type' => FuelType::Hybrid,
    ]);

    expect($this->service->parseModelAndVersion('Gol 1.6 I-Motion'))->toMatchArray([
        'transmission' => TransmissionType::Automated,
        'fuel_type' => null,
    ]);

    expect($this->service->parseModelAndVersion('Hilux 2.8 Diesel Mec.'))->toMatchArray([
        'transmission' => TransmissionType::Manual,
        'fuel_type' => FuelType::Diesel,
    ]);

    expect($this->service->parseModelAndVersion('Dolphin Elétrico'))->toMatchArray([
        'model' => 'Dolphin',
        'fuel_type' => FuelType::Electric,
    ]);
});

it('maps fipe fuel strings to FuelType enum', function () {
    expect($this->service->mapFipeFuelToEnum(null))->toBeNull();
    expect($this->service->mapFipeFuelToEnum(''))->toBeNull();
    expect($this->service->mapFipeFuelToEnum('Flex'))->toBe(FuelType::Flex);
    expect($this->service->mapFipeFuelToEnum('Híbrido'))->toBe(FuelType::Hybrid);
    expect($this->service->mapFipeFuelToEnum('Elétrico'))->toBe(FuelType::Electric);
    expect($this->service->mapFipeFuelToEnum('Diesel'))->toBe(FuelType::Diesel);
    expect($this->service->mapFipeFuelToEnum('Álcool'))->toBe(FuelType::Ethanol);
    expect($this->service->mapFipeFuelToEnum('Gasolina'))->toBe(FuelType::Gasoline);
    expect($this->service->mapFipeFuelToEnum('GNV'))->toBeNull();
});

it('normalizes known and unknown brand names', function () {
    expect($this->service->normalizeBrandName('VW - VolksWagen'))->toBe('Volkswagen');
    expect($this->service->normalizeBrandName('GM - Chevrolet'))->toBe('Chevrolet');
    expect($this->service->normalizeBrandName('Caoa Chery/Chery'))->toBe('Caoa Chery');
    expect($this->service->normalizeBrandName('BMW'))->toBe('BMW');
    expect($this->service->normalizeBrandName('  fiat  '))->toBe('Fiat');
});
