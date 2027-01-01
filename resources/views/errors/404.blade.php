@extends('layouts.public')

@section('title', 'Página não encontrada | Tobias Veículos')
@section('description', 'A página que você procura não existe ou foi movida. Veja os veículos disponíveis no estoque da Tobias Veículos em Guarapuava - PR.')

@section('meta')
    <meta name="robots" content="noindex, follow">
@endsection

@section('content')
    <section class="mx-auto flex max-w-3xl flex-col items-center px-4 py-16 text-center sm:py-20">
        <img src="{{ asset('images/marciano.png') }}"
             alt="Marciano da Tobias Veículos dizendo que a página não foi encontrada"
             class="h-64 w-auto sm:h-80">
        <p class="mt-2 text-5xl font-black tracking-tight text-[#0033B3]">404</p>
        <h1 class="mt-4 text-2xl font-bold text-slate-900 sm:text-3xl">Ops! Nem o Marciano achou essa página</h1>
        <p class="mt-3 max-w-xl text-slate-600">
            O endereço que você acessou não existe ou foi movido — pode ser um veículo que já foi vendido.
            Que tal dar uma olhada no que está disponível agora?
        </p>
        <div class="mt-8 flex flex-wrap items-center justify-center gap-3">
            <a href="{{ route('catalog.index') }}#estoque"
               class="inline-flex items-center gap-2 rounded-xl bg-[#0033B3] px-6 py-3 text-sm font-bold text-white shadow-sm transition hover:bg-[#002a94]">
                Ver veículos em estoque
            </a>
            <a href="{{ route('catalog.index') }}"
               class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-6 py-3 text-sm font-semibold text-slate-700 transition hover:border-slate-300 hover:text-slate-900">
                Voltar para a página inicial
            </a>
        </div>
    </section>
@endsection
