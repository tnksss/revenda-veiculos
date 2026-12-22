{{-- 1. Google Analytics 4 e Microsoft Clarity (carregam apenas com consentimento de cookies) --}}
@if(filled(config('services.analytics.ga4_id')) || filled(config('services.analytics.clarity_id')))
<script>
    (function () {
        let analyticsLoaded = false;

        function loadAnalytics() {
            if (analyticsLoaded) return;
            analyticsLoaded = true;

            @if(filled(config('services.analytics.ga4_id')))
            const gaScript = document.createElement('script');
            gaScript.async = true;
            gaScript.src = 'https://www.googletagmanager.com/gtag/js?id={{ config('services.analytics.ga4_id') }}';
            document.head.appendChild(gaScript);

            window.dataLayer = window.dataLayer || [];
            window.gtag = function () { window.dataLayer.push(arguments); };
            window.gtag('js', new Date());
            window.gtag('config', '{{ config('services.analytics.ga4_id') }}', { anonymize_ip: true });
            @endif

            @if(filled(config('services.analytics.clarity_id')))
            (function(c,l,a,r,i,t,y){
                c[a]=c[a]||function(){(c[a].q=c[a].q||[]).push(arguments)};
                t=l.createElement(r);t.async=1;t.src="https://www.clarity.ms/tag/"+i;
                y=l.getElementsByTagName(r)[0];y.parentNode.insertBefore(t,y);
            })(window, document, "clarity", "script", "{{ config('services.analytics.clarity_id') }}");
            @endif
        }

        if (localStorage.getItem('tobias_cookie_consent') === 'accepted') {
            loadAnalytics();
        }

        window.addEventListener('cookie-consent-accepted', loadAnalytics);
    })();
</script>
@endif

{{-- 2. Rastreador próprio de cliques (WhatsApp / Telefone) sem bloquear a navegação --}}
@if(\Illuminate\Support\Facades\Route::has('track.event'))
<script>
    document.addEventListener('click', function (event) {
        const trigger = event.target.closest('[data-track-event]');
        if (!trigger) return;

        const payload = JSON.stringify({
            event_type: trigger.getAttribute('data-track-event'),
            vehicle_id: trigger.getAttribute('data-vehicle-id') || null,
            path: window.location.pathname
        });

        const blob = new Blob([payload], { type: 'application/json' });
        navigator.sendBeacon('{{ route('track.event') }}', blob);

        if (typeof window.gtag === 'function') {
            window.gtag('event', trigger.getAttribute('data-track-event'), {
                vehicle_id: trigger.getAttribute('data-vehicle-id') || 'geral'
            });
        }
    });
</script>
@endif
