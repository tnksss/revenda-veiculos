@php
    $store = \App\Models\StoreSetting::current();
    $facadeUrl = $store->facadePhotoUrl();
    $mapsUrl = $store->resolvedMapsUrl();
    $wazeUrl = $store->resolvedWazeUrl();
    $embedUrl = $store->resolvedMapsEmbedUrl();
    $instagramUrl = $store->resolvedInstagramUrl();
    $facebookUrl = $store->resolvedFacebookUrl();
    $fullAddress = $store->fullAddress();
@endphp

<section id="localizacao" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-16 scroll-mt-24">
    <div class="bg-white rounded-3xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="grid grid-cols-1 {{ $facadeUrl ? 'lg:grid-cols-12' : 'lg:grid-cols-1' }}">
            @if($facadeUrl)
                <div class="lg:col-span-5 relative min-h-[260px] sm:min-h-[340px] bg-slate-900">
                    <img
                        src="{{ $facadeUrl }}"
                        alt="Fachada {{ $store->name }}"
                        class="w-full h-full object-cover"
                        loading="lazy"
                    >
                    <div class="absolute inset-0 bg-gradient-to-t from-slate-950/80 via-slate-950/20 to-transparent"></div>
                    <div class="absolute bottom-4 left-4 right-4 text-white">
                        <span class="inline-block bg-amber-500 text-slate-950 text-[11px] font-black uppercase tracking-wider px-2.5 py-1 rounded-md">
                            Showroom Presencial
                        </span>
                        <p class="font-bold text-lg mt-1.5">{{ $store->name }}</p>
                    </div>
                </div>
            @endif

            <div class="{{ $facadeUrl ? 'lg:col-span-7' : '' }} p-6 sm:p-10 flex flex-col justify-between gap-6">
                <div>
                    <div class="inline-flex items-center gap-2 text-amber-600 font-bold text-xs uppercase tracking-wider">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z" />
                        </svg>
                        <span>Localização &amp; Atendimento</span>
                    </div>

                    <h2 class="text-2xl sm:text-3xl font-black text-slate-900 mt-1">
                        Venha conhecer nosso estoque de perto
                    </h2>

                    @if($fullAddress !== '')
                        <p class="mt-3 text-base sm:text-lg font-medium text-slate-700 leading-relaxed">
                            {{ $fullAddress }}
                        </p>
                    @endif

                    <div class="mt-5 grid grid-cols-1 sm:grid-cols-2 gap-4 pt-5 border-t border-slate-100 text-sm">
                        @if($store->hours)
                            <div>
                                <span class="block text-xs font-bold uppercase tracking-wider text-slate-400">Horário de Funcionamento</span>
                                <span class="text-slate-800 font-medium mt-0.5 block">{{ $store->hours }}</span>
                            </div>
                        @endif

                        @if($store->phone || $store->email || $instagramUrl || $facebookUrl)
                            <div>
                                <span class="block text-xs font-bold uppercase tracking-wider text-slate-400">Contato &amp; Redes Sociais</span>
                                @if($store->phone)
                                    <span class="text-slate-800 font-medium mt-0.5 block">{{ $store->phone }}</span>
                                @endif
                                @if($store->email)
                                    <span class="text-slate-600 text-xs block">{{ $store->email }}</span>
                                @endif

                                @if($instagramUrl || $facebookUrl)
                                    <div class="mt-2.5 flex flex-wrap items-center gap-2">
                                        @if($instagramUrl)
                                            <a href="{{ $instagramUrl }}"
                                               target="_blank"
                                               rel="noopener noreferrer"
                                               class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-slate-50 hover:bg-pink-50 hover:border-pink-200 hover:text-pink-700 px-3 py-1.5 text-xs font-semibold text-slate-700 transition">
                                                <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 24 24"><path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98-1.281-.059-1.69-.073-4.949-.073zm0 5.838c-3.403 0-6.162 2.759-6.162 6.162s2.759 6.163 6.162 6.163 6.162-2.759 6.162-6.163c0-3.403-2.759-6.162-6.162-6.162zm0 10.162c-2.209 0-4-1.79-4-4 0-2.209 1.791-4 4-4s4 1.791 4 4c0 2.21-1.791 4-4 4zm6.406-11.845c-.796 0-1.441.645-1.441 1.44s.645 1.44 1.441 1.44c.795 0 1.439-.645 1.439-1.44s-.644-1.44-1.439-1.44z"/></svg>
                                                <span>Instagram</span>
                                            </a>
                                        @endif

                                        @if($facebookUrl)
                                            <a href="{{ $facebookUrl }}"
                                               target="_blank"
                                               rel="noopener noreferrer"
                                               class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-slate-50 hover:bg-blue-50 hover:border-blue-200 hover:text-blue-700 px-3 py-1.5 text-xs font-semibold text-slate-700 transition">
                                                <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 24 24"><path d="M22.675 0h-21.35c-.732 0-1.325.593-1.325 1.325v21.351c0 .731.593 1.324 1.325 1.324h11.495v-9.294h-3.128v-3.622h3.128v-2.671c0-3.1 1.893-4.788 4.659-4.788 1.325 0 2.463.099 2.795.143v3.24l-1.918.001c-1.504 0-1.795.715-1.795 1.763v2.313h3.587l-.467 3.622h-3.12v9.293h6.116c.73 0 1.323-.593 1.323-1.325v-21.35c0-.732-.593-1.325-1.325-1.325z"/></svg>
                                                <span>Facebook</span>
                                            </a>
                                        @endif
                                    </div>
                                @endif
                            </div>
                        @endif
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-3 pt-2">
                    @if($mapsUrl)
                        <a href="{{ $mapsUrl }}"
                           target="_blank"
                           rel="noopener noreferrer"
                           class="inline-flex items-center gap-2 bg-slate-900 hover:bg-amber-500 hover:text-slate-950 text-white font-bold text-sm px-5 py-3 rounded-xl transition shadow-sm">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 6.75V15m6-6v8.25m.503 3.498l4.875-2.437c.381-.19.622-.58.622-1.006V4.82c0-.836-.88-1.38-1.628-1.006l-3.869 1.934c-.317.159-.69.159-1.006 0L9.503 3.252a1.125 1.125 0 00-1.006 0L3.622 5.689C3.24 5.88 3 6.27 3 6.695V19.18c0 .836.88 1.38 1.628 1.006l3.869-1.934c.317-.159.69-.159 1.006 0l4.994 2.497c.317.158.69.158 1.006 0z" />
                            </svg>
                            <span>Abrir no Google Maps</span>
                        </a>
                    @endif

                    @if($wazeUrl)
                        <a href="{{ $wazeUrl }}"
                           target="_blank"
                           rel="noopener noreferrer"
                           class="inline-flex items-center gap-2 bg-sky-600 hover:bg-sky-500 text-white font-bold text-sm px-5 py-3 rounded-xl transition shadow-sm">
                            <span>Traçar Rota no Waze</span>
                        </a>
                    @endif

                    <a href="{{ \App\Support\StoreContact::whatsappUrl('Olá! Vi o endereço no site e gostaria de agendar uma visita na loja.') }}"
                       data-track-event="whatsapp_click"
                       target="_blank"
                       rel="noopener noreferrer"
                       class="inline-flex items-center gap-2 bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-sm px-5 py-3 rounded-xl transition shadow-sm">
                        <span>Agendar Visita no WhatsApp</span>
                    </a>
                </div>
            </div>
        </div>

        @if($embedUrl)
            <div class="border-t border-slate-200 h-72 sm:h-80 w-full bg-slate-100">
                <iframe
                    src="{{ $embedUrl }}"
                    class="w-full h-full border-0"
                    allowfullscreen=""
                    loading="lazy"
                    referrerpolicy="no-referrer-when-downgrade"
                    title="Mapa de localização {{ $store->name }}"
                ></iframe>
            </div>
        @endif
    </div>
</section>
