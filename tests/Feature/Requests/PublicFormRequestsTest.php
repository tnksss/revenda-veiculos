<?php

declare(strict_types=1);

use App\Enums\FuelType;
use App\Enums\TransmissionType;
use App\Http\Requests\Public\StoreLeadRequest;
use App\Http\Requests\Public\VehicleFilterRequest;
use Illuminate\Support\Facades\Validator;

it('validates StoreLeadRequest rules and custom messages', function () {
    $request = new StoreLeadRequest();

    expect($request->authorize())->toBeTrue();

    $valid = Validator::make([
        'website' => '',
        'name' => 'João Silva',
        'phone' => '42999998888',
        'email' => 'joao@example.com',
        'has_trade_in' => true,
        'wants_financing' => false,
        'message' => 'Tenho interesse no veículo.',
    ], $request->rules(), $request->messages());

    expect($valid->passes())->toBeTrue();

    $invalid = Validator::make([
        'website' => 'spam-bot',
        'name' => '',
        'phone' => '',
        'email' => 'email-invalido',
    ], $request->rules(), $request->messages());

    expect($invalid->fails())->toBeTrue()
        ->and($invalid->errors()->first('website'))->toBe('Falha na verificação de segurança.')
        ->and($invalid->errors()->first('name'))->toBe('Informe seu nome.')
        ->and($invalid->errors()->first('phone'))->toBe('Informe seu telefone ou WhatsApp.')
        ->and($invalid->errors()->has('email'))->toBeTrue();
});

it('validates VehicleFilterRequest rules with enums and sort options', function () {
    $request = new VehicleFilterRequest();

    expect($request->authorize())->toBeTrue();

    $valid = Validator::make([
        'q' => 'Corolla',
        'fuel' => FuelType::cases()[0]->value,
        'transmission' => TransmissionType::cases()[0]->value,
        'max_price' => 150000,
        'min_year' => 2020,
        'sort' => 'price_asc',
    ], $request->rules());

    expect($valid->passes())->toBeTrue();

    $invalid = Validator::make([
        'fuel' => 'nuclear',
        'transmission' => 'telepatia',
        'max_price' => -10,
        'min_year' => 1900,
        'sort' => 'invalido',
    ], $request->rules());

    expect($invalid->fails())->toBeTrue()
        ->and($invalid->errors()->has('fuel'))->toBeTrue()
        ->and($invalid->errors()->has('transmission'))->toBeTrue()
        ->and($invalid->errors()->has('max_price'))->toBeTrue()
        ->and($invalid->errors()->has('min_year'))->toBeTrue()
        ->and($invalid->errors()->has('sort'))->toBeTrue();
});
