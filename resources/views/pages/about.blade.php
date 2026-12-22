@extends('layouts.public')

@section('title', 'Sobre Nós | ' . ($storeName ?? 'Tobias Veículos'))

@section('content')
    {{-- Hero --}}
    <section class="bg-slate-50 border-b border-slate-200 py-14 sm:py-20">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="max-w-3xl">
                <span class="inline-flex items-center rounded-full bg-blue-50 px-3 py-1 text-xs font-bold uppercase tracking-wider text-[#0033B3] border border-blue-100">
                    Sobre a Loja
                </span>
                <h1 class="mt-4 text-3xl sm:text-4xl font-extrabold text-slate-900 tracking-tight">
                    Conheça a {{ $storeName ?? 'Tobias Veículos' }}
                </h1>
                <p class="mt-4 text-base sm:text-lg text-slate-600 leading-relaxed">
                    Transparência, atendimento próximo e procedência garantida em cada veículo. Trabalhamos com seminovos e usados selecionados para que você feche negócio com total tranquilidade.
                </p>
            </div>
        </div>
    </section>

    {{-- Nossa História + Diferenciais --}}
    <section class="py-14 sm:py-16 bg-white border-b border-slate-200">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid grid-cols-1 lg:grid-cols-12 gap-10 items-start">
            <div class="lg:col-span-5">
                <h2 class="text-2xl font-bold text-slate-900">Nossa história e compromisso</h2>
                <p class="mt-4 text-slate-600 leading-relaxed">
                    Acreditamos que comprar ou trocar de carro deve ser uma experiência simples, honesta e sem surpresas. Por isso, cada veículo do nosso estoque passa por uma criteriosa conferência antes de chegar até você.
                </p>
                <p class="mt-3 text-slate-600 leading-relaxed">
                    Da primeira conversa no WhatsApp até a entrega das chaves, nossa equipe acompanha cada detalhe — incluindo documentação, financiamento e avaliação justa do seu usado na troca.
                </p>
            </div>

            <div class="lg:col-span-7 grid grid-cols-1 sm:grid-cols-2 gap-5">
                <div class="rounded-2xl border border-slate-200 bg-slate-50 p-6">
                    <div class="w-10 h-10 rounded-xl bg-[#0033B3]/10 text-[#0033B3] flex items-center justify-center">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z" />
                        </svg>
                    </div>
                    <h3 class="mt-4 font-bold text-slate-900">Procedência Garantida</h3>
                    <p class="mt-1.5 text-sm text-slate-600 leading-relaxed">Veículos inspecionados e com documentação verificada para você comprar com segurança.</p>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-slate-50 p-6">
                    <div class="w-10 h-10 rounded-xl bg-orange-50 text-orange-600 flex items-center justify-center">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0 1 15.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 0 1 3 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 0 0-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 0 1-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 0 0 3 15h-.75M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm3 0h.008v.008H18V10.5Zm-12 0h.008v.008H6V10.5Z" />
                        </svg>
                    </div>
                    <h3 class="mt-4 font-bold text-slate-900">Financiamento Facilitado</h3>
                    <p class="mt-1.5 text-sm text-slate-600 leading-relaxed">Simulação rápida com as principais financeiras para encontrar parcelas que cabem no seu bolso.</p>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-slate-50 p-6">
                    <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M7.5 21 3 16.5m0 0L7.5 12M3 16.5h13.5m0-13.5L21 7.5m0 0L16.5 12M21 7.5H7.5" />
                        </svg>
                    </div>
                    <h3 class="mt-4 font-bold text-slate-900">Avaliação Justa na Troca</h3>
                    <p class="mt-1.5 text-sm text-slate-600 leading-relaxed">Recebemos seu veículo usado como parte do pagamento com avaliação transparente e ágil.</p>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-slate-50 p-6">
                    <div class="w-10 h-10 rounded-xl bg-blue-50 text-[#0033B3] flex items-center justify-center">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M18 18.72a9.094 9.094 0 0 0 3.741-.479 3 3 0 0 0-4.682-2.72m.94 3.198.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0 1 12 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 0 1 6 18.719m12 0a5.971 5.971 0 0 0-.941-3.197m0 0A5.995 5.995 0 0 0 12 12.75a5.995 5.995 0 0 0-5.058 2.772m0 0a3 3 0 0 0-4.681 2.72 8.986 8.986 0 0 0 3.74.477m.94-3.197a5.971 5.971 0 0 0-.94 3.197M15 6.75a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm6 3a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Zm-13.5 0a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Z" />
                        </svg>
                    </div>
                    <h3 class="mt-4 font-bold text-slate-900">Atendimento Direto</h3>
                    <p class="mt-1.5 text-sm text-slate-600 leading-relaxed">Fale diretamente com nossos consultores pelo WhatsApp ou visite a loja para um café.</p>
                </div>
            </div>
        </div>
    </section>

    {{-- Como funciona --}}
    <section class="py-12 bg-slate-50 border-b border-slate-200">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <h2 class="text-xl sm:text-2xl font-bold text-slate-900 text-center">Como funciona comprar conosco</h2>
            <div class="mt-8 grid grid-cols-1 md:grid-cols-3 gap-6">
                <div class="flex items-start gap-4 rounded-2xl bg-white border border-slate-200 p-5">
                    <span class="shrink-0 w-9 h-9 rounded-full bg-[#0033B3] text-white font-bold flex items-center justify-center text-sm">1</span>
                    <div>
                        <h3 class="font-bold text-slate-900">Escolha o veículo</h3>
                        <p class="mt-1 text-sm text-slate-600">Navegue pelo nosso estoque online e veja fotos, detalhes e condições.</p>
                    </div>
                </div>
                <div class="flex items-start gap-4 rounded-2xl bg-white border border-slate-200 p-5">
                    <span class="shrink-0 w-9 h-9 rounded-full bg-[#0033B3] text-white font-bold flex items-center justify-center text-sm">2</span>
                    <div>
                        <h3 class="font-bold text-slate-900">Simule ou avalie seu usado</h3>
                        <p class="mt-1 text-sm text-slate-600">Chame nossa equipe no WhatsApp para simular o financiamento ou avaliar a troca.</p>
                    </div>
                </div>
                <div class="flex items-start gap-4 rounded-2xl bg-white border border-slate-200 p-5">
                    <span class="shrink-0 w-9 h-9 rounded-full bg-[#0033B3] text-white font-bold flex items-center justify-center text-sm">3</span>
                    <div>
                        <h3 class="font-bold text-slate-900">Saia de carro novo</h3>
                        <p class="mt-1 text-sm text-slate-600">Cuidamos da burocracia para você retirar seu veículo com rapidez e segurança.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Equipe --}}
    <section class="py-14 sm:py-20 bg-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="mb-10">
                <h2 class="text-2xl font-bold text-slate-900">Nossa Equipe</h2>
                <p class="mt-1 text-sm text-slate-500">Administradores e consultores de vendas prontos para atender você.</p>
            </div>

            @if($team->isEmpty())
                <div class="rounded-2xl border border-dashed border-slate-300 bg-slate-50 p-10 text-center text-slate-500">
                    Nenhum integrante cadastrado no momento.
                </div>
            @else
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                    @foreach($team as $member)
                        @php
                            $photoUrl = $member->photoUrl();
                            $roleLabel = $member->isAdmin() ? 'Administrador' : 'Vendedor';
                            $cleanPhone = $member->phone ? preg_replace('/\D+/', '', $member->phone) : '';
                            if ($cleanPhone && ! str_starts_with($cleanPhone, '55')) {
                                $cleanPhone = '55' . $cleanPhone;
                            }
                        @endphp

                        <article class="group rounded-2xl border border-slate-200 bg-white p-6 shadow-sm hover:shadow-md transition flex flex-col items-center text-center">
                            @if($photoUrl)
                                <img src="{{ $photoUrl }}"
                                     alt="Foto de {{ $member->name }}"
                                     class="w-28 h-28 rounded-full object-cover border-4 border-slate-100 shadow-sm">
                            @else
                                <div class="w-28 h-28 rounded-full bg-[#0033B3]/10 text-[#0033B3] border-4 border-slate-100 flex items-center justify-center text-2xl font-extrabold shadow-sm">
                                    {{ $member->initials() }}
                                </div>
                            @endif

                            <h3 class="mt-4 text-lg font-bold text-slate-900">{{ $member->name }}</h3>

                            <span class="mt-1 inline-flex items-center rounded-full px-3 py-0.5 text-xs font-semibold {{ $member->isAdmin() ? 'bg-orange-50 text-orange-600 border border-orange-100' : 'bg-blue-50 text-[#0033B3] border border-blue-100' }}">
                                {{ $roleLabel }}
                            </span>

                            @if($cleanPhone)
                                <a href="https://wa.me/{{ $cleanPhone }}?text={{ rawurlencode('Olá ' . $member->name . '! Vim pela página Sobre do site e gostaria de atendimento.') }}"
                                   target="_blank"
                                   rel="noopener noreferrer"
                                   class="mt-5 inline-flex items-center justify-center gap-2 w-full bg-[#25D366] hover:bg-[#1ebe57] text-white text-sm font-semibold px-4 py-2.5 rounded-xl shadow-sm transition">
                                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12.031 6.172c-3.181 0-5.767 2.586-5.768 5.766-.001 1.298.38 2.27 1.019 3.287l-.582 2.128 2.182-.573c.978.58 1.911.928 3.145.929 3.178 0 5.767-2.587 5.768-5.766.001-3.187-2.575-5.77-5.764-5.771zm3.392 8.244c-.144.405-.837.774-1.17.824-.299.045-.677.063-1.092-.069-.252-.08-.575-.187-.988-.365-1.739-.751-2.874-2.502-2.961-2.617-.087-.116-.708-.94-.708-1.793s.448-1.273.607-1.446c.159-.173.346-.217.462-.217l.332.006c.106.005.249-.04.39.298.144.347.491 1.2.534 1.287.043.087.072.188.014.304-.058.116-.087.188-.173.289l-.26.304c-.087.086-.177.18-.076.354.101.174.449.741.964 1.201.662.591 1.221.774 1.394.86s.274.072.376-.043c.101-.116.433-.506.549-.68.116-.173.231-.145.39-.087s1.011.477 1.184.564.289.13.332.202c.045.072.045.419-.1.824zm-3.423-14.416c-6.627 0-12 5.373-12 12 0 2.159.572 4.186 1.568 5.939l-1.568 5.729 5.862-1.537c1.693.923 3.633 1.448 5.696 1.448 6.627 0 12-5.373 12-12s-5.373-12-12-12zm0 22c-1.855 0-3.597-.499-5.106-1.368l-.366-.217-3.796.995 1.013-3.702-.238-.379c-.957-1.523-1.463-3.286-1.463-5.111 0-5.514 4.486-10 10-10s10 4.486 10 10-4.486 10-10 10z"/></svg>
                                    <span>Falar com {{ explode(' ', $member->name)[0] }}</span>
                                </a>
                            @endif
                        </article>
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    {{-- CTA Final --}}
    <section class="py-12 sm:py-16 bg-slate-900 text-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col md:flex-row items-center justify-between gap-6">
            <div class="text-center md:text-left">
                <h2 class="text-2xl font-bold">Pronto para encontrar o seu próximo carro?</h2>
                <p class="mt-1 text-slate-300 text-sm sm:text-base">Confira nosso estoque atualizado ou fale agora com um consultor.</p>
            </div>
            <div class="flex flex-wrap items-center justify-center gap-3">
                <a href="{{ route('catalog.index') }}"
                   class="inline-flex items-center gap-2 bg-white hover:bg-slate-100 text-slate-900 font-semibold px-5 py-2.5 rounded-xl transition">
                    <span>Ver Estoque</span>
                </a>
                <a href="{{ \App\Support\StoreContact::whatsappUrl('Olá! Vim pela página Sobre do site da '.($storeName ?? 'Tobias Veículos').' e gostaria de atendimento.') }}"
                   data-track-event="whatsapp_click"
                   target="_blank"
                   rel="noopener noreferrer"
                   class="inline-flex items-center gap-2 bg-[#25D366] hover:bg-[#1ebe57] text-white font-semibold px-5 py-2.5 rounded-xl shadow-sm transition">
                    <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12.031 6.172c-3.181 0-5.767 2.586-5.768 5.766-.001 1.298.38 2.27 1.019 3.287l-.582 2.128 2.182-.573c.978.58 1.911.928 3.145.929 3.178 0 5.767-2.587 5.768-5.766.001-3.187-2.575-5.77-5.764-5.771zm3.392 8.244c-.144.405-.837.774-1.17.824-.299.045-.677.063-1.092-.069-.252-.08-.575-.187-.988-.365-1.739-.751-2.874-2.502-2.961-2.617-.087-.116-.708-.94-.708-1.793s.448-1.273.607-1.446c.159-.173.346-.217.462-.217l.332.006c.106.005.249-.04.39.298.144.347.491 1.2.534 1.287.043.087.072.188.014.304-.058.116-.087.188-.173.289l-.26.304c-.087.086-.177.18-.076.354.101.174.449.741.964 1.201.662.591 1.221.774 1.394.86s.274.072.376-.043c.101-.116.433-.506.549-.68.116-.173.231-.145.39-.087s1.011.477 1.184.564.289.13.332.202c.045.072.045.419-.1.824zm-3.423-14.416c-6.627 0-12 5.373-12 12 0 2.159.572 4.186 1.568 5.939l-1.568 5.729 5.862-1.537c1.693.923 3.633 1.448 5.696 1.448 6.627 0 12-5.373 12-12s-5.373-12-12-12zm0 22c-1.855 0-3.597-.499-5.106-1.368l-.366-.217-3.796.995 1.013-3.702-.238-.379c-.957-1.523-1.463-3.286-1.463-5.111 0-5.514 4.486-10 10-10s10 4.486 10 10-4.486 10-10 10z"/></svg>
                    <span>Falar no WhatsApp</span>
                </a>
            </div>
        </div>
    </section>
@endsection
