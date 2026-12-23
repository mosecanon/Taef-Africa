<?php
/**
 * Master Header Layout
 * The African Executive Feature Summit 2027
 * World-Class Minimalist Executive Design System
 */

$pageTitle = $pageTitle ?? "The African Executive Feature Summit 2027 | Shaping Africa's Future";
$metaDesc = $metaDesc ?? "The premier continental leadership platform convening corporate executives, founders, investors, policymakers, and innovators to shape Africa's economic trajectory.";
$config = $config ?? (require __DIR__ . '/../../config/app.php');
?>
<!DOCTYPE html>
<html lang="en" class="dark scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= (session_status() === PHP_SESSION_ACTIVE && !empty($_SESSION['_csrf_token'])) ? htmlspecialchars((string) $_SESSION['_csrf_token']) : '' ?>">
    <title><?= htmlspecialchars($pageTitle) ?></title>
    <meta name="description" content="<?= htmlspecialchars($metaDesc) ?>">
    <meta name="keywords" content="The African Executive Feature Summit 2027, TAEF Summit, African Business Leaders, Continental Plenary, Pan-African CEO conference, AfCFTA, African investment, economic transformation">
    <link rel="canonical" href="<?= htmlspecialchars((isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]") ?>">

    <!-- Open Graph / Social Cards -->
    <meta property="og:type" content="website">
    <meta property="og:url" content="<?= htmlspecialchars((isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]") ?>">
    <meta property="og:title" content="<?= htmlspecialchars($pageTitle) ?>">
    <meta property="og:description" content="<?= htmlspecialchars($metaDesc) ?>">
    <meta property="og:image" content="<?= htmlspecialchars((isset($_SERVER['HTTP_HOST']) ? ((isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]") : "") . url('/assets/images/summit-logo.png')) ?>">
    <meta property="og:site_name" content="The African Executive Feature Summit">

    <!-- Twitter Cards -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?= htmlspecialchars($pageTitle) ?>">
    <meta name="twitter:description" content="<?= htmlspecialchars($metaDesc) ?>">
    <meta name="twitter:image" content="<?= htmlspecialchars((isset($_SERVER['HTTP_HOST']) ? ((isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]") : "") . url('/assets/images/summit-logo.png')) ?>">

    <!-- Favicon -->
    <link rel="icon" type="image/png" href="<?= url('/assets/images/summit-logo.png') ?>">

    <!-- Typography: Inter Variable + Playfair Display + Plus Jakarta Sans + JetBrains Mono -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&family=JetBrains+Mono:wght@400;500;600&family=Outfit:wght@300;400;500;600;700&family=Playfair+Display:ital,wght@0,600;0,700;1,600;1,700&family=Plus+Jakarta+Sans:ital,wght@0,400;0,500;0,600;0,700;0,800;0,900;1,400;1,700&display=swap" rel="stylesheet">

    <!-- Tailwind CSS with Custom Brand Tokens -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        obsidian: '#050806',
                        'obsidian-card': '#090e0b',
                        'emerald-deep': '#022C22',
                        forest: '#0a1811',
                        'forest-deep': '#040705',
                        lime: {
                            accent: '#a3e635',
                            kinetic: '#b4f233',
                            hover: '#bef264',
                            subtle: 'rgba(163, 230, 53, 0.1)',
                            border: 'rgba(163, 230, 53, 0.25)',
                        },
                        gold: {
                            accent: '#d4a853',
                            solar: '#e4b558',
                            hover: '#e2bc70',
                            subtle: 'rgba(212, 168, 83, 0.1)',
                        },
                        slate: {
                            platinum: '#f1f5f9',
                            muted: '#94a3b8',
                            deep: '#334155',
                        }
                    },
                    fontFamily: {
                        display: ['"Inter"', '"Plus Jakarta Sans"', 'system-ui', '-apple-system', 'sans-serif'],
                        sans: ['"Inter"', '"Outfit"', 'system-ui', '-apple-system', 'sans-serif'],
                        serif: ['"Playfair Display"', 'Georgia', 'serif'],
                        mono: ['"JetBrains Mono"', 'monospace'],
                    }
                }
            }
        }
    </script>

    <!-- Global App Context -->
    <script>
        window.APP_URL = "<?= url('/') ?>".replace(/\/+$/, '');
    </script>

    <!-- Lucide Icons -->
    <script src="https://unpkg.com/lucide@latest"></script>

    <!-- Master Executive Design System Stylesheet -->
    <link rel="stylesheet" href="<?= url('/assets/css/main.css') ?>">

    <!-- JSON-LD Institutional Schema -->
    <script type="application/ld+json">
    {
      "@context": "https://schema.org",
      "@type": "BusinessEvent",
      "name": "The African Executive Feature Summit 2027",
      "description": "<?= htmlspecialchars($metaDesc) ?>",
      "eventStatus": "https://schema.org/EventScheduled",
      "eventAttendanceMode": "https://schema.org/OfflineEventAttendanceMode",
      "organizer": {
        "@type": "Organization",
        "name": "The African Executive Feature Summit Secretariat",
        "url": "<?= htmlspecialchars((isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]") ?>",
        "email": "partner@taef.africa"
      }
    }
    </script>
</head>
<body class="bg-obsidian text-slate-platinum antialiased selection:bg-lime-kinetic selection:text-black min-h-screen flex flex-col font-sans">

    <!-- Clean Professional Fixed Navigation -->
    <header id="site-header" class="fixed top-0 left-0 right-0 z-50 transition-all duration-500 bg-obsidian/95 backdrop-blur-xl border-b border-white/[0.08]">
        <div class="max-w-7xl mx-auto px-5 sm:px-8 lg:px-10 h-[72px] flex items-center justify-between gap-6">

            <!-- Left: Logo + Brand -->
            <a href="<?= url('/') ?>" class="flex items-center gap-3 group shrink-0 focus:outline-none focus:ring-2 focus:ring-lime-accent focus:ring-offset-2 focus:ring-offset-obsidian rounded-lg" aria-label="AEFS 2027 Home">
                <img src="<?= url('/assets/images/summit-logo.png') ?>"
                     alt="AEFS 2027"
                     class="h-9 sm:h-10 w-auto object-contain transition-all duration-300 group-hover:scale-105">
                <div class="hidden md:block">
                    <div class="text-[13px] font-bold tracking-[0.12em] text-white uppercase leading-none">African Executive</div>
                    <div class="text-[10px] font-mono tracking-[0.22em] text-gold-accent/80 uppercase mt-0.5">Feature Summit 2027</div>
                </div>
            </a>

            <!-- Centre: Clean flat navigation links -->
            <nav class="hidden xl:flex items-center gap-1 text-[13px]" aria-label="Main Navigation">
                <a href="<?= url('/#about') ?>" class="nav-link px-3.5 py-2 rounded-lg text-slate-300 hover:text-white hover:bg-white/[0.06] font-medium transition-all duration-200">
                    About
                </a>
                <a href="<?= url('/#conversations') ?>" class="nav-link px-3.5 py-2 rounded-lg text-slate-300 hover:text-white hover:bg-white/[0.06] font-medium transition-all duration-200">
                    Agenda
                </a>
                <a href="<?= url('/speaker-nominations') ?>" class="nav-link px-3.5 py-2 rounded-lg text-slate-300 hover:text-white hover:bg-white/[0.06] font-medium transition-all duration-200">
                    Speakers
                </a>
                <a href="<?= url('/awards') ?>" class="nav-link px-3.5 py-2 rounded-lg <?= (($activeNav ?? '') === 'Awards') ? 'text-gold-accent bg-white/[0.06] font-semibold' : 'text-slate-300 hover:text-white hover:bg-white/[0.06] font-medium' ?> transition-all duration-200 inline-flex items-center gap-1.5" <?= (($activeNav ?? '') === 'Awards') ? 'aria-current="page"' : '' ?>>
                    <span class="w-1 h-1 rounded-full bg-gold-accent"></span>
                    Awards
                </a>
                <a href="<?= url('/#experience') ?>" class="nav-link px-3.5 py-2 rounded-lg text-slate-300 hover:text-white hover:bg-white/[0.06] font-medium transition-all duration-200">
                    Experience
                </a>
                <a href="<?= url('/#partnerships') ?>" class="nav-link px-3.5 py-2 rounded-lg text-slate-300 hover:text-white hover:bg-white/[0.06] font-medium transition-all duration-200">
                    Partners
                </a>
            </nav>

            <!-- Right: Location badge + CTA -->
            <div class="flex items-center gap-3 shrink-0">
                <div class="hidden xl:flex items-center gap-1.5 text-[11px] font-mono text-slate-400 tracking-wide">
                    <span class="inline-block w-1.5 h-1.5 rounded-full bg-lime-accent animate-pulse"></span>
                    <span>Nairobi, Kenya</span>
                </div>
                <a href="<?= url('/#partnerships') ?>" id="header-partner-btn" class="open-partner-modal-btn hidden sm:inline-flex items-center gap-2 px-5 py-2.5 rounded-full bg-lime-accent hover:bg-lime-hover text-obsidian text-[12px] font-bold uppercase tracking-wider transition-all duration-250 shadow-md shadow-lime-accent/20 hover:shadow-lime-accent/35 hover:-translate-y-px">
                    <span>Partner With Us</span>
                    <i data-lucide="arrow-up-right" class="w-3.5 h-3.5 text-obsidian"></i>
                </a>
                <button id="mobile-menu-btn" type="button" aria-label="Open menu" aria-expanded="false" class="lg:hidden flex items-center justify-center w-10 h-10 rounded-lg text-slate-300 hover:text-white hover:bg-white/[0.08] border border-white/[0.1] transition-all">
                    <i data-lucide="menu" class="w-5 h-5"></i>
                </button>
            </div>

        </div>

        <!-- Mobile Drawer -->
        <div id="mobile-drawer" class="lg:hidden hidden border-t border-white/[0.08] bg-obsidian/98 backdrop-blur-2xl">
            <nav class="flex flex-col px-5 py-6 gap-1 text-sm font-medium">
                <a href="<?= url('/#about') ?>"         class="mobile-nav-link py-3 px-4 rounded-lg text-slate-200 hover:text-white hover:bg-white/[0.06] transition-all">About</a>
                <a href="<?= url('/#conversations') ?>" class="mobile-nav-link py-3 px-4 rounded-lg text-slate-200 hover:text-white hover:bg-white/[0.06] transition-all">Agenda</a>
                <a href="<?= url('/speaker-nominations') ?>" class="mobile-nav-link py-3 px-4 rounded-lg text-slate-200 hover:text-white hover:bg-white/[0.06] transition-all">Speakers</a>
                <a href="<?= url('/awards') ?>"         class="mobile-nav-link py-3 px-4 rounded-lg text-gold-accent hover:text-white hover:bg-white/[0.06] transition-all flex items-center gap-2"><span class="w-1.5 h-1.5 rounded-full bg-gold-accent"></span>Awards</a>
                <a href="<?= url('/#experience') ?>"    class="mobile-nav-link py-3 px-4 rounded-lg text-slate-200 hover:text-white hover:bg-white/[0.06] transition-all">Experience</a>
                <a href="<?= url('/#partnerships') ?>"  class="mobile-nav-link py-3 px-4 rounded-lg text-slate-200 hover:text-white hover:bg-white/[0.06] transition-all">Partners</a>
            </nav>
        </div>
    </header>
