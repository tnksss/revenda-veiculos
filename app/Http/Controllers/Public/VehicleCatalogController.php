<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Enums\FuelType;
use App\Enums\TransmissionType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Public\VehicleFilterRequest;
use App\Models\Vehicle;
use App\Services\AnalyticsTracker;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VehicleCatalogController extends Controller
{
    public function index(VehicleFilterRequest $request): View
    {
        $filters = $request->validated();

        $query = Vehicle::query()
            ->publiclyVisible()
            ->with('media');

        if (! empty($filters['q'])) {
            $term = mb_strtolower(trim((string) $filters['q']));
            $query->where(function (Builder $subQuery) use ($term): void {
                $subQuery->whereRaw('LOWER(brand) LIKE ?', ["%{$term}%"])
                    ->orWhereRaw('LOWER(model) LIKE ?', ["%{$term}%"])
                    ->orWhereRaw('LOWER(version) LIKE ?', ["%{$term}%"]);
            });
        }

        if (! empty($filters['fuel'])) {
            $query->where('fuel_type', $filters['fuel']);
        }

        if (! empty($filters['transmission'])) {
            $query->where('transmission', $filters['transmission']);
        }

        if (! empty($filters['max_price'])) {
            $query->where('price', '<=', (float) $filters['max_price']);
        }

        if (! empty($filters['min_year'])) {
            $query->where('year_model', '>=', (int) $filters['min_year']);
        }

        match ($filters['sort'] ?? 'featured') {
            'price_asc' => $query->orderBy('price', 'asc'),
            'price_desc' => $query->orderBy('price', 'desc'),
            'newest' => $query->orderByDesc('year_model')->orderByDesc('created_at'),
            default => $query->orderByDesc('is_featured')->orderByDesc('created_at'),
        };

        $vehicles = $query->paginate(12)->withQueryString();

        return view('catalog.index', [
            'vehicles' => $vehicles,
            'totalVehicles' => Vehicle::query()->publiclyVisible()->count(),
            'filters' => $filters,
            'fuelTypes' => FuelType::cases(),
            'transmissionTypes' => TransmissionType::cases(),
        ]);
    }

    public function category(Request $request, string $category): View
    {
        $categories = [
            'automaticos' => [
                'title' => 'Carros Automáticos em Guarapuava | Tobias Veículos',
                'description' => 'Confira nosso estoque de carros automáticos seminovos em Guarapuava - PR. Qualidade, procedência e financiamento facilitado.',
                'heading' => 'Carros Automáticos em Guarapuava',
                'subtitle' => 'Conforto e praticidade no trânsito com garantia e procedência.',
                'filters' => ['transmission' => TransmissionType::Automatic->value],
                'apply' => fn (Builder $q) => $q->where('transmission', TransmissionType::Automatic->value),
            ],
            'ate-60-mil' => [
                'title' => 'Carros até R$ 60.000 em Guarapuava | Tobias Veículos',
                'description' => 'Veja as melhores opções de carros seminovos até R$ 60 mil em Guarapuava - PR. Aceitamos seu usado na troca.',
                'heading' => 'Carros até R$ 60.000 em Guarapuava',
                'subtitle' => 'Ótimo custo-benefício com entrada facilitada e financiamento.',
                'filters' => ['max_price' => 60000],
                'apply' => fn (Builder $q) => $q->where('price', '<=', 60000),
            ],
            'ate-100-mil' => [
                'title' => 'Carros até R$ 100.000 em Guarapuava | Tobias Veículos',
                'description' => 'Seminovos selecionados até R$ 100 mil em Guarapuava - PR. Simule seu financiamento na Tobias Veículos.',
                'heading' => 'Carros até R$ 100.000 em Guarapuava',
                'subtitle' => 'Modelos completos, revisados e prontos para sair.',
                'filters' => ['max_price' => 100000],
                'apply' => fn (Builder $q) => $q->where('price', '<=', 100000),
            ],
            'seminovos-guarapuava' => [
                'title' => 'Carros Seminovos em Guarapuava | Tobias Veículos',
                'description' => 'Estoque completo de carros seminovos em Guarapuava - PR. Compra, venda, troca e financiamento com segurança.',
                'heading' => 'Carros Seminovos em Guarapuava',
                'subtitle' => 'Todos os veículos disponíveis com procedência garantida.',
                'filters' => [],
                'apply' => fn (Builder $q) => $q,
            ],
        ];

        abort_unless(isset($categories[$category]), 404);
        $config = $categories[$category];

        $query = Vehicle::query()
            ->publiclyVisible()
            ->with('media');

        ($config['apply'])($query);

        $vehicles = $query
            ->orderByDesc('is_featured')
            ->orderByDesc('created_at')
            ->paginate(12)
            ->withQueryString();

        return view('catalog.index', [
            'vehicles' => $vehicles,
            'totalVehicles' => Vehicle::query()->publiclyVisible()->count(),
            'filters' => $config['filters'],
            'fuelTypes' => FuelType::cases(),
            'transmissionTypes' => TransmissionType::cases(),
            'seoTitle' => $config['title'],
            'seoDescription' => $config['description'],
            'seoHeading' => $config['heading'],
            'seoSubtitle' => $config['subtitle'],
        ]);
    }

    public function show(Request $request, string $slug, AnalyticsTracker $tracker): View
    {
        $vehicle = Vehicle::query()
            ->publiclyVisible()
            ->with(['media'])
            ->where('slug', $slug)
            ->firstOrFail();

        $sessionKey = "viewed_vehicle_{$vehicle->id}";
        if (! auth()->check() && ! $request->session()->has($sessionKey)) {
            if ($tracker->track($request, 'vehicle_view', $vehicle->id)) {
                $request->session()->put($sessionKey, true);
            }
        }

        $relatedVehicles = Vehicle::query()
            ->publiclyVisible()
            ->with('media')
            ->where('id', '!=', $vehicle->id)
            ->orderByDesc('is_featured')
            ->limit(3)
            ->get();

        return view('catalog.show', [
            'vehicle' => $vehicle,
            'relatedVehicles' => $relatedVehicles,
        ]);
    }
}
