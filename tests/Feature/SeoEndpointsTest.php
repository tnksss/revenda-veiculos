<?php

declare(strict_types=1);

use App\Enums\VehicleStatus;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('serves dynamic robots.txt blocking admin and pointing to sitemap', function () {
    $response = $this->get('/robots.txt');

    $response->assertOk()
        ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
        ->assertSee('User-agent: *')
        ->assertSee('Disallow: /admin')
        ->assertSee('Sitemap: ' . url('/sitemap.xml'));
});

it('serves dynamic sitemap.xml listing only publicly visible vehicles and invalidates cache on changes', function () {
    $visible = Vehicle::factory()->create([
        'slug' => 'honda-civic-exl-2022',
        'status' => VehicleStatus::Available,
    ]);

    $sold = Vehicle::factory()->create([
        'slug' => 'toyota-corolla-xei-2020',
        'status' => VehicleStatus::Sold,
    ]);

    $this->get('/sitemap.xml')
        ->assertOk()
        ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
        ->assertSee(route('catalog.index'))
        ->assertSee(route('catalog.show', ['slug' => $visible->slug]))
        ->assertDontSee(route('catalog.show', ['slug' => $sold->slug]));

    $newCar = Vehicle::factory()->create([
        'slug' => 'jeep-compass-limited-2023',
        'status' => VehicleStatus::Available,
    ]);

    $this->get('/sitemap.xml')
        ->assertOk()
        ->assertSee(route('catalog.show', ['slug' => $newCar->slug]));
});

it('renders google search seo metadata and structured data on home page', function () {
    $this->get(route('catalog.index'))
        ->assertOk()
        ->assertSee('Tobias Veículos | Loja de Veículos e Seminovos em Guarapuava - PR', false)
        ->assertSee('favicon-48x48.png', false)
        ->assertSee('favicon.png', false)
        ->assertSee('"@type":"WebSite"', false)
        ->assertSee('"@type":"AutoDealer"', false)
        ->assertSee('Guarapuava', false);
});

it('renders merchant listing structured data fields on vehicle detail page', function () {
    $vehicle = \App\Models\Vehicle::factory()->create([
        'status' => \App\Enums\VehicleStatus::Available,
        'description' => null,
    ]);

    $this->get(route('catalog.show', ['slug' => $vehicle->slug]))
        ->assertOk()
        ->assertSee('"description":', false)
        ->assertSee('"shippingDetails":', false)
        ->assertSee('"hasMerchantReturnPolicy":', false);
});

it('lists local seo category pages in sitemap.xml', function () {
    $this->get('/sitemap.xml')
        ->assertOk()
        ->assertSee(url('/carros-automaticos'))
        ->assertSee(url('/carros-ate-60-mil'))
        ->assertSee(url('/carros-ate-100-mil'))
        ->assertSee(url('/carros-seminovos-guarapuava'));
});

it('renders local seo category pages with proper filtering', function () {
    $autoCheap = Vehicle::factory()->available()->create([
        'brand' => 'Hyundai',
        'model' => 'HB20-SEO-AUTO60',
        'price' => 55000,
        'transmission' => \App\Enums\TransmissionType::Automatic,
    ]);

    $manualMid = Vehicle::factory()->available()->create([
        'brand' => 'Volkswagen',
        'model' => 'Polo-SEO-MAN80',
        'price' => 80000,
        'transmission' => \App\Enums\TransmissionType::Manual,
    ]);

    $expensive = Vehicle::factory()->available()->create([
        'brand' => 'Toyota',
        'model' => 'Hilux-SEO-EXP200',
        'price' => 200000,
        'transmission' => \App\Enums\TransmissionType::Automatic,
    ]);

    $this->get('/carros-automaticos')
        ->assertOk()
        ->assertSee($autoCheap->model)
        ->assertSee($expensive->model)
        ->assertDontSee($manualMid->model);

    $this->get('/carros-ate-60-mil')
        ->assertOk()
        ->assertSee($autoCheap->model)
        ->assertDontSee($manualMid->model)
        ->assertDontSee($expensive->model);

    $this->get('/carros-ate-100-mil')
        ->assertOk()
        ->assertSee($autoCheap->model)
        ->assertSee($manualMid->model)
        ->assertDontSee($expensive->model);

    $this->get('/carros-seminovos-guarapuava')
        ->assertOk()
        ->assertSee($autoCheap->model)
        ->assertSee($manualMid->model)
        ->assertSee($expensive->model);
});
