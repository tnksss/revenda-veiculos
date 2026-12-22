@php
    $store = \App\Models\StoreSetting::current();
    $storeName = $store->name ?: 'Tobias Veículos';
    $nameParts = explode(' ', trim($storeName), 2);
    $pageTitle = trim($__env->yieldContent('title')) ?: ($storeName . ' | Seminovos e Usados em Guarapuava - PR');
    $pageDescription = trim($__env->yieldContent('description')) ?: ('Compre seu carro seminovo ou usado na ' . $storeName . ' em Guarapuava-PR. Estoque selecionado com procedência verificada, financiamento facilitado e avaliação do seu usado.');
    $ogImage = trim($__env->yieldContent('og_image')) ?: asset('og-cover.png');
    $logoAsset = null;
    foreach (['images/logo-tobias.png', 'images/logo-tobias.jpg', 'images/logo-tobias.webp', 'images/logo.png', 'logo-tobias.png', 'logo.png'] as $candidate) {
        if (file_exists(public_path($candidate))) {
            $logoAsset = asset($candidate);
            break;
        }
    }
@endphp
<!DOCTYPE html>
<html lang="pt-BR" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $pageTitle }}</title>
    <meta name="description" content="{{ $pageDescription }}">
    <meta name="robots" content="index, follow, max-image-preview:large">
    <link rel="canonical" href="{{ url()->current() }}">

    {{-- Favicons otimizados para Google Search, navegadores e iOS --}}
    <link rel="icon" type="image/png" sizes="48x48" href="{{ asset('favicon-48x48.png') }}?v=3">
    <link rel="icon" type="image/png" sizes="192x192" href="{{ asset('favicon.png') }}?v=3">
    <link rel="shortcut icon" href="{{ asset('favicon-48x48.png') }}?v=3">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}?v=3">
    <meta name="theme-color" content="#ffffff">

    {{-- Open Graph & WhatsApp Preview --}}
    <meta property="og:locale" content="pt_BR">
    <meta property="og:type" content="@yield('og_type', 'website')">
    <meta property="og:site_name" content="{{ $storeName }}">
    <meta property="og:title" content="{{ $pageTitle }}">
    <meta property="og:description" content="{{ $pageDescription }}">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:image" content="{{ $ogImage }}">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $pageTitle }}">
    <meta name="twitter:description" content="{{ $pageDescription }}">
    <meta name="twitter:image" content="{{ $ogImage }}">

    @yield('meta')
    @stack('structured-data')
    @php
        $webSiteSchema = [
            '@context' => 'https://schema.org',
            '@type' => 'WebSite',
            'name' => $storeName,
            'alternateName' => ['TOBIAS VEÍCULOS', 'Tobias Veículos Guarapuava'],
            'url' => url('/'),
            'potentialAction' => [
                '@type' => 'SearchAction',
                'target' => route('catalog.index') . '?q={search_term_string}',
                'query-input' => 'required name=search_term_string',
            ],
        ];

        $autoDealerSchema = array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'AutoDealer',
            'name' => $storeName,
            'url' => url('/'),
            'logo' => $logoAsset ?: asset('favicon.png'),
            'image' => asset('og-cover.png'),
            'telephone' => $store->phone ?: $store->whatsapp,
            'email' => $store->email,
            'priceRange' => '$$',
            'address' => [
                '@type' => 'PostalAddress',
                'streetAddress' => trim(($store->address ?? '') . ($store->neighborhood ? ' - ' . $store->neighborhood : '')) ?: 'Guarapuava',
                'addressLocality' => 'Guarapuava',
                'addressRegion' => 'PR',
                'addressCountry' => 'BR',
            ],
            'areaServed' => [
                '@type' => 'City',
                'name' => 'Guarapuava',
            ],
            'sameAs' => array_values(array_filter([
                $store->resolvedInstagramUrl(),
                $store->resolvedFacebookUrl(),
            ])),
        ]);
    @endphp
    <script type="application/ld+json">{!! json_encode($webSiteSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
    <script type="application/ld+json">{!! json_encode($autoDealerSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>

    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <x-analytics-scripts />
</head>
<body class="bg-slate-50 text-slate-900 antialiased flex flex-col min-h-screen">
    <header class="bg-white/95 backdrop-blur-md text-slate-800 border-b border-slate-200/80 sticky top-0 z-40">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-20 flex items-center justify-between gap-4">
            <a href="{{ route('catalog.index') }}" class="flex items-center gap-3 group focus:outline-none shrink-0">
                @if($logoAsset)
                    <img src="{{ $logoAsset }}"
                         alt="{{ $storeName }}"
                         class="h-12 sm:h-14 w-auto object-contain transition-transform duration-200 group-hover:scale-[1.02]">
                @else
                    <div class="flex items-center gap-2.5">
                        <svg class="h-11 w-14 shrink-0" viewBox="0 0 96 68" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                            <defs>
                                <linearGradient id="tobiasBlue" x1="8" y1="10" x2="72" y2="54" gradientUnits="userSpaceOnUse">
                                    <stop offset="0%" stop-color="#0044E5"/>
                                    <stop offset="100%" stop-color="#002380"/>
                                </linearGradient>
                                <linearGradient id="tobiasOrange" x1="22" y1="60" x2="68" y2="26" gradientUnits="userSpaceOnUse">
                                    <stop offset="0%" stop-color="#EA580C"/>
                                    <stop offset="100%" stop-color="#FB923C"/>
                                </linearGradient>
                            </defs>
                            <path d="M8 21C22 10 49 10 74 11L60 22H42L33 41C28 42 23 44 19 46L31 22H17C13 22 10 23 8 25V21Z" fill="url(#tobiasBlue)"/>
                            <path d="M10 57C18 45 30 37 45 34L43 37C31 40 21 47 15 58L10 57Z" fill="url(#tobiasBlue)"/>
                            <path d="M18 59C25 48 35 42 47 39L46 41C36 44 27 50 22 60L18 59Z" fill="url(#tobiasBlue)"/>
                            <path d="M25 61C31 50 42 43 56 41L53 34L71 41L58 55L56 47C44 49 35 55 30 63L25 61Z" fill="url(#tobiasOrange)"/>
                        </svg>
                        <div class="leading-none">
                            <span class="block text-2xl font-black italic tracking-tight text-[#0033B3] uppercase">{{ $nameParts[0] }}</span>
                            @if(!empty($nameParts[1]))
                                <span class="block text-xs font-extrabold italic tracking-[0.26em] text-orange-500 uppercase mt-0.5">{{ $nameParts[1] }}</span>
                            @endif
                        </div>
                    </div>
                @endif
            </a>

            <nav class="flex items-center gap-4 sm:gap-7 text-sm font-semibold text-slate-600">
                <a href="{{ route('catalog.index') }}#estoque" class="hover:text-[#0033B3] transition">Estoque</a>
                <a href="{{ route('catalog.index') }}#vender-carro" class="hidden md:inline hover:text-[#0033B3] transition">Venda seu Carro</a>
                <a href="{{ route('catalog.index') }}#localizacao" class="hover:text-[#0033B3] transition">Localização</a>
                <a href="{{ \App\Support\StoreContact::whatsappUrl('Olá! Vim pelo site da '.$storeName.' e gostaria de atendimento.') }}"
                   data-track-event="whatsapp_click"
                   target="_blank"
                   rel="noopener noreferrer"
                   class="hidden sm:inline-flex items-center gap-1.5 bg-orange-500 hover:bg-orange-600 text-white text-xs font-bold px-4 py-2 rounded-lg shadow-sm transition">
                    <span>WhatsApp</span>
                </a>
                <a href="/admin" class="text-slate-400 hover:text-slate-700 text-xs border border-slate-200 hover:border-slate-300 px-3 py-1.5 rounded-lg transition">
                    Área Restrita
                </a>
            </nav>
        </div>
    </header>

    <main class="flex-1">
        @yield('content')
    </main>

    <footer class="bg-white text-slate-600 mt-16 border-t border-slate-200">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 grid grid-cols-1 md:grid-cols-3 gap-8 text-sm">
            <div>
                @if($logoAsset)
                    <img src="{{ $logoAsset }}" alt="{{ $storeName }}" class="h-11 w-auto object-contain">
                @else
                    <div class="inline-flex items-center gap-1.5 font-black italic text-lg tracking-tight uppercase">
                        <span class="text-[#0033B3]">{{ $nameParts[0] }}</span>
                        @if(!empty($nameParts[1]))
                            <span class="text-orange-500">{{ $nameParts[1] }}</span>
                        @endif
                    </div>
                @endif
                <p class="mt-3 text-slate-500 leading-relaxed">
                    {{ $store->tagline ?: 'Seminovos selecionados com procedência, transparência e agilidade em cada negociação.' }}
                </p>
                @if($store->resolvedInstagramUrl() || $store->resolvedFacebookUrl())
                    <div class="mt-4 flex items-center gap-4 text-xs font-semibold">
                        @if($store->resolvedInstagramUrl())
                            <a href="{{ $store->resolvedInstagramUrl() }}" target="_blank" rel="noopener noreferrer" class="text-[#0033B3] hover:text-orange-500 transition underline">Instagram</a>
                        @endif
                        @if($store->resolvedFacebookUrl())
                            <a href="{{ $store->resolvedFacebookUrl() }}" target="_blank" rel="noopener noreferrer" class="text-[#0033B3] hover:text-orange-500 transition underline">Facebook</a>
                        @endif
                    </div>
                @endif
            </div>

            <div class="space-y-2">
                <h3 class="text-slate-900 font-bold uppercase tracking-wider text-xs">Atendimento &amp; Localização</h3>
                @if($store->fullAddress())
                    <p class="text-slate-600">{{ $store->fullAddress() }}</p>
                @endif
                @if($store->hours)
                    <p class="text-slate-500">{{ $store->hours }}</p>
                @endif
                @if($store->phone)
                    <p class="text-slate-800 font-semibold">Telefone: {{ $store->phone }}</p>
                @endif
                @if($store->email)
                    <p class="text-slate-600">E-mail: {{ $store->email }}</p>
                @endif
            </div>

            <div class="flex flex-col items-start md:items-end justify-between gap-4">
                <div class="flex flex-wrap gap-2">
                    @if($store->resolvedMapsUrl())
                        <a href="{{ $store->resolvedMapsUrl() }}"
                           target="_blank"
                           rel="noopener noreferrer"
                           class="inline-flex items-center gap-2 bg-slate-100 hover:bg-slate-200 text-slate-800 font-semibold px-4 py-2.5 rounded-xl border border-slate-200 transition">
                            <span>Como Chegar</span>
                        </a>
                    @endif
                    <a href="{{ \App\Support\StoreContact::whatsappUrl('Olá! Vim pelo site da '.$storeName.' e gostaria de atendimento.') }}"
                       data-track-event="whatsapp_click"
                       target="_blank"
                       rel="noopener noreferrer"
                       class="inline-flex items-center gap-2 bg-emerald-600 hover:bg-emerald-500 text-white font-semibold px-5 py-2.5 rounded-xl shadow-sm transition">
                        <span>Chamar no WhatsApp</span>
                    </a>
                </div>
                <p class="text-xs text-slate-400">
                    &copy; {{ date('Y') }} {{ $storeName }}. Todos os direitos reservados.
                </p>
            </div>
        </div>
    </footer>
</body>
</html>
