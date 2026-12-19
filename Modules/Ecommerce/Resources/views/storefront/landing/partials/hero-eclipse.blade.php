@php
    $rawScenes = $heroContent['scenes'] ?? [];
    $eclipsePillars = [];
    foreach (array_values($rawScenes) as $idx => $sc) {
        $num = str_pad((string) ($idx + 1), 2, '0', STR_PAD_LEFT);
        $eclipsePillars[] = [
            'num' => $num,
            'label' => $sc['label'] ?? ('Pilar '.$num),
            'eyebrow' => $num.' / '.strtoupper($sc['label'] ?? $brandName),
            'title' => $idx === 0 && $heroTitle ? $heroTitle : ($sc['label'] ?? $brandName),
            'desc' => $idx === 0 && $heroSubtitle ? $heroSubtitle : ($sc['tagline'] ?? ''),
            'ctaText' => $heroCtaPrimaryLabel.' →',
            'ctaHref' => $heroCtaPrimaryUrl,
            'image' => $sc['imageUrl'] ?? ($sc['image'] ?? 'https://images.unsplash.com/photo-1587202372775-e229f172b9d7?auto=format&fit=crop&w=1400&q=85'),
        ];
    }
    if (empty($eclipsePillars)) {
        $eclipsePillars = [[
            'num' => '01',
            'label' => $brandName,
            'eyebrow' => '01 / '.strtoupper($brandName),
            'title' => $heroTitle ?: 'Ingeniería y respaldo que transforman tu operación.',
            'desc' => $heroSubtitle ?: 'Soluciones tecnológicas integrales para hogares, comercios y empresas.',
            'ctaText' => $heroCtaPrimaryLabel.' →',
            'ctaHref' => $heroCtaPrimaryUrl,
            'image' => 'https://images.unsplash.com/photo-1587202372775-e229f172b9d7?auto=format&fit=crop&w=1400&q=85',
        ]];
    }
@endphp

<style>
    .hero-eclipse {
        position: relative;
        min-height: 92vh;
        padding: 136px 0 88px;
        display: flex;
        flex-direction: column;
        justify-content: center;
        overflow: hidden;
        background:
            radial-gradient(ellipse 68% 54% at 62% 18%, rgba(var(--secondary-rgb), .42), transparent 62%),
            radial-gradient(ellipse 52% 40% at 55% 62%, rgba(var(--accent-rgb), .22), transparent 60%),
            linear-gradient(180deg, var(--bg) 0%, var(--bg) 100%);
    }
    .he-arcs {
        position: absolute;
        inset: 0;
        width: 100%;
        height: 100%;
        pointer-events: none;
        opacity: .55;
    }
    .he-wrap {
        position: relative;
        z-index: 2;
        display: grid;
        grid-template-columns: 1fr 1.05fr;
        gap: 52px;
        align-items: center;
    }
    .he-eyebrow {
        display: inline-flex;
        align-items: center;
        gap: 9px;
        padding: 8px 16px;
        border-radius: 999px;
        border: 1px solid rgba(var(--accent-rgb), .35);
        background: rgba(var(--bg-rgb), .65);
        color: var(--accent);
        font: 800 11px "Space Grotesk", sans-serif;
        letter-spacing: .14em;
        text-transform: uppercase;
        backdrop-filter: blur(12px);
    }
    .he-title {
        margin-top: 20px;
        font-family: "Space Grotesk", sans-serif;
        font-size: clamp(38px, 5vw, 68px);
        line-height: 1.05;
        letter-spacing: -.045em;
        color: #ffffff;
    }
    .he-desc {
        margin-top: 20px;
        max-width: 540px;
        color: var(--muted);
        font-size: 17px;
        line-height: 1.66;
    }
    .he-actions {
        margin-top: 28px;
        display: flex;
        flex-wrap: wrap;
        gap: 12px;
    }
    .he-actions .btn {
        border-radius: 999px;
        padding: 0 24px;
        min-height: 48px;
    }
    .he-visual {
        position: relative;
        display: grid;
        place-items: center;
        padding: 20px 0;
    }
    .he-eclipse-halo {
        position: absolute;
        width: min(500px, 95%);
        aspect-ratio: 1 / 1;
        border-radius: 50%;
        background: radial-gradient(circle, rgba(var(--accent-rgb), .36) 0%, rgba(var(--secondary-rgb), .24) 44%, transparent 70%);
        filter: blur(28px);
        animation: heBreathe 6.5s ease-in-out infinite alternate;
        pointer-events: none;
    }
    @keyframes heBreathe {
        from { transform: scale(.94); opacity: .75; }
        to { transform: scale(1.06); opacity: 1; }
    }
    .he-dome-shell {
        position: relative;
        z-index: 2;
        width: min(500px, 100%);
        aspect-ratio: 4 / 4.25;
        padding: 3px;
        border-radius: 50% 50% 42% 42% / 44% 44% 30% 30%;
        background: linear-gradient(180deg, rgba(var(--accent-rgb), .92) 0%, rgba(var(--secondary-rgb), .48) 55%, rgba(255, 255, 255, .06) 100%);
        box-shadow: 0 -10px 60px rgba(var(--accent-rgb), .24), 0 36px 80px rgba(0, 0, 0, .5);
    }
    .he-dome-inner {
        position: relative;
        width: 100%;
        height: 100%;
        border-radius: inherit;
        overflow: hidden;
        background: var(--bg);
    }
    .he-dome-slide {
        position: absolute;
        inset: 0;
        opacity: 0;
        transition: opacity .8s ease;
    }
    .he-dome-slide.is-active { opacity: 1; }
    .he-dome-slide img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        transform: scale(1.08);
        transition: transform 6.5s ease-out;
    }
    .he-dome-slide.is-active img { transform: scale(1); }
    .he-dome-inner::after {
        content: "";
        position: absolute;
        inset: 0;
        background: linear-gradient(180deg, rgba(var(--bg-rgb), .08) 0%, rgba(var(--bg-rgb), .74) 100%);
        pointer-events: none;
    }
    .he-dome-tag {
        position: absolute;
        z-index: 3;
        left: 50%;
        bottom: 22px;
        transform: translateX(-50%);
        padding: 9px 18px;
        border-radius: 999px;
        border: 1px solid rgba(255, 255, 255, .2);
        background: rgba(var(--bg-rgb), .76);
        backdrop-filter: blur(12px);
        font-size: 12px;
        font-weight: 800;
        color: #f1f5f9;
        white-space: nowrap;
    }
    .he-pills-bar {
        position: relative;
        z-index: 2;
        margin-top: 44px;
        display: flex;
        flex-wrap: wrap;
        justify-content: center;
        gap: 12px;
    }
    .he-pill-tab {
        position: relative;
        overflow: hidden;
        display: inline-flex;
        align-items: center;
        gap: 10px;
        padding: 12px 22px;
        border-radius: 999px;
        border: 1px solid rgba(255, 255, 255, .15);
        background: rgba(var(--bg-rgb), .68);
        color: #cbd5e1;
        font: 700 13px "Plus Jakarta Sans", sans-serif;
        backdrop-filter: blur(12px);
        cursor: pointer;
        transition: .22s ease;
    }
    .he-pill-tab:hover {
        border-color: rgba(var(--accent-rgb), .55);
        color: #ffffff;
        transform: translateY(-2px);
    }
    .he-pill-tab.is-active {
        border-color: var(--accent);
        background: rgba(var(--accent-rgb), .18);
        color: #ffffff;
        box-shadow: 0 12px 30px rgba(var(--accent-rgb), .2);
    }
    .he-pill-tab span {
        color: var(--accent);
        font-family: "Space Grotesk", sans-serif;
        font-size: 12px;
    }
    .he-pill-progress {
        position: absolute;
        left: 0;
        bottom: 0;
        height: 2.5px;
        width: 0%;
        background: linear-gradient(90deg, var(--accent), var(--secondary));
    }
    .he-pill-tab.is-active .he-pill-progress {
        animation: heProg 6s linear forwards;
    }
    @keyframes heProg {
        from { width: 0%; }
        to { width: 100%; }
    }
    @media (max-width: 960px) {
        .hero-eclipse { min-height: auto; padding: 112px 0 74px; }
        .he-wrap { grid-template-columns: 1fr; gap: 30px; text-align: center; }
        .he-desc { margin-inline: auto; }
        .he-actions { justify-content: center; }
        .he-dome-shell { width: min(370px, 90%); aspect-ratio: 4 / 3.5; }
    }
    @media (max-width: 620px) {
        .hero-eclipse { min-height: 100svh; padding: 84px 0 54px; justify-content: flex-start; }
        .he-wrap { gap: 20px; }
        .he-eyebrow { font-size: 10px; padding: 6px 12px; letter-spacing: .08em; }
        .he-title { margin-top: 12px; font-size: clamp(29px, 8vw, 38px); line-height: 1.05; }
        .he-desc { margin-top: 10px; font-size: 13.8px; line-height: 1.55; }
        .he-actions { margin-top: 16px; gap: 8px; }
        .he-actions .btn { min-height: 43px; padding: 0 16px; font-size: 12.5px; flex: 1 1 auto; }
        .he-visual { padding: 4px 0; }
        .he-dome-shell { width: min(310px, 88%); aspect-ratio: 4 / 3.2; }
        .he-dome-tag { bottom: 12px; padding: 6px 13px; font-size: 10.5px; }
        .he-pills-bar {
            margin-top: 18px;
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 8px;
        }
        .he-pill-tab { justify-content: center; padding: 9px 10px; font-size: 11px; gap: 6px; }
    }
    @media (prefers-reduced-motion: reduce) {
        .he-eclipse-halo, .he-pill-tab.is-active .he-pill-progress { animation: none; width: 100%; }
        .he-dome-slide img { transition: none; }
    }
</style>

<section class="hero-eclipse" id="heroEclipse" data-eclipse-hero>
    <svg class="he-arcs" viewBox="0 0 1440 820" fill="none" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
        <ellipse cx="960" cy="410" rx="540" ry="320" stroke="rgba({{ $theme['accentRgb'] }},0.16)" stroke-width="1"/>
        <ellipse cx="960" cy="410" rx="410" ry="240" stroke="rgba(255,255,255,0.08)" stroke-width="1"/>
        <path d="M-80 650 Q 420 430 960 590 T 1560 440" stroke="rgba({{ $theme['accentRgb'] }},0.14)" stroke-width="1.2"/>
    </svg>

    <div class="container">
        <div class="he-wrap">
            <div>
                <span class="he-eyebrow" data-ec-eyebrow>{{ $eclipsePillars[0]['eyebrow'] }}</span>
                <h1 class="he-title" data-ec-title>{{ $eclipsePillars[0]['title'] }}</h1>
                <p class="he-desc" data-ec-desc>{{ $eclipsePillars[0]['desc'] }}</p>
                <div class="he-actions">
                    <a class="btn btn-primary" data-ec-cta href="{{ $eclipsePillars[0]['ctaHref'] }}">{{ $eclipsePillars[0]['ctaText'] }}</a>
                    <a class="btn btn-outline" href="{{ $heroCtaSecondaryUrl }}">{{ $heroCtaSecondaryLabel }}</a>
                </div>
            </div>

            <div class="he-visual">
                <div class="he-eclipse-halo" aria-hidden="true"></div>
                <div class="he-dome-shell">
                    <div class="he-dome-inner">
                        @foreach ($eclipsePillars as $idx => $pillar)
                            <div class="he-dome-slide {{ $idx === 0 ? 'is-active' : '' }}" data-ec-slide>
                                <img src="{{ $pillar['image'] }}" alt="{{ $pillar['label'] }} - {{ $brandName }}" @if ($idx === 0) fetchpriority="high" @else loading="lazy" @endif>
                            </div>
                        @endforeach
                        <span class="he-dome-tag" data-ec-tag>{{ $heroBadgeText }}</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="he-pills-bar" role="tablist" aria-label="Pilares de {{ $brandName }}">
            @foreach ($eclipsePillars as $idx => $pillar)
                <button
                    type="button"
                    class="he-pill-tab {{ $idx === 0 ? 'is-active' : '' }}"
                    role="tab"
                    aria-selected="{{ $idx === 0 ? 'true' : 'false' }}"
                    data-ec-tab="{{ $idx }}"
                >
                    <span>{{ $pillar['num'] }}</span>
                    {{ $pillar['label'] }}
                    <i class="he-pill-progress" aria-hidden="true"></i>
                </button>
            @endforeach
        </div>
    </div>
</section>

<script>
    (function () {
        var root = document.querySelector('[data-eclipse-hero]');
        if (!root) return;
        var pillars = @json($eclipsePillars);
        var slides = root.querySelectorAll('[data-ec-slide]');
        var tabs = root.querySelectorAll('[data-ec-tab]');
        var eyebrow = root.querySelector('[data-ec-eyebrow]');
        var title = root.querySelector('[data-ec-title]');
        var desc = root.querySelector('[data-ec-desc]');
        var cta = root.querySelector('[data-ec-cta]');
        var cur = 0, timer = null;
        var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        function activate(i) {
            cur = (i + pillars.length) % pillars.length;
            var p = pillars[cur];
            slides.forEach(function (s, idx) { s.classList.toggle('is-active', idx === cur); });
            tabs.forEach(function (t, idx) {
                t.classList.remove('is-active');
                void t.offsetWidth;
                var on = idx === cur;
                t.classList.toggle('is-active', on);
                t.setAttribute('aria-selected', on ? 'true' : 'false');
            });
            if (eyebrow) eyebrow.textContent = p.eyebrow;
            if (title) title.textContent = p.title;
            if (desc) desc.textContent = p.desc;
            if (cta) {
                cta.textContent = p.ctaText;
                cta.setAttribute('href', p.ctaHref);
            }
        }
        function play() { if (!reduce && pillars.length > 1) { clearInterval(timer); timer = setInterval(function () { activate(cur + 1); }, 6000); } }
        tabs.forEach(function (t) { t.addEventListener('click', function () { activate(parseInt(t.dataset.ecTab, 10)); play(); }); });
        root.addEventListener('mouseenter', function () { clearInterval(timer); });
        root.addEventListener('mouseleave', play);
        play();
    })();
</script>
