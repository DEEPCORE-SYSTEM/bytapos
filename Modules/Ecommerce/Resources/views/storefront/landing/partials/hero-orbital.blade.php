@php
    $rawScenes = $heroContent['scenes'] ?? [];
    $horizonScenes = [];
    foreach (array_values($rawScenes) as $idx => $sc) {
        $horizonScenes[] = [
            'num' => str_pad((string) ($idx + 1), 2, '0', STR_PAD_LEFT),
            'label' => $sc['label'] ?? ('Especialidad '.($idx + 1)),
            'tagline' => $sc['tagline'] ?? '',
            'image' => $sc['imageUrl'] ?? ($sc['image'] ?? 'https://images.unsplash.com/photo-1587202372775-e229f172b9d7?auto=format&fit=crop&w=1600&q=85'),
        ];
    }
    if (empty($horizonScenes)) {
        $horizonScenes = [[
            'num' => '01',
            'label' => 'Soluciones',
            'tagline' => 'Tecnología e ingeniería integral para tu empresa.',
            'image' => 'https://images.unsplash.com/photo-1587202372775-e229f172b9d7?auto=format&fit=crop&w=1600&q=85',
        ]];
    }
@endphp

<style>
    .hero-horizon {
        position: relative;
        min-height: 100vh;
        padding: 122px 0 88px;
        display: flex;
        flex-direction: column;
        justify-content: center;
        overflow: hidden;
        background:
            radial-gradient(ellipse 85% 55% at 50% -10%, rgba(var(--secondary-rgb), .42), transparent 62%),
            radial-gradient(ellipse 65% 42% at 50% 56%, rgba(var(--accent-rgb), .22), transparent 62%),
            radial-gradient(circle at 14% 38%, rgba(var(--accent-rgb), .12), transparent 36%),
            radial-gradient(circle at 86% 36%, rgba(var(--secondary-rgb), .18), transparent 38%),
            linear-gradient(180deg, var(--bg) 0%, rgba(var(--bg-rgb), .95) 75%, var(--bg) 100%);
    }
    .hh-canvas {
        position: absolute;
        inset: 0;
        width: 100%;
        height: 100%;
        pointer-events: none;
        z-index: 0;
        opacity: .72;
    }
    .hh-planet-arc {
        position: absolute;
        left: 50%;
        top: 43%;
        width: 165vw;
        height: 165vw;
        max-width: 2400px;
        max-height: 2400px;
        transform: translateX(-50%);
        border-radius: 50%;
        background: radial-gradient(circle at 50% 0%, rgba(var(--accent-rgb), .16), rgba(var(--bg-rgb), .92) 18%, transparent 40%);
        box-shadow:
            0 -2px 0 0 rgba(var(--accent-rgb), .75),
            0 -12px 45px -4px rgba(var(--accent-rgb), .52),
            0 -42px 120px -10px rgba(var(--secondary-rgb), .45),
            inset 0 28px 90px -20px rgba(var(--accent-rgb), .22);
        pointer-events: none;
        z-index: 1;
        animation: hhArcBreath 7s ease-in-out infinite alternate;
    }
    @keyframes hhArcBreath {
        from { opacity: .82; transform: translateX(-50%) scale(1); }
        to { opacity: 1; transform: translateX(-50%) scale(1.012); }
    }
    .hh-content {
        position: relative;
        z-index: 2;
        text-align: center;
        display: flex;
        flex-direction: column;
        align-items: center;
    }
    .hh-eyebrow {
        display: inline-flex;
        align-items: center;
        gap: 10px;
        padding: 8px 18px;
        border-radius: 999px;
        border: 1px solid rgba(var(--accent-rgb), .28);
        background: rgba(var(--bg-rgb), .68);
        color: #f1f5f9;
        font-size: 12px;
        font-weight: 700;
        letter-spacing: .06em;
        text-transform: uppercase;
        backdrop-filter: blur(14px);
        box-shadow: 0 8px 28px rgba(0, 0, 0, .35);
    }
    .hh-eyebrow i {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        background: var(--accent);
        box-shadow: 0 0 0 0 rgba(var(--accent-rgb), .8);
        animation: hhPing 2.3s infinite;
    }
    @keyframes hhPing {
        0% { box-shadow: 0 0 0 0 rgba(var(--accent-rgb), .8); }
        70% { box-shadow: 0 0 0 11px rgba(var(--accent-rgb), 0); }
        100% { box-shadow: 0 0 0 0 rgba(var(--accent-rgb), 0); }
    }
    .hh-title {
        margin-top: 0;
        max-width: 960px;
        font-family: "Space Grotesk", sans-serif;
        font-size: clamp(42px, 6.2vw, 84px);
        font-weight: 700;
        line-height: 1.01;
        letter-spacing: -.048em;
        color: #f8fafc;
        text-shadow: 0 16px 48px rgba(0, 0, 0, .55);
    }
    .hh-eyebrow + .hh-title { margin-top: 20px; }
    .hh-title-fluid {
        background: linear-gradient(100deg, #ffffff 0%, var(--accent) 45%, var(--secondary) 80%, #ffffff 100%);
        background-size: 200% auto;
        -webkit-background-clip: text;
        background-clip: text;
        color: transparent;
        animation: hhGradientFlow 7s ease infinite;
    }
    @keyframes hhGradientFlow {
        0%, 100% { background-position: 0% 50%; }
        50% { background-position: 100% 50%; }
    }
    .hh-copy {
        margin-top: 20px;
        max-width: 660px;
        color: var(--muted);
        font-size: clamp(15.5px, 1.4vw, 18.5px);
        line-height: 1.65;
    }
    .hh-actions {
        margin-top: 28px;
        display: flex;
        flex-wrap: wrap;
        justify-content: center;
        gap: 14px;
    }
    .hh-btn-main {
        position: relative;
        overflow: hidden;
        min-height: 50px;
        padding: 0 28px;
        border-radius: 999px;
        background: linear-gradient(135deg, #ffffff 0%, var(--accent) 100%);
        color: var(--accent-ink);
        font-size: 13.5px;
        font-weight: 800;
        box-shadow: 0 14px 40px rgba(var(--accent-rgb), .35), 0 0 0 1px rgba(255, 255, 255, .35) inset;
        transition: transform .22s ease, box-shadow .22s ease;
    }
    .hh-btn-main:hover {
        transform: translateY(-2px);
        box-shadow: 0 20px 50px rgba(var(--accent-rgb), .48);
    }
    .hh-btn-main::after {
        content: "";
        position: absolute;
        inset: 0;
        left: -130%;
        width: 60%;
        background: linear-gradient(90deg, transparent, rgba(255, 255, 255, .6), transparent);
        transform: skewX(-22deg);
        animation: hhShine 4.8s infinite;
    }
    @keyframes hhShine {
        0%, 64% { left: -130%; }
        100% { left: 160%; }
    }
    .hh-btn-glass {
        min-height: 50px;
        padding: 0 26px;
        border-radius: 999px;
        border: 1px solid rgba(255, 255, 255, .2);
        background: rgba(var(--bg-rgb), .52);
        color: #f1f5f9;
        font-size: 13.5px;
        font-weight: 700;
        backdrop-filter: blur(14px);
    }
    .hh-btn-glass:hover {
        border-color: rgba(var(--accent-rgb), .6);
        background: rgba(var(--accent-rgb), .14);
        transform: translateY(-2px);
    }
    .hh-lens-shell {
        position: relative;
        width: min(1080px, 100%);
        margin-top: 44px;
        padding: 2px;
        border-radius: 190px 190px 44px 44px / 76px 76px 44px 44px;
        background: linear-gradient(180deg, rgba(var(--accent-rgb), .85) 0%, rgba(var(--secondary-rgb), .34) 48%, rgba(255, 255, 255, .04) 100%);
        box-shadow:
            0 -18px 70px -12px rgba(var(--accent-rgb), .32),
            0 40px 90px rgba(0, 0, 0, .55);
    }
    .hh-lens {
        position: relative;
        height: 360px;
        border-radius: inherit;
        overflow: hidden;
        background: var(--bg);
    }
    .hh-scene {
        position: absolute;
        inset: 0;
        opacity: 0;
        transition: opacity .85s ease;
    }
    .hh-scene.is-active { opacity: 1; }
    .hh-scene img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        transform: scale(1.07);
        transition: transform 7s ease-out;
        filter: contrast(1.06) saturate(1.1);
    }
    .hh-scene.is-active img { transform: scale(1); }
    .hh-lens::after {
        content: "";
        position: absolute;
        inset: 0;
        background:
            radial-gradient(ellipse 70% 55% at 50% 0%, rgba(var(--accent-rgb), .18), transparent 60%),
            linear-gradient(180deg, rgba(var(--bg-rgb), .12) 0%, rgba(var(--bg-rgb), .35) 52%, rgba(var(--bg-rgb), .94) 100%);
        pointer-events: none;
    }
    .hh-lens-overlay {
        position: absolute;
        z-index: 3;
        left: 28px;
        right: 28px;
        bottom: 22px;
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 16px;
    }
    .hh-scene-caption {
        font-size: 14.5px;
        font-weight: 600;
        color: #e2e8f0;
        text-shadow: 0 2px 14px rgba(0, 0, 0, .7);
        max-width: 640px;
    }
    .hh-pills {
        display: flex;
        flex-wrap: wrap;
        justify-content: center;
        gap: 8px;
    }
    .hh-pill {
        position: relative;
        overflow: hidden;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 9px 17px;
        border-radius: 999px;
        border: 1px solid rgba(255, 255, 255, .16);
        background: rgba(var(--bg-rgb), .65);
        color: #cbd5e1;
        font: 700 12px "Plus Jakarta Sans", sans-serif;
        backdrop-filter: blur(12px);
        cursor: pointer;
        transition: .22s ease;
    }
    .hh-pill:hover {
        border-color: rgba(var(--accent-rgb), .6);
        color: #ffffff;
    }
    .hh-pill.is-active {
        border-color: var(--accent);
        background: rgba(var(--accent-rgb), .2);
        color: #ffffff;
        box-shadow: 0 0 24px rgba(var(--accent-rgb), .25);
    }
    .hh-pill em {
        font-style: normal;
        font-family: "Space Grotesk", sans-serif;
        color: var(--accent);
        font-size: 11px;
    }
    .hh-pill-bar {
        position: absolute;
        left: 0;
        bottom: 0;
        height: 2px;
        width: 0%;
        background: var(--accent);
    }
    .hh-pill.is-active .hh-pill-bar {
        animation: hhBar 5.5s linear forwards;
    }
    @keyframes hhBar {
        from { width: 0%; }
        to { width: 100%; }
    }
    .hh-fade-bottom {
        position: absolute;
        left: 0;
        right: 0;
        bottom: 0;
        height: 90px;
        background: linear-gradient(180deg, transparent 0%, var(--bg) 100%);
        pointer-events: none;
        z-index: 2;
    }
    @media (max-width: 900px) {
        .hero-horizon { min-height: auto; padding: 106px 0 68px; }
        .hh-planet-arc { width: 210vw; height: 210vw; top: 46%; }
        .hh-lens-shell { margin-top: 34px; border-radius: 120px 120px 30px 30px / 52px 52px 30px 30px; }
        .hh-lens { height: 310px; }
    }
    @media (max-width: 620px) {
        .hero-horizon { min-height: 100svh; padding: 84px 0 56px; justify-content: flex-start; }
        .hh-planet-arc {
            width: 260vw;
            height: 260vw;
            min-width: 920px;
            min-height: 920px;
            top: 47%;
        }
        .hh-eyebrow {
            font-size: 10px;
            padding: 6px 12px;
            gap: 7px;
            letter-spacing: .04em;
            max-width: 100%;
            line-height: 1.3;
        }
        .hh-title {
            margin-top: 14px;
            font-size: clamp(30px, 8.4vw, 40px);
            line-height: 1.04;
            letter-spacing: -.04em;
        }
        .hh-copy {
            margin-top: 12px;
            font-size: 13.8px;
            line-height: 1.55;
        }
        .hh-actions {
            margin-top: 18px;
            gap: 8px;
            width: 100%;
        }
        .hh-btn-main, .hh-btn-glass {
            min-height: 43px;
            padding: 0 16px;
            font-size: 12.5px;
            flex: 1 1 auto;
        }
        .hh-lens-shell {
            margin-top: 22px;
            border-radius: 110px 110px 26px 26px / 40px 40px 26px 26px;
        }
        .hh-lens { height: 260px; }
        .hh-lens-overlay { left: 12px; right: 12px; bottom: 12px; gap: 10px; }
        .hh-scene-caption {
            font-size: 12px;
            line-height: 1.35;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        .hh-pills {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 6px;
            width: 100%;
        }
        .hh-pill {
            justify-content: center;
            padding: 7px 8px;
            font-size: 10.5px;
            gap: 5px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .hh-pill em { font-size: 10px; }
    }
    @media (prefers-reduced-motion: reduce) {
        .hh-planet-arc, .hh-eyebrow i, .hh-title-fluid, .hh-btn-main::after,
        .hh-pill.is-active .hh-pill-bar { animation: none; }
        .hh-pill.is-active .hh-pill-bar { width: 100%; }
        .hh-scene img { transition: none; }
    }
</style>

<section class="hero-horizon" id="heroHorizon" data-horizon-hero>
    <canvas class="hh-canvas" id="hhCanvas" aria-hidden="true"></canvas>
    <div class="hh-planet-arc" aria-hidden="true"></div>

    <div class="container hh-content">
        @if ($heroBadgeText !== '')
            <span class="hh-eyebrow">
                <i></i>
                {{ $heroBadgeText }}
            </span>
        @endif

        <h1 class="hh-title">
            @if ($heroTitle)
                {{ $heroTitle }}
            @else
                Tecnología que <span class="hh-title-fluid">impulsa</span><br>y protege tu empresa.
            @endif
        </h1>

        <p class="hh-copy">
            {{ $heroSubtitle ?: 'Somos el centro tecnológico integral de referencia. Combinamos laboratorio técnico especializado, seguridad CCTV, redes empresariales e ingeniería de respaldo para que tu operación nunca se detenga.' }}
        </p>

        <div class="hh-actions">
            <a class="btn hh-btn-main" href="{{ $heroCtaPrimaryUrl }}">{{ $heroCtaPrimaryLabel }} →</a>
            <a class="btn hh-btn-glass" href="{{ $heroCtaSecondaryUrl }}">{{ $heroCtaSecondaryLabel }}</a>
        </div>

        <div class="hh-lens-shell">
            <div class="hh-lens">
                @foreach ($horizonScenes as $idx => $scene)
                    <div class="hh-scene {{ $idx === 0 ? 'is-active' : '' }}" data-hh-scene>
                        <img src="{{ $scene['image'] }}" alt="{{ $scene['label'] }} · {{ $brandName }}" @if ($idx === 0) fetchpriority="high" @else loading="lazy" @endif>
                    </div>
                @endforeach

                <div class="hh-lens-overlay">
                    <p class="hh-scene-caption" data-hh-caption>{{ $horizonScenes[0]['tagline'] }}</p>
                    <div class="hh-pills" role="tablist" aria-label="Especialidades de {{ $brandName }}">
                        @foreach ($horizonScenes as $idx => $scene)
                            <button
                                type="button"
                                class="hh-pill {{ $idx === 0 ? 'is-active' : '' }}"
                                role="tab"
                                aria-selected="{{ $idx === 0 ? 'true' : 'false' }}"
                                data-hh-tab="{{ $idx }}"
                            >
                                <em>{{ $scene['num'] }}</em>
                                {{ $scene['label'] }}
                                <span class="hh-pill-bar" aria-hidden="true"></span>
                            </button>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="hh-fade-bottom" aria-hidden="true"></div>
</section>

<script>
    (function () {
        var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        var accentRgb = @json($theme['accentRgb'] ?? '34, 211, 238');

        var root = document.querySelector('[data-horizon-hero]');
        if (root) {
            var scenesData = @json($horizonScenes);
            var scenes = root.querySelectorAll('[data-hh-scene]');
            var tabs = root.querySelectorAll('[data-hh-tab]');
            var caption = root.querySelector('[data-hh-caption]');
            var cur = 0, timer = null;

            function activate(i) {
                cur = (i + scenes.length) % scenes.length;
                scenes.forEach(function (s, idx) { s.classList.toggle('is-active', idx === cur); });
                tabs.forEach(function (t, idx) {
                    t.classList.remove('is-active');
                    void t.offsetWidth;
                    var on = idx === cur;
                    t.classList.toggle('is-active', on);
                    t.setAttribute('aria-selected', on ? 'true' : 'false');
                });
                if (caption) caption.textContent = scenesData[cur].tagline;
            }
            function play() { if (!reduce && scenes.length > 1) { clearInterval(timer); timer = setInterval(function () { activate(cur + 1); }, 5500); } }
            tabs.forEach(function (t) { t.addEventListener('click', function () { activate(parseInt(t.dataset.hhTab, 10)); play(); }); });
            root.addEventListener('mouseenter', function () { clearInterval(timer); });
            root.addEventListener('mouseleave', play);
            play();
        }

        var canvas = document.getElementById('hhCanvas');
        if (!canvas || reduce) return;
        var ctx = canvas.getContext('2d');
        var w = 0, h = 0, dots = [], mouse = { x: -999, y: -999 };

        function resize() {
            w = canvas.width = canvas.offsetWidth;
            h = canvas.height = canvas.offsetHeight;
            var count = Math.min(46, Math.max(18, Math.floor(w / 34)));
            dots = [];
            for (var i = 0; i < count; i++) {
                dots.push({
                    x: Math.random() * w,
                    y: Math.random() * h * 0.65,
                    vx: (Math.random() - 0.5) * 0.25,
                    vy: (Math.random() - 0.5) * 0.2,
                    r: Math.random() * 1.6 + 0.6,
                    a: Math.random() * 0.5 + 0.2
                });
            }
        }

        function tick() {
            ctx.clearRect(0, 0, w, h);
            for (var i = 0; i < dots.length; i++) {
                var d = dots[i];
                d.x += d.vx;
                d.y += d.vy;
                if (d.x < 0 || d.x > w) d.vx *= -1;
                if (d.y < 0 || d.y > h * 0.72) d.vy *= -1;

                ctx.beginPath();
                ctx.arc(d.x, d.y, d.r, 0, Math.PI * 2);
                ctx.fillStyle = 'rgba(' + accentRgb + ', ' + d.a + ')';
                ctx.fill();

                for (var j = i + 1; j < dots.length; j++) {
                    var o = dots[j];
                    var dist = Math.hypot(d.x - o.x, d.y - o.y);
                    if (dist < 135) {
                        ctx.beginPath();
                        ctx.moveTo(d.x, d.y);
                        ctx.lineTo(o.x, o.y);
                        ctx.strokeStyle = 'rgba(' + accentRgb + ', ' + ((1 - dist / 135) * 0.14).toFixed(3) + ')';
                        ctx.lineWidth = 0.8;
                        ctx.stroke();
                    }
                }
                if (mouse.x > 0) {
                    var md = Math.hypot(d.x - mouse.x, d.y - mouse.y);
                    if (md < 160) {
                        ctx.beginPath();
                        ctx.moveTo(d.x, d.y);
                        ctx.lineTo(mouse.x, mouse.y);
                        ctx.strokeStyle = 'rgba(' + accentRgb + ', ' + ((1 - md / 160) * 0.26).toFixed(3) + ')';
                        ctx.lineWidth = 0.9;
                        ctx.stroke();
                    }
                }
            }
            requestAnimationFrame(tick);
        }

        window.addEventListener('resize', resize);
        if (root) {
            root.addEventListener('pointermove', function (e) {
                var r = canvas.getBoundingClientRect();
                mouse.x = e.clientX - r.left;
                mouse.y = e.clientY - r.top;
            });
            root.addEventListener('pointerleave', function () { mouse.x = -999; mouse.y = -999; });
        }
        resize();
        tick();
    })();
</script>
