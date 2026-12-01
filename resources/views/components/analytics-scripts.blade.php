{{-- 1. Google Analytics 4 (carrega apenas quando ANALYTICS_GA4_ID estiver preenchido) --}}
@if(filled(config('services.analytics.ga4_id')))
    <script async src="https://www.googletagmanager.com/gtag/js?id={{ config('services.analytics.ga4_id') }}"></script>
    <script>
        window.dataLayer = window.dataLayer || [];
        function gtag(){dataLayer.push(arguments);}
        gtag('js', new Date());
        gtag('config', '{{ config('services.analytics.ga4_id') }}', { anonymize_ip: true });
    </script>
@endif

{{-- 2. Microsoft Clarity (carrega apenas quando ANALYTICS_CLARITY_ID estiver preenchido) --}}
@if(filled(config('services.analytics.clarity_id')))
    <script type="text/javascript">
        (function(c,l,a,r,i,t,y){
            c[a]=c[a]||function(){(c[a].q=c[a].q||[]).push(arguments)};
            t=l.createElement(r);t.async=1;t.src="https://www.clarity.ms/tag/"+i;
            y=l.getElementsByTagName(r)[0];y.parentNode.insertBefore(t,y);
        })(window, document, "clarity", "script", "{{ config('services.analytics.clarity_id') }}");
    </script>
@endif

{{-- 3. Rastreador próprio de cliques (WhatsApp / Telefone) sem bloquear a navegação --}}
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
