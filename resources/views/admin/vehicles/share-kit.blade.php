<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kit Divulgação — {{ $title }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/html-to-image@1.11.11/dist/html-to-image.js"></script>
    <style>
        body { font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; }
        .capture-feed { width: 1080px; height: 1080px; }
        .capture-story { width: 1080px; height: 1920px; }
        .preview-box-feed { width: 340px; height: 340px; overflow: hidden; border-radius: 14px; }
        .preview-box-feed .capture-feed { transform: scale(0.31481); transform-origin: top left; }
        .preview-box-story { width: 270px; height: 480px; overflow: hidden; border-radius: 16px; }
        .preview-box-story .capture-story { transform: scale(0.25); transform-origin: top left; }

        /* Tema Claro (Padrão) */
        .kit-card { background-color: #f8fafc; color: #0f172a; border-color: #e2e8f0; }
        .kit-card .kit-sub { color: #475569; }
        .kit-card .kit-frame { background-color: #e2e8f0; border-color: #cbd5e1; }
        .kit-card .kit-price { background-color: #f59e0b; color: #0f172a; }
        .kit-card .kit-accent { color: #d97706; }
        .kit-card .kit-badge { background-color: #0f172a; color: #ffffff; }
        .kit-card .kit-logo-wrap { background-color: transparent; padding: 0; }

        /* Tema Escuro */
        body.theme-dark .kit-card { background-color: #0f172a; color: #ffffff; border-color: #334155; }
        body.theme-dark .kit-card .kit-sub { color: #cbd5e1; }
        body.theme-dark .kit-card .kit-frame { background-color: #1e293b; border-color: #334155; }
        body.theme-dark .kit-card .kit-price { background-color: #fbbf24; color: #0f172a; }
        body.theme-dark .kit-card .kit-accent { color: #fbbf24; }
        body.theme-dark .kit-card .kit-badge { background-color: #fbbf24; color: #0f172a; }
        body.theme-dark .kit-card .kit-logo-wrap { background-color: transparent; }
    </style>
</head>
<body class="bg-slate-950 text-slate-100 min-h-screen py-8 px-4">
    <div class="max-w-6xl mx-auto space-y-10">
        {{-- Header e Controles --}}
        <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-800 pb-5">
            <div>
                <p class="text-xs uppercase tracking-widest text-amber-400 font-semibold">Kit Divulgação</p>
                <h1 class="text-2xl font-bold text-white">{{ $title }} ({{ $year }})</h1>
                <p class="text-sm text-slate-400">{{ $price }} • {{ $mileage }} • {{ $transmission }}</p>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <div class="inline-flex rounded-lg bg-slate-900 border border-slate-700 p-1">
                    <button id="btn-light" onclick="setTheme('light')" class="px-3 py-1.5 rounded-md text-xs font-semibold bg-white text-slate-900 cursor-pointer">
                        Tema Claro
                    </button>
                    <button id="btn-dark" onclick="setTheme('dark')" class="px-3 py-1.5 rounded-md text-xs font-semibold text-slate-300 cursor-pointer">
                        Tema Escuro
                    </button>
                </div>
                <button onclick="downloadAllSlides()" class="bg-amber-500 hover:bg-amber-400 text-slate-950 font-semibold px-4 py-2.5 rounded-lg text-sm transition cursor-pointer">
                    Baixar Carrossel Feed ({{ 2 + count($carouselPhotos) }} slides)
                </button>
                <button onclick="downloadCard('card-story', '{{ $fileSlug }}-stories.png')" class="bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-semibold px-4 py-2.5 rounded-lg text-sm transition cursor-pointer">
                    Baixar Stories
                </button>
                <button onclick="shareFeedWhatsApp(this)" class="bg-green-600 hover:bg-green-500 text-white font-semibold px-4 py-2.5 rounded-lg text-sm transition cursor-pointer">
                    Compartilhar Feed + Texto
                </button>
                <button onclick="shareStoryWhatsApp(this)" class="bg-teal-600 hover:bg-teal-500 text-white font-semibold px-4 py-2.5 rounded-lg text-sm transition cursor-pointer">
                    Compartilhar Stories
                </button>
            </div>
        </div>

        {{-- Carrossel Feed --}}
        <div class="space-y-4">
            <h2 class="text-sm font-semibold uppercase tracking-wider text-slate-400">Carrossel para Feed (1080×1080)</h2>
            <div class="flex flex-wrap gap-6">
                {{-- Slide 1: Capa --}}
                <div class="space-y-2">
                    <div class="flex items-center justify-between text-xs text-slate-400">
                        <span>Slide 1 — Capa</span>
                        <button onclick="downloadCard('slide-1', '{{ $fileSlug }}-feed-1.png')" class="text-amber-400 hover:underline cursor-pointer">Baixar</button>
                    </div>
                    <div class="preview-box-feed shadow-2xl border border-slate-800">
                        <div id="slide-1" data-slide="{{ $fileSlug }}-feed-1.png" class="capture-feed kit-card flex flex-col justify-between p-12 relative">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center">
                                    @if($logoUrl)
                                        <div class="kit-logo-wrap rounded-2xl">
                                            <img src="{{ $logoUrl }}" crossorigin="anonymous" alt="Tobias Veículos" class="h-28 w-auto max-w-[420px] object-contain">
                                        </div>
                                    @else
                                        <div>
                                            <div class="text-3xl font-black tracking-tight">TOBIAS <span class="kit-accent">VEÍCULOS</span></div>
                                            <div class="text-lg kit-sub">Qualidade e procedência</div>
                                        </div>
                                    @endif
                                </div>
                                @if($vehicle->is_featured)
                                    <span class="kit-badge font-extrabold text-xl px-6 py-2 rounded-full uppercase">Destaque</span>
                                @endif
                            </div>

                            <div class="w-full h-[520px] rounded-3xl overflow-hidden kit-frame border-4 my-4 flex items-center justify-center">
                                @if($photoUrl)
                                    <img src="{{ $photoUrl }}" crossorigin="anonymous" alt="{{ $title }}" class="w-full h-full object-cover">
                                @else
                                    <span class="text-3xl kit-sub">Sem foto de capa</span>
                                @endif
                            </div>

                            <div class="flex items-end justify-between gap-6">
                                <div class="space-y-2 flex-1">
                                    <h3 class="text-4xl font-extrabold leading-tight">{{ $title }}</h3>
                                    <p class="text-2xl kit-sub">{{ $year }} • {{ $mileage }} • {{ $transmission }}</p>
                                </div>
                                <div class="kit-price font-black text-5xl px-8 py-4 rounded-2xl shrink-0">
                                    {{ $price }}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Slides Extras: Fotos de Detalhes --}}
                @foreach($carouselPhotos as $idx => $cPhoto)
                    @php $slideNum = $idx + 2; @endphp
                    <div class="space-y-2">
                        <div class="flex items-center justify-between text-xs text-slate-400">
                            <span>Slide {{ $slideNum }} — Foto {{ $slideNum }}</span>
                            <button onclick="downloadCard('slide-{{ $slideNum }}', '{{ $fileSlug }}-feed-{{ $slideNum }}.png')" class="text-amber-400 hover:underline cursor-pointer">Baixar</button>
                        </div>
                        <div class="preview-box-feed shadow-2xl border border-slate-800">
                            <div id="slide-{{ $slideNum }}" data-slide="{{ $fileSlug }}-feed-{{ $slideNum }}.png" class="capture-feed kit-card flex flex-col justify-between p-10">
                                <div class="w-full h-[840px] rounded-3xl overflow-hidden kit-frame border-4 flex items-center justify-center">
                                    <img src="{{ $cPhoto }}" crossorigin="anonymous" alt="{{ $title }} - Foto {{ $slideNum }}" class="w-full h-full object-cover">
                                </div>
                                <div class="flex items-center justify-between pt-4">
                                    <div class="flex items-center gap-3">
                                        @if($logoUrl)
                                            <div class="kit-logo-wrap p-2 rounded-xl">
                                                <img src="{{ $logoUrl }}" crossorigin="anonymous" alt="Tobias Veículos" class="h-24 w-auto object-contain rounded-2xl rounded-lg">
                                            </div>
                                        @endif
                                        <div>
                                            <div class="text-2xl font-extrabold">{{ $title }}</div>
                                            <div class="text-xl kit-sub">{{ $year }} • {{ $mileage }}</div>
                                        </div>
                                    </div>
                                    <div class="kit-price font-black text-3xl px-6 py-3 rounded-2xl">
                                        {{ $price }}
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach

                {{-- Slide Final: CTA --}}
                @php $lastSlide = count($carouselPhotos) + 2; @endphp
                <div class="space-y-2">
                    <div class="flex items-center justify-between text-xs text-slate-400">
                        <span>Slide {{ $lastSlide }} — Chamada Final</span>
                        <button onclick="downloadCard('slide-cta', '{{ $fileSlug }}-feed-{{ $lastSlide }}.png')" class="text-amber-400 hover:underline cursor-pointer">Baixar</button>
                    </div>
                    <div class="preview-box-feed shadow-2xl border border-slate-800">
                        <div id="slide-cta" data-slide="{{ $fileSlug }}-feed-{{ $lastSlide }}.png" class="capture-feed kit-card flex flex-col items-center justify-center text-center p-14 gap-8">
                            @if($logoUrl)
                                <div class="kit-logo-wrap p-5 rounded-3xl">
                                    <img src="{{ $logoUrl }}" crossorigin="anonymous" alt="Tobias Veículos" class="h-24 w-auto object-contain">
                                </div>
                            @endif
                            <div class="space-y-3">
                                <h3 class="text-6xl font-black tracking-tight">Gostou desse carro?</h3>
                                <p class="text-3xl kit-sub">Simulamos financiamento e aceitamos seu usado na troca.</p>
                            </div>
                            <div class="bg-white p-5 rounded-3xl border border-slate-200 shadow-lg">
                                <img src="{{ $qrUrl }}" crossorigin="anonymous" alt="QR Code" class="w-56 h-56">
                            </div>
                            <div class="kit-price font-black text-4xl px-10 py-5 rounded-2xl">
                                Chame no Direct ou link na bio
                            </div>
                            <div class="text-2xl kit-sub font-semibold">tobiasveiculos.com.br</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Stories + Textos --}}
        <div class="grid lg:grid-cols-2 gap-8 pt-4">
            <div class="space-y-4">
                <h2 class="text-sm font-semibold uppercase tracking-wider text-slate-400">Arte Stories (Vertical 9:16 — 2 fotos)</h2>
                <div class="preview-box-story shadow-2xl border border-slate-800">
                    <div id="card-story" class="capture-story kit-card flex flex-col justify-between p-14 relative">
                        <div class="flex flex-col items-center text-center space-y-2 pt-4">
                            @if($logoUrl)
                                <div class="kit-logo-wrap p-3 rounded-2xl mb-2">
                                    <img src="{{ $logoUrl }}" crossorigin="anonymous" alt="Tobias Veículos" class="h-24 w-auto object-contain rounded-2xl">
                                </div>
                            @endif
                            <div class="text-5xl font-black tracking-tight">TOBIAS <span class="kit-accent">VEÍCULOS</span></div>
                            <div class="text-2xl kit-sub">O seu próximo carro está aqui</div>
                        </div>

                        <div class="w-full h-[1040px] flex flex-col gap-5 justify-center">
                            @if(count($storyPhotos) >= 2)
                                @foreach($storyPhotos as $index => $storyPhoto)
                                    <div class="w-full h-[505px] rounded-[32px] overflow-hidden kit-frame border-4 flex items-center justify-center">
                                        <img src="{{ $storyPhoto }}" crossorigin="anonymous" alt="{{ $title }} - Foto {{ $index + 1 }}" class="w-full h-full object-cover">
                                    </div>
                                @endforeach
                            @elseif($photoUrl)
                                <div class="w-full h-[640px] rounded-[36px] overflow-hidden kit-frame border-4 flex items-center justify-center">
                                    <img src="{{ $photoUrl }}" crossorigin="anonymous" alt="{{ $title }}" class="w-full h-full object-cover">
                                </div>
                            @else
                                <div class="w-full h-[640px] rounded-[36px] overflow-hidden kit-frame border-4 flex items-center justify-center">
                                    <span class="text-4xl kit-sub">Sem foto de capa</span>
                                </div>
                            @endif
                        </div>

                        <div class="text-center space-y-5 pb-4">
                            <h3 class="text-5xl font-extrabold leading-tight">{{ $title }}</h3>
                            <p class="text-3xl kit-sub">{{ $year }} • {{ $mileage }} • {{ $transmission }} • {{ $fuel }}</p>
                            <div class="inline-block kit-price font-black text-6xl px-12 py-5 rounded-3xl">
                                {{ $price }}
                            </div>
                            <div class="pt-4 pb-6 flex flex-col items-center justify-center gap-2">
                                <div class="text-3xl font-bold kit-sub">Mais fotos e simulação no link abaixo</div>
                                <div class="text-2xl kit-accent font-semibold">tobiasveiculos.com.br</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="space-y-6">
                <div class="bg-slate-900 border border-slate-800 rounded-xl p-5 space-y-3">
                    <div class="flex items-center justify-between">
                        <h2 class="text-sm font-semibold uppercase tracking-wider text-emerald-400">Texto para WhatsApp</h2>
                        <button onclick="copyText('whatsapp-text', this)" class="bg-slate-800 hover:bg-slate-700 text-white text-xs font-semibold px-3 py-1.5 rounded-lg transition cursor-pointer">
                            Copiar
                        </button>
                    </div>
                    <textarea id="whatsapp-text" readonly rows="9" class="w-full bg-slate-950 border border-slate-800 rounded-lg p-3 text-sm text-slate-200 focus:outline-none">{{ $whatsappText }}</textarea>
                </div>

                <div class="bg-slate-900 border border-slate-800 rounded-xl p-5 space-y-3">
                    <div class="flex items-center justify-between">
                        <h2 class="text-sm font-semibold uppercase tracking-wider text-pink-400">Legenda para Instagram</h2>
                        <button onclick="copyText('instagram-text', this)" class="bg-slate-800 hover:bg-slate-700 text-white text-xs font-semibold px-3 py-1.5 rounded-lg transition cursor-pointer">
                            Copiar
                        </button>
                    </div>
                    <textarea id="instagram-text" readonly rows="8" class="w-full bg-slate-950 border border-slate-800 rounded-lg p-3 text-sm text-slate-200 focus:outline-none">{{ $instagramText }}</textarea>
                </div>
            </div>
        </div>
    </div>

    <script>
        function setTheme(theme) {
            const isDark = theme === 'dark';
            document.body.classList.toggle('theme-dark', isDark);
            document.getElementById('btn-light').className = isDark
                ? 'px-3 py-1.5 rounded-md text-xs font-semibold text-slate-300 cursor-pointer'
                : 'px-3 py-1.5 rounded-md text-xs font-semibold bg-white text-slate-900 cursor-pointer';
            document.getElementById('btn-dark').className = isDark
                ? 'px-3 py-1.5 rounded-md text-xs font-semibold bg-amber-500 text-slate-950 cursor-pointer'
                : 'px-3 py-1.5 rounded-md text-xs font-semibold text-slate-300 cursor-pointer';
        }

        async function downloadCard(elementId, filename) {
            const node = document.getElementById(elementId);
            const prevTransform = node.style.transform;
            node.style.transform = 'none';
            try {
                const dataUrl = await htmlToImage.toPng(node, { pixelRatio: 1, cacheBust: true });
                const link = document.createElement('a');
                link.download = filename;
                link.href = dataUrl;
                link.click();
            } catch (e) {
                alert('Erro ao gerar imagem. Verifique se a foto permite download CORS.');
                console.error(e);
            } finally {
                node.style.transform = prevTransform;
            }
        }

        async function downloadAllSlides() {
            const slides = document.querySelectorAll('[data-slide]');
            for (const slide of slides) {
                await downloadCard(slide.id, slide.dataset.slide);
                await new Promise(r => setTimeout(r, 350));
            }
        }

        async function cardToFile(elementId, filename) {
            const node = document.getElementById(elementId);
            const prevTransform = node.style.transform;
            node.style.transform = 'none';
            try {
                const dataUrl = await htmlToImage.toPng(node, { pixelRatio: 1, cacheBust: true });
                const res = await fetch(dataUrl);
                const blob = await res.blob();
                return new File([blob], filename, { type: 'image/png' });
            } finally {
                node.style.transform = prevTransform;
            }
        }

        async function shareFeedWhatsApp(btn) {
            const original = btn.textContent;
            btn.disabled = true;
            btn.textContent = 'Preparando...';
            try {
                const text = document.getElementById('whatsapp-text').value;
                const slides = document.querySelectorAll('[data-slide]');
                const files = [];
                for (const slide of slides) {
                    files.push(await cardToFile(slide.id, slide.dataset.slide));
                }

                if (navigator.canShare && navigator.canShare({ files })) {
                    await navigator.share({
                        files,
                        text,
                        title: '{{ $title }}',
                    });
                } else if (navigator.share) {
                    await navigator.share({ text, title: '{{ $title }}' });
                } else {
                    await navigator.clipboard.writeText(text);
                    alert('Seu navegador não suporta envio direto de arquivos (normal no PC). O texto do WhatsApp foi copiado — use os botões de Baixar para salvar as imagens!');
                }
            } catch (e) {
                if (e.name !== 'AbortError') {
                    alert('Não foi possível compartilhar. Tente baixar as imagens manualmente.');
                    console.error(e);
                }
            } finally {
                btn.disabled = false;
                btn.textContent = original;
            }
        }

        async function shareStoryWhatsApp(btn) {
            const original = btn.textContent;
            btn.disabled = true;
            btn.textContent = 'Preparando...';
            try {
                const file = await cardToFile('card-story', '{{ $fileSlug }}-stories.png');
                if (navigator.canShare && navigator.canShare({ files: [file] })) {
                    await navigator.share({
                        files: [file],
                        title: '{{ $title }} - Stories',
                    });
                } else {
                    alert('Seu navegador não suporta envio direto de arquivos (normal no PC). Use o botão Baixar Stories!');
                }
            } catch (e) {
                if (e.name !== 'AbortError') {
                    alert('Não foi possível compartilhar o Stories.');
                    console.error(e);
                }
            } finally {
                btn.disabled = false;
                btn.textContent = original;
            }
        }

        function copyText(id, btn) {
            const el = document.getElementById(id);
            el.select();
            navigator.clipboard.writeText(el.value).then(() => {
                const original = btn.textContent;
                btn.textContent = 'Copiado!';
                setTimeout(() => btn.textContent = original, 1800);
            });
        }
    </script>
</body>
</html>
