@extends('layouts.public')

@section('title', 'Sobre Nós | ' . ($storeName ?? 'Tobias Veículos'))

@section('content')
    <section class="bg-slate-50 border-b border-slate-200 py-14 sm:py-20">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="max-w-3xl">
                <span class="inline-flex items-center rounded-full bg-blue-50 px-3 py-1 text-xs font-bold uppercase tracking-wider text-[#0033B3] border border-blue-100">
                    Sobre a Loja
                </span>
                <h1 class="mt-4 text-3xl sm:text-4xl font-extrabold text-slate-900 tracking-tight">
                    Conheça a equipe da {{ $storeName ?? 'Tobias Veículos' }}
                </h1>
                <p class="mt-4 text-base sm:text-lg text-slate-600 leading-relaxed">
                    Transparência, atendimento próximo e procedência garantida em cada veículo. Nossa equipe está pronta para ajudar você a encontrar o carro ideal com segurança e as melhores condições.
                </p>
            </div>
        </div>
    </section>

    <section class="py-14 sm:py-20">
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
@endsection
