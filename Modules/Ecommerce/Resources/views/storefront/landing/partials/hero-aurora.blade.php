@php
    $rawScenes = $heroContent['scenes'] ?? [];
    $auroraPrimaryImg = $rawScenes[0]['imageUrl'] ?? ($rawScenes[0]['image'] ?? 'https://images.unsplash.com/photo-1587202372775-e229f172b9d7?auto=format&fit=crop&w=1200&q=85');
    $auroraSecondaryImg = $rawScenes[1]['imageUrl'] ?? ($rawScenes[1]['image'] ?? 'https://images.unsplash.com/photo-1597872200969-2b65d56bd16b?auto=format&fit=crop&w=900&q=85');
    $auroraBubbles = array_slice($rawScenes, 0, 3);
@endphp

<style>
    .hero-aurora {
        position: relative;
        min-height: 860px;
        padding: 142px 0 96px;
        display: flex;
        align-items: center;
        overflow: hidden;
        background: var(--bg);
    }
    .ha-blob-bg {
        position: absolute;
        border-radius: 50%;
        filter: blur(88px);
        pointer-events: none;
        opacity: .52;
        animation: haDrift 14s ease-in-out infinite alternate;
    }
    .ha-blob-1 { width: 520px; height: 520px; left: -120px; top: -80px; background: rgba(var(--accent-rgb), .32); }
    .ha-blob-2 { width: 580px; height: 580px; right: -120px; top: 80px; background: rgba(var(--secondary-rgb), .44); animation-delay: -5s; }
    .ha-blob-3 { width: 340px; height: 340px; right: 24%; bottom: -60px; background: rgba(var(--accent-rgb), .2); animation-delay: -9s; }
    @keyframes haDrift {
        from { transform: translate(0, 0) scale(1); }
        to { transform: translate(28px, -24px) scale(1.08); }
    }
    .ha-topo {
        position: absolute;
        inset: 0;
        width: 100%;
        height: 100%;
        pointer-events: none;
        opacity: .42;
    }
    .ha-grid {
        position: relative;
        z-index: 2;
        display: grid;
        grid-template-columns: 1.05fr .95fr;
        gap: 60px;
        align-items: center;
    }
    .ha-badge {
        display: inline-flex;
        align-items: center;
        gap: 10px;
        padding: 8px 16px;
        border-radius: 999px;
        border: 1px solid rgba(var(--accent-rgb), .28);
        background: rgba(var(--bg-rgb), .64);
        color: #f1f5f9;
        font-size: 12px;
        font-weight: 700;
        backdrop-filter: blur(12px);
    }
    .ha-badge i {
        width: 9px;
        height: 9px;
        border-radius: 50%;
        background: linear-gradient(135deg, var(--accent), var(--secondary));
        box-shadow: 0 0 14px var(--accent);
    }
    .ha-title {
        margin-top: 0;
        font-family: "Space Grotesk", sans-serif;
        font-size: clamp(42px, 5.6vw, 74px);
        line-height: 1.04;
        letter-spacing: -.045em;
    }
    .ha-badge + .ha-title { margin-top: 20px; }
    .ha-title span {
        background: linear-gradient(95deg, var(--accent) 0%, #ffffff 70%);
        -webkit-background-clip: text;
        background-clip: text;
        color: transparent;
    }
    .ha-copy {
        margin-top: 22px;
        max-width: 590px;
        color: var(--muted);
        font-size: 17px;
        line-height: 1.68;
    }
    .ha-actions {
        margin-top: 30px;
        display: flex;
        flex-wrap: wrap;
        gap: 12px;
    }
    .ha-actions .btn {
        border-radius: 999px;
        padding: 0 24px;
        min-height: 48px;
    }
    .ha-pillars {
        margin-top: 34px;
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
    }
    .ha-pillar-bubble {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 9px 16px;
        border-radius: 999px;
        border: 1px solid rgba(var(--accent-rgb), .22);
        background: rgba(var(--bg-rgb), .6);
        backdrop-filter: blur(10px);
    }
    .ha-pillar-bubble strong {
        font-family: "Space Grotesk", sans-serif;
        color: var(--accent);
        font-size: 13px;
    }
    .ha-pillar-bubble span {
        color: #e2e8f0;
        font-size: 12px;
        font-weight: 600;
    }
    .ha-sculpture {
        position: relative;
        min-height: 540px;
        display: grid;
        place-items: center;
    }
    .ha-capsule-main {
        position: relative;
        z-index: 2;
        width: min(370px, 84%);
        aspect-ratio: 3 / 4;
        padding: 3px;
        border-radius: 999px;
        background: linear-gradient(150deg, rgba(var(--accent-rgb), .92), rgba(var(--secondary-rgb), .55) 55%, rgba(255, 255, 255, .1));
        box-shadow: 0 36px 85px rgba(0, 0, 0, .48), 0 0 60px rgba(var(--accent-rgb), .18);
        transform: rotate(-4deg) translate(var(--px, 0px), var(--py, 0px));
        transition: transform .25s ease-out;
    }
    .ha-capsule-inner {
        width: 100%;
        height: 100%;
        border-radius: inherit;
        overflow: hidden;
        background: var(--bg);
    }
    .ha-capsule-inner img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        transform: rotate(4deg) scale(1.1);
    }
    .ha-orb-secondary {
        position: absolute;
        z-index: 3;
        right: 0;
        bottom: 24px;
        width: 210px;
        height: 210px;
        padding: 3px;
        border-radius: 50%;
        background: linear-gradient(135deg, var(--accent), var(--secondary));
        box-shadow: 0 24px 60px rgba(0, 0, 0, .46);
        transform: translate(calc(var(--px, 0px) * -1.4), calc(var(--py, 0px) * -1.4));
        transition: transform .25s ease-out;
    }
    .ha-orb-secondary-inner {
        width: 100%;
        height: 100%;
        border-radius: 50%;
        overflow: hidden;
        background: var(--bg);
    }
    .ha-orb-secondary-inner img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }
    .ha-float-pill {
        position: absolute;
        z-index: 4;
        left: 0;
        top: 66px;
        padding: 12px 18px;
        border-radius: 999px;
        border: 1px solid rgba(var(--accent-rgb), .35);
        background: rgba(var(--bg-rgb), .82);
        backdrop-filter: blur(14px);
        box-shadow: 0 16px 36px rgba(0, 0, 0, .34);
    }
    .ha-float-pill strong {
        display: block;
        font-family: "Space Grotesk", sans-serif;
        font-size: 14px;
        color: #ffffff;
    }
    .ha-float-pill small {
        display: block;
        color: var(--accent);
        font-size: 11px;
        font-weight: 700;
    }
    .ha-ring-deco {
        position: absolute;
        z-index: 1;
        width: 470px;
        height: 470px;
        border-radius: 50%;
        border: 1px solid rgba(var(--accent-rgb), .14);
        pointer-events: none;
    }
    @media (max-width: 960px) {
        .hero-aurora { min-height: auto; padding: 112px 0 74px; }
        .ha-grid { grid-template-columns: 1fr; gap: 34px; text-align: center; }
        .ha-copy { margin-inline: auto; }
        .ha-actions, .ha-pillars { justify-content: center; }
        .ha-sculpture { min-height: 390px; }
    }
    @media (max-width: 620px) {
        .hero-aurora { min-height: 100svh; padding: 84px 0 54px; justify-content: flex-start; }
        .ha-grid { gap: 22px; }
        .ha-badge { font-size: 10px; padding: 6px 12px; max-width: 100%; }
        .ha-title { margin-top: 12px; font-size: clamp(30px, 8.2vw, 39px); line-height: 1.05; }
        .ha-copy { margin-top: 10px; font-size: 13.8px; line-height: 1.55; }
        .ha-actions { margin-top: 16px; gap: 8px; }
        .ha-actions .btn { min-height: 43px; padding: 0 16px; font-size: 12.5px; flex: 1 1 auto; }
        .ha-pillars { margin-top: 16px; gap: 7px; }
        .ha-pillar-bubble { padding: 7px 12px; gap: 6px; }
        .ha-pillar-bubble strong { font-size: 12px; }
        .ha-pillar-bubble span { font-size: 11px; }
        .ha-sculpture { min-height: 285px; }
        .ha-capsule-main { width: min(210px, 62%); }
        .ha-orb-secondary { width: 122px; height: 122px; right: 4%; bottom: 4px; }
        .ha-float-pill { top: 8px; left: 2%; padding: 7px 12px; text-align: left; }
        .ha-float-pill strong { font-size: 12px; }
        .ha-float-pill small { font-size: 10px; }
        .ha-ring-deco { width: 270px; height: 270px; }
    }
    @media (prefers-reduced-motion: reduce) {
        .ha-blob-bg { animation: none; }
    }
</style>

<section class="hero-aurora" id="heroAurora">
    <div class="ha-blob-bg ha-blob-1" aria-hidden="true"></div>
    <div class="ha-blob-bg ha-blob-2" aria-hidden="true"></div>
    <div class="ha-blob-bg ha-blob-3" aria-hidden="true"></div>

    <svg class="ha-topo" viewBox="0 0 1440 860" fill="none" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
        <path d="M-120 220 C 260 60, 620 420, 1020 180 C 1220 60, 1380 120, 1560 60" stroke="rgba({{ $theme['accentRgb'] }},0.16)" stroke-width="1.2"/>
        <path d="M-100 420 C 310 260, 660 610, 1080 370 C 1280 260, 1400 320, 1560 250" stroke="rgba(255,255,255,0.08)" stroke-width="1"/>
        <path d="M-80 650 C 340 490, 740 790, 1180 560 C 1340 480, 1440 520, 1560 470" stroke="rgba({{ $theme['accentRgb'] }},0.12)" stroke-width="1"/>
    </svg>

    <div class="container ha-grid">
        <div>
            @if ($heroBadgeText !== '')
                <span class="ha-badge"><i></i>{{ $heroBadgeText }}</span>
            @endif
            <h1 class="ha-title">
                @if ($heroTitle)
                    {{ $heroTitle }}
                @else
                    Tu aliado en <span>innovación</span> y respaldo técnico.
                @endif
            </h1>
            <p class="ha-copy">
                {{ $heroSubtitle ?: 'Acompañamos a empresas, instituciones y hogares con soluciones tecnológicas integrales: laboratorio técnico, redes, seguridad CCTV y equipamiento profesional.' }}
            </p>
            <div class="ha-actions">
                <a class="btn btn-primary" href="{{ $heroCtaPrimaryUrl }}">{{ $heroCtaPrimaryLabel }} →</a>
                <a class="btn btn-outline" href="{{ $heroCtaSecondaryUrl }}">{{ $heroCtaSecondaryLabel }}</a>
            </div>
            <div class="ha-pillars">
                @foreach ($auroraBubbles as $idx => $bubble)
                    <div class="ha-pillar-bubble">
                        <strong>0{{ $idx + 1 }}</strong>
                        <span>{{ $bubble['label'] ?? '' }}</span>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="ha-sculpture" id="haSculpture">
            <div class="ha-ring-deco" aria-hidden="true"></div>
            <div class="ha-capsule-main">
                <div class="ha-capsule-inner">
                    <img src="{{ $auroraPrimaryImg }}" alt="{{ $brandName }}" fetchpriority="high">
                </div>
            </div>
            <div class="ha-orb-secondary">
                <div class="ha-orb-secondary-inner">
                    <img src="{{ $auroraSecondaryImg }}" alt="Soluciones {{ $brandName }}" loading="lazy">
                </div>
            </div>
            <div class="ha-float-pill">
                <strong>{{ $brandName }}</strong>
                <small>{{ $heroCtaSecondaryLabel }}</small>
            </div>
        </div>
    </div>
</section>

<script>
    (function () {
        var hero = document.getElementById('heroAurora');
        var stage = document.getElementById('haSculpture');
        if (!hero || !stage || !window.matchMedia('(pointer: fine)').matches) return;
        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

        hero.addEventListener('pointermove', function (e) {
            var r = hero.getBoundingClientRect();
            var x = ((e.clientX - r.left) / r.width - 0.5) * 18;
            var y = ((e.clientY - r.top) / r.height - 0.5) * 14;
            stage.style.setProperty('--px', x.toFixed(1) + 'px');
            stage.style.setProperty('--py', y.toFixed(1) + 'px');
        });
        hero.addEventListener('pointerleave', function () {
            stage.style.setProperty('--px', '0px');
            stage.style.setProperty('--py', '0px');
        });
    })();
</script>
