<x-filament-panels::page>
    @php
        $data = $this->getAnalyticsData();
        $cur = $data['current'];
        $deltas = $data['deltas'];
        $periodLabels = [
            '1' => 'Hoje',
            '7' => 'Últimos 7 dias',
            '30' => 'Últimos 30 dias',
            '90' => 'Últimos 90 dias',
        ];
    @endphp

    <div class="space-y-6">
        {{-- Barra de Filtro de Período --}}
        <div class="flex flex-wrap items-center justify-between gap-4 rounded-xl bg-white p-4 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
            <div class="flex flex-wrap items-center gap-2">
                <span class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400 mr-1">
                    Período:
                </span>
                @foreach($periodLabels as $key => $label)
                    <button
                        type="button"
                        wire:click="setPeriod('{{ $key }}')"
                        class="rounded-lg px-3 py-1.5 text-xs font-bold transition {{ $period === $key
                            ? 'bg-amber-500 text-gray-950 shadow-xs'
                            : 'bg-gray-100 text-gray-700 hover:bg-gray-200 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700' }}"
                    >
                        {{ $label }}
                    </button>
                @endforeach
            </div>

            <div class="flex items-center gap-3 text-xs text-gray-500 dark:text-gray-400">
                <span>Atualizado às <strong>{{ $data['generatedAt'] }}</strong></span>
                <button
                    type="button"
                    wire:click="refreshAnalytics"
                    class="inline-flex items-center gap-1 rounded-lg border border-gray-200 px-2.5 py-1.5 font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-200 dark:hover:bg-gray-800"
                >
                    <x-heroicon-m-arrow-path class="h-3.5 w-3.5" />
                    <span>Recalcular</span>
                </button>
            </div>
        </div>

        {{-- 1. Cards do Funil de Conversão --}}
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            {{-- Visitantes Únicos --}}
            <div class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-gray-500 dark:text-gray-400">1. Visitantes Únicos</span>
                    <x-heroicon-o-users class="h-5 w-5 text-primary-500" />
                </div>
                <div class="mt-2 flex items-baseline gap-2">
                    <span class="text-3xl font-extrabold text-gray-950 dark:text-white">
                        {{ number_format($cur['unique_visitors'], 0, ',', '.') }}
                    </span>
                    @if($deltas['visitors'] !== null)
                        <span class="text-xs font-bold {{ $deltas['visitors'] >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                            {{ $deltas['visitors'] >= 0 ? '+' : '' }}{{ number_format($deltas['visitors'], 1, ',', '.') }}%
                        </span>
                    @endif
                </div>
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Sessões reais identificadas no site</p>
            </div>

            {{-- Visualizações de Veículos --}}
            <div class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-gray-500 dark:text-gray-400">2. Anúncios Abertos</span>
                    <x-heroicon-o-eye class="h-5 w-5 text-sky-500" />
                </div>
                <div class="mt-2 flex items-baseline gap-2">
                    <span class="text-3xl font-extrabold text-gray-950 dark:text-white">
                        {{ number_format($cur['vehicle_views'], 0, ',', '.') }}
                    </span>
                    @if($deltas['views'] !== null)
                        <span class="text-xs font-bold {{ $deltas['views'] >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                            {{ $deltas['views'] >= 0 ? '+' : '' }}{{ number_format($deltas['views'], 1, ',', '.') }}%
                        </span>
                    @endif
                </div>
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                    Média de <strong>{{ $cur['unique_visitors'] > 0 ? number_format($cur['vehicle_views'] / $cur['unique_visitors'], 1, ',', '.') : '0,0' }}</strong> carros/visitante
                </p>
            </div>

            {{-- Simulações de Financiamento --}}
            <div class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-gray-500 dark:text-gray-400">3. Simulações de Parcela</span>
                    <x-heroicon-o-calculator class="h-5 w-5 text-amber-500" />
                </div>
                <div class="mt-2 flex items-baseline gap-2">
                    <span class="text-3xl font-extrabold text-gray-950 dark:text-white">
                        {{ number_format($cur['simulations'], 0, ',', '.') }}
                    </span>
                    @if($deltas['simulations'] !== null)
                        <span class="text-xs font-bold {{ $deltas['simulations'] >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                            {{ $deltas['simulations'] >= 0 ? '+' : '' }}{{ number_format($deltas['simulations'], 1, ',', '.') }}%
                        </span>
                    @endif
                </div>
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                    <strong>{{ number_format($cur['sim_rate'], 1, ',', '.') }}%</strong> dos anúncios abertos simularam
                </p>
            </div>

            {{-- Contatos Iniciados (WhatsApp + Propostas) --}}
            <div class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-gray-500 dark:text-gray-400">4. Contatos & Leads</span>
                    <x-heroicon-o-chat-bubble-left-right class="h-5 w-5 text-emerald-500" />
                </div>
                <div class="mt-2 flex items-baseline gap-2">
                    <span class="text-3xl font-extrabold text-gray-950 dark:text-white">
                        {{ number_format($cur['total_contacts'], 0, ',', '.') }}
                    </span>
                    @if($deltas['contacts'] !== null)
                        <span class="text-xs font-bold {{ $deltas['contacts'] >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                            {{ $deltas['contacts'] >= 0 ? '+' : '' }}{{ number_format($deltas['contacts'], 1, ',', '.') }}%
                        </span>
                    @endif
                </div>
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                    {{ $cur['whatsapp_clicks'] }} WhatsApp + {{ $cur['form_leads'] }} propostas (<strong>{{ number_format($cur['conversion_rate'], 1, ',', '.') }}%</strong> conv.)
                </p>
            </div>
        </div>

        {{-- 2. Gráficos: Evolução Diária & Horários de Pico --}}
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            {{-- Evolução Diária --}}
            <div class="lg:col-span-2 rounded-xl bg-white p-5 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
                <div class="flex items-center justify-between mb-4">
                    <div>
                        <h3 class="text-sm font-bold text-gray-950 dark:text-white">Evolução Diária de Visualizações & Contatos</h3>
                        <p class="text-xs text-gray-500 dark:text-gray-400">Acompanhe o ritmo de interesse ao longo do período selecionado</p>
                    </div>
                    <div class="flex items-center gap-3 text-[11px] font-semibold">
                        <span class="inline-flex items-center gap-1 text-sky-600"><span class="h-2.5 w-2.5 rounded-xs bg-sky-500"></span> Views</span>
                        <span class="inline-flex items-center gap-1 text-emerald-600"><span class="h-2.5 w-2.5 rounded-xs bg-emerald-500"></span> WhatsApp</span>
                    </div>
                </div>

                <div class="flex h-44 items-end gap-1 pt-4 border-b border-gray-100 dark:border-gray-800 overflow-x-auto">
                    @foreach($data['dailySeries'] as $day)
                        @php
                            $viewHeight = max(4, (int) round(($day['views'] / $data['maxDailyViews']) * 130));
                            $contactHeight = $day['contacts'] > 0 ? max(6, (int) round(($day['contacts'] / $data['maxDailyViews']) * 130)) : 0;
                        @endphp
                        <div class="group relative flex flex-1 min-w-[14px] flex-col items-center justify-end gap-0.5" title="{{ $day['date'] }}: {{ $day['views'] }} views, {{ $day['simulations'] }} simulações, {{ $day['contacts'] }} contatos">
                            @if($contactHeight > 0)
                                <div class="w-full max-w-[16px] rounded-t-xs bg-emerald-500" style="height: {{ $contactHeight }}px"></div>
                            @endif
                            <div class="w-full max-w-[16px] rounded-t-xs bg-sky-500/85 group-hover:bg-sky-600 transition" style="height: {{ $viewHeight }}px"></div>
                        </div>
                    @endforeach
                </div>
                <div class="mt-2 flex justify-between text-[10px] text-gray-400">
                    <span>{{ $data['dailySeries'][0]['date'] ?? '' }}</span>
                    <span>{{ $data['dailySeries'][intdiv(count($data['dailySeries']), 2)]['date'] ?? '' }}</span>
                    <span>{{ end($data['dailySeries'])['date'] ?? '' }}</span>
                </div>
            </div>

            {{-- Horários de Pico --}}
            <div class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
                <h3 class="text-sm font-bold text-gray-950 dark:text-white">Horários de Pico (00h–23h)</h3>
                <p class="text-xs text-gray-500 dark:text-gray-400 mb-4">Melhores horários para resposta rápida no WhatsApp</p>

                <div class="flex h-44 items-end gap-1 pt-4 border-b border-gray-100 dark:border-gray-800">
                    @foreach($data['hourlyCounts'] as $hour => $count)
                        @php
                            $barHeight = max(4, (int) round(($count / $data['maxHourlyCount']) * 130));
                            $isPeak = $count > 0 && $count >= ($data['maxHourlyCount'] * 0.75);
                        @endphp
                        <div class="flex flex-1 flex-col items-center justify-end" title="{{ str_pad((string)$hour, 2, '0', STR_PAD_LEFT) }}h: {{ $count }} acessos">
                            <div class="w-full rounded-t-xs {{ $isPeak ? 'bg-amber-500' : 'bg-gray-300 dark:bg-gray-700' }}" style="height: {{ $barHeight }}px"></div>
                        </div>
                    @endforeach
                </div>
                <div class="mt-2 flex justify-between text-[10px] text-gray-400">
                    <span>00h</span>
                    <span>06h</span>
                    <span>12h</span>
                    <span>18h</span>
                    <span>23h</span>
                </div>
            </div>
        </div>

        {{-- 3. Alertas Comerciais: Vitrine Quente & Estoque Invisível --}}
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            {{-- Vitrine Quente (Muitas visitas, zero leads) --}}
            <div class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-amber-500/30 dark:bg-gray-900">
                <div class="flex items-center gap-2">
                    <x-heroicon-o-fire class="h-5 w-5 text-amber-500" />
                    <div>
                        <h3 class="text-sm font-bold text-gray-950 dark:text-white">Vitrine Quente (Muita atenção, zero contato)</h3>
                        <p class="text-xs text-gray-500 dark:text-gray-400">Carros muito visitados/simulados sem nenhum lead — revise preço ou fotos</p>
                    </div>
                </div>

                @if($data['hotWithoutLeads']->isEmpty())
                    <p class="mt-4 rounded-lg bg-gray-50 p-3 text-xs text-gray-500 dark:bg-gray-800/60 dark:text-gray-400">
                        Nenhum veículo travado no momento. Todos os anúncios mais visitados já geraram contato!
                    </p>
                @else
                    <div class="mt-4 divide-y divide-gray-100 dark:divide-gray-800">
                        @foreach($data['hotWithoutLeads'] as $car)
                            <div class="flex items-center justify-between py-2.5 text-xs">
                                <div>
                                    <a href="{{ $car['edit_url'] }}" class="font-bold text-gray-900 hover:text-amber-600 dark:text-white">
                                        {{ $car['title'] }} ({{ $car['year'] }})
                                    </a>
                                    <p class="text-[11px] text-gray-500">
                                        R$ {{ number_format($car['price'], 2, ',', '.') }} • {{ $car['days_in_stock'] }} dias em estoque
                                    </p>
                                </div>
                                <div class="flex items-center gap-2">
                                    <span class="rounded-md bg-sky-50 px-2 py-1 font-bold text-sky-700 dark:bg-sky-950 dark:text-sky-300">
                                        {{ $car['views'] }} views
                                    </span>
                                    @if($car['simulations'] > 0)
                                        <span class="rounded-md bg-amber-50 px-2 py-1 font-bold text-amber-700 dark:bg-amber-950 dark:text-amber-300">
                                            {{ $car['simulations'] }} sim.
                                        </span>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- Estoque Invisível --}}
            <div class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
                <div class="flex items-center gap-2">
                    <x-heroicon-o-eye-slash class="h-5 w-5 text-gray-400" />
                    <div>
                        <h3 class="text-sm font-bold text-gray-950 dark:text-white">Estoque Invisível (+15 dias e poucas visitas)</h3>
                        <p class="text-xs text-gray-500 dark:text-gray-400">Candidatos para marcar como Destaque ou impulsionar no Instagram</p>
                    </div>
                </div>

                @if($data['lowVisibilityVehicles']->isEmpty())
                    <p class="mt-4 rounded-lg bg-gray-50 p-3 text-xs text-gray-500 dark:bg-gray-800/60 dark:text-gray-400">
                        Ótimo! Todo o estoque com mais de 15 dias está recebendo fluxo regular de visitas.
                    </p>
                @else
                    <div class="mt-4 divide-y divide-gray-100 dark:divide-gray-800">
                        @foreach($data['lowVisibilityVehicles'] as $car)
                            <div class="flex items-center justify-between py-2.5 text-xs">
                                <div>
                                    <a href="{{ $car['edit_url'] }}" class="font-bold text-gray-900 hover:text-amber-600 dark:text-white">
                                        {{ $car['title'] }} ({{ $car['year'] }})
                                    </a>
                                    <p class="text-[11px] text-gray-500">
                                        {{ $car['days_in_stock'] }} dias cadastrado • R$ {{ number_format($car['price'], 2, ',', '.') }}
                                    </p>
                                </div>
                                <span class="rounded-md bg-gray-100 px-2 py-1 font-bold text-gray-700 dark:bg-gray-800 dark:text-gray-300">
                                    {{ $car['views'] }} views
                                </span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        {{-- 4. Tabela Completa de Performance por Veículo --}}
        <div class="rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10 overflow-hidden">
            <div class="border-b border-gray-100 px-5 py-4 dark:border-gray-800">
                <h3 class="text-sm font-bold text-gray-950 dark:text-white">Desempenho por Veículo em Estoque</h3>
                <p class="text-xs text-gray-500 dark:text-gray-400">Ranking completo de visualizações, simulações de financiamento e conversão em leads</p>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-gray-50 text-[11px] font-bold uppercase tracking-wider text-gray-500 dark:bg-gray-800/60 dark:text-gray-400">
                        <tr>
                            <th class="px-5 py-3">Veículo</th>
                            <th class="px-4 py-3 text-right">Preço</th>
                            <th class="px-4 py-3 text-center">Views</th>
                            <th class="px-4 py-3 text-center">Simulações</th>
                            <th class="px-4 py-3 text-center">WhatsApp</th>
                            <th class="px-4 py-3 text-center">Propostas</th>
                            <th class="px-4 py-3 text-center">Conversão</th>
                            <th class="px-5 py-3 text-right">Ações</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @forelse($data['topVehicles'] as $car)
                            <tr class="hover:bg-gray-50/80 dark:hover:bg-gray-800/40">
                                <td class="px-5 py-3">
                                    <div class="font-bold text-gray-950 dark:text-white">{{ $car['title'] }}</div>
                                    <div class="text-[11px] text-gray-500">{{ $car['year'] }} • {{ $car['days_in_stock'] }}d em estoque</div>
                                </td>
                                <td class="px-4 py-3 text-right font-semibold text-gray-700 dark:text-gray-300">
                                    R$ {{ number_format($car['price'], 2, ',', '.') }}
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <span class="inline-flex rounded-full bg-sky-50 px-2.5 py-0.5 font-bold text-sky-700 dark:bg-sky-950 dark:text-sky-300">
                                        {{ $car['views'] }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <span class="inline-flex rounded-full bg-amber-50 px-2.5 py-0.5 font-bold text-amber-700 dark:bg-amber-950 dark:text-amber-300">
                                        {{ $car['simulations'] }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-center font-bold text-emerald-600">
                                    {{ $car['whatsapp'] }}
                                </td>
                                <td class="px-4 py-3 text-center font-bold text-primary-600">
                                    {{ $car['leads'] }}
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <span class="font-extrabold {{ $car['conversion'] >= 5 ? 'text-emerald-600' : 'text-gray-700 dark:text-gray-300' }}">
                                        {{ number_format($car['conversion'], 1, ',', '.') }}%
                                    </span>
                                </td>
                                <td class="px-5 py-3 text-right space-x-2">
                                    <a href="{{ $car['public_url'] }}" target="_blank" class="font-semibold text-gray-500 hover:text-gray-900 dark:hover:text-white">Ver</a>
                                    <a href="{{ $car['edit_url'] }}" class="font-bold text-amber-600 hover:text-amber-500">Editar</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-5 py-8 text-center text-gray-500">
                                    Nenhum veículo disponível em estoque para exibir no período.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-filament-panels::page>
