<?php

declare(strict_types=1);

use App\Actions\Reports\ExportLeadsCsvAction;
use App\Actions\Reports\ExportVehiclesCsvAction;
use App\Enums\LeadStatus;
use App\Enums\UserRole;
use App\Enums\VehicleAcquisitionType;
use App\Models\Lead;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('exports leads to csv with UTF-8 BOM, vehicle details, and general contact fallback', function () {
    $seller = User::factory()->create(['name' => 'Maria Consultora', 'role' => UserRole::Seller]);
    $vehicle = Vehicle::factory()->create([
        'brand' => 'Toyota',
        'model' => 'Corolla',
        'year_model' => 2024,
    ]);

    Lead::factory()->create([
        'name' => 'João Silva',
        'phone' => '42999991111',
        'email' => 'joao@example.com',
        'vehicle_id' => $vehicle->id,
        'assigned_to' => $seller->id,
        'wants_financing' => true,
        'has_trade_in' => false,
        'status' => LeadStatus::New,
    ]);

    Lead::factory()->create([
        'name' => 'Ana Souza',
        'phone' => '42999992222',
        'email' => null,
        'vehicle_id' => null,
        'assigned_to' => null,
        'wants_financing' => false,
        'has_trade_in' => true,
        'status' => LeadStatus::Contacted,
    ]);

    $response = app(ExportLeadsCsvAction::class)->execute(Lead::query()->orderBy('id'));

    ob_start();
    $response->sendContent();
    $content = (string) ob_get_clean();

    expect($response->headers->get('Content-Type'))->toContain('text/csv')
        ->and($content)->toStartWith("\xEF\xBB\xBF")
        ->and($content)->toContain('Cliente;Telefone;E-mail;"Veiculo de Interesse"')
        ->and($content)->toContain('Toyota Corolla (2024)')
        ->and($content)->toContain('Maria Consultora')
        ->and($content)->toContain('Contato Geral')
        ->and($content)->toContain('Nao atribuido');
});

it('exports vehicles csv hiding sensitive columns for sellers and showing them for admins', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $seller = User::factory()->create(['role' => UserRole::Seller]);

    Vehicle::factory()->create([
        'brand' => 'Honda',
        'model' => 'Civic',
        'plate' => 'ABC1D23',
        'acquisition_type' => VehicleAcquisitionType::Consigned,
        'price' => 120000,
        'cost_price' => 100000,
        'consignor_net_amount' => 110000,
        'consignor_name' => 'Carlos Proprietário',
    ]);

    $sellerResponse = app(ExportVehiclesCsvAction::class)->execute(Vehicle::query(), $seller);
    ob_start();
    $sellerResponse->sendContent();
    $sellerCsv = (string) ob_get_clean();

    expect($sellerCsv)->toStartWith("\xEF\xBB\xBF")
        ->and($sellerCsv)->toContain('Honda')
        ->and($sellerCsv)->not->toContain('ABC1D23')
        ->and($sellerCsv)->not->toContain('Preco Custo (R$)');

    $adminResponse = app(ExportVehiclesCsvAction::class)->execute(Vehicle::query(), $admin);
    ob_start();
    $adminResponse->sendContent();
    $adminCsv = (string) ob_get_clean();

    expect($adminCsv)->toContain('Placa')
        ->and($adminCsv)->toContain('Preco Custo (R$)')
        ->and($adminCsv)->toContain('ABC1D23')
        ->and($adminCsv)->toContain('Carlos Proprietário');
});
