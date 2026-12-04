@php
    $store = \App\Models\StoreSetting::current();
    $facadeUrl = $store->facadePhotoUrl();
    $mapsUrl = $store->resolvedMapsUrl();
    $wazeUrl = $store->resolvedWazeUrl();
    $fullAddress = $store->fullAddress();
@endphp

@if($fullAddress !== '' || $facadeUrl !== null || $store->maps_embed_url)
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

                        @if($store->phone || $store->email)
                            <div>
                                <span class="block text-xs font-bold uppercase tracking-wider text-slate-400">Contato Direto</span>
                                @if($store->phone)
                                    <span class="text-slate-800 font-medium mt-0.5 block">{{ $store->phone }}</span>
                                @endif
                                @if($store->email)
                                    <span class="text-slate-600 text-xs block">{{ $store->email }}</span>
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

        @if($store->maps_embed_url)
            <div class="border-t border-slate-200 h-72 sm:h-80 w-full bg-slate-100">
                <iframe
                    src="{{ $store->maps_embed_url }}"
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
@endif
