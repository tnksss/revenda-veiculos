<?php

declare(strict_types=1);

use App\Http\Controllers\Admin\VehiclePrintSheetController;
use App\Http\Controllers\Admin\VehicleShareKitController;
use App\Http\Controllers\Public\AboutController;
use App\Http\Controllers\Public\LeadController;
use App\Http\Controllers\Public\SeoController;
use App\Http\Controllers\Public\VehicleCatalogController;
use App\Http\Controllers\Public\VehicleWhatsappRedirectController;
use App\Http\Controllers\TrackEventController;
use Illuminate\Support\Facades\Route;

Route::get('/', [VehicleCatalogController::class, 'index'])->name('catalog.index');
Route::get('/sobre', AboutController::class)->name('pages.about');
Route::view('/privacidade', 'pages.privacy')->name('pages.privacy');
Route::get('/carros-automaticos', [VehicleCatalogController::class, 'category'])
    ->defaults('category', 'automaticos')
    ->name('catalog.category.automaticos');
Route::get('/carros-ate-60-mil', [VehicleCatalogController::class, 'category'])
    ->defaults('category', 'ate-60-mil')
    ->name('catalog.category.ate60');
Route::get('/carros-ate-100-mil', [VehicleCatalogController::class, 'category'])
    ->defaults('category', 'ate-100-mil')
    ->name('catalog.category.ate100');
Route::get('/carros-seminovos-guarapuava', [VehicleCatalogController::class, 'category'])
    ->defaults('category', 'seminovos-guarapuava')
    ->name('catalog.category.seminovos');
Route::get('/veiculos/{slug}', [VehicleCatalogController::class, 'show'])->name('catalog.show');
Route::get('/veiculos/{slug}/whatsapp', VehicleWhatsappRedirectController::class)->name('catalog.whatsapp');
Route::post('/veiculos/{slug}/proposta', [LeadController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('catalog.leads.store');

Route::middleware('auth')->group(function (): void {
    Route::get('/admin/veiculos/{vehicle}/ficha-patio', VehiclePrintSheetController::class)
        ->name('admin.vehicles.print-sheet');
    Route::get('/admin/veiculos/{vehicle}/kit-divulgacao', VehicleShareKitController::class)
        ->name('admin.vehicles.share-kit');
});

Route::post('/track-event', TrackEventController::class)
    ->middleware('throttle:60,1')
    ->name('track.event');

Route::get('/robots.txt', [SeoController::class, 'robots'])->name('seo.robots');
Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('seo.sitemap');
