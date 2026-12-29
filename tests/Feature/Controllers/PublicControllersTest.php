<?php

declare(strict_types=1);

use App\Enums\FuelType;
use App\Enums\TransmissionType;
use App\Enums\UserRole;
use App\Enums\VehicleStatus;
use App\Http\Controllers\Public\AboutController;
use App\Http\Controllers\Public\LeadController;
use App\Http\Controllers\Public\SeoController;
use App\Http\Requests\Public\StoreLeadRequest;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;

uses(RefreshDatabase::class);

it('returns active team ordered by role and name in AboutController', function () {
    User::factory()->create(['name' => 'Zeca Vendedor', 'role' => UserRole::Seller, 'is_active' => true]);
    User::factory()->create(['name' => 'Bruno Admin', 'role' => UserRole::Admin, 'is_active' => true]);
    User::factory()->create(['name' => 'Inativo', 'role' => UserRole::Seller, 'is_active' => false]);

    $view = (new AboutController())();
    $team = $view->getData()['team'];

    expect($view->name())->toBe('pages.about')
        ->and($team)->toHaveCount(2)
        ->and($team->first()->name)->toBe('Bruno Admin');
});

it('serves robots.txt and sitemap.xml with publicly visible vehicles in SeoController', function () {
    Cache::forget('seo:sitemap:xml');

    $visible = Vehicle::factory()->create(['status' => VehicleStatus::Available]);
    $hidden = Vehicle::factory()->create(['status' => VehicleStatus::Sold]);

    $controller = new SeoController();

    $robots = $controller->robots();
    expect($robots->getStatusCode())->toBe(200)
        ->and($robots->headers->get('Content-Type'))->toContain('text/plain')
        ->and($robots->getContent())->toContain('Sitemap:');

    $sitemap = $controller->sitemap();
    expect($sitemap->getStatusCode())->toBe(200)
        ->and($sitemap->headers->get('Content-Type'))->toContain('application/xml')
        ->and($sitemap->getContent())->toContain($visible->slug)
        ->and($sitemap->getContent())->not->toContain($hidden->slug);
});

it('stores a lead via LeadController', function () {
    $vehicle = Vehicle::factory()->create(['status' => VehicleStatus::Available]);

    $request = Mockery::mock(StoreLeadRequest::class);
    $request->shouldReceive('validated')->once()->andReturn([
        'name' => 'Cliente Teste',
        'phone' => '42999997777',
        'email' => 'cliente@example.com',
        'has_trade_in' => true,
        'wants_financing' => true,
        'message' => 'Quero agendar test drive.',
    ]);

    $response = (new LeadController())->store($request, $vehicle->slug);

    expect($response->getStatusCode())->toBe(302)
        ->and($response->getTargetUrl())->toContain($vehicle->slug);

    $this->assertDatabaseHas('leads', [
        'vehicle_id' => $vehicle->id,
        'name' => 'Cliente Teste',
    ]);
});

it('filters, sorts, and renders categories and vehicle detail in VehicleCatalogController', function () {
    $automatic = Vehicle::factory()->create([
        'brand' => 'Toyota',
        'model' => 'Corolla',
        'price' => 95000,
        'year_model' => 2024,
        'transmission' => TransmissionType::Automatic,
        'fuel_type' => FuelType::Flex,
        'status' => VehicleStatus::Available,
        'is_featured' => true,
    ]);
    $cheap = Vehicle::factory()->create([
        'brand' => 'Fiat',
        'model' => 'Uno',
        'price' => 45000,
        'year_model' => 2020,
        'transmission' => TransmissionType::Manual,
        'fuel_type' => FuelType::Flex,
        'status' => VehicleStatus::Available,
        'is_featured' => false,
    ]);

    // Index com todos os filtros e ordenações
    $this->get(route('catalog.index', [
        'q' => 'Corolla',
        'fuel' => FuelType::Flex->value,
        'transmission' => TransmissionType::Automatic->value,
        'max_price' => 120000,
        'min_year' => 2022,
        'sort' => 'price_asc',
    ]))->assertOk()->assertSee('Corolla');

    $this->get(route('catalog.index', ['sort' => 'price_desc']))->assertOk();
    $this->get(route('catalog.index', ['sort' => 'newest']))->assertOk();

    // Todas as categorias
    $this->get(route('catalog.category.automaticos'))->assertOk()->assertSee('Corolla');
    $this->get(route('catalog.category.ate60'))->assertOk()->assertSee('Uno');
    $this->get(route('catalog.category.ate100'))->assertOk();
    $this->get(route('catalog.category.seminovos'))->assertOk();

    // Show com sessão e veículos relacionados
    $this->get(route('catalog.show', $automatic->slug))
        ->assertOk()
        ->assertSee('Corolla')
        ->assertSessionHas("viewed_vehicle_{$automatic->id}");
});
