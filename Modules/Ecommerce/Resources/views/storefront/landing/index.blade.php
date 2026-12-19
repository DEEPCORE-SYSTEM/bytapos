@php
    $business = $frontendData['business'] ?? [];
    $navigation = $frontendData['navigation'] ?? [];
    $hero = $frontendData['hero'] ?? [];
    $theme = $frontendData['landingTheme'] ?? [
        'preset' => 'cyan',
        'bg' => '#040711',
        'bgRgb' => '4, 7, 17',
        'accent' => '#22d3ee',
        'accentRgb' => '34, 211, 238',
        'accentInk' => '#04141f',
        'secondary' => '#2563eb',
        'secondaryRgb' => '37, 99, 235',
    ];
    $sections = $frontendData['landingSections'] ?? [
        'services' => true,
        'portfolio' => true,
        'showroom' => true,
        'about' => true,
        'location' => true,
        'interactive' => true,
        'contact' => true,
    ];
    $content = $frontendData['landingContent'] ?? [];
    $heroContent = $content['hero'] ?? [];
    $servicesContent = $content['services'] ?? [];
    $portfolioContent = $content['portfolio'] ?? [];
    $showroomContent = $content['showroom'] ?? [];
    $aboutContent = $content['about'] ?? [];
    $locationContent = $content['location'] ?? [];
    $interactiveContent = $content['interactive'] ?? [];
    $contactContent = $content['contact'] ?? [];

    $brandName = $business['name'] ?? 'POWERTECH';
    $catalogUrl = $navigation['catalogUrl'] ?? '#';
    $landingUrl = route('ecommerce.storefront', request()->route('business_id'));
    $whatsAppUrl = $business['whatsAppUrl'] ?? null;
    $address = $business['address'] ?? 'Sede Principal';
    $contactPhone = $business['contactPhone'] ?? $business['whatsAppLabel'] ?? null;
    $contactEmail = $business['contactEmail'] ?? null;
    $logo = $business['logo'] ?? null;

    $heroTitle = $hero['title'] ?? null;
    $heroSubtitle = $hero['subtitle'] ?? null;
    $customEyebrow = trim((string) ($heroContent['eyebrow'] ?? ''));
    $cleanLocationName = trim((string) ($business['locationName'] ?? ''));
    if ($customEyebrow !== '') {
        $heroBadgeText = $customEyebrow;
    } elseif ($cleanLocationName !== '' && !str_contains($cleanLocationName, '@') && mb_strlen($cleanLocationName) <= 42) {
        $heroBadgeText = $brandName.' · '.$cleanLocationName.' · Soluciones Tecnológicas';
    } else {
        $heroBadgeText = $brandName.' · Soluciones Tecnológicas';
    }
    $heroCtaPrimaryLabel = $heroContent['cta_primary_label'] ?? 'Ver Nuestros Trabajos';
    $heroCtaPrimaryUrl = $heroContent['cta_primary_url'] ?? '#portafolio';
    $heroCtaSecondaryLabel = $heroContent['cta_secondary_label'] ?? 'Conocer Servicios';
    $heroCtaSecondaryUrl = $heroContent['cta_secondary_url'] ?? '#servicios';

    $heroStyle = in_array(($frontendData['heroStyle'] ?? 'orbital'), ['orbital', 'eclipse', 'aurora'], true)
        ? $frontendData['heroStyle']
        : 'orbital';
    $heroStylePreview = !empty($frontendData['heroStylePreview']) || request()->filled('theme');
    $heroStyles = $frontendData['heroStyles'] ?? [
        'orbital' => ['label' => 'Horizonte Vivo'],
        'eclipse' => ['label' => 'Eclipse'],
        'aurora' => ['label' => 'Aurora'],
    ];
    $themePresets = $frontendData['landingThemePresets'] ?? [];

    $whatsAppQuoteUrl = $whatsAppUrl
        ? $whatsAppUrl.'?text='.rawurlencode('Hola '.$brandName.', quiero cotizar un servicio.')
        : '#contacto';
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="{{ $business['subtitle'] ?? 'Soluciones tecnológicas, soporte técnico y seguridad para empresas y hogares.' }}">
    <title>{{ $pageTitle ?? $brandName }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg: {{ $theme['bg'] }};
            --bg-rgb: {{ $theme['bgRgb'] }};
            --accent: {{ $theme['accent'] }};
            --accent-rgb: {{ $theme['accentRgb'] }};
            --accent-ink: {{ $theme['accentInk'] }};
            --secondary: {{ $theme['secondary'] }};
            --secondary-rgb: {{ $theme['secondaryRgb'] }};
            --ink: var(--bg);
            --electric: var(--accent);
            --blue: var(--secondary);
            --muted: #9eb0c8;
            --white: #f8fafc;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        html { scroll-behavior: smooth; }
        body {
            font-family: "Plus Jakarta Sans", sans-serif;
            background: var(--bg);
            color: var(--white);
            line-height: 1.6;
            overflow-x: hidden;
        }
        a { color: inherit; text-decoration: none; }
        img { display: block; max-width: 100%; }
        .container { width: min(1180px, calc(100% - 32px)); margin: 0 auto; position: relative; z-index: 2; }

        /* ── Navbar cápsula en vidrio líquido ─────────────────────── */
        .nav { position: fixed; inset: 14px 0 auto; z-index: 50; }
        .nav-inner {
            height: 66px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            padding: 0 18px;
            background: rgba(var(--bg-rgb), .74);
            border: 1px solid rgba(255, 255, 255, .13);
            border-radius: 999px;
            backdrop-filter: blur(18px);
            box-shadow: 0 16px 40px rgba(0, 0, 0, .34);
        }
        .brand { display: flex; align-items: center; gap: 11px; font-family: "Space Grotesk", sans-serif; font-weight: 700; }
        .brand-mark {
            width: 38px; height: 38px; display: grid; place-items: center; border-radius: 50%;
            background: linear-gradient(135deg, var(--accent), var(--secondary));
            color: var(--accent-ink); font-size: 17px; font-weight: 800;
        }
        .brand img { width: 38px; height: 38px; object-fit: contain; border-radius: 50%; }
        .brand small { display: block; color: var(--muted); font: 600 9.5px "Plus Jakarta Sans", sans-serif; letter-spacing: .12em; text-transform: uppercase; }
        .nav-links { display: flex; align-items: center; gap: 24px; color: #cbd5e1; font-size: 13px; font-weight: 700; }
        .nav-links a { transition: color .2s ease; }
        .nav-links a:hover { color: var(--accent); }
        .nav-actions { display: flex; align-items: center; gap: 10px; }
        .btn {
            display: inline-flex; align-items: center; justify-content: center; gap: 8px;
            min-height: 44px; padding: 0 20px; border: 1px solid transparent;
            border-radius: 999px; font-size: 13px; font-weight: 800; transition: .22s ease; cursor: pointer;
        }
        .btn-primary {
            background: linear-gradient(135deg, var(--accent), rgba(var(--accent-rgb), .82));
            color: var(--accent-ink);
            box-shadow: 0 10px 28px rgba(var(--accent-rgb), .28);
        }
        .btn-primary:hover { filter: brightness(1.1); transform: translateY(-2px); }
        .btn-outline {
            background: rgba(255, 255, 255, .06);
            border-color: rgba(255, 255, 255, .16);
            color: var(--white);
            backdrop-filter: blur(10px);
        }
        .btn-outline:hover { border-color: rgba(var(--accent-rgb), .55); background: rgba(var(--accent-rgb), .12); }
        .menu-btn { display: none; width: 40px; height: 40px; border: 0; border-radius: 50%; background: rgba(255, 255, 255, .09); color: var(--white); font-size: 20px; cursor: pointer; }
        .nav-mobile-actions { display: none; }

        /* ── Barra flotante de vista previa (solo con ?hero= o ?theme=) ── */
        .hero-preview-bar {
            position: fixed; left: 50%; bottom: 16px; transform: translateX(-50%); z-index: 60;
            display: flex; align-items: center; gap: 6px; padding: 6px 10px;
            border-radius: 999px; border: 1px solid rgba(var(--accent-rgb), .4);
            background: rgba(var(--bg-rgb), .9); backdrop-filter: blur(16px);
            box-shadow: 0 18px 44px rgba(0, 0, 0, .55);
            max-width: calc(100vw - 20px); overflow-x: auto;
        }
        .hero-preview-bar span { padding: 0 8px; font-size: 10.5px; font-weight: 800; color: var(--muted); text-transform: uppercase; letter-spacing: .06em; white-space: nowrap; }
        .hero-preview-bar a { padding: 6px 12px; border-radius: 999px; font-size: 11.5px; font-weight: 800; color: #e2e8f0; white-space: nowrap; transition: .18s ease; }
        .hero-preview-bar a:hover { background: rgba(255, 255, 255, .1); }
        .hero-preview-bar a.is-active { background: var(--accent); color: var(--accent-ink); }
        .preview-dot { width: 18px; height: 18px; padding: 0 !important; border-radius: 50%; border: 2px solid rgba(255, 255, 255, .3); flex-shrink: 0; }
        .preview-dot.is-active { border-color: #ffffff; transform: scale(1.15); }
        .landing-toast {
            position: fixed; right: 20px; bottom: 24px; z-index: 90;
            padding: 12px 18px; border-radius: 999px; font-size: 13px; font-weight: 800;
            color: var(--accent-ink); background: var(--accent);
            box-shadow: 0 16px 36px rgba(0, 0, 0, .4);
        }
        .landing-toast.is-error { background: #dc2626; color: #ffffff; }

        /* ── Secciones fluidas sin cortes duros ──────────────────── */
        h1, h2, h3 { font-family: "Space Grotesk", sans-serif; line-height: 1.1; }
        section.fluid-sec {
            position: relative;
            padding: 108px 0;
            overflow: hidden;
            background: var(--bg);
        }
        .sec-aurora {
            position: absolute;
            border-radius: 50%;
            filter: blur(110px);
            pointer-events: none;
            z-index: 0;
            opacity: .34;
        }
        .section-head { max-width: 740px; margin-bottom: 52px; }
        .section-label {
            display: inline-flex; align-items: center; gap: 8px;
            color: var(--accent); font-size: 11.5px; font-weight: 800;
            letter-spacing: .16em; text-transform: uppercase;
        }
        .section-label::before {
            content: ""; width: 22px; height: 2px; border-radius: 999px;
            background: linear-gradient(90deg, var(--accent), transparent);
        }
        h2 { margin-top: 14px; font-size: clamp(32px, 4.2vw, 52px); letter-spacing: -.038em; color: #f8fafc; }
        .section-head p { margin-top: 14px; color: var(--muted); font-size: 16px; line-height: 1.65; }

        /* ── 01. Servicios: Pistas Luminosas fundidas al fondo (sin cajas) ── */
        .service-stream {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 28px 26px;
        }
        .service-track {
            position: relative;
            padding: 32px 26px 34px;
            border-radius: 36px 36px 24px 24px;
            background: linear-gradient(180deg, rgba(var(--accent-rgb), .085) 0%, rgba(var(--secondary-rgb), .03) 45%, transparent 100%);
            transition: transform .3s ease, background .3s ease;
        }
        .service-track::before {
            content: "";
            position: absolute;
            left: 14%;
            right: 14%;
            top: 0;
            height: 1px;
            background: linear-gradient(90deg, transparent, rgba(var(--accent-rgb), .65), transparent);
            transition: left .3s ease, right .3s ease, opacity .3s ease;
        }
        .service-track::after {
            content: "";
            position: absolute;
            inset: 0;
            border-radius: inherit;
            background: radial-gradient(280px circle at var(--sx, 50%) var(--sy, 0%), rgba(var(--accent-rgb), .16), transparent 68%);
            opacity: 0;
            transition: opacity .3s ease;
            pointer-events: none;
        }
        .service-track:hover { transform: translateY(-6px); }
        .service-track:hover::before { left: 4%; right: 4%; }
        .service-track:hover::after { opacity: 1; }
        .service-orb {
            position: relative; z-index: 1;
            display: inline-flex; align-items: center; justify-content: center;
            width: 48px; height: 48px; border-radius: 50%;
            background: radial-gradient(circle at 30% 30%, rgba(var(--accent-rgb), .35), rgba(var(--secondary-rgb), .12));
            box-shadow: 0 0 28px rgba(var(--accent-rgb), .2);
            color: var(--accent); font: 700 13px "Space Grotesk", sans-serif;
        }
        .service-track h3 { position: relative; z-index: 1; margin-top: 22px; font-size: 21px; color: #f8fafc; }
        .service-track p { position: relative; z-index: 1; margin-top: 10px; color: var(--muted); font-size: 14.5px; line-height: 1.65; }

        /* ── 02. Portafolio: Escenas Fundidas sin Marco ──────────── */
        .gallery-fluid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 24px;
        }
        .scene-blend {
            position: relative;
            min-height: 350px;
            overflow: hidden;
            border-radius: 44px 44px 28px 28px;
            background: transparent;
        }
        .scene-blend.featured { grid-column: span 2; }
        .scene-blend img {
            width: 100%; height: 100%; min-height: 350px; object-fit: cover;
            transition: transform .65s ease, filter .45s ease;
            -webkit-mask-image: linear-gradient(180deg, rgba(0,0,0,.95) 0%, rgba(0,0,0,.85) 55%, rgba(0,0,0,.06) 100%);
            mask-image: linear-gradient(180deg, rgba(0,0,0,.95) 0%, rgba(0,0,0,.85) 55%, rgba(0,0,0,.06) 100%);
        }
        .scene-blend:hover img { transform: scale(1.06); filter: saturate(1.12); }
        .scene-blend::before {
            content: "";
            position: absolute;
            left: 16%; right: 16%; top: 0; height: 1px; z-index: 3;
            background: linear-gradient(90deg, transparent, rgba(var(--accent-rgb), .55), transparent);
            pointer-events: none;
        }
        .scene-blend::after {
            content: "";
            position: absolute; inset: 0; z-index: 1; pointer-events: none;
            background: linear-gradient(180deg, rgba(var(--bg-rgb), .08) 0%, rgba(var(--bg-rgb), .32) 45%, rgba(var(--bg-rgb), .98) 96%);
        }
        .scene-copy { position: absolute; z-index: 2; left: 24px; right: 24px; bottom: 22px; }
        .scene-tag {
            display: inline-block; padding: 5px 12px; border-radius: 999px; margin-bottom: 10px;
            background: rgba(var(--accent-rgb), .14); color: var(--accent);
            font-size: 10.5px; font-weight: 800; letter-spacing: .09em; text-transform: uppercase;
            backdrop-filter: blur(8px);
        }
        .scene-copy h3 { font-size: 21px; color: #ffffff; }
        .scene-copy p { margin-top: 7px; color: var(--muted); font-size: 13.5px; line-height: 1.55; }

        /* ── 03. Showroom: Franja Inmersiva con Doble Cápsula ────── */
        .showroom-fluid {
            position: relative;
            padding: 18px 0;
            display: grid;
            grid-template-columns: 1.05fr .95fr;
            gap: 56px;
            align-items: center;
        }
        .showroom-copy p { margin-top: 16px; color: var(--muted); font-size: 16px; }
        .pill-checks { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 24px; }
        .pill-check {
            display: inline-flex; align-items: center; gap: 10px;
            padding: 10px 16px; border-radius: 999px;
            background: linear-gradient(90deg, rgba(var(--accent-rgb), .12), rgba(255, 255, 255, .02));
            color: #e2e8f0; font-size: 13.5px; font-weight: 600;
        }
        .pill-check::before {
            content: "✓"; width: 22px; height: 22px; flex-shrink: 0;
            display: grid; place-items: center; border-radius: 50%;
            background: rgba(var(--accent-rgb), .2); color: var(--accent); font-size: 11px; font-weight: 900;
        }
        .showroom-capsules {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            align-items: start;
        }
        .showroom-cap {
            position: relative;
            overflow: hidden;
            border-radius: 999px 999px 140px 140px;
            padding: 2px;
            background: linear-gradient(180deg, rgba(var(--accent-rgb), .65), transparent 82%);
        }
        .showroom-cap:nth-child(2) { margin-top: 44px; background: linear-gradient(180deg, rgba(var(--secondary-rgb), .7), transparent 82%); }
        .showroom-cap img {
            width: 100%; height: 320px; object-fit: cover; border-radius: inherit;
            -webkit-mask-image: linear-gradient(180deg, #000 58%, transparent 100%);
            mask-image: linear-gradient(180deg, #000 58%, transparent 100%);
        }

        /* ── 04. Nosotros: Retrato Integrado sin Marco ───────────── */
        .about-grid { display: grid; grid-template-columns: .92fr 1.08fr; gap: 64px; align-items: center; }
        .about-visual { position: relative; display: grid; place-items: center; }
        .about-glow {
            position: absolute; inset: 10%; border-radius: 50%;
            background: radial-gradient(circle, rgba(var(--accent-rgb), .32), rgba(var(--secondary-rgb), .22) 55%, transparent 72%);
            filter: blur(42px); pointer-events: none;
        }
        .about-portrait {
            position: relative; z-index: 1; width: 100%; max-width: 440px; aspect-ratio: 4 / 4.4;
            padding: 2px;
            border-radius: 56% 44% 52% 48% / 44% 54% 46% 56%;
            background: linear-gradient(160deg, rgba(var(--accent-rgb), .75), rgba(var(--secondary-rgb), .25) 55%, transparent 92%);
        }
        .about-portrait img {
            width: 100%; height: 100%; object-fit: cover; border-radius: inherit;
            -webkit-mask-image: linear-gradient(180deg, #000 66%, transparent 100%);
            mask-image: linear-gradient(180deg, #000 66%, transparent 100%);
        }
        .about-copy p { margin-top: 18px; color: var(--muted); font-size: 16px; }

        /* ── 05. Ubicación: Panorama Continuo sin Bordes ─────────── */
        .location-grid { display: grid; grid-template-columns: 1.05fr .95fr; gap: 22px; }
        .location-side { display: grid; grid-template-columns: 1fr 1fr; gap: 22px; }
        .loc-scene {
            position: relative; min-height: 380px; overflow: hidden;
            border-radius: 46px 46px 26px 26px;
        }
        .loc-scene img {
            width: 100%; height: 100%; min-height: 380px; object-fit: cover;
            transition: transform .6s ease;
            -webkit-mask-image: linear-gradient(180deg, #000 50%, rgba(0,0,0,.05) 100%);
            mask-image: linear-gradient(180deg, #000 50%, rgba(0,0,0,.05) 100%);
        }
        .loc-scene:hover img { transform: scale(1.05); }
        .loc-scene::after {
            content: ""; position: absolute; inset: 0; pointer-events: none;
            background: linear-gradient(180deg, transparent 32%, rgba(var(--bg-rgb), .96) 96%);
        }
        .loc-copy { position: absolute; z-index: 2; left: 22px; right: 22px; bottom: 20px; }
        .loc-copy span {
            display: inline-block; padding: 4px 11px; border-radius: 999px;
            background: rgba(var(--accent-rgb), .16); color: var(--accent);
            font-size: 10.5px; font-weight: 800; letter-spacing: .08em; text-transform: uppercase;
        }
        .loc-copy h3 { margin-top: 8px; font-size: 20px; color: #ffffff; }
        .loc-copy p { margin-top: 5px; color: var(--muted); font-size: 13px; }

        /* ── 06. Interactivo: Vidrio Líquido + Cápsula Antes/Después ── */
        .interactive-grid { display: grid; grid-template-columns: 1.15fr .85fr; gap: 28px; align-items: stretch; }
        .liquid-panel {
            position: relative;
            padding: 36px 32px;
            border-radius: 40px 40px 28px 28px;
            background: linear-gradient(165deg, rgba(255, 255, 255, .065) 0%, rgba(var(--accent-rgb), .04) 40%, transparent 100%);
            backdrop-filter: blur(18px);
        }
        .liquid-panel::before {
            content: ""; position: absolute; left: 12%; right: 12%; top: 0; height: 1px;
            background: linear-gradient(90deg, transparent, rgba(var(--accent-rgb), .65), transparent);
        }
        .before-after {
            position: relative; height: 330px; margin-top: 24px; overflow: hidden;
            border-radius: 32px; background: var(--bg); user-select: none;
            box-shadow: 0 24px 55px rgba(0, 0, 0, .42);
        }
        .before-after img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; }
        .before-after .before { clip-path: inset(0 50% 0 0); filter: grayscale(.75) contrast(1.08); }
        .before-after .handle { position: absolute; top: 0; bottom: 0; left: 50%; width: 2.5px; background: var(--accent); cursor: ew-resize; box-shadow: 0 0 18px var(--accent); }
        .before-after .handle::after {
            content: "↔"; position: absolute; top: 50%; left: 50%; width: 44px; height: 44px;
            display: grid; place-items: center; transform: translate(-50%, -50%);
            border: 2px solid #ffffff; border-radius: 50%; background: var(--accent);
            color: var(--accent-ink); font-weight: 900; box-shadow: 0 8px 24px rgba(var(--accent-rgb), .45);
        }
        .quick-form { display: grid; gap: 14px; margin-top: 24px; }
        .quick-types { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
        .quick-type {
            padding: 11px 14px; border: 1px solid rgba(255, 255, 255, .14); border-radius: 999px;
            background: rgba(var(--bg-rgb), .55); color: #dbeafe; font-size: 12px; font-weight: 700; cursor: pointer; transition: .2s ease;
        }
        .quick-type.active { border-color: var(--accent); background: rgba(var(--accent-rgb), .18); color: var(--accent); }

        /* ── 07. Contacto: Halo Atmosférico + Formulario Líquido ─── */
        .contact-sec {
            background:
                radial-gradient(ellipse 75% 70% at 20% 40%, rgba(var(--secondary-rgb), .32), transparent 62%),
                radial-gradient(ellipse 65% 60% at 85% 65%, rgba(var(--accent-rgb), .2), transparent 62%),
                var(--bg);
        }
        .contact-grid { display: grid; grid-template-columns: .95fr 1.05fr; gap: 56px; align-items: center; }
        .contact-details { display: flex; flex-wrap: wrap; gap: 12px; margin-top: 28px; }
        .contact-pill {
            flex: 1 1 220px;
            padding: 16px 22px; border-radius: 26px;
            background: linear-gradient(135deg, rgba(255, 255, 255, .07), transparent 90%);
            backdrop-filter: blur(12px);
            font-size: 14px; color: #e2e8f0;
        }
        .contact-pill strong { display: block; margin-bottom: 3px; color: var(--accent); font-size: 11px; text-transform: uppercase; letter-spacing: .1em; }
        .quote-form { display: grid; gap: 14px; margin-top: 24px; }
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
        .form-field { display: grid; gap: 6px; }
        .form-field label { color: #cbd5e1; font-size: 12px; font-weight: 700; padding-left: 6px; }
        .form-field input, .form-field select, .form-field textarea {
            width: 100%; padding: 13px 16px;
            border: 1px solid rgba(255, 255, 255, .14); border-radius: 18px;
            background: rgba(var(--bg-rgb), .72); color: var(--white);
            font: 500 14px "Plus Jakarta Sans", sans-serif; outline: none; transition: .2s ease;
        }
        .form-field input:focus, .form-field select:focus, .form-field textarea:focus {
            border-color: var(--accent);
            box-shadow: 0 0 0 3px rgba(var(--accent-rgb), .16);
        }
        .form-field textarea { min-height: 112px; resize: vertical; }
        .form-field input::placeholder, .form-field textarea::placeholder { color: #7588a1; }
        .quote-form .btn { width: 100%; margin-top: 6px; border: 0; min-height: 48px; }

        /* ── Footer minimalista fusionado ────────────────────────── */
        footer {
            padding: 36px 0;
            background: linear-gradient(180deg, var(--bg), rgba(0, 0, 0, .55));
            border-top: 1px solid rgba(255, 255, 255, .07);
            color: var(--muted); font-size: 13px;
        }
        .footer-inner { display: flex; align-items: center; justify-content: space-between; gap: 20px; }
        .footer-links { display: flex; gap: 20px; }
        .footer-links a:hover { color: var(--accent); }

        @media (max-width: 960px) {
            .nav-inner { border-radius: 20px; }
            .nav-links {
                display: none; position: absolute; top: 74px; left: 0; right: 0;
                flex-direction: column; align-items: stretch; gap: 0; padding: 14px;
                border: 1px solid rgba(255, 255, 255, .14); border-radius: 22px;
                background: rgba(var(--bg-rgb), .96); backdrop-filter: blur(18px);
            }
            .nav-links.open { display: flex; }
            .nav-links a { padding: 12px; }
            .menu-btn { display: block; }
            .nav-actions .btn-outline { display: none; }
            .nav-mobile-actions { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; margin-top: 8px; padding-top: 10px; border-top: 1px solid rgba(255, 255, 255, .1); }
            .service-stream { grid-template-columns: 1fr 1fr; }
            .gallery-fluid, .showroom-fluid, .about-grid, .location-grid, .interactive-grid, .contact-grid { grid-template-columns: 1fr; }
            .scene-blend.featured { grid-column: auto; }
            .location-side { grid-template-columns: 1fr 1fr; }
        }
        @media (max-width: 620px) {
            .container { width: min(100% - 24px, 1180px); }
            .nav { inset: 8px 0 auto; }
            .nav-inner { height: 56px; padding: 0 12px; border-radius: 999px; }
            .brand img, .brand-mark { width: 34px; height: 34px; }
            .brand span { font-size: 13.5px; }
            .brand small { font-size: 9px; }
            .nav-actions .btn-primary { display: none; }
            section.fluid-sec { padding: 72px 0; }
            .section-head { margin-bottom: 34px; }
            .service-stream, .gallery-fluid, .location-side { grid-template-columns: 1fr; }
            .showroom-capsules { gap: 14px; }
            .showroom-cap img { height: 220px; }
            .showroom-cap:nth-child(2) { margin-top: 24px; }
            .liquid-panel { padding: 26px 20px; }
            .form-row { grid-template-columns: 1fr; }
            .footer-inner { flex-direction: column; text-align: center; }
        }
    </style>
</head>
<body>
    <header class="nav">
        <div class="container nav-inner">
            <a href="{{ $landingUrl }}" class="brand" aria-label="{{ $brandName }}">
                @if ($logo)
                    <img src="{{ $logo }}" alt="{{ $brandName }}">
                @else
                    <span class="brand-mark">{{ mb_strtoupper(mb_substr($brandName, 0, 1)) }}</span>
                @endif
                <span>{{ $brandName }}<small>Soluciones tecnológicas</small></span>
            </a>
            <nav class="nav-links" id="landingNav">
                @if (!empty($sections['services']))<a href="#servicios" onclick="closeLandingNav()">Servicios</a>@endif
                @if (!empty($sections['portfolio']))<a href="#portafolio" onclick="closeLandingNav()">Proyectos</a>@endif
                @if (!empty($sections['showroom']))<a href="#laboratorio" onclick="closeLandingNav()">Showroom</a>@endif
                @if (!empty($sections['about']))<a href="#nosotros" onclick="closeLandingNav()">La Empresa</a>@endif
                @if (!empty($sections['location']))<a href="#ubicacion" onclick="closeLandingNav()">Ubicación</a>@endif
                @if (!empty($sections['contact']))<a href="#contacto" onclick="closeLandingNav()">Contacto</a>@endif
                <div class="nav-mobile-actions">
                    <a class="btn btn-outline" href="{{ $catalogUrl }}">Mi tienda</a>
                    <a class="btn btn-primary" href="{{ $whatsAppQuoteUrl }}" @if ($whatsAppUrl) target="_blank" rel="noopener" @endif>Cotizar</a>
                </div>
            </nav>
            <div class="nav-actions">
                <a class="btn btn-outline" href="{{ $catalogUrl }}">Mi tienda</a>
                <a class="btn btn-primary" href="{{ $whatsAppQuoteUrl }}" @if ($whatsAppUrl) target="_blank" rel="noopener" @endif>Cotizar</a>
                <button class="menu-btn" type="button" aria-label="Abrir menú" onclick="document.getElementById('landingNav').classList.toggle('open')">☰</button>
            </div>
        </div>
    </header>

    <main>
        @include('ecommerce::storefront.landing.partials.hero-'.$heroStyle)

        @if (!empty($sections['services']))
            <section id="servicios" class="fluid-sec">
                <div class="sec-aurora" style="width:520px;height:520px;left:-140px;top:40px;background:var(--secondary);" aria-hidden="true"></div>
                <div class="container">
                    <div class="section-head">
                        <span class="section-label">{{ $servicesContent['label'] ?? '01 / Servicios' }}</span>
                        <h2>{{ $servicesContent['title'] ?? 'Soluciones para cada necesidad' }}</h2>
                        <p>{{ $servicesContent['subtitle'] ?? 'Un solo equipo para atender tus equipos, infraestructura y proyectos tecnológicos.' }}</p>
                    </div>
                    <div class="service-stream">
                        @foreach (($servicesContent['items'] ?? []) as $sIdx => $service)
                            <article class="service-track" data-glow-track>
                                <span class="service-orb">{{ str_pad((string) ($sIdx + 1), 2, '0', STR_PAD_LEFT) }}</span>
                                <h3>{{ $service['title'] ?? '' }}</h3>
                                <p>{{ $service['description'] ?? '' }}</p>
                            </article>
                        @endforeach
                    </div>
                </div>
            </section>
        @endif

        @if (!empty($sections['portfolio']))
            <section id="portafolio" class="fluid-sec">
                <div class="sec-aurora" style="width:560px;height:560px;right:-160px;top:60px;background:var(--accent);" aria-hidden="true"></div>
                <div class="container">
                    <div class="section-head">
                        <span class="section-label">{{ $portfolioContent['label'] ?? '02 / Galería & Evidencia Técnica' }}</span>
                        <h2>{{ $portfolioContent['title'] ?? 'Nuestros Trabajos en Acción' }}</h2>
                        <p>{{ $portfolioContent['subtitle'] ?? '' }}</p>
                    </div>
                    <div class="gallery-fluid">
                        @foreach (($portfolioContent['items'] ?? []) as $pIdx => $project)
                            <article class="scene-blend {{ $pIdx === 0 ? 'featured' : '' }}">
                                <img src="{{ $project['imageUrl'] ?? ($project['image'] ?? '') }}" alt="{{ $project['title'] ?? $brandName }}" loading="lazy">
                                <div class="scene-copy">
                                    <span class="scene-tag">{{ $project['tag'] ?? 'Proyecto' }}</span>
                                    <h3>{{ $project['title'] ?? '' }}</h3>
                                    <p>{{ $project['description'] ?? '' }}</p>
                                </div>
                            </article>
                        @endforeach
                    </div>
                </div>
            </section>
        @endif

        @if (!empty($sections['showroom']))
            <section id="laboratorio" class="fluid-sec">
                <div class="sec-aurora" style="width:620px;height:420px;left:22%;top:12%;background:linear-gradient(135deg,var(--accent),var(--secondary));" aria-hidden="true"></div>
                <div class="container">
                    <div class="showroom-fluid">
                        <div class="showroom-copy">
                            <span class="section-label">{{ $showroomContent['label'] ?? '03 / Experiencia Completa' }}</span>
                            <h2>{{ $showroomContent['title'] ?? 'Visita nuestro showroom o compra online 24/7' }}</h2>
                            <p>{{ $showroomContent['description'] ?? '' }}</p>
                            <div class="pill-checks">
                                @foreach (($showroomContent['bullets'] ?? []) as $bullet)
                                    <div class="pill-check">{{ $bullet }}</div>
                                @endforeach
                            </div>
                            <a class="btn btn-primary" href="{{ $catalogUrl }}" style="margin-top:28px;">{{ $showroomContent['cta_label'] ?? 'Ir a la Tienda Oficial' }} →</a>
                        </div>
                        <div class="showroom-capsules">
                            @foreach (($showroomContent['imageUrls'] ?? []) as $shIdx => $shImg)
                                <div class="showroom-cap">
                                    <img src="{{ $shImg }}" alt="Showroom {{ $brandName }} {{ $shIdx + 1 }}" loading="lazy">
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </section>
        @endif

        @if (!empty($sections['about']))
            <section id="nosotros" class="fluid-sec">
                <div class="container about-grid">
                    <div class="about-visual">
                        <div class="about-glow" aria-hidden="true"></div>
                        <div class="about-portrait">
                            <img src="{{ $aboutContent['imageUrl'] ?? ($aboutContent['image'] ?? '') }}" alt="{{ $brandName }}" loading="lazy">
                        </div>
                    </div>
                    <div class="about-copy">
                        <span class="section-label">{{ $aboutContent['label'] ?? '04 / Nosotros' }}</span>
                        <h2>{{ $aboutContent['title'] ?? 'Tu aliado tecnológico integral' }}</h2>
                        <p>{{ $aboutContent['description'] ?? '' }}</p>
                        <div class="pill-checks">
                            @foreach (($aboutContent['bullets'] ?? []) as $bullet)
                                <div class="pill-check">{{ $bullet }}</div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </section>
        @endif

        @if (!empty($sections['location']))
            <section id="ubicacion" class="fluid-sec">
                <div class="sec-aurora" style="width:480px;height:480px;right:-120px;bottom:0;background:var(--secondary);" aria-hidden="true"></div>
                <div class="container">
                    <div class="section-head">
                        <span class="section-label">{{ $locationContent['label'] ?? '05 / Nuestras Instalaciones' }}</span>
                        <h2>{{ $locationContent['title'] ?? 'Conoce Nuestra Tienda' }}</h2>
                        <p>{{ $locationContent['subtitle'] ?? '' }}</p>
                    </div>
                    @php $locItems = $locationContent['items'] ?? []; @endphp
                    @if (!empty($locItems))
                        <div class="location-grid">
                            <div class="loc-scene">
                                <img src="{{ $locItems[0]['imageUrl'] ?? ($locItems[0]['image'] ?? '') }}" alt="{{ $locItems[0]['title'] ?? $brandName }}" loading="lazy">
                                <div class="loc-copy">
                                    <span>{{ $locItems[0]['tag'] ?? 'Sede Principal' }}</span>
                                    <h3>{{ $locItems[0]['title'] ?? $brandName }}</h3>
                                    <p>{{ $locItems[0]['description'] ?? $address }}</p>
                                </div>
                            </div>
                            <div class="location-side">
                                @foreach (array_slice($locItems, 1, 2) as $locCard)
                                    <div class="loc-scene">
                                        <img src="{{ $locCard['imageUrl'] ?? ($locCard['image'] ?? '') }}" alt="{{ $locCard['title'] ?? $brandName }}" loading="lazy">
                                        <div class="loc-copy">
                                            <span>{{ $locCard['tag'] ?? '' }}</span>
                                            <h3>{{ $locCard['title'] ?? '' }}</h3>
                                            <p>{{ $locCard['description'] ?? '' }}</p>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>
            </section>
        @endif

        @if (!empty($sections['interactive']))
            <section id="interactivo" class="fluid-sec">
                <div class="sec-aurora" style="width:520px;height:520px;left:-140px;bottom:-60px;background:var(--accent);" aria-hidden="true"></div>
                <div class="container interactive-grid">
                    <div class="liquid-panel">
                        <span class="section-label">{{ $interactiveContent['before_after_label'] ?? '06 / Transformación Real' }}</span>
                        <h2 style="font-size:clamp(26px,3.2vw,38px);">{{ $interactiveContent['before_after_title'] ?? 'Antes y Después en Laboratorio' }}</h2>
                        <p style="margin-top:10px;color:var(--muted);font-size:14.5px;">{{ $interactiveContent['before_after_subtitle'] ?? '' }}</p>
                        <div class="before-after" id="beforeAfter" onpointerdown="startBeforeAfter(event)">
                            <img src="{{ $interactiveContent['afterImageUrl'] ?? ($interactiveContent['after_image'] ?? '') }}" alt="Después">
                            <img class="before" id="beforeImage" src="{{ $interactiveContent['beforeImageUrl'] ?? ($interactiveContent['before_image'] ?? '') }}" alt="Antes">
                            <div class="handle" id="beforeHandle"></div>
                        </div>
                    </div>
                    <div class="liquid-panel">
                        <span class="section-label">{{ $interactiveContent['quote_label'] ?? 'Cotizador Instantáneo' }}</span>
                        <h2 style="font-size:clamp(26px,3.2vw,38px);">{{ $interactiveContent['quote_title'] ?? 'Arma tu Consulta' }}</h2>
                        <p style="margin-top:10px;color:var(--muted);font-size:14.5px;">{{ $interactiveContent['quote_subtitle'] ?? '' }}</p>
                        <div class="quick-form">
                            <div class="form-field">
                                <label for="quickService">¿Qué solución necesitas?</label>
                                <select id="quickService">
                                    @foreach (($interactiveContent['quote_options'] ?? ['Consulta general']) as $opt)
                                        <option>{{ $opt }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="quick-types">
                                <button class="quick-type active" type="button" data-client="Hogar / Personal" onclick="selectQuickClient(this)">Hogar / Personal</button>
                                <button class="quick-type" type="button" data-client="Negocio / Empresa" onclick="selectQuickClient(this)">Negocio / Empresa</button>
                            </div>
                            <div class="form-field">
                                <label for="quickLocation">Ubicación</label>
                                <input id="quickLocation" type="text" placeholder="{{ $interactiveContent['quote_location_placeholder'] ?? 'Ej. Centro, oficina o distrito' }}">
                            </div>
                            <button class="btn btn-primary" type="button" onclick="sendQuickQuote()">Cotizar por WhatsApp →</button>
                        </div>
                    </div>
                </div>
            </section>
        @endif

        @if (!empty($sections['contact']))
            <section id="contacto" class="fluid-sec contact-sec">
                <div class="container contact-grid">
                    <div>
                        <span class="section-label">{{ $contactContent['label'] ?? 'Contacto' }}</span>
                        <h2>{{ $contactContent['title'] ?? 'Cuéntanos qué necesitas' }}</h2>
                        <p style="margin-top:16px;color:var(--muted);font-size:16px;">{{ $contactContent['subtitle'] ?? '' }}</p>
                        <div class="contact-details">
                            @if (!str_contains((string) $address, '@'))
                                <div class="contact-pill"><strong>Ubicación</strong>{{ $address }}</div>
                            @endif
                            @if ($contactPhone)
                                <div class="contact-pill"><strong>Teléfono</strong>{{ $contactPhone }}</div>
                            @endif
                            @if ($contactEmail)
                                <div class="contact-pill"><strong>Correo</strong>{{ $contactEmail }}</div>
                            @endif
                        </div>
                    </div>
                    <div class="liquid-panel">
                        <h3 style="font-size:28px;">{{ $contactContent['form_title'] ?? 'Solicita una cotización' }}</h3>
                        <p style="margin-top:8px;color:var(--muted);font-size:14.5px;">{{ $contactContent['form_subtitle'] ?? '' }}</p>
                        <form class="quote-form" id="landingQuoteForm" data-whatsapp-url="{{ $whatsAppUrl }}" onsubmit="submitLandingQuote(event)">
                            <div class="form-field">
                                <label for="quoteName">Nombre o Razón Social *</label>
                                <input id="quoteName" name="name" type="text" required placeholder="Ej. Empresa / Nombre completo">
                            </div>
                            <div class="form-row">
                                <div class="form-field">
                                    <label for="quotePhone">Teléfono / WhatsApp *</label>
                                    <input id="quotePhone" name="phone" type="tel" required placeholder="Ej. 999 888 777">
                                </div>
                                <div class="form-field">
                                    <label for="quoteEmail">Correo Electrónico</label>
                                    <input id="quoteEmail" name="email" type="email" placeholder="correo@empresa.com">
                                </div>
                            </div>
                            <div class="form-field">
                                <label for="quoteService">Tipo de Servicio *</label>
                                <select id="quoteService" name="service" required>
                                    <option value="">Selecciona una opción</option>
                                    @foreach (($interactiveContent['quote_options'] ?? ['Consulta General']) as $opt)
                                        <option>{{ $opt }}</option>
                                    @endforeach
                                    <option>Consulta General</option>
                                </select>
                            </div>
                            <div class="form-field">
                                <label for="quoteDetails">Detalle de tu requerimiento *</label>
                                <textarea id="quoteDetails" name="details" required placeholder="Describe los equipos, cantidad o servicio técnico que necesitas..."></textarea>
                            </div>
                            <button class="btn btn-primary" type="submit">Enviar solicitud por WhatsApp →</button>
                        </form>
                    </div>
                </div>
            </section>
        @endif
    </main>

    <footer>
        <div class="container footer-inner">
            <span>© {{ date('Y') }} {{ $brandName }}. Todos los derechos reservados.</span>
            <div class="footer-links">
                <a href="{{ $landingUrl }}">Inicio</a>
                <a href="{{ $catalogUrl }}">Mi tienda</a>
                @if (!empty($sections['contact']))<a href="#contacto">Contacto</a>@endif
            </div>
        </div>
    </footer>

    @if ($heroStylePreview)
        <nav class="hero-preview-bar" aria-label="Vista previa de Hero y Colores">
            <span>Hero</span>
            @foreach ($heroStyles as $key => $meta)
                <a href="{{ $landingUrl }}?hero={{ $key }}&theme={{ $theme['preset'] }}" class="{{ $heroStyle === $key ? 'is-active' : '' }}">
                    {{ $meta['label'] ?? ucfirst($key) }}
                </a>
            @endforeach
            @if (!empty($themePresets))
                <span>Color</span>
                @foreach ($themePresets as $pKey => $pMeta)
                    <a
                        href="{{ $landingUrl }}?hero={{ $heroStyle }}&theme={{ $pKey }}"
                        class="preview-dot {{ ($theme['preset'] ?? '') === $pKey ? 'is-active' : '' }}"
                        style="background: {{ $pMeta['accent'] }};"
                        title="{{ $pMeta['label'] }}"
                        aria-label="Tema {{ $pMeta['label'] }}"
                    ></a>
                @endforeach
            @endif
        </nav>
    @endif

    <script>
        var landingWhatsAppUrl = @json($whatsAppUrl);
        var landingBrandName = @json($brandName);
        var quickClientType = 'Hogar / Personal';

        function closeLandingNav() {
            var nav = document.getElementById('landingNav');
            if (nav) nav.classList.remove('open');
        }

        function showLandingToast(message, isError) {
            var prev = document.getElementById('landingToast');
            if (prev) prev.remove();
            var el = document.createElement('div');
            el.id = 'landingToast';
            el.className = 'landing-toast' + (isError ? ' is-error' : '');
            el.textContent = message;
            document.body.appendChild(el);
            setTimeout(function () { el.remove(); }, 3400);
        }

        // Halo interactivo suave en las pistas de servicios
        if (window.matchMedia('(pointer: fine)').matches) {
            document.querySelectorAll('[data-glow-track]').forEach(function (el) {
                el.addEventListener('pointermove', function (e) {
                    var r = el.getBoundingClientRect();
                    el.style.setProperty('--sx', (e.clientX - r.left) + 'px');
                    el.style.setProperty('--sy', (e.clientY - r.top) + 'px');
                });
            });
        }

        function updateBeforeAfter(event) {
            var root = document.getElementById('beforeAfter');
            var beforeImage = document.getElementById('beforeImage');
            var handle = document.getElementById('beforeHandle');
            if (!root || !beforeImage || !handle) return;

            var rect = root.getBoundingClientRect();
            var percent = Math.max(5, Math.min(95, ((event.clientX - rect.left) / rect.width) * 100));
            beforeImage.style.clipPath = 'inset(0 ' + (100 - percent) + '% 0 0)';
            handle.style.left = percent + '%';
        }

        function startBeforeAfter(event) {
            var root = event.currentTarget;
            root.setPointerCapture(event.pointerId);
            updateBeforeAfter(event);
            root.onpointermove = function (moveEvent) {
                if (root.hasPointerCapture(moveEvent.pointerId)) updateBeforeAfter(moveEvent);
            };
            root.onpointerup = function () {
                root.onpointermove = null;
            };
        }

        function selectQuickClient(button) {
            quickClientType = button.dataset.client;
            document.querySelectorAll('.quick-type').forEach(function (item) {
                item.classList.toggle('active', item === button);
            });
        }

        function sendQuickQuote() {
            if (!landingWhatsAppUrl) {
                showLandingToast('Aún no hay un WhatsApp configurado para esta tienda.', true);
                return;
            }
            var service = document.getElementById('quickService').value;
            var location = document.getElementById('quickLocation').value.trim() || 'No especificada';
            var message = [
                'Hola ' + landingBrandName + ', quiero cotizar:',
                '• Servicio: ' + service,
                '• Tipo: ' + quickClientType,
                '• Ubicación: ' + location
            ].join('\n');
            window.open(landingWhatsAppUrl + '?text=' + encodeURIComponent(message), '_blank', 'noopener');
        }

        function submitLandingQuote(event) {
            event.preventDefault();
            var form = event.currentTarget;
            var whatsappUrl = form.dataset.whatsappUrl;
            if (!whatsappUrl) {
                showLandingToast('Aún no hay un WhatsApp configurado para esta tienda.', true);
                return;
            }

            var data = new FormData(form);
            var message = [
                'Hola ' + landingBrandName + ', quiero solicitar una cotización:',
                '• Nombre / Razón Social: ' + data.get('name'),
                '• Teléfono / WhatsApp: ' + data.get('phone'),
                '• Correo: ' + (data.get('email') || 'No indicado'),
                '• Servicio: ' + data.get('service'),
                '• Detalle: ' + data.get('details')
            ].join('\n');

            window.open(whatsappUrl + '?text=' + encodeURIComponent(message), '_blank', 'noopener');
        }
    </script>
</body>
</html>
