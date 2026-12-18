<?php
/**
 * landing-page.php
 * Landing page institucional do LavaJato Express
 * Bacuri Digital
 */

$siteName = 'LavaJato Express';
$brandName = 'Bacuri Digital';
$whatsapp = '5571993143374';
$whatsappMsg = rawurlencode('Olá, Bacuri Digital! Quero conhecer o LavaJato Express para controlar meu lava jato.');
$currentUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https://' : 'http://')
    . ($_SERVER['HTTP_HOST'] ?? 'localhost')
    . ($_SERVER['REQUEST_URI'] ?? '/landing-page.php');

$loginUrl = 'login.php';
$appUrl = 'index.php';
$ogImage = 'assets/img/og-lavajato-express.png';
$favicon = 'assets/img/favicon-lavajato.png';
?>
<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($siteName) ?> | Controle completo para lava jato</title>

    <meta name="description" content="Sistema completo para controle de lava jato: clientes, veículos, serviços, caixa, pagamentos, relatórios e gestão diária em uma plataforma simples e responsiva.">
    <meta name="theme-color" content="#0ea5e9">
    <meta name="author" content="<?= htmlspecialchars($brandName) ?>">
    <meta name="robots" content="index, follow">

    <meta property="og:title" content="<?= htmlspecialchars($siteName) ?> | Controle completo para lava jato">
    <meta property="og:description" content="Organize atendimentos, serviços, clientes, veículos, caixa e relatórios do seu lava jato com uma solução profissional da Bacuri Digital.">
    <meta property="og:type" content="website">
    <meta property="og:url" content="<?= htmlspecialchars($currentUrl) ?>">
    <meta property="og:image" content="<?= htmlspecialchars($ogImage) ?>">
    <meta property="og:site_name" content="<?= htmlspecialchars($siteName) ?>">

    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?= htmlspecialchars($siteName) ?> | Controle completo para lava jato">
    <meta name="twitter:description" content="Sistema web responsivo para gestão de lava jato, estética automotiva e serviços rápidos.">
    <meta name="twitter:image" content="<?= htmlspecialchars($ogImage) ?>">

    <link rel="icon" href="<?= htmlspecialchars($favicon) ?>">
    <link rel="apple-touch-icon" href="<?= htmlspecialchars($favicon) ?>">

    <style>
        :root {
            --bg: #06111f;
            --bg-soft: #0b1f35;
            --bg-card: rgba(255, 255, 255, .08);
            --bg-card-strong: rgba(255, 255, 255, .12);
            --text: #f8fafc;
            --muted: #cbd5e1;
            --muted-2: #94a3b8;
            --primary: #0ea5e9;
            --primary-2: #22d3ee;
            --green: #22c55e;
            --yellow: #facc15;
            --danger: #fb7185;
            --border: rgba(255, 255, 255, .14);
            --shadow: 0 24px 80px rgba(2, 8, 23, .42);
            --radius: 24px;
            --radius-sm: 16px;
            --max: 1180px;
        }

        * {
            box-sizing: border-box;
        }

        html {
            scroll-behavior: smooth;
        }

        body {
            margin: 0;
            font-family: Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Arial, sans-serif;
            color: var(--text);
            background:
                radial-gradient(circle at top left, rgba(14, 165, 233, .36), transparent 32rem),
                radial-gradient(circle at 80% 10%, rgba(34, 211, 238, .24), transparent 30rem),
                linear-gradient(180deg, #06111f 0%, #081827 48%, #07111d 100%);
            overflow-x: hidden;
        }

        body::before {
            content: "";
            position: fixed;
            inset: 0;
            pointer-events: none;
            background-image:
                linear-gradient(rgba(255,255,255,.035) 1px, transparent 1px),
                linear-gradient(90deg, rgba(255,255,255,.035) 1px, transparent 1px);
            background-size: 48px 48px;
            mask-image: linear-gradient(to bottom, rgba(0,0,0,.8), transparent 75%);
            z-index: -2;
        }

        a {
            color: inherit;
            text-decoration: none;
        }

        img {
            max-width: 100%;
            display: block;
        }

        .container {
            width: min(var(--max), calc(100% - 32px));
            margin-inline: auto;
        }

        .topbar {
            position: sticky;
            top: 0;
            z-index: 50;
            border-bottom: 1px solid rgba(255, 255, 255, .10);
            background: rgba(6, 17, 31, .82);
            backdrop-filter: blur(18px);
        }

        .nav {
            min-height: 78px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 18px;
        }

        .brand {
            display: inline-flex;
            align-items: center;
            gap: 12px;
            min-width: 0;
        }

        .brand-mark {
            width: 46px;
            height: 46px;
            border-radius: 16px;
            display: grid;
            place-items: center;
            background:
                linear-gradient(135deg, rgba(14, 165, 233, .96), rgba(34, 211, 238, .88)),
                #0ea5e9;
            box-shadow: 0 14px 38px rgba(14, 165, 233, .35);
            position: relative;
            overflow: hidden;
            flex: 0 0 auto;
        }

        .brand-mark::after,
        .shine::after {
            content: "";
            position: absolute;
            inset: -45%;
            background: linear-gradient(115deg, transparent 38%, rgba(255,255,255,.78) 50%, transparent 62%);
            transform: translateX(-120%) rotate(8deg);
            animation: shine 3.8s ease-in-out infinite;
        }

        .brand-icon {
            font-size: 24px;
            position: relative;
            z-index: 2;
            filter: drop-shadow(0 2px 4px rgba(2, 8, 23, .18));
        }

        .brand-text {
            display: grid;
            line-height: 1.05;
            min-width: 0;
        }

        .brand-text strong {
            font-size: 1.02rem;
            letter-spacing: -.02em;
            white-space: nowrap;
        }

        .brand-text span {
            color: var(--muted-2);
            font-size: .78rem;
            margin-top: 4px;
            white-space: nowrap;
        }

        .nav-links {
            display: flex;
            align-items: center;
            gap: 4px;
        }

        .nav-links a {
            color: var(--muted);
            font-size: .92rem;
            padding: 10px 12px;
            border-radius: 999px;
            transition: .2s ease;
        }

        .nav-links a:hover {
            color: #fff;
            background: rgba(255, 255, 255, .09);
        }

        .nav-actions {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .menu-btn {
            display: none;
            width: 42px;
            height: 42px;
            border: 1px solid var(--border);
            color: #fff;
            border-radius: 14px;
            background: rgba(255, 255, 255, .08);
            cursor: pointer;
            font-size: 20px;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            border: 0;
            border-radius: 999px;
            min-height: 46px;
            padding: 0 18px;
            font-weight: 700;
            font-size: .94rem;
            cursor: pointer;
            transition: transform .18s ease, box-shadow .18s ease, background .18s ease;
            white-space: nowrap;
        }

        .btn:hover {
            transform: translateY(-1px);
        }

        .btn-primary {
            color: #031425;
            background: linear-gradient(135deg, #7dd3fc, #22d3ee);
            box-shadow: 0 16px 38px rgba(34, 211, 238, .26);
        }

        .btn-dark {
            color: #fff;
            background: rgba(255,255,255,.10);
            border: 1px solid var(--border);
        }

        .btn-whatsapp {
            color: #052e16;
            background: linear-gradient(135deg, #86efac, #22c55e);
            box-shadow: 0 16px 38px rgba(34, 197, 94, .24);
        }

        .hero {
            position: relative;
            padding: 76px 0 56px;
        }

        .hero-grid {
            display: grid;
            grid-template-columns: minmax(0, 1.08fr) minmax(320px, .92fr);
            gap: 42px;
            align-items: center;
        }

        .badge {
            display: inline-flex;
            align-items: center;
            gap: 9px;
            padding: 9px 13px;
            border-radius: 999px;
            color: #e0f2fe;
            background: rgba(14, 165, 233, .16);
            border: 1px solid rgba(125, 211, 252, .22);
            box-shadow: inset 0 1px 0 rgba(255,255,255,.08);
            font-size: .88rem;
            font-weight: 700;
        }

        h1 {
            margin: 22px 0 16px;
            font-size: clamp(2.25rem, 5vw, 5rem);
            line-height: .95;
            letter-spacing: -.07em;
        }

        .gradient-text {
            background: linear-gradient(135deg, #f8fafc 0%, #bae6fd 38%, #67e8f9 100%);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }

        .hero-lead {
            max-width: 670px;
            margin: 0;
            color: var(--muted);
            font-size: clamp(1.02rem, 1.8vw, 1.28rem);
            line-height: 1.7;
        }

        .hero-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            margin-top: 28px;
        }

        .hero-points {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 12px;
            margin-top: 28px;
            max-width: 720px;
        }

        .point {
            border: 1px solid var(--border);
            background: rgba(255,255,255,.07);
            border-radius: 18px;
            padding: 14px;
        }

        .point strong {
            display: block;
            font-size: 1.08rem;
            margin-bottom: 5px;
        }

        .point span {
            color: var(--muted-2);
            font-size: .86rem;
            line-height: 1.35;
        }

        .mockup {
            position: relative;
        }

        .phone {
            width: min(100%, 430px);
            margin-left: auto;
            border-radius: 36px;
            border: 1px solid rgba(255,255,255,.18);
            background:
                linear-gradient(180deg, rgba(255,255,255,.13), rgba(255,255,255,.06)),
                rgba(15, 23, 42, .82);
            padding: 18px;
            box-shadow: var(--shadow);
            position: relative;
            overflow: hidden;
        }

        .phone::before {
            content: "";
            position: absolute;
            inset: 0;
            background: radial-gradient(circle at 30% -5%, rgba(34,211,238,.22), transparent 36%);
            pointer-events: none;
        }

        .phone-top {
            position: relative;
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 8px 8px 16px;
        }

        .status-pill {
            padding: 7px 10px;
            border-radius: 999px;
            background: rgba(34, 197, 94, .16);
            color: #bbf7d0;
            border: 1px solid rgba(34, 197, 94, .28);
            font-size: .78rem;
            font-weight: 800;
        }

        .phone-title {
            position: relative;
            margin: 0 0 14px;
            font-size: 1.22rem;
            letter-spacing: -.03em;
        }

        .dash-cards {
            position: relative;
            display: grid;
            gap: 12px;
        }

        .dash-card {
            border: 1px solid rgba(255,255,255,.13);
            border-radius: 22px;
            padding: 15px;
            background: rgba(255,255,255,.08);
        }

        .dash-card.row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }

        .dash-card small {
            display: block;
            color: var(--muted-2);
            margin-bottom: 6px;
        }

        .dash-card strong {
            font-size: 1.25rem;
        }

        .progress {
            height: 10px;
            border-radius: 999px;
            overflow: hidden;
            background: rgba(255,255,255,.12);
            margin-top: 10px;
        }

        .progress span {
            display: block;
            height: 100%;
            width: 74%;
            border-radius: inherit;
            background: linear-gradient(90deg, #38bdf8, #22c55e);
        }

        .plate {
            width: 74px;
            height: 74px;
            border-radius: 24px;
            background: linear-gradient(135deg, rgba(14,165,233,.95), rgba(34,211,238,.78));
            display: grid;
            place-items: center;
            font-size: 34px;
            box-shadow: 0 16px 42px rgba(14, 165, 233, .22);
            flex: 0 0 auto;
        }

        .float-card {
            position: absolute;
            left: -18px;
            bottom: 28px;
            max-width: 235px;
            border: 1px solid rgba(255,255,255,.16);
            background: rgba(6, 17, 31, .88);
            backdrop-filter: blur(16px);
            border-radius: 22px;
            padding: 15px;
            box-shadow: 0 20px 50px rgba(2,8,23,.36);
        }

        .float-card strong {
            display: block;
            margin-bottom: 5px;
        }

        .float-card span {
            color: var(--muted-2);
            font-size: .88rem;
            line-height: 1.4;
        }

        section {
            padding: 74px 0;
            scroll-margin-top: 94px;
        }

        .section-head {
            max-width: 760px;
            margin-bottom: 28px;
        }

        .eyebrow {
            color: #67e8f9;
            font-weight: 800;
            letter-spacing: .08em;
            text-transform: uppercase;
            font-size: .78rem;
            margin-bottom: 10px;
        }

        h2 {
            margin: 0;
            font-size: clamp(1.9rem, 3.4vw, 3.3rem);
            line-height: 1.04;
            letter-spacing: -.055em;
        }

        .section-head p {
            margin: 14px 0 0;
            color: var(--muted);
            font-size: 1.03rem;
            line-height: 1.7;
        }

        .grid-3 {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 16px;
        }

        .grid-2 {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 16px;
        }

        .feature,
        .module,
        .pricing-card,
        .faq-item {
            border: 1px solid var(--border);
            background: linear-gradient(180deg, rgba(255,255,255,.10), rgba(255,255,255,.055));
            border-radius: var(--radius);
            padding: 22px;
            box-shadow: inset 0 1px 0 rgba(255,255,255,.08);
        }

        .feature-icon,
        .module-icon {
            width: 48px;
            height: 48px;
            border-radius: 16px;
            display: grid;
            place-items: center;
            background: rgba(14, 165, 233, .15);
            border: 1px solid rgba(125, 211, 252, .20);
            font-size: 23px;
            margin-bottom: 16px;
        }

        .feature h3,
        .module h3,
        .pricing-card h3 {
            margin: 0 0 8px;
            font-size: 1.12rem;
            letter-spacing: -.025em;
        }

        .feature p,
        .module p,
        .faq-item p {
            margin: 0;
            color: var(--muted);
            line-height: 1.62;
            font-size: .96rem;
        }

        .modules-wrap {
            display: grid;
            grid-template-columns: .88fr 1.12fr;
            gap: 18px;
            align-items: stretch;
        }

        .highlight-panel {
            border-radius: 32px;
            border: 1px solid rgba(125,211,252,.20);
            background:
                radial-gradient(circle at top left, rgba(14,165,233,.28), transparent 28rem),
                linear-gradient(180deg, rgba(255,255,255,.11), rgba(255,255,255,.055));
            padding: 28px;
            box-shadow: var(--shadow);
        }

        .highlight-panel h3 {
            margin: 0 0 12px;
            font-size: 1.75rem;
            letter-spacing: -.04em;
        }

        .highlight-panel p {
            color: var(--muted);
            line-height: 1.75;
            margin: 0 0 22px;
        }

        .check-list {
            display: grid;
            gap: 12px;
            margin: 0;
            padding: 0;
            list-style: none;
        }

        .check-list li {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            color: #e2e8f0;
            line-height: 1.45;
        }

        .check-list li::before {
            content: "✓";
            width: 22px;
            height: 22px;
            border-radius: 999px;
            background: rgba(34, 197, 94, .18);
            color: #86efac;
            display: inline-grid;
            place-items: center;
            font-weight: 900;
            flex: 0 0 auto;
            margin-top: 1px;
        }

        .workflow {
            counter-reset: step;
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 14px;
        }

        .step {
            position: relative;
            border: 1px solid var(--border);
            background: rgba(255,255,255,.07);
            border-radius: var(--radius);
            padding: 20px;
            min-height: 190px;
        }

        .step::before {
            counter-increment: step;
            content: counter(step);
            width: 42px;
            height: 42px;
            display: grid;
            place-items: center;
            border-radius: 15px;
            color: #032536;
            background: linear-gradient(135deg, #7dd3fc, #22d3ee);
            font-weight: 900;
            margin-bottom: 16px;
        }

        .step h3 {
            margin: 0 0 8px;
            font-size: 1.05rem;
        }

        .step p {
            margin: 0;
            color: var(--muted);
            line-height: 1.58;
            font-size: .94rem;
        }

        .pricing {
            display: grid;
            grid-template-columns: .86fr 1.14fr;
            gap: 18px;
            align-items: stretch;
        }

        .price-box {
            margin: 18px 0;
            padding: 18px;
            border-radius: 20px;
            background: rgba(14, 165, 233, .14);
            border: 1px solid rgba(125, 211, 252, .20);
        }

        .price-box strong {
            font-size: 2.25rem;
            letter-spacing: -.05em;
        }

        .price-box span {
            color: var(--muted-2);
        }

        .cta {
            position: relative;
            overflow: hidden;
            border-radius: 36px;
            border: 1px solid rgba(125, 211, 252, .20);
            background:
                radial-gradient(circle at top left, rgba(14,165,233,.42), transparent 28rem),
                radial-gradient(circle at bottom right, rgba(34,197,94,.24), transparent 24rem),
                linear-gradient(135deg, rgba(255,255,255,.14), rgba(255,255,255,.065));
            padding: 42px;
            box-shadow: var(--shadow);
        }

        .cta-grid {
            display: grid;
            grid-template-columns: 1fr auto;
            align-items: center;
            gap: 24px;
        }

        .cta h2 {
            max-width: 780px;
        }

        .cta p {
            color: var(--muted);
            line-height: 1.7;
            margin: 14px 0 0;
            max-width: 720px;
        }

        .faq-grid {
            display: grid;
            gap: 12px;
        }

        .faq-item h3 {
            margin: 0 0 8px;
            font-size: 1.03rem;
        }

        footer {
            padding: 38px 0;
            border-top: 1px solid rgba(255,255,255,.10);
            color: var(--muted-2);
        }

        .footer-grid {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 18px;
            flex-wrap: wrap;
        }

        .footer-links {
            display: flex;
            gap: 14px;
            flex-wrap: wrap;
        }

        .footer-links a {
            color: var(--muted);
        }

        .whatsapp-float {
            position: fixed;
            right: 18px;
            bottom: 18px;
            z-index: 60;
            width: 58px;
            height: 58px;
            border-radius: 22px;
            display: grid;
            place-items: center;
            background: linear-gradient(135deg, #86efac, #22c55e);
            color: #052e16;
            font-size: 27px;
            box-shadow: 0 18px 46px rgba(34,197,94,.34);
            border: 1px solid rgba(255,255,255,.26);
        }

        .shine {
            position: relative;
            overflow: hidden;
        }

        @keyframes shine {
            0%, 52% {
                transform: translateX(-120%) rotate(8deg);
            }
            72%, 100% {
                transform: translateX(120%) rotate(8deg);
            }
        }

        @media (max-width: 980px) {
            .hero-grid,
            .modules-wrap,
            .pricing,
            .cta-grid {
                grid-template-columns: 1fr;
            }

            .phone {
                margin-inline: auto;
            }

            .float-card {
                left: 10px;
            }

            .grid-3,
            .workflow {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .nav-actions .btn-dark {
                display: none;
            }
        }

        @media (max-width: 780px) {
            .nav {
                min-height: 68px;
            }

            .brand-mark {
                width: 42px;
                height: 42px;
                border-radius: 14px;
            }

            .brand-text strong {
                font-size: .96rem;
            }

            .brand-text span {
                font-size: .72rem;
            }

            .menu-btn {
                display: grid;
                place-items: center;
            }

            .nav-links {
                position: fixed;
                top: 68px;
                left: 16px;
                right: 16px;
                display: none;
                flex-direction: column;
                align-items: stretch;
                padding: 12px;
                border: 1px solid var(--border);
                border-radius: 22px;
                background: rgba(6, 17, 31, .96);
                box-shadow: 0 24px 70px rgba(2,8,23,.55);
            }

            .nav-links.is-open {
                display: flex;
            }

            .nav-links a {
                border-radius: 14px;
                padding: 13px 14px;
                background: rgba(255,255,255,.045);
            }

            .hero {
                padding-top: 46px;
            }

            .hero-points,
            .grid-3,
            .grid-2,
            .workflow {
                grid-template-columns: 1fr;
            }

            .hero-actions .btn {
                width: 100%;
            }

            .phone {
                border-radius: 28px;
                padding: 14px;
            }

            .float-card {
                position: relative;
                left: auto;
                bottom: auto;
                max-width: none;
                margin-top: 14px;
            }

            .cta {
                padding: 28px 22px;
                border-radius: 28px;
            }

            section {
                padding: 54px 0;
            }

            .whatsapp-float {
                width: 54px;
                height: 54px;
                right: 14px;
                bottom: 14px;
            }
        }

        @media (max-width: 430px) {
            .container {
                width: min(var(--max), calc(100% - 24px));
            }

            .nav-actions .btn-primary {
                min-height: 40px;
                padding-inline: 12px;
                font-size: .84rem;
            }

            .brand-text span {
                display: none;
            }

            h1 {
                font-size: 2.45rem;
            }

            .feature,
            .module,
            .pricing-card,
            .faq-item,
            .highlight-panel,
            .step {
                padding: 18px;
                border-radius: 20px;
            }
        }
    </style>
</head>
<body>
    <header class="topbar">
        <div class="container nav">
            <a class="brand" href="#inicio" aria-label="<?= htmlspecialchars($siteName) ?>">
                <span class="brand-mark" aria-hidden="true">
                    <span class="brand-icon">💦</span>
                </span>
                <span class="brand-text">
                    <strong><?= htmlspecialchars($siteName) ?></strong>
                    <span>Gestão para lava jato</span>
                </span>
            </a>

            <nav class="nav-links" id="navLinks" aria-label="Menu principal">
                <a href="#funcionalidades">Funcionalidades</a>
                <a href="#modulos">Módulos</a>
                <a href="#fluxo">Fluxo</a>
                <a href="#planos">Planos</a>
                <a href="#duvidas">Dúvidas</a>
            </nav>

            <div class="nav-actions">
                <a class="btn btn-dark" href="<?= htmlspecialchars($loginUrl) ?>">Entrar</a>
                <a class="btn btn-primary shine" href="https://wa.me/<?= htmlspecialchars($whatsapp) ?>?text=<?= $whatsappMsg ?>" target="_blank" rel="noopener">Começar agora</a>
                <button class="menu-btn" type="button" id="menuBtn" aria-label="Abrir menu" aria-expanded="false">☰</button>
            </div>
        </div>
    </header>

    <main id="inicio">
        <section class="hero">
            <div class="container hero-grid">
                <div>
                    <span class="badge">🚘 Sistema web para operação diária</span>
                    <h1>
                        Controle seu lava jato com mais
                        <span class="gradient-text">agilidade, caixa e organização.</span>
                    </h1>
                    <p class="hero-lead">
                        O <?= htmlspecialchars($siteName) ?> centraliza clientes, veículos, serviços, ordens, pagamentos,
                        abertura e fechamento de caixa em uma experiência simples, rápida e pensada para celular.
                    </p>

                    <div class="hero-actions">
                        <a class="btn btn-primary shine" href="https://wa.me/<?= htmlspecialchars($whatsapp) ?>?text=<?= $whatsappMsg ?>" target="_blank" rel="noopener">💬 Solicitar demonstração</a>
                        <a class="btn btn-dark" href="#funcionalidades">Ver funcionalidades</a>
                    </div>

                    <div class="hero-points" aria-label="Destaques do sistema">
                        <div class="point">
                            <strong>Mobile-first</strong>
                            <span>Funciona bem no balcão, no celular e no computador.</span>
                        </div>
                        <div class="point">
                            <strong>Caixa completo</strong>
                            <span>Registre entradas, saídas, pagamentos e fechamento.</span>
                        </div>
                        <div class="point">
                            <strong>Gestão clara</strong>
                            <span>Clientes, veículos e serviços sempre organizados.</span>
                        </div>
                    </div>
                </div>

                <div class="mockup" aria-label="Prévia visual do painel">
                    <div class="phone">
                        <div class="phone-top">
                            <span class="status-pill">Caixa aberto</span>
                            <span>Hoje</span>
                        </div>

                        <h2 class="phone-title">Painel do Lava Jato</h2>

                        <div class="dash-cards">
                            <div class="dash-card row">
                                <div>
                                    <small>Serviços em andamento</small>
                                    <strong>12 veículos</strong>
                                </div>
                                <span class="plate">🚗</span>
                            </div>

                            <div class="dash-card">
                                <small>Faturamento do dia</small>
                                <strong>R$ 1.280,00</strong>
                                <div class="progress" aria-hidden="true"><span></span></div>
                            </div>

                            <div class="dash-card row">
                                <div>
                                    <small>Último atendimento</small>
                                    <strong>Lavagem completa</strong>
                                </div>
                                <span>✅</span>
                            </div>

                            <div class="dash-card row">
                                <div>
                                    <small>Pagamentos</small>
                                    <strong>Pix · Cartão · Dinheiro</strong>
                                </div>
                                <span>💳</span>
                            </div>
                        </div>
                    </div>

                    <div class="float-card">
                        <strong>Atendimento mais rápido</strong>
                        <span>Registre serviço, veículo, valor e forma de pagamento com poucos cliques.</span>
                    </div>
                </div>
            </div>
        </section>

        <section id="funcionalidades">
            <div class="container">
                <div class="section-head">
                    <div class="eyebrow">Funcionalidades</div>
                    <h2>Tudo que o lava jato precisa para operar melhor.</h2>
                    <p>
                        O sistema foi pensado para substituir controles manuais, planilhas soltas e anotações perdidas,
                        deixando a rotina mais profissional e rastreável.
                    </p>
                </div>

                <div class="grid-3">
                    <article class="feature">
                        <div class="feature-icon">👤</div>
                        <h3>Cadastro de clientes</h3>
                        <p>Registre dados do cliente, histórico de atendimentos e contatos para relacionamento.</p>
                    </article>

                    <article class="feature">
                        <div class="feature-icon">🚙</div>
                        <h3>Controle de veículos</h3>
                        <p>Associe placa, modelo, cor e observações ao cliente para agilizar futuros atendimentos.</p>
                    </article>

                    <article class="feature">
                        <div class="feature-icon">🧽</div>
                        <h3>Serviços e preços</h3>
                        <p>Cadastre lavagem simples, completa, motor, polimento, higienização e outros serviços.</p>
                    </article>

                    <article class="feature">
                        <div class="feature-icon">🧾</div>
                        <h3>Ordens de serviço</h3>
                        <p>Acompanhe serviços abertos, concluídos, cancelados e pagos com status visual.</p>
                    </article>

                    <article class="feature">
                        <div class="feature-icon">💰</div>
                        <h3>Caixa diário</h3>
                        <p>Abertura, fechamento, entradas, saídas, totais por forma de pagamento e conferência.</p>
                    </article>

                    <article class="feature">
                        <div class="feature-icon">📊</div>
                        <h3>Relatórios</h3>
                        <p>Veja faturamento, serviços mais vendidos, movimentação do caixa e desempenho do período.</p>
                    </article>
                </div>
            </div>
        </section>

        <section id="modulos">
            <div class="container modules-wrap">
                <div class="highlight-panel">
                    <div class="eyebrow">Módulos integrados</div>
                    <h3>Do atendimento ao fechamento, tudo no mesmo lugar.</h3>
                    <p>
                        O <?= htmlspecialchars($siteName) ?> reduz retrabalho porque cada registro alimenta o restante do sistema:
                        atendimento, caixa, histórico e relatórios.
                    </p>

                    <ul class="check-list">
                        <li>Interface responsiva para celular e computador.</li>
                        <li>Botões compactos e tabelas adaptadas para mobile.</li>
                        <li>Controle de serviços ativos e inativos.</li>
                        <li>Organização por status de atendimento.</li>
                        <li>Preparado para evolução com permissões e multiusuário.</li>
                    </ul>
                </div>

                <div class="grid-2">
                    <article class="module">
                        <div class="module-icon">🏁</div>
                        <h3>Atendimento</h3>
                        <p>Abra uma ordem, escolha o cliente, veículo e serviços contratados.</p>
                    </article>

                    <article class="module">
                        <div class="module-icon">🧼</div>
                        <h3>Serviços</h3>
                        <p>Gerencie preços, disponibilidade e descrição dos serviços oferecidos.</p>
                    </article>

                    <article class="module">
                        <div class="module-icon">🧮</div>
                        <h3>Financeiro</h3>
                        <p>Receba por Pix, cartão ou dinheiro e acompanhe o caixa do dia.</p>
                    </article>

                    <article class="module">
                        <div class="module-icon">📈</div>
                        <h3>Indicadores</h3>
                        <p>Monitore faturamento, volume de atendimentos e serviços mais procurados.</p>
                    </article>
                </div>
            </div>
        </section>

        <section id="fluxo">
            <div class="container">
                <div class="section-head">
                    <div class="eyebrow">Fluxo de uso</div>
                    <h2>Uma rotina simples para uma operação mais profissional.</h2>
                    <p>O processo foi desenhado para ser rápido no dia a dia, sem complicar a equipe.</p>
                </div>

                <div class="workflow">
                    <article class="step">
                        <h3>Cadastre o cliente</h3>
                        <p>Inclua o cliente e vincule o veículo para manter histórico de atendimento.</p>
                    </article>

                    <article class="step">
                        <h3>Escolha os serviços</h3>
                        <p>Selecione lavagem, higienização, polimento ou outros serviços cadastrados.</p>
                    </article>

                    <article class="step">
                        <h3>Conclua e receba</h3>
                        <p>Finalize o atendimento, registre forma de pagamento e movimente o caixa.</p>
                    </article>

                    <article class="step">
                        <h3>Feche o caixa</h3>
                        <p>Confira os totais do dia e use os relatórios para tomar decisões melhores.</p>
                    </article>
                </div>
            </div>
        </section>

        <section id="planos">
            <div class="container pricing">
                <div class="section-head">
                    <div class="eyebrow">Implantação</div>
                    <h2>Um sistema sob medida para a realidade do seu negócio.</h2>
                    <p>
                        Ideal para lava jatos, estética automotiva, centros de lavagem, delivery de lavagem
                        e operações que precisam sair do controle manual.
                    </p>
                    <div class="hero-actions">
                        <a class="btn btn-whatsapp" href="https://wa.me/<?= htmlspecialchars($whatsapp) ?>?text=<?= $whatsappMsg ?>" target="_blank" rel="noopener">WhatsApp da Bacuri</a>
                    </div>
                </div>

                <article class="pricing-card">
                    <h3><?= htmlspecialchars($siteName) ?></h3>
                    <p>Plano de implantação e personalização conforme necessidade da empresa.</p>

                    <div class="price-box">
                        <span>A partir de</span><br>
                        <strong>sob consulta</strong><br>
                        <span>com configuração, ajustes e suporte inicial</span>
                    </div>

                    <ul class="check-list">
                        <li>Instalação em hospedagem compatível.</li>
                        <li>Personalização visual com a marca da empresa.</li>
                        <li>Ajuste dos serviços e fluxo de atendimento.</li>
                        <li>Treinamento inicial de uso.</li>
                        <li>Possibilidade de evoluções sob demanda.</li>
                    </ul>
                </article>
            </div>
        </section>

        <section id="duvidas">
            <div class="container">
                <div class="section-head">
                    <div class="eyebrow">Dúvidas frequentes</div>
                    <h2>Antes de começar.</h2>
                </div>

                <div class="faq-grid">
                    <article class="faq-item">
                        <h3>Precisa instalar aplicativo?</h3>
                        <p>Não. O sistema roda no navegador, podendo ser acessado pelo celular, tablet ou computador.</p>
                    </article>

                    <article class="faq-item">
                        <h3>Funciona para mais de um usuário?</h3>
                        <p>Sim. A estrutura pode ser preparada para permissões por perfil, como administrador, atendente e caixa.</p>
                    </article>

                    <article class="faq-item">
                        <h3>Posso alterar serviços e preços?</h3>
                        <p>Sim. A gestão de serviços permite cadastrar, editar, ativar e inativar itens conforme a operação.</p>
                    </article>

                    <article class="faq-item">
                        <h3>A página é responsiva?</h3>
                        <p>Sim. A experiência foi pensada para evitar barra horizontal no celular e facilitar o uso em telas pequenas.</p>
                    </article>
                </div>
            </div>
        </section>

        <section>
            <div class="container cta">
                <div class="cta-grid">
                    <div>
                        <div class="eyebrow">Pronto para organizar seu lava jato?</div>
                        <h2>Transforme atendimento, caixa e controle em uma rotina simples.</h2>
                        <p>
                            Fale com a Bacuri Digital e solicite uma demonstração do <?= htmlspecialchars($siteName) ?> para sua empresa.
                        </p>
                    </div>
                    <div class="hero-actions">
                        <a class="btn btn-whatsapp shine" href="https://wa.me/<?= htmlspecialchars($whatsapp) ?>?text=<?= $whatsappMsg ?>" target="_blank" rel="noopener">💬 Falar agora</a>
                        <a class="btn btn-dark" href="<?= htmlspecialchars($loginUrl) ?>">Entrar no sistema</a>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <footer>
        <div class="container footer-grid">
            <div>
                <strong><?= htmlspecialchars($siteName) ?></strong><br>
                <span>Desenvolvido por <?= htmlspecialchars($brandName) ?>.</span>
            </div>

            <div class="footer-links">
                <a href="#inicio">Início</a>
                <a href="#funcionalidades">Funcionalidades</a>
                <a href="#planos">Planos</a>
                <a href="<?= htmlspecialchars($loginUrl) ?>">Login</a>
            </div>
        </div>
    </footer>

    <a class="whatsapp-float" href="https://wa.me/<?= htmlspecialchars($whatsapp) ?>?text=<?= $whatsappMsg ?>" target="_blank" rel="noopener" aria-label="Falar no WhatsApp">☘</a>

    <script>
        (function () {
            const menuBtn = document.getElementById('menuBtn');
            const navLinks = document.getElementById('navLinks');

            if (!menuBtn || !navLinks) return;

            menuBtn.addEventListener('click', function () {
                const opened = navLinks.classList.toggle('is-open');
                menuBtn.setAttribute('aria-expanded', opened ? 'true' : 'false');
                menuBtn.textContent = opened ? '×' : '☰';
            });

            navLinks.querySelectorAll('a').forEach(function (link) {
                link.addEventListener('click', function () {
                    navLinks.classList.remove('is-open');
                    menuBtn.setAttribute('aria-expanded', 'false');
                    menuBtn.textContent = '☰';
                });
            });
        })();
    </script>
</body>
</html>
