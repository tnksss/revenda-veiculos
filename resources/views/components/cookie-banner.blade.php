<div id="cookie-banner"
     class="hidden fixed bottom-4 inset-x-4 z-50 max-w-4xl mx-auto rounded-2xl bg-slate-900/95 backdrop-blur text-white p-4 sm:p-5 shadow-2xl border border-slate-700/80">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <p class="text-xs sm:text-sm text-slate-200 leading-relaxed">
            Usamos cookies essenciais para o funcionamento do site e, com a sua permissão, cookies de análise (Google Analytics e Clarity) para melhorar sua experiência.
            Saiba mais em nossa
            <a href="{{ route('pages.privacy') }}" class="underline font-semibold text-white hover:text-orange-400 transition">Política de Privacidade</a>.
        </p>
        <div class="flex items-center gap-2 shrink-0">
            <button type="button"
                    id="cookie-reject"
                    class="px-3.5 py-2 rounded-xl text-xs font-semibold border border-slate-600 text-slate-200 hover:bg-slate-800 transition cursor-pointer">
                Apenas essenciais
            </button>
            <button type="button"
                    id="cookie-accept"
                    class="px-4 py-2 rounded-xl text-xs font-bold bg-[#0033B3] hover:bg-blue-700 text-white shadow-sm transition cursor-pointer">
                Aceitar cookies
            </button>
        </div>
    </div>
</div>

<script>
    (function () {
        const KEY = 'tobias_cookie_consent';
        const banner = document.getElementById('cookie-banner');
        const choice = localStorage.getItem(KEY);

        window.hasAnalyticsConsent = function () {
            return localStorage.getItem(KEY) === 'accepted';
        };

        if (!choice && banner) {
            banner.classList.remove('hidden');
        }

        document.getElementById('cookie-accept')?.addEventListener('click', function () {
            localStorage.setItem(KEY, 'accepted');
            banner?.classList.add('hidden');
            window.dispatchEvent(new Event('cookie-consent-accepted'));
        });

        document.getElementById('cookie-reject')?.addEventListener('click', function () {
            localStorage.setItem(KEY, 'essential');
            banner?.classList.add('hidden');
        });
    })();
</script>
