@php
    $banks = app(\App\Services\Financing\VehicleFinancingCalculator::class)->buildCatalogPayload($vehicle);
    $vehicleAge = $vehicle->year_model ? max(0, now()->year - (int) $vehicle->year_model) : 3;
    $availableTerms = $vehicleAge >= 10 ? [12, 24, 36, 48] : [12, 24, 36, 48, 60];
    $defaultTerm = $vehicleAge >= 10 ? 36 : 48;
@endphp

@if(!empty($banks) && (float) $vehicle->price > 0)
<div
    x-data="{
        price: {{ (float) $vehicle->price }},
        downPayment: Math.round({{ (float) $vehicle->price }} * 0.30),
        installments: {{ $defaultTerm }},
        terms: @js($availableTerms),
        banks: @js($banks),
        showBanks: false,
        tracked: false,
        get minDown() {
            return Math.round(this.price * 0.10);
        },
        get maxDown() {
            return Math.round(this.price * 0.85);
        },
        get downPercent() {
            return Math.round((this.downPayment / this.price) * 100);
        },
        calcBank(bank) {
            const down = Math.max(0, Math.min(this.maxDown, Number(this.downPayment) || 0));
            const n = Number(this.installments) || 48;
            const tac = Number(bank.tac_amount) || 890;
            const basePrincipal = Math.max(1000, (this.price - down) + tac);
            const i = (Number(bank.effective_rate) || 1.9) / 100;
            const factor = (i * Math.pow(1 + i, n)) / (Math.pow(1 + i, n) - 1);

            let iofRatio = 0.0038;
            let balanceRatio = 1.0;
            for (let m = 1; m <= n; m++) {
                const interestRatio = balanceRatio * i;
                const amortRatio = Math.max(0, factor - interestRatio);
                const days = Math.min(365, m * 30);
                iofRatio += amortRatio * 0.000082 * days;
                balanceRatio = Math.max(0, balanceRatio - amortRatio);
            }
            iofRatio = Math.min(0.0338, iofRatio);

            const iof = basePrincipal * iofRatio;
            const financed = basePrincipal + iof;
            const pmt = financed * factor;

            return {
                ...bank,
                pmt: pmt,
                financed: financed,
                iof: iof
            };
        },
        get results() {
            return this.banks.map(b => this.calcBank(b)).sort((a, b) => a.pmt - b.pmt);
        },
        get bestResult() {
            return this.results[0];
        },
        get medianResult() {
            const mid = Math.floor(this.results.length / 2);
            return this.results[mid] || this.results[0];
        },
        formatBRL(value) {
            return Number(value || 0).toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' });
        },
        trackInteraction() {
            if (this.tracked) return;
            this.tracked = true;
            if (typeof navigator.sendBeacon === 'function' && '{{ \Illuminate\Support\Facades\Route::has('track.event') ? route('track.event') : '' }}') {
                const blob = new Blob([JSON.stringify({
                    event_type: 'financing_simulate',
                    vehicle_id: {{ $vehicle->id }},
                    path: window.location.pathname
                })], { type: 'application/json' });
                navigator.sendBeacon('{{ \Illuminate\Support\Facades\Route::has('track.event') ? route('track.event') : '' }}', blob);
            }
        },
        applyToLeadForm() {
            this.trackInteraction();
            const checkbox = document.querySelector('input[name=\'wants_financing\']');
            if (checkbox) checkbox.checked = true;

            const textarea = document.querySelector('textarea[name=\'message\']');
            if (textarea) {
                const summary = `Olá! Fiz uma simulação no site: entrada de ${this.formatBRL(this.downPayment)} (${this.downPercent}%) em ${this.installments}x (parcela estimada de ${this.formatBRL(this.medianResult.pmt)}). Gostaria de consultar as condições reais para o meu CPF.`;
                textarea.value = summary;
            }

            const target = textarea || checkbox;
            if (target) {
                target.scrollIntoView({ behavior: 'smooth', block: 'center' });
                target.focus();
            }
        }
    }"
    class="mt-6 pt-6 border-t border-slate-200"
>
    <div class="flex items-center justify-between gap-2">
        <div>
            <span class="inline-flex items-center gap-1.5 text-[11px] font-extrabold uppercase tracking-wider text-amber-600">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v12m-3-2.818l.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                Simulador de Parcelas
            </span>
            <h3 class="text-base font-extrabold text-slate-900 mt-0.5">Simule seu financiamento</h3>
        </div>
        <span class="text-[10px] font-semibold bg-slate-100 text-slate-600 px-2 py-1 rounded-md">
            Taxas Open Finance
        </span>
    </div>

    <div class="mt-4 bg-slate-50 border border-slate-200/90 rounded-xl p-4 space-y-4">
        {{-- Entrada --}}
        <div>
            <div class="flex items-center justify-between text-xs mb-1.5">
                <label for="sim-down-payment" class="font-bold text-slate-700">Valor de Entrada</label>
                <span class="font-extrabold text-slate-900">
                    <span x-text="formatBRL(downPayment)"></span>
                    <span class="text-slate-400 font-semibold" x-text="`(${downPercent}%)`"></span>
                </span>
            </div>
            <input
                id="sim-down-payment"
                type="range"
                :min="minDown"
                :max="maxDown"
                step="500"
                x-model.number="downPayment"
                @input="trackInteraction()"
                class="w-full accent-amber-500 cursor-pointer h-2 bg-slate-200 rounded-lg"
            >
            <div class="flex justify-between text-[10px] text-slate-400 mt-1">
                <span x-text="formatBRL(minDown)"></span>
                <span x-text="formatBRL(maxDown)"></span>
            </div>
        </div>

        {{-- Prazo --}}
        <div>
            <span class="block text-xs font-bold text-slate-700 mb-1.5">Prazo (meses)</span>
            <div class="grid grid-cols-5 gap-1.5">
                <template x-for="term in terms" :key="term">
                    <button
                        type="button"
                        @click="installments = term; trackInteraction()"
                        :class="installments === term
                            ? 'bg-slate-900 text-white border-slate-900 shadow-xs'
                            : 'bg-white text-slate-700 border-slate-200 hover:border-amber-400'"
                        class="py-1.5 rounded-lg border text-xs font-extrabold transition cursor-pointer"
                        x-text="`${term}x`"
                    ></button>
                </template>
            </div>
        </div>

        {{-- Resultado Destaque --}}
        <div class="bg-white border border-amber-200 rounded-xl p-3.5 shadow-2xs">
            <div class="flex items-baseline justify-between gap-2">
                <span class="text-xs font-semibold text-slate-500">Parcela estimada (<span x-text="`${installments}x`"></span>)</span>
                <span class="text-[11px] font-semibold text-slate-400">
                    A partir de <strong class="text-slate-700" x-text="formatBRL(bestResult.pmt)"></strong>
                </span>
            </div>
            <div class="mt-1 flex items-baseline gap-1.5">
                <span class="text-2xl font-black text-slate-900 tracking-tight" x-text="formatBRL(medianResult.pmt)"></span>
                <span class="text-xs font-semibold text-slate-500">/mês*</span>
            </div>
            <p class="text-[11px] text-slate-500 mt-1">
                Valor financiado c/ IOF e TAC est.: <strong class="text-slate-700" x-text="formatBRL(medianResult.financed)"></strong>
                (<span x-text="`${medianResult.effective_rate.toFixed(2).replace('.', ',')}% a.m.`"></span>)
            </p>
        </div>

        {{-- Comparativo por Banco (Expansível) --}}
        <div>
            <button
                type="button"
                @click="showBanks = !showBanks; trackInteraction()"
                class="w-full flex items-center justify-between text-xs font-bold text-slate-700 hover:text-amber-600 transition py-1 cursor-pointer"
            >
                <span>Comparar estimativa entre <span x-text="results.length"></span> bancos</span>
                <svg class="w-4 h-4 transition-transform" :class="showBanks ? 'rotate-180' : ''" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                </svg>
            </button>

            <div x-show="showBanks" x-cloak class="mt-2 divide-y divide-slate-100 bg-white border border-slate-200 rounded-lg overflow-hidden">
                <template x-for="bank in results" :key="bank.bank_code">
                    <div class="px-3 py-2 flex items-center justify-between text-xs">
                        <div>
                            <p class="font-bold text-slate-800" x-text="bank.bank_name"></p>
                            <p class="text-[10px] text-slate-400" x-text="`Taxa média est.: ${bank.effective_rate.toFixed(2).replace('.', ',')}% a.m.`"></p>
                        </div>
                        <div class="text-right">
                            <p class="font-extrabold text-slate-900" x-text="`${installments}x ${formatBRL(bank.pmt)}`"></p>
                            <p class="text-[10px] text-slate-400" x-text="`TAC est. ${formatBRL(bank.tac_amount)}`"></p>
                        </div>
                    </div>
                </template>
            </div>
        </div>

        {{-- CTA Conversão --}}
        <button
            type="button"
            @click="applyToLeadForm()"
            class="w-full flex items-center justify-center gap-2 bg-amber-500 hover:bg-amber-400 text-slate-950 font-extrabold text-xs uppercase tracking-wider py-3 px-4 rounded-xl transition shadow-xs cursor-pointer"
        >
            <span>Consultar condições reais para o meu CPF</span>
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
            </svg>
        </button>

        {{-- Disclaimer Legal Obrigatório --}}
        <p class="text-[10px] leading-relaxed text-slate-400">
            *Simulação meramente estimativa calculada pela Tabela Price com base nas taxas médias públicas divulgadas no Open Finance Brasil, incluindo estimativa de IOF e Tarifa de Cadastro (TAC). Não constitui proposta comercial vinculante nem garantia de aprovação. As condições efetivas (taxa de juros, CET e entrada mínima) dependem de análise de crédito do CPF, ano/modelo do veículo e política vigente de cada instituição financeira.
        </p>
    </div>
</div>
@endif
