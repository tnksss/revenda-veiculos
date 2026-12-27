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
        .preview-box-feed { width: 420px; height: 420px; overflow: hidden; border-radius: 16px; }
        .preview-box-feed .capture-feed { transform: scale(0.38888); transform-origin: top left; }
        .preview-box-story { width: 270px; height: 480px; overflow: hidden; border-radius: 16px; }
        .preview-box-story .capture-story { transform: scale(0.25); transform-origin: top left; }
    </style>
</head>
<body class="bg-slate-950 text-slate-100 min-h-screen py-8 px-4">
    <div class="max-w-6xl mx-auto space-y-8">
        <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-800 pb-5">
            <div>
                <p class="text-xs uppercase tracking-widest text-amber-400 font-semibold">Kit Divulgação</p>
                <h1 class="text-2xl font-bold text-white">{{ $title }} ({{ $year }})</h1>
                <p class="text-sm text-slate-400">{{ $price }} • {{ $mileage }} • {{ $transmission }}</p>
            </div>
            <div class="flex gap-3">
                <button onclick="downloadCard('card-feed', '{{ $fileSlug }}-feed.png')" class="bg-amber-500 hover:bg-amber-400 text-slate-950 font-semibold px-4 py-2.5 rounded-lg text-sm transition cursor-pointer">
                    Baixar Feed (1080×1080)
                </button>
                <button onclick="downloadCard('card-story', '{{ $fileSlug }}-stories.png')" class="bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-semibold px-4 py-2.5 rounded-lg text-sm transition cursor-pointer">
                    Baixar Stories (1080×1920)
                </button>
            </div>
        </div>

        <div class="grid lg:grid-cols-2 gap-8">
            <div class="space-y-4">
                <h2 class="text-sm font-semibold uppercase tracking-wider text-slate-400">Arte Feed (Quadrado)</h2>
                <div class="preview-box-feed shadow-2xl border border-slate-800">
                    <div id="card-feed" class="capture-feed bg-slate-900 text-white flex flex-col justify-between p-12 relative">
                        <div class="flex items-center justify-between">
                            <div>
                                <div class="text-4xl font-black tracking-tight text-white">TOBIAS <span class="text-amber-400">VEÍCULOS</span></div>
                                <div class="text-xl text-slate-400 mt-1">Qualidade e procedência</div>
                            </div>
                            @if($vehicle->is_featured)
                                <span class="bg-amber-400 text-slate-950 font-extrabold text-2xl px-6 py-2 rounded-full uppercase">Destaque</span>
                            @endif
                        </div>

                        <div class="w-full h-[540px] rounded-3xl overflow-hidden bg-slate-800 border-4 border-slate-700 my-6 flex items-center justify-center">
                            @if($photoUrl)
                                <img src="{{ $photoUrl }}" crossorigin="anonymous" alt="{{ $title }}" class="w-full h-full object-cover">
                            @else
                                <span class="text-3xl text-slate-500">Sem foto de capa</span>
                            @endif
                        </div>

                        <div class="flex items-end justify-between gap-6">
                            <div class="space-y-3 flex-1">
                                <h3 class="text-4xl font-extrabold leading-tight">{{ $title }}</h3>
                                <p class="text-2xl text-slate-300">{{ $year }} • {{ $mileage }} • {{ $transmission }}</p>
                                <div class="inline-block bg-amber-400 text-slate-950 font-black text-5xl px-8 py-4 rounded-2xl mt-2">
                                    {{ $price }}
                                </div>
                            </div>
                            <div class="bg-white p-3 rounded-2xl shrink-0 text-center">
                                <img src="{{ $qrUrl }}" crossorigin="anonymous" alt="QR Code" class="w-36 h-36">
                                <div class="text-slate-900 text-sm font-bold mt-1">Escaneie</div>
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

        <div class="space-y-4 pt-4">
            <h2 class="text-sm font-semibold uppercase tracking-wider text-slate-400">Arte Stories (Vertical 9:16)</h2>
            <div class="preview-box-story shadow-2xl border border-slate-800">
                <div id="card-story" class="capture-story bg-slate-900 text-white flex flex-col justify-between p-14 relative">
                    <div class="text-center space-y-2 pt-8">
                        <div class="text-6xl font-black tracking-tight">TOBIAS <span class="text-amber-400">VEÍCULOS</span></div>
                        <div class="text-3xl text-slate-400">O seu próximo carro está aqui</div>
                    </div>

                    <div class="w-full h-[1040px] flex flex-col gap-5 justify-center">
                        @if(count($storyPhotos) >= 2)
                            @foreach($storyPhotos as $index => $storyPhoto)
                                <div class="w-full h-[505px] rounded-[32px] overflow-hidden bg-slate-800 border-4 border-slate-700 flex items-center justify-center">
                                    <img src="{{ $storyPhoto }}" crossorigin="anonymous" alt="{{ $title }} - Foto {{ $index + 1 }}" class="w-full h-full object-cover">
                                </div>
                            @endforeach
                        @elseif($photoUrl)
                            <div class="w-full h-[640px] rounded-[36px] overflow-hidden bg-slate-800 border-4 border-slate-700 flex items-center justify-center">
                                <img src="{{ $photoUrl }}" crossorigin="anonymous" alt="{{ $title }}" class="w-full h-full object-cover">
                            </div>
                        @else
                            <div class="w-full h-[640px] rounded-[36px] overflow-hidden bg-slate-800 border-4 border-slate-700 flex items-center justify-center">
                                <span class="text-4xl text-slate-500">Sem foto de capa</span>
                            </div>
                        @endif
                    </div>

                    <div class="text-center space-y-6 pb-8">
                        <h3 class="text-6xl font-extrabold leading-tight">{{ $title }}</h3>
                        <p class="text-4xl text-slate-300">{{ $year }} • {{ $mileage }} • {{ $transmission }} • {{ $fuel }}</p>
                        <div class="inline-block bg-amber-400 text-slate-950 font-black text-7xl px-14 py-6 rounded-3xl">
                            {{ $price }}
                        </div>
                        <div class="pt-6 flex items-center justify-center gap-6">
                            <div class="bg-white p-3 rounded-2xl">
                                <img src="{{ $qrUrl }}" crossorigin="anonymous" alt="QR Code" class="w-40 h-40">
                            </div>
                            <div class="text-left">
                                <div class="text-3xl font-bold text-white">Aponte a câmera</div>
                                <div class="text-2xl text-amber-400">ou acesse tobiasveiculos.com.br</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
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
