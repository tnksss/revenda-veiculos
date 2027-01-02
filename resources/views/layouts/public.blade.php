@php
    $store = \App\Models\StoreSetting::current();
    $storeName = $store->name ?: 'Tobias Veículos';
    $nameParts = explode(' ', trim($storeName), 2);
    $pageTitle = trim($__env->yieldContent('title')) ?: ($storeName . ' | Loja de Veículos e Seminovos em Guarapuava - PR');
    $pageDescription = trim($__env->yieldContent('description')) ?: ($storeName . ' é sua loja de veículos em Guarapuava - PR. Seminovos e usados selecionados com procedência verificada, financiamento facilitado e avaliação do seu usado.');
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
            'description' => $pageDescription,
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
                         class="h-14 sm:h-20 w-auto object-contain transition-transform duration-200 group-hover:scale-[1.02]">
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

            <nav class="hidden md:flex items-center gap-7 text-sm font-semibold text-slate-600">
                <a href="{{ route('catalog.index') }}#estoque" class="hover:text-[#0033B3] transition">Estoque</a>
                <a href="{{ route('catalog.index') }}#vender-carro" class="hover:text-[#0033B3] transition">Venda seu Carro</a>
                <a href="{{ route('pages.about') }}" class="hover:text-[#0033B3] transition">Sobre</a>
                <a href="{{ route('catalog.index') }}#localizacao" class="hover:text-[#0033B3] transition">Localização</a>
                <a href="{{ \App\Support\StoreContact::whatsappUrl('Olá! Vim pelo site da '.$storeName.' e gostaria de atendimento.') }}"
                   data-track-event="whatsapp_click"
                   target="_blank"
                   rel="noopener noreferrer"
                   class="inline-flex items-center gap-1.5 bg-[#25D366] hover:bg-[#1ebe57] text-white text-xs font-bold px-4 py-2 rounded-lg shadow-sm transition">
                    <span>WhatsApp</span>
                </a>
                <a href="/admin" class="text-slate-400 hover:text-slate-700 text-xs border border-slate-200 hover:border-slate-300 px-3 py-1.5 rounded-lg transition">
                    Área Restrita
                </a>
            </nav>

            <div x-data="{ open: false }" class="md:hidden">
                <button type="button" @click="open = !open" :aria-expanded="open.toString()" aria-label="Abrir menu"
                        class="inline-flex items-center justify-center rounded-lg border border-slate-200 p-2.5 text-slate-700 transition hover:border-slate-300">
                    <svg x-show="!open" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" d="M4 7h16M4 12h16M4 17h16"/></svg>
                    <svg x-show="open" x-cloak class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" d="M6 6l12 12M18 6L6 18"/></svg>
                </button>
                <div x-show="open" x-cloak @click.outside="open = false"
                     class="absolute inset-x-0 top-full border-b border-slate-200 bg-white shadow-lg">
                    <nav class="flex flex-col gap-1 px-4 py-3 text-sm font-semibold text-slate-700">
                        <a href="{{ route('catalog.index') }}#estoque" @click="open = false" class="rounded-lg px-3 py-2.5 hover:bg-slate-50 hover:text-[#0033B3]">Estoque</a>
                        <a href="{{ route('catalog.index') }}#vender-carro" @click="open = false" class="rounded-lg px-3 py-2.5 hover:bg-slate-50 hover:text-[#0033B3]">Venda seu Carro</a>
                        <a href="{{ route('pages.about') }}" @click="open = false" class="rounded-lg px-3 py-2.5 hover:bg-slate-50 hover:text-[#0033B3]">Sobre</a>
                        <a href="{{ route('catalog.index') }}#localizacao" @click="open = false" class="rounded-lg px-3 py-2.5 hover:bg-slate-50 hover:text-[#0033B3]">Localização</a>
                        <a href="{{ \App\Support\StoreContact::whatsappUrl('Olá! Vim pelo site da '.$storeName.' e gostaria de atendimento.') }}"
                           data-track-event="whatsapp_click" target="_blank" rel="noopener noreferrer"
                           class="rounded-lg px-3 py-2.5 text-[#128C4B] hover:bg-slate-50">WhatsApp</a>
                        <a href="/admin" class="rounded-lg px-3 py-2.5 text-slate-400 hover:bg-slate-50">Área Restrita</a>
                    </nav>
                </div>
            </div>
        </div>
    </header>

    <main class="flex-1">
        @yield('content')
    </main>

    <footer class="bg-white text-slate-600 mt-16 border-t border-slate-200">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 grid grid-cols-1 md:grid-cols-3 gap-8 text-sm">
            <div>
                @if($logoAsset)
                    <img src="{{ $logoAsset }}" alt="{{ $storeName }}" class="h-14 w-auto object-contain">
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
                            <a href="{{ $store->resolvedInstagramUrl() }}" target="_blank" rel="noopener noreferrer" aria-label="Instagram" title="Instagram" class="inline-flex items-center justify-center w-9 h-9 rounded-full bg-slate-100 text-[#E4405F] hover:bg-[#E4405F] hover:text-white transition">
                                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98-1.281-.059-1.69-.073-4.949-.073zm0 5.838c-3.403 0-6.162 2.759-6.162 6.162s2.759 6.163 6.162 6.163 6.162-2.759 6.162-6.163c0-3.403-2.759-6.162-6.162-6.162zm0 10.162c-2.209 0-4-1.79-4-4 0-2.209 1.791-4 4-4s4 1.791 4 4c0 2.21-1.791 4-4 4zm6.406-11.845c-.796 0-1.441.645-1.441 1.44s.645 1.44 1.441 1.44c.795 0 1.439-.645 1.439-1.44s-.644-1.44-1.439-1.44z"/></svg>
                            </a>
                        @endif
                        @if($store->resolvedFacebookUrl())
                            <a href="{{ $store->resolvedFacebookUrl() }}" target="_blank" rel="noopener noreferrer" aria-label="Facebook" title="Facebook" class="inline-flex items-center justify-center w-9 h-9 rounded-full bg-slate-100 text-[#1877F2] hover:bg-[#1877F2] hover:text-white transition">
                                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/></svg>
                            </a>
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
                       class="inline-flex items-center gap-2 bg-[#25D366] hover:bg-[#1ebe57] text-white font-semibold px-5 py-2.5 rounded-xl shadow-sm transition">
                        <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12.031 6.172c-3.181 0-5.767 2.586-5.768 5.766-.001 1.298.38 2.27 1.019 3.287l-.582 2.128 2.182-.573c.978.58 1.911.928 3.145.929 3.178 0 5.767-2.587 5.768-5.766.001-3.187-2.575-5.77-5.764-5.771zm3.392 8.244c-.144.405-.837.774-1.17.824-.299.045-.677.063-1.092-.069-.252-.08-.575-.187-.988-.365-1.739-.751-2.874-2.502-2.961-2.617-.087-.116-.708-.94-.708-1.793s.448-1.273.607-1.446c.159-.173.346-.217.462-.217l.332.006c.106.005.249-.04.39.298.144.347.491 1.2.534 1.287.043.087.072.188.014.304-.058.116-.087.188-.173.289l-.26.304c-.087.086-.177.18-.076.354.101.174.449.741.964 1.201.662.591 1.221.774 1.394.86s.274.072.376-.043c.101-.116.433-.506.549-.68.116-.173.231-.145.39-.087s1.011.477 1.184.564.289.13.332.202c.045.072.045.419-.1.824zm-3.423-14.416c-6.627 0-12 5.373-12 12 0 2.159.572 4.186 1.568 5.939l-1.568 5.729 5.862-1.537c1.693.923 3.633 1.448 5.696 1.448 6.627 0 12-5.373 12-12s-5.373-12-12-12zm0 22c-1.855 0-3.597-.499-5.106-1.368l-.366-.217-3.796.995 1.013-3.702-.238-.379c-.957-1.523-1.463-3.286-1.463-5.111 0-5.514 4.486-10 10-10s10 4.486 10 10-4.486 10-10 10z"/></svg>
                        <span>Chamar no WhatsApp</span>
                    </a>
                </div>
                <p class="text-xs text-slate-400">
                    &copy; {{ date('Y') }} {{ $storeName }}. Todos os direitos reservados.
                    <a href="{{ route('pages.privacy') }}" class="underline hover:text-slate-600 transition">Política de Privacidade</a>
                </p>
            </div>
        </div>
    </footer>
    <x-whatsapp-float />
    <x-cookie-banner />
</body>
</html>
