@extends('layouts.public')

@section('title', 'Política de Privacidade | ' . ($storeName ?? 'Tobias Veículos'))

@section('content')
    <section class="bg-slate-50 border-b border-slate-200 py-12 sm:py-16">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
            <span class="inline-flex items-center rounded-full bg-blue-50 px-3 py-1 text-xs font-bold uppercase tracking-wider text-[#0033B3] border border-blue-100">
                Privacidade & LGPD
            </span>
            <h1 class="mt-4 text-3xl sm:text-4xl font-extrabold text-slate-900 tracking-tight">
                Política de Privacidade e Cookies
            </h1>
            <p class="mt-3 text-sm text-slate-500">
                Última atualização: {{ now()->format('d/m/Y') }}
            </p>
        </div>
    </section>

    <section class="py-12 sm:py-16 bg-white">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8 text-slate-700 leading-relaxed">
            <div>
                <h2 class="text-xl font-bold text-slate-900">1. Quais dados coletamos</h2>
                <p class="mt-2">
                    Quando você envia uma proposta ou solicita contato pelo site da <strong>{{ $storeName ?? 'Tobias Veículos' }}</strong>, podemos coletar nome, telefone/WhatsApp, e-mail e informações relacionadas ao veículo de interesse. Esses dados são usados exclusivamente para retornar o atendimento e apresentar condições de compra, troca ou financiamento.
                </p>
            </div>

            <div>
                <h2 class="text-xl font-bold text-slate-900">2. Como usamos cookies</h2>
                <ul class="mt-2 list-disc pl-5 space-y-2">
                    <li><strong>Cookies essenciais:</strong> necessários para manter o site funcionando com segurança (sessão e proteção contra envios indevidos em formulários).</li>
                    <li><strong>Cookies de análise (opcionais):</strong> utilizados via Google Analytics 4 e Microsoft Clarity apenas mediante o seu consentimento no banner de cookies, com o objetivo de entender quais páginas são mais acessadas e melhorar a navegação.</li>
                </ul>
            </div>

            <div>
                <h2 class="text-xl font-bold text-slate-900">3. Alterar ou remover sua preferência</h2>
                <p class="mt-2">
                    Você pode limpar os dados de navegação/cookies no seu navegador a qualquer momento para reexibir o banner e alterar sua escolha. Para solicitar atualização ou exclusão dos seus dados de contato, fale diretamente conosco pelo WhatsApp da loja.
                </p>
            </div>
        </div>
    </section>
@endsection
