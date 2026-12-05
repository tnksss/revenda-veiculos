@php
    $store = \App\Models\StoreSetting::current();
    $storeName = $store->name ?: 'TOBIAS VEÍCULOS';
    $nameParts = explode(' ', trim($storeName), 2);
@endphp
<!DOCTYPE html>
<html lang="pt-BR" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', $storeName.' • Seminovos Selecionados')</title>
    <meta name="description" content="@yield('description', 'Seminovos selecionados, periciados e com procedência garantida na '.$storeName.'.')">
    <link rel="canonical" href="{{ url()->current() }}">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="icon" type="image/png" sizes="512x512" href="{{ asset('favicon.png') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}">
    <meta name="theme-color" content="#0f172a">

    @yield('meta')
    @stack('structured-data')
    @php
        $autoDealerSchema = array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'AutoDealer',
            'name' => $storeName,
            'url' => route('catalog.index'),
            'telephone' => $store->phone ?: $store->whatsapp,
            'email' => $store->email,
            'address' => $store->fullAddress() ? [
                '@type' => 'PostalAddress',
                'streetAddress' => trim(($store->address ?? '') . ($store->neighborhood ? ' - ' . $store->neighborhood : '')),
                'addressLocality' => 'Guarapuava',
                'addressRegion' => 'PR',
                'addressCountry' => 'BR',
            ] : null,
            'sameAs' => array_values(array_filter([
                $store->resolvedInstagramUrl(),
                $store->resolvedFacebookUrl(),
            ])),
        ]);
    @endphp
    <script type="application/ld+json">{!! json_encode($autoDealerSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>

    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <x-analytics-scripts />
</head>
<body class="bg-slate-50 text-slate-900 antialiased flex flex-col min-h-screen">
    <header class="bg-slate-900 text-white shadow-md sticky top-0 z-40">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
            <a href="{{ route('catalog.index') }}" class="flex items-center gap-2 font-bold text-xl tracking-tight">
                <span class="bg-amber-500 text-slate-950 px-2 py-0.5 rounded font-black uppercase">{{ $nameParts[0] }}</span>
                @if(!empty($nameParts[1]))
                    <span class="text-white uppercase">{{ $nameParts[1] }}</span>
                @endif
            </a>

            <nav class="flex items-center gap-5 sm:gap-6 text-sm font-medium">
                <a href="{{ route('catalog.index') }}" class="hover:text-amber-400 transition">Estoque</a>
                <a href="{{ route('catalog.index') }}#localizacao" class="hover:text-amber-400 transition">Localização</a>
                <a href="/admin" class="text-slate-400 hover:text-white text-xs border border-slate-700 px-3 py-1.5 rounded-md transition">
                    Área Restrita
                </a>
            </nav>
        </div>
    </header>

    <main class="flex-1">
        @yield('content')
    </main>

    <footer class="bg-slate-900 text-slate-400 mt-16 border-t border-slate-800">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 grid grid-cols-1 md:grid-cols-3 gap-8 text-sm">
            <div>
                <div class="inline-flex items-center gap-1.5 font-black text-lg tracking-tight text-white uppercase">
                    <span class="text-amber-400">{{ $nameParts[0] }}</span>
                    @if(!empty($nameParts[1]))
                        <span>{{ $nameParts[1] }}</span>
                    @endif
                </div>
                <p class="mt-3 text-slate-400 leading-relaxed">
                    {{ $store->tagline ?: 'Seminovos selecionados com procedência, perícia cautelar e transparência em cada negociação.' }}
                </p>
                @if($store->resolvedInstagramUrl() || $store->resolvedFacebookUrl())
                    <div class="mt-4 flex items-center gap-3 text-xs">
                        @if($store->resolvedInstagramUrl())
                            <a href="{{ $store->resolvedInstagramUrl() }}" target="_blank" rel="noopener noreferrer" class="text-slate-300 hover:text-amber-400 transition underline">Instagram</a>
                        @endif
                        @if($store->resolvedFacebookUrl())
                            <a href="{{ $store->resolvedFacebookUrl() }}" target="_blank" rel="noopener noreferrer" class="text-slate-300 hover:text-amber-400 transition underline">Facebook</a>
                        @endif
                    </div>
                @endif
            </div>

            <div class="space-y-2">
                <h3 class="text-white font-bold uppercase tracking-wider text-xs">Atendimento &amp; Localização</h3>
                @if($store->fullAddress())
                    <p>{{ $store->fullAddress() }}</p>
                @endif
                @if($store->hours)
                    <p>{{ $store->hours }}</p>
                @endif
                @if($store->phone)
                    <p class="text-slate-300 font-medium">Telefone: {{ $store->phone }}</p>
                @endif
                @if($store->email)
                    <p class="text-slate-300">E-mail: {{ $store->email }}</p>
                @endif
            </div>

            <div class="flex flex-col items-start md:items-end justify-between gap-4">
                <div class="flex flex-wrap gap-2">
                    @if($store->resolvedMapsUrl())
                        <a href="{{ $store->resolvedMapsUrl() }}"
                           target="_blank"
                           rel="noopener noreferrer"
                           class="inline-flex items-center gap-2 bg-slate-800 hover:bg-slate-700 text-white font-semibold px-4 py-2.5 rounded-xl border border-slate-700 transition">
                            <span>Como Chegar</span>
                        </a>
                    @endif
                    <a href="{{ \App\Support\StoreContact::whatsappUrl('Olá! Vim pelo site da '.$storeName.' e gostaria de atendimento.') }}"
                       data-track-event="whatsapp_click"
                       target="_blank"
                       rel="noopener noreferrer"
                       class="inline-flex items-center gap-2 bg-emerald-600 hover:bg-emerald-500 text-white font-semibold px-5 py-2.5 rounded-xl transition">
                        <span>Chamar no WhatsApp</span>
                    </a>
                </div>
                <p class="text-xs text-slate-500">
                    &copy; {{ date('Y') }} {{ $storeName }}. Todos os direitos reservados.
                </p>
            </div>
        </div>
    </footer>
</body>
</html>
