@extends('layouts.public')

@section('title', 'Tobias Veículos | Seminovos e Usados em Guarapuava - PR')
@section('description', 'Compre seu carro seminovo ou usado na Tobias Veículos em Guarapuava-PR. Estoque revisado com laudo cautelar aprovado, financiamento facilitado e avaliação do seu usado.')

@section('content')
@php
    $store = \App\Models\StoreSetting::current();
    $storeName = $store->name ?: 'Tobias Veículos';
    $hasActiveFilters = !empty(array_filter($filters ?? []));
@endphp

<section class="relative bg-gradient-to-b from-white via-white to-slate-50 border-b border-slate-200/80 pt-8 pb-10 sm:pt-12 sm:pb-12 overflow-hidden">
    <div class="pointer-events-none absolute -top-24 right-0 w-96 h-96 bg-blue-50/70 rounded-full blur-3xl"></div>
    <div class="pointer-events-none absolute -bottom-24 left-0 w-80 h-80 bg-orange-50/70 rounded-full blur-3xl"></div>

    <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-6">
            <div>
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-blue-50 border border-blue-100 text-[#0033B3] text-xs font-bold tracking-wide uppercase mb-3">
                    <span class="w-2 h-2 rounded-full bg-orange-500"></span>
                    Seminovos em Guarapuava - PR
                </div>
                <h1 class="text-3xl sm:text-5xl font-extrabold tracking-tight text-slate-900 leading-tight">
                    Encontre seu próximo <span class="text-[#0033B3]">veículo</span>
                </h1>
                <p class="text-slate-600 mt-2.5 text-base sm:text-lg max-w-2xl">
                    Seminovos selecionados, revisados e com laudo cautelar aprovado para você fechar negócio com agilidade e confiança.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-3 text-xs font-semibold text-slate-600">
                <span class="inline-flex items-center gap-1.5 bg-white border border-slate-200 px-3 py-2 rounded-xl shadow-xs">
                    <span class="text-emerald-600 font-bold">✓</span> Laudo Cautelar Aprovado
                </span>
                <span class="inline-flex items-center gap-1.5 bg-white border border-slate-200 px-3 py-2 rounded-xl shadow-xs">
                    <span class="text-orange-500 font-bold">✓</span> Financiamento Facilitado
                </span>
                <span class="inline-flex items-center gap-1.5 bg-white border border-slate-200 px-3 py-2 rounded-xl shadow-xs">
                    <span class="text-[#0033B3] font-bold">✓</span> Aceitamos seu Usado
                </span>
            </div>
        </div>

        <form method="GET" action="{{ route('catalog.index') }}#estoque"
              class="mt-7 bg-white text-slate-900 p-4 sm:p-5 rounded-2xl border border-slate-200/90 shadow-lg shadow-slate-200/50 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3.5">
            <div class="lg:col-span-2">
                <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1.5">Buscar marca ou modelo</label>
                <input type="text" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Ex: Civic, Corolla, HB20, SUV..."
                       class="w-full rounded-xl border-slate-200 bg-slate-50/70 focus:bg-white border px-3.5 py-2.5 text-sm text-slate-900 placeholder-slate-400 focus:ring-2 focus:ring-[#0033B3] focus:border-[#0033B3] focus:outline-none transition">
            </div>

            <div>
                <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1.5">Combustível</label>
                <select name="fuel" class="w-full rounded-xl border-slate-200 bg-slate-50/70 focus:bg-white border px-3 py-2.5 text-sm text-slate-800 focus:ring-2 focus:ring-[#0033B3] focus:outline-none transition">
                    <option value="">Todos</option>
                    @foreach($fuelTypes as $fuel)
                        <option value="{{ $fuel->value }}" @selected(($filters['fuel'] ?? '') === $fuel->value)>
                            {{ $fuel->getLabel() }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1.5">Câmbio</label>
                <select name="transmission" class="w-full rounded-xl border-slate-200 bg-slate-50/70 focus:bg-white border px-3 py-2.5 text-sm text-slate-800 focus:ring-2 focus:ring-[#0033B3] focus:outline-none transition">
                    <option value="">Todos</option>
                    @foreach($transmissionTypes as $transmission)
                        <option value="{{ $transmission->value }}" @selected(($filters['transmission'] ?? '') === $transmission->value)>
                            {{ $transmission->getLabel() }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1.5">Preço Máximo (R$)</label>
                <input type="number" name="max_price" value="{{ $filters['max_price'] ?? '' }}" placeholder="Ex: 60000"
                       class="w-full rounded-xl border-slate-200 bg-slate-50/70 focus:bg-white border px-3.5 py-2.5 text-sm text-slate-900 placeholder-slate-400 focus:ring-2 focus:ring-[#0033B3] focus:outline-none transition">
            </div>

            <div class="flex items-end gap-2">
                <button type="submit"
                        class="w-full bg-orange-500 hover:bg-orange-600 text-white font-bold py-2.5 px-4 rounded-xl text-sm shadow-sm shadow-orange-500/20 transition cursor-pointer">
                    Filtrar
                </button>
                @if($hasActiveFilters)
                    <a href="{{ route('catalog.index') }}" class="px-3 py-2.5 text-xs font-semibold text-slate-500 hover:text-[#0033B3] underline">
                        Limpar
                    </a>
                @endif
            </div>
        </form>

        <div class="mt-4 flex flex-wrap items-center gap-2 text-xs">
            <span class="text-slate-400 font-semibold uppercase tracking-wider mr-1">Atalhos:</span>
            <a href="{{ route('catalog.index') }}#estoque"
               class="px-3 py-1.5 rounded-full border font-semibold transition {{ !$hasActiveFilters ? 'bg-[#0033B3] text-white border-[#0033B3]' : 'bg-white text-slate-600 border-slate-200 hover:border-[#0033B3] hover:text-[#0033B3]' }}">
                Todos ({{ $vehicles->total() }})
            </a>
            <a href="{{ route('catalog.index', ['max_price' => 35000]) }}#estoque"
               class="px-3 py-1.5 rounded-full border font-semibold transition {{ ($filters['max_price'] ?? '') == '35000' ? 'bg-[#0033B3] text-white border-[#0033B3]' : 'bg-white text-slate-600 border-slate-200 hover:border-[#0033B3] hover:text-[#0033B3]' }}">
                Até R$ 35 mil
            </a>
            <a href="{{ route('catalog.index', ['max_price' => 65000]) }}#estoque"
               class="px-3 py-1.5 rounded-full border font-semibold transition {{ ($filters['max_price'] ?? '') == '65000' ? 'bg-[#0033B3] text-white border-[#0033B3]' : 'bg-white text-slate-600 border-slate-200 hover:border-[#0033B3] hover:text-[#0033B3]' }}">
                Até R$ 65 mil
            </a>
            <a href="{{ route('catalog.index', ['transmission' => 'automatic']) }}#estoque"
               class="px-3 py-1.5 rounded-full border font-semibold transition {{ ($filters['transmission'] ?? '') === 'automatic' ? 'bg-[#0033B3] text-white border-[#0033B3]' : 'bg-white text-slate-600 border-slate-200 hover:border-[#0033B3] hover:text-[#0033B3]' }}">
                Automáticos
            </a>
            <a href="{{ route('catalog.index', ['fuel' => 'flex']) }}#estoque"
               class="px-3 py-1.5 rounded-full border font-semibold transition {{ ($filters['fuel'] ?? '') === 'flex' ? 'bg-[#0033B3] text-white border-[#0033B3]' : 'bg-white text-slate-600 border-slate-200 hover:border-[#0033B3] hover:text-[#0033B3]' }}">
                Flex
            </a>
        </div>
    </div>
</section>

<section id="estoque" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <div>
            <h2 class="text-xl sm:text-2xl font-extrabold text-slate-900">
                {{ $hasActiveFilters ? 'Resultado da busca' : 'Veículos disponíveis em estoque' }}
            </h2>
            <p class="text-sm text-slate-500 mt-0.5">
                Exibindo <span class="font-bold text-slate-800">{{ $vehicles->total() }}</span> veículo(s) encontrado(s)
            </p>
        </div>

        <form method="GET" action="{{ route('catalog.index') }}#estoque" class="flex items-center gap-2">
            @foreach(request()->except('sort', 'page') as $key => $value)
                <input type="hidden" name="{{ $key }}" value="{{ $value }}">
            @endforeach
            <label for="sort" class="text-xs font-bold text-slate-500 uppercase">Ordenar:</label>
            <select id="sort" name="sort" onchange="this.form.submit()" class="rounded-xl border border-slate-200 px-3 py-2 text-sm text-slate-800 bg-white focus:ring-2 focus:ring-[#0033B3] focus:outline-none">
                <option value="featured" @selected(($filters['sort'] ?? 'featured') === 'featured')>Destaques</option>
                <option value="price_asc" @selected(($filters['sort'] ?? '') === 'price_asc')>Menor Preço</option>
                <option value="price_desc" @selected(($filters['sort'] ?? '') === 'price_desc')>Maior Preço</option>
                <option value="newest" @selected(($filters['sort'] ?? '') === 'newest')>Ano Mais Novo</option>
            </select>
        </form>
    </div>

    @if($vehicles->isEmpty())
        <div class="bg-white rounded-2xl border border-slate-200 p-12 text-center shadow-xs">
            <h3 class="text-lg font-bold text-slate-900">Nenhum veículo encontrado com esses filtros</h3>
            <p class="text-slate-500 text-sm mt-1">Tente remover alguns filtros para ver todo o nosso estoque disponível.</p>
            <a href="{{ route('catalog.index') }}" class="inline-block mt-5 bg-[#0033B3] hover:bg-blue-800 text-white px-5 py-2.5 rounded-xl text-sm font-bold transition">
                Ver todo o estoque
            </a>
        </div>
    @else
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
            @foreach($vehicles as $vehicle)
                @php
                    $price = (float) $vehicle->price;
                    $estimatedInstallment = $price > 0 ? (($price * 0.80) / 48) * 1.38 : 0;
                @endphp
                <article class="group bg-white rounded-2xl border border-slate-200/90 overflow-hidden shadow-xs hover:shadow-xl hover:border-blue-200 transition-all duration-200 flex flex-col">
                    <a href="{{ route('catalog.show', $vehicle->slug) }}" class="relative block aspect-[16/10] bg-slate-100 overflow-hidden">
                        @if($vehicle->cover_url)
                            <img src="{{ $vehicle->cover_url }}"
                                 alt="{{ $vehicle->brand }} {{ $vehicle->model }}"
                                 class="w-full h-full object-cover group-hover:scale-105 transition duration-300">
                        @else
                            <div class="w-full h-full flex items-center justify-center text-slate-400 text-sm">
                                Sem foto de capa
                            </div>
                        @endif

                        <div class="absolute top-3 left-3 flex gap-2">
                            @if($vehicle->status === \App\Enums\VehicleStatus::Reserved)
                                <span class="bg-slate-900/90 text-white text-xs font-bold px-2.5 py-1 rounded-full shadow">
                                    Reservado
                                </span>
                            @elseif($vehicle->is_featured)
                                <span class="bg-orange-500 text-white text-xs font-bold px-2.5 py-1 rounded-full shadow">
                                    Destaque
                                </span>
                            @endif
                        </div>

                        <span class="absolute bottom-3 right-3 bg-white/95 text-slate-800 font-semibold text-xs px-2.5 py-1 rounded-lg shadow-xs backdrop-blur-sm">
                            Final {{ $vehicle->plate_ending }}
                        </span>
                    </a>

                    <div class="p-5 flex-1 flex flex-col justify-between">
                        <div>
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-extrabold text-[#0033B3] uppercase tracking-wider">
                                    {{ $vehicle->brand }}
                                </span>
                                <span class="text-[11px] font-medium text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded-md">
                                    Periciado
                                </span>
                            </div>
                            <h3 class="text-lg font-extrabold text-slate-900 mt-1">
                                <a href="{{ route('catalog.show', $vehicle->slug) }}" class="group-hover:text-[#0033B3] transition">
                                    {{ $vehicle->model }}
                                </a>
                            </h3>
                            <p class="text-xs text-slate-500 line-clamp-1 mt-0.5">{{ $vehicle->version }}</p>

                            <div class="grid grid-cols-3 gap-2 mt-4 pt-3.5 border-t border-slate-100 text-xs text-slate-600">
                                <div>
                                    <span class="block text-slate-400">Ano</span>
                                    <strong class="text-slate-800 font-bold">{{ $vehicle->year_manufacture }}/{{ $vehicle->year_model }}</strong>
                                </div>
                                <div>
                                    <span class="block text-slate-400">KM</span>
                                    <strong class="text-slate-800 font-bold">{{ number_format($vehicle->mileage, 0, ',', '.') }}</strong>
                                </div>
                                <div>
                                    <span class="block text-slate-400">Câmbio</span>
                                    <strong class="text-slate-800 font-bold">{{ $vehicle->transmission->getLabel() }}</strong>
                                </div>
                            </div>
                        </div>

                        <div class="mt-5 pt-4 border-t border-slate-100 flex items-end justify-between gap-3">
                            <div>
                                <span class="block text-[11px] font-medium text-slate-400">Valor à vista</span>
                                <span class="text-xl font-extrabold text-slate-900">
                                    R$ {{ number_format($price, 2, ',', '.') }}
                                </span>
                                @if($estimatedInstallment > 0)
                                    <span class="block text-[11px] text-slate-500 mt-0.5">
                                        ou aprox. <strong class="text-[#0033B3]">48x R$ {{ number_format($estimatedInstallment, 0, ',', '.') }}</strong>
                                    </span>
                                @endif
                            </div>

                            <a href="{{ route('catalog.show', $vehicle->slug) }}"
                               class="bg-[#0033B3] hover:bg-orange-500 text-white text-xs font-bold px-4 py-2.5 rounded-xl shadow-xs transition shrink-0">
                                Ver Detalhes
                            </a>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>

        <div class="mt-8">
            {{ $vehicles->links() }}
        </div>
    @endif
</section>

<section id="vender-carro" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-4 pb-6">
    <div class="bg-white rounded-3xl border border-slate-200/90 p-6 sm:p-10 shadow-sm flex flex-col lg:flex-row items-start lg:items-center justify-between gap-6">
        <div class="max-w-2xl">
            <span class="inline-block text-xs font-extrabold uppercase tracking-wider text-orange-600 bg-orange-50 border border-orange-100 px-3 py-1 rounded-full">
                Troca ou Venda Direta
            </span>
            <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900 mt-3">
                Quer vender ou dar seu carro na troca?
            </h2>
            <p class="text-slate-600 text-sm sm:text-base mt-2 leading-relaxed">
                Fazemos avaliação justa e transparente do seu usado na hora. Use seu veículo como entrada ou negocie diretamente com a equipe da {{ $storeName }}.
            </p>
        </div>

        <div class="flex flex-wrap gap-3 shrink-0">
            <a href="{{ \App\Support\StoreContact::whatsappUrl('Olá! Gostaria de avaliar meu veículo para troca ou venda na '.$storeName.'.') }}"
               data-track-event="whatsapp_click"
               target="_blank"
               rel="noopener noreferrer"
               class="inline-flex items-center gap-2 bg-orange-500 hover:bg-orange-600 text-white font-bold text-sm px-6 py-3.5 rounded-xl shadow-sm transition">
                <span>Avaliar meu carro no WhatsApp</span>
            </a>
        </div>
    </div>
</section>

<x-store-location-section />
@endsection
