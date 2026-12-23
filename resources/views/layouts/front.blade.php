<!doctype html>
<html lang="en" dir="ltr">
<head>
    <meta charset="utf-8">
    <meta http-equiv="x-ua-compatible" content="ie=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/png" href="{{ asset('front/uploads/logo-dark.png') }}">

    <title>@yield('title', 'Medical Lab Connect') — Tanzania Medical Laboratory Network</title>
    <meta name="description" content="@yield('meta_description', 'Connecting licensed medical laboratory specialists with accredited hospitals and private laboratories across Tanzania.')">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Exo:wght@400;500;600;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    @if(request()->routeIs('home'))
        <link rel="preload" as="image" href="{{ asset('front/uploads/hero-slide-1.webp') }}" fetchpriority="high">
    @endif

    <link rel="stylesheet" href="{{ asset('front/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('front/css/fontawesome-all.min.css') }}">
    @if(request()->routeIs('home'))
        <link rel="stylesheet" href="{{ asset('front/css/swiper-bundle.min.css') }}">
    @endif
    <link rel="stylesheet" href="{{ asset('front/css/default.css') }}">
    <link rel="stylesheet" href="{{ asset('front/css/style.css') }}">
    @livewireStyles

    <style>
        :root {
            --tg-theme-primary: #286DC8;
        }
        [x-cloak] { display: none !important; }
        .wcu-card .box-icon svg,
        .service-card .box-icon svg {
            stroke: #286DC8;
        }
        .tg-header__area-four.sticky-menu,
        .team-area-3,
        .footer__area-one,
        .testimonial-wrap3 {
            background: #0C1F42;
        }
        .social-links.style3 .list-wrap a,
        .footer__area-three .footer__bottom {
            background: #1B4998;
        }

        /* Cleanly Spaced Header Layout + Medium Prominent Logo */
        .tgmenu__nav {
            display: flex !important;
            align-items: center !important;
            justify-content: space-between !important;
            gap: 24px;
        }
        .tgmenu__nav .logo {
            flex: 0 0 auto;
            margin-right: 18px;
        }
        .tgmenu__nav .logo img.clc-site-logo {
            height: 48px !important;
            max-height: 48px !important;
            width: auto !important;
            margin-top: 0 !important;
            display: block;
            object-fit: contain;
        }
        .tgmenu__navbar-wrap {
            flex: 1 1 auto;
            justify-content: center;
        }
        .tgmenu__navbar-wrap > ul > li {
            margin-right: 34px !important;
        }
        .tgmenu__navbar-wrap > ul > li:last-child {
            margin-right: 0 !important;
        }
        .tgmenu__action {
            flex: 0 0 auto;
            margin-left: auto !important;
        }

        /* Paired Header Auth Pill Buttons (Zero Glow / Zero Layout Jump) */
        .clc-auth-group {
            display: flex !important;
            align-items: center;
            gap: 8px !important;
            margin: 0 !important;
            padding: 0 !important;
            list-style: none;
        }
        .tgmenu__action ul.clc-auth-group li {
            margin-left: 0 !important;
            margin-right: 0 !important;
        }
        .clc-pill-btn {
            display: inline-grid;
            place-items: center;
            height: 42px;
            padding: 0 22px;
            border-radius: 999px;
            font-weight: 700;
            font-size: 14px;
            text-decoration: none;
            cursor: pointer;
            box-shadow: none !important;
            transition: background-color .22s ease, border-color .22s ease, color .22s ease;
            white-space: nowrap;
        }
        .clc-pill-btn .clc-pill-label,
        .clc-pill-btn .clc-pill-spin {
            grid-area: 1 / 1;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
        }
        .clc-pill-btn .clc-pill-spin {
            opacity: 0;
            visibility: hidden;
        }
        .clc-pill-btn.is-loading .clc-pill-label {
            visibility: hidden;
        }
        .clc-pill-btn.is-loading .clc-pill-spin {
            opacity: 1;
            visibility: visible;
        }
        .clc-pill-signin {
            border: 1.5px solid rgba(255,255,255,.55);
            background: transparent;
            color: #ffffff;
        }
        .clc-pill-signin:hover {
            background: rgba(255,255,255,.14);
            border-color: #ffffff;
            color: #ffffff;
        }
        .clc-pill-signin--dark {
            border: 1.5px solid #286DC8;
            background: transparent;
            color: #286DC8;
        }
        .clc-pill-signin--dark:hover {
            background: #286DC8;
            border-color: #286DC8;
            color: #ffffff;
        }
        .clc-pill-signup {
            border: 1.5px solid #286DC8;
            background: #286DC8;
            color: #ffffff !important;
        }
        .clc-pill-signup:hover {
            background: #1B4998;
            border-color: #1B4998;
            color: #ffffff !important;
        }

        /* Reusable x-button Width-Locked Loading Button */
        .clc-action-btn {
            display: inline-grid;
            place-items: center;
            border: 0;
            border-radius: 999px;
            font-weight: 700;
            font-size: 14.5px;
            cursor: pointer;
            box-shadow: none !important;
            transition: background-color .2s ease, opacity .2s ease;
            white-space: nowrap;
        }
        .clc-btn--md { height: 46px; padding: 0 26px; }
        .clc-btn--sm { height: 36px; padding: 0 18px; font-size: 13px; }
        .clc-btn--primary, .clc-btn--pill { background: #286DC8; color: #ffffff; }
        .clc-btn--primary:hover:not(:disabled), .clc-btn--pill:hover:not(:disabled) { background: #1B4998; color: #ffffff; }
        .clc-btn--secondary { background: #EEF3FA; color: #0C1F42; }
        .clc-btn--secondary:hover:not(:disabled) { background: #DFE8F6; }
        .clc-btn--danger { background: #DC2626; color: #ffffff; }
        .clc-btn--soft { background: #E5EDFF; color: #286DC8; }
        .clc-action-btn:disabled { opacity: .82; cursor: not-allowed; }
        .clc-action-btn__label, .clc-action-btn__spinner {
            grid-area: 1 / 1;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }
        .clc-action-btn__spinner {
            width: 18px;
            height: 18px;
            border-radius: 50%;
            border: 2.5px solid rgba(255,255,255,.35);
            border-top-color: currentColor;
            opacity: 0;
            visibility: hidden;
            animation: clcSpin .68s linear infinite;
        }
        .clc-action-btn.is-loading .clc-action-btn__label { visibility: hidden; }
        .clc-action-btn.is-loading .clc-action-btn__spinner { opacity: 1; visibility: visible; }

        .clc-breadcrumb-banner {
            background: linear-gradient(135deg, #0C1F42 0%, #1B4998 100%);
            padding: 72px 0 60px;
            color: #fff;
            position: relative;
        }
        .clc-breadcrumb-banner h1 { color: #fff; font-size: 40px; margin-bottom: 10px; }
        .clc-breadcrumb-banner .breadcrumb { background: transparent; padding: 0; margin: 0; }
        .clc-breadcrumb-banner .breadcrumb-item,
        .clc-breadcrumb-banner .breadcrumb-item a { color: rgba(255,255,255,.82); }
        .clc-breadcrumb-banner .breadcrumb-item.active { color: #fff; font-weight: 600; }
        .clc-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 4px 11px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 700;
        }
        .clc-badge-blue { background: #E5EDFF; color: #286DC8; }
        .clc-card {
            background: #fff;
            border: 1px solid #e5e9f2;
            border-radius: 14px;
            padding: 26px;
            transition: transform .25s cubic-bezier(.22, 1, .36, 1), box-shadow .25s ease, border-color .25s ease;
        }
        .clc-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 16px 36px rgba(12,31,66,.1);
            border-color: #cbd9ff;
        }

        /* Interactive Vacancy Cards + Light White Overlay & Smooth SVG Arc Spinner */
        .clc-vacancy-card {
            position: relative;
            overflow: hidden;
            cursor: pointer;
            background: #fff;
            border: 1px solid #e3e8f2;
            border-radius: 14px;
            padding: 26px;
            transition: transform .28s cubic-bezier(.22, 1, .36, 1), box-shadow .28s ease, border-color .28s ease;
        }
        .clc-vacancy-card:hover {
            transform: translateY(-6px);
            border-color: #286DC8;
            box-shadow: 0 20px 42px rgba(12, 31, 66, 0.13);
        }
        .clc-vacancy-card:hover .clc-vacancy-title {
            color: #286DC8 !important;
        }
        .clc-card-loader {
            position: absolute;
            inset: 0;
            background: rgba(255, 255, 255, 0.56);
            backdrop-filter: blur(1px);
            -webkit-backdrop-filter: blur(1px);
            display: flex;
            align-items: center;
            justify-content: center;
            opacity: 0;
            visibility: hidden;
            pointer-events: none;
            transition: opacity .22s ease, visibility .22s ease;
            z-index: 15;
            border-radius: inherit;
        }
        .clc-vacancy-card.is-loading .clc-card-loader {
            opacity: 1;
            visibility: visible;
            pointer-events: auto;
        }
        .clc-arc-disc {
            width: 54px;
            height: 54px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.96);
            border: 1px solid #E3EAF6;
            box-shadow: 0 8px 24px rgba(12, 31, 66, 0.12);
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        .clc-arc-svg {
            width: 30px;
            height: 30px;
            animation: clcSpin 1.4s linear infinite;
        }
        .clc-arc-track { fill: none; stroke: #E5EDFF; stroke-width: 3.4; }
        .clc-arc-head {
            fill: none;
            stroke: #286DC8;
            stroke-width: 3.4;
            stroke-linecap: round;
            stroke-dasharray: 1, 150;
            stroke-dashoffset: 0;
            animation: clcArcDash 1.3s ease-in-out infinite;
        }
        @keyframes clcArcDash {
            0% { stroke-dasharray: 1, 150; stroke-dashoffset: 0; }
            50% { stroke-dasharray: 82, 150; stroke-dashoffset: -28; }
            100% { stroke-dasharray: 82, 150; stroke-dashoffset: -116; }
        }
        .clc-btn-spinner {
            display: inline-block;
            width: 18px;
            height: 18px;
            border-radius: 50%;
            border: 2.5px solid rgba(255, 255, 255, 0.35);
            border-top-color: #ffffff;
            animation: clcSpin .68s linear infinite;
            flex: none;
        }
        .clc-more-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            min-width: 180px;
            height: 46px;
            padding: 0 34px;
            border-radius: 999px;
            border: 0;
            background: #286DC8;
            color: #ffffff;
            font-weight: 700;
            font-size: 15px;
            box-shadow: none !important;
            transition: background-color .22s ease;
            cursor: pointer;
        }
        .clc-more-btn:hover:not(:disabled) {
            background: #1B4998;
            color: #ffffff;
        }
        .clc-more-btn:disabled { opacity: .88; cursor: wait; }
        @keyframes clcSpin { to { transform: rotate(360deg); } }

        .clc-filter-bar {
            background: #F5F7FA;
            border: 1px solid #E3E6ED;
            border-radius: 14px;
            padding: 20px;
            margin-bottom: 30px;
        }

        /* Bulletproof Bootstrap 5 Pagination Styling (Never Broken SVGs) */
        nav[role="navigation"] svg, .pagination svg {
            width: 16px !important;
            height: 16px !important;
            max-width: 16px !important;
            max-height: 16px !important;
        }
        .pagination {
            gap: 6px;
            align-items: center;
        }
        .pagination .page-link {
            border-radius: 9px !important;
            border: 1px solid #DCE3EE;
            color: #0C1F42;
            font-weight: 600;
            padding: 8px 14px;
            box-shadow: none !important;
        }
        .pagination .page-link:hover {
            background: #EBF3FF;
            border-color: #286DC8;
            color: #286DC8;
        }
        .pagination .page-item.active .page-link {
            background: #286DC8;
            border-color: #286DC8;
            color: #ffffff;
        }

        /* Right-Side Sign-In Drawer (560px, Clean White Header, Zero Scrollbars) */
        .clc-drawer-backdrop {
            position: fixed;
            inset: 0;
            background: rgba(12, 31, 66, 0.42);
            backdrop-filter: blur(4px);
            -webkit-backdrop-filter: blur(4px);
            z-index: 1040;
            opacity: 0;
            visibility: hidden;
            transition: opacity .42s cubic-bezier(.22, 1, .36, 1), visibility .42s ease;
        }
        .clc-drawer-backdrop.open { opacity: 1; visibility: visible; }
        .clc-signin-drawer {
            position: fixed;
            top: 0;
            right: 0;
            bottom: 0;
            width: 100%;
            max-width: 560px;
            background: #ffffff;
            z-index: 1050;
            box-shadow: -18px 0 48px rgba(12, 31, 66, 0.16);
            transform: translateX(104%);
            transition: transform .52s cubic-bezier(.22, 1, .36, 1) .06s;
            display: flex;
            flex-direction: column;
            overflow-y: auto;
            scrollbar-width: none;
            -ms-overflow-style: none;
        }
        .clc-signin-drawer::-webkit-scrollbar { display: none; width: 0; height: 0; }
        .clc-signin-drawer.open { transform: translateX(0); }
        .clc-drawer-item {
            opacity: 0;
            transform: translateX(20px);
            transition: opacity .38s ease, transform .44s cubic-bezier(.22, 1, .36, 1);
        }
        .clc-signin-drawer.open .clc-drawer-item { opacity: 1; transform: translateX(0); }
        .clc-signin-drawer.open .clc-drawer-item:nth-child(1) { transition-delay: .16s; }
        .clc-signin-drawer.open .clc-drawer-item:nth-child(2) { transition-delay: .22s; }
        .clc-signin-drawer.open .clc-drawer-item:nth-child(3) { transition-delay: .28s; }
        .clc-signin-drawer.open .clc-drawer-item:nth-child(4) { transition-delay: .34s; }
        .clc-signin-drawer.open .clc-drawer-item:nth-child(5) { transition-delay: .40s; }
        .clc-signin-drawer.open .clc-drawer-item:nth-child(6) { transition-delay: .46s; }

        .clc-drawer-header {
            background: #ffffff;
            padding: 32px 40px 22px;
            color: #0C1F42;
            border-bottom: 1px solid #EEF2F7;
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 14px;
        }
        .clc-drawer-close {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            border: 1px solid #E3E8F2;
            background: #F6F8FC;
            color: #0C1F42;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: background-color .2s ease, transform .24s ease;
        }
        .clc-drawer-close:hover { background: #E8EEF9; transform: rotate(90deg); }
        .clc-drawer-body {
            padding: 36px 40px 32px;
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
        .clc-premium-input {
            width: 100%;
            height: 50px;
            padding: 0 16px;
            border: 1.5px solid #DCE3EE;
            border-radius: 12px;
            background: #F9FBFF;
            color: #0C1F42;
            font-size: 14.5px;
            font-weight: 500;
            transition: border-color .22s ease, background-color .22s ease;
        }
        .clc-premium-input:hover { border-color: #B6C7E6; }
        .clc-premium-input:focus {
            outline: none;
            border-color: #286DC8;
            background: #ffffff;
            box-shadow: none;
        }
        .clc-pw-wrap { position: relative; }
        .clc-pw-wrap .clc-premium-input { padding-right: 46px; }
        .clc-pw-eye {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            border: 0;
            background: transparent;
            color: #6B7890;
            padding: 6px;
            cursor: pointer;
        }
        .clc-pw-eye:hover { color: #286DC8; }
        .clc-drawer-lw-wrap {
            display: flex;
            flex-direction: column;
            min-height: 100%;
        }
        .clc-drawer-stage {
            display: flex;
            flex-direction: column;
            flex: 1;
            animation: clcDrawerStageIn .42s cubic-bezier(.16, 1, .3, 1) .08s both;
        }
        @keyframes clcDrawerStageIn {
            from { opacity: 0; transform: translateY(14px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .clc-drawer-otp-input {
            width: 240px;
            height: 56px;
            border: 2px solid #286DC8;
            border-radius: 12px;
            background: #F8FBFF;
            text-align: center;
            font-size: 26px;
            font-weight: 800;
            letter-spacing: 10px;
            color: #0C1F42;
            padding: 0 12px 0 22px;
            transition: background-color .2s ease, border-color .2s ease;
        }
        .clc-otp-badge {
            width: 52px;
            height: 52px;
            border-radius: 14px;
            background: #EEF4FF;
            border: 1px solid #CFE0FC;
            color: #286DC8;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            margin-bottom: 16px;
        }
        .clc-otp-notice {
            background: #F0FAF4;
            border: 1px solid #C6EAD4;
            color: #166534;
            border-radius: 10px;
            padding: 12px 15px;
            font-size: 13.5px;
            font-weight: 500;
            margin-bottom: 18px;
        }
        .clc-otp-grid {
            display: grid;
            grid-template-columns: repeat(6, 1fr);
            gap: 10px;
            width: 100%;
            margin-bottom: 10px;
        }
        .clc-otp-digit {
            width: 100%;
            height: 54px;
            border: 1.5px solid #286DC8;
            border-radius: 10px;
            background: #ffffff;
            text-align: center;
            font-size: 22px;
            font-weight: 700;
            color: #0C1F42;
            padding: 0;
            caret-color: #286DC8;
            transition: border-color .18s ease, background-color .18s ease;
        }
        .clc-otp-digit:focus {
            outline: none;
            border: 2px solid #1B4998;
            background: #F4F8FF;
        }
        .clc-text-link {
            color: #286DC8;
            font-size: 13.5px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            transition: color .18s ease;
        }
        .clc-text-link:hover {
            color: #1B4998;
            text-decoration: underline;
        }
        .clc-text-link--dark {
            color: #0C1F42;
        }
        .clc-text-link--dark:hover {
            color: #286DC8;
        }
    </style>
    @stack('styles')
</head>
<body class="white-bg">

    <button class="scroll__top scroll-to-target" data-target="html" aria-label="Scroll to top">
        <i class="fas fa-arrow-up"></i>
    </button>

    @php($isTransparentHeader = request()->routeIs('home'))

    <!-- header-area -->
    <header>
        @if($isTransparentHeader)
            <div class="transparent-header">
                <div id="sticky-header" class="tg-header__area tg-header__area-four">
                    <div class="container">
                        <div class="row">
                            <div class="col-12">
                                <div class="tgmenu__wrap">
                                    <nav class="tgmenu__nav">
                                        <div class="logo">
                                            <a href="{{ route('home') }}" aria-label="Medical Lab Connect">
                                                <img src="{{ asset('front/uploads/logo-light.png') }}" alt="Medical Lab Connect" class="clc-site-logo">
                                            </a>
                                        </div>
                                        <div class="tgmenu__navbar-wrap tgmenu__main-menu d-none d-lg-flex">
                                            <ul class="navigation">
                                                <li class="{{ request()->routeIs('home') ? 'active' : '' }}"><a href="{{ route('home') }}">Home</a></li>
                                                <li class="{{ request()->routeIs('jobs.*') ? 'active' : '' }}"><a href="{{ route('jobs.index') }}">Jobs</a></li>
                                                <li class="{{ request()->routeIs('professionals.*') ? 'active' : '' }}"><a href="{{ route('professionals.index') }}">Lab Specialist</a></li>
                                                <li class="{{ request()->routeIs('institutions.*') ? 'active' : '' }}"><a href="{{ route('institutions.index') }}">Institutions</a></li>
                                                <li class="{{ request()->routeIs('blog.*') ? 'active' : '' }}"><a href="{{ route('blog.index') }}">Blog</a></li>
                                                <li class="{{ request()->routeIs('contact') ? 'active' : '' }}"><a href="{{ route('contact') }}">Contact</a></li>
                                            </ul>
                                        </div>
                                        <div class="tgmenu__action d-none d-md-block">
                                            <ul class="clc-auth-group">
                                                @auth
                                                    <li>
                                                        <a href="{{ route(auth()->user()->role->dashboardRoute()) }}" class="clc-pill-btn clc-pill-signup">
                                                            <span class="clc-pill-label">My Dashboard</span>
                                                        </a>
                                                    </li>
                                                @else
                                                    <li>
                                                        <button type="button" class="clc-pill-btn clc-pill-signin js-open-signin">
                                                            <span class="clc-pill-label"><i class="fas fa-sign-in-alt"></i> Sign In</span>
                                                        </button>
                                                    </li>
                                                    <li>
                                                        <a href="{{ route('register') }}" class="clc-pill-btn clc-pill-signup js-signup-redirect">
                                                            <span class="clc-pill-label">Sign Up</span>
                                                            <span class="clc-pill-spin"><span class="clc-btn-spinner"></span></span>
                                                        </a>
                                                    </li>
                                                @endauth
                                            </ul>
                                        </div>
                                        <div class="mobile-nav-toggler d-lg-none d-inline-flex">
                                            <a href="javascript:void(0)" class="sidebar-btn">
                                                <span class="line"></span>
                                                <span class="line"></span>
                                                <span class="line"></span>
                                            </a>
                                        </div>
                                    </nav>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @else
            <div id="header-fixed-height"></div>
            <div id="sticky-header" class="tg-header__area">
                <div class="container">
                    <div class="row">
                        <div class="col-12">
                            <div class="tgmenu__wrap">
                                <nav class="tgmenu__nav">
                                    <div class="logo">
                                        <a href="{{ route('home') }}" aria-label="Medical Lab Connect">
                                            <img src="{{ asset('front/uploads/logo-dark.png') }}" alt="Medical Lab Connect" class="clc-site-logo">
                                        </a>
                                    </div>
                                    <div class="tgmenu__navbar-wrap tgmenu__main-menu d-none d-lg-flex">
                                        <ul class="navigation">
                                            <li class="{{ request()->routeIs('home') ? 'active' : '' }}"><a href="{{ route('home') }}">Home</a></li>
                                            <li class="{{ request()->routeIs('jobs.*') ? 'active' : '' }}"><a href="{{ route('jobs.index') }}">Jobs</a></li>
                                            <li class="{{ request()->routeIs('professionals.*') ? 'active' : '' }}"><a href="{{ route('professionals.index') }}">Lab Specialist</a></li>
                                            <li class="{{ request()->routeIs('institutions.*') ? 'active' : '' }}"><a href="{{ route('institutions.index') }}">Institutions</a></li>
                                            <li class="{{ request()->routeIs('blog.*') ? 'active' : '' }}"><a href="{{ route('blog.index') }}">Blog</a></li>
                                            <li class="{{ request()->routeIs('contact') ? 'active' : '' }}"><a href="{{ route('contact') }}">Contact</a></li>
                                        </ul>
                                    </div>
                                    <div class="tgmenu__action d-none d-md-block">
                                        <ul class="clc-auth-group">
                                            @auth
                                                <li>
                                                    <a href="{{ route(auth()->user()->role->dashboardRoute()) }}" class="clc-pill-btn clc-pill-signup">
                                                        <span class="clc-pill-label">My Dashboard</span>
                                                    </a>
                                                </li>
                                            @else
                                                <li>
                                                    <button type="button" class="clc-pill-btn clc-pill-signin--dark js-open-signin">
                                                        <span class="clc-pill-label"><i class="fas fa-sign-in-alt"></i> Sign In</span>
                                                    </button>
                                                </li>
                                                <li>
                                                    <a href="{{ route('register') }}" class="clc-pill-btn clc-pill-signup js-signup-redirect">
                                                        <span class="clc-pill-label">Sign Up</span>
                                                        <span class="clc-pill-spin"><span class="clc-btn-spinner"></span></span>
                                                    </a>
                                                </li>
                                            @endauth
                                        </ul>
                                    </div>
                                    <div class="mobile-nav-toggler d-lg-none d-inline-flex">
                                        <a href="javascript:void(0)" class="sidebar-btn">
                                            <span class="line"></span>
                                            <span class="line"></span>
                                            <span class="line"></span>
                                        </a>
                                    </div>
                                </nav>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @endif

        <!-- Mobile Menu -->
        <div class="tgmobile__menu">
            <nav class="tgmobile__menu-box">
                <div class="close-btn"><i class="fas fa-times"></i></div>
                <div class="nav-logo">
                    <a href="{{ route('home') }}">
                        <img src="{{ asset('front/uploads/logo-dark.png') }}" alt="Medical Lab Connect" style="height:40px;width:auto;">
                    </a>
                </div>
                <div class="tgmobile__menu-outer"></div>
                <div class="p-3 border-top d-flex flex-column gap-2">
                    @auth
                        <a href="{{ route(auth()->user()->role->dashboardRoute()) }}" class="clc-pill-btn clc-pill-signup w-100"><span class="clc-pill-label">My Dashboard</span></a>
                    @else
                        <button type="button" class="clc-pill-btn clc-pill-signin--dark w-100 js-open-signin"><span class="clc-pill-label">Sign In</span></button>
                        <a href="{{ route('register') }}" class="clc-pill-btn clc-pill-signup w-100 js-signup-redirect">
                            <span class="clc-pill-label">Sign Up</span>
                            <span class="clc-pill-spin"><span class="clc-btn-spinner"></span></span>
                        </a>
                    @endauth
                </div>
            </nav>
        </div>
        <div class="tgmobile__menu-backdrop"></div>
    </header>
    <!-- header-area-end -->

    @guest
    <!-- Right-Side Sign-In & Forgot-Password Drawer -->
    <div class="clc-drawer-backdrop" id="signinDrawerBackdrop" aria-hidden="true"></div>
    <aside class="clc-signin-drawer" id="signinDrawer" role="dialog" aria-modal="true" aria-labelledby="signinDrawerTitle">
        @livewire('auth.sign-in-drawer')
    </aside>
    @endguest

    <main class="fix">
        @yield('content')
        {{ $slot ?? '' }}
    </main>

    <!-- footer-area -->
    <footer>
        <div class="footer__area footer__area-one footer__area-three black1-bg">
            <div class="container">
                <div class="footer__middle" style="padding-top:64px;">
                    <div class="row justify-content-between">
                        <div class="col-xl-4 col-lg-4 col-md-6">
                            <div class="footer__widget footer__about">
                                <div class="mb-3">
                                    <a href="{{ route('home') }}">
                                        <img src="{{ asset('front/uploads/logo-light.png') }}" alt="Medical Lab Connect" style="height:44px;width:auto;">
                                    </a>
                                </div>
                                <p class="footer__content mb-30">
                                    Connecting licensed medical laboratory specialists with accredited hospitals and private laboratories across Tanzania through verified credentials, transparent recruitment, and diagnostic career opportunities.
                                </p>
                            </div>
                        </div>
                        <div class="col-xl-auto col-md-6">
                            <div class="footer__widget footer__links">
                                <h4 class="footer__widget-title">Directory</h4>
                                <ul class="list-wrap">
                                    <li><a href="{{ route('jobs.index') }}">Job Opportunity</a></li>
                                    <li><a href="{{ route('professionals.index') }}">Lab Specialist</a></li>
                                    <li><a href="{{ route('institutions.index') }}">Institutions</a></li>
                                </ul>
                            </div>
                        </div>
                        <div class="col-xl-auto col-md-6">
                            <div class="footer__widget footer__links">
                                <h4 class="footer__widget-title">Support &amp; Legal</h4>
                                <ul class="list-wrap">
                                    <li><a href="{{ route('contact') }}">Contact</a></li>
                                    <li><a href="{{ route('privacy') }}">Privacy Policy</a></li>
                                    <li><a href="{{ route('terms') }}">Terms of Service</a></li>
                                </ul>
                            </div>
                        </div>
                        <div class="col-xl-auto col-md-6">
                            <div class="footer__widget footer__links">
                                <h4 class="footer__widget-title">Get Started</h4>
                                <ul class="list-wrap">
                                    <li><a href="{{ route('register', ['role' => 'professional']) }}">Register as Lab Specialist</a></li>
                                    <li><a href="{{ route('register', ['role' => 'employer']) }}">Register Hospital / Private Lab</a></li>
                                    @guest
                                        <li><a href="javascript:void(0);" class="js-open-signin">Sign In</a></li>
                                    @endguest
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="footer__bottom text-start">
                <div class="container">
                    <div class="footer__copyright text-start">
                        © {{ date('Y') }} Clinical Lab Connect Tanzania. All Rights Reserved.
                    </div>
                </div>
            </div>
        </div>
    </footer>
    <!-- footer-area-end -->

    <script defer src="{{ asset('front/js/vendor/jquery-3.7.1.min.js') }}"></script>
    <script defer src="{{ asset('front/js/bootstrap.bundle.min.js') }}"></script>
    @if(request()->routeIs('home'))
        <script defer src="{{ asset('front/js/swiper-bundle.min.js') }}"></script>
    @endif
    <script defer src="{{ asset('front/js/main.js') }}"></script>
    @livewireScripts
    <script>
        (function () {
            /* Right-Side Sign-In Drawer controller */
            var drawer = document.getElementById('signinDrawer');
            var backdrop = document.getElementById('signinDrawerBackdrop');

            function openDrawer() {
                if (!drawer || !backdrop) return;
                document.body.classList.remove('mobile-menu-visible');
                backdrop.classList.add('open');
                drawer.classList.add('open');
                document.body.style.overflow = 'hidden';
                setTimeout(function () {
                    var emailInput = drawer.querySelector('input[type="email"]');
                    if (emailInput) emailInput.focus();
                }, 420);
            }

            function closeDrawer() {
                if (!drawer || !backdrop) return;
                drawer.classList.remove('open');
                backdrop.classList.remove('open');
                document.body.style.overflow = '';
            }

            function tickDrawerResend() {
                var wrap = document.getElementById('drawerResendWrap');
                if (!wrap) return;
                var until = parseInt(wrap.getAttribute('data-until') || '0', 10);
                var link = document.getElementById('drawerResendLink');
                var cd = document.getElementById('drawerResendCountdown');
                if (!link || !cd) return;
                var left = Math.max(0, until - Math.floor(Date.now() / 1000));
                if (left > 0) {
                    link.style.display = 'none';
                    cd.style.display = 'inline';
                    cd.textContent = 'Resend code in ' + left + 's';
                } else {
                    link.style.display = 'inline';
                    cd.style.display = 'none';
                    cd.textContent = '';
                }
            }
            setInterval(tickDrawerResend, 1000);

            window.addEventListener('drawer-step-changed', function (e) {
                var step = (e.detail && e.detail.step) ? e.detail.step : '';
                setTimeout(function () {
                    tickDrawerResend();
                    var targetId = step === 'forgot_email'
                        ? 'drawerResetEmail'
                        : step === 'forgot_otp'
                            ? 'drawerOtp0'
                            : step === 'forgot_reset'
                                ? 'drawerNewPassword'
                                : step === 'login-after-reset'
                                    ? 'drawerLoginPassword'
                                    : 'drawerLoginEmail';
                    var el = document.getElementById(targetId);
                    if (el) el.focus();
                }, 260);
            });

            document.addEventListener('click', function (e) {
                if (e.target.closest('.js-open-signin')) {
                    e.preventDefault();
                    openDrawer();
                    return;
                }

                if (e.target.closest('.js-close-signin')) {
                    e.preventDefault();
                    closeDrawer();
                    return;
                }

                /* Password visibility eye toggle */
                var eyeBtn = e.target.closest('.js-toggle-pw');
                if (eyeBtn) {
                    var input = document.getElementById(eyeBtn.getAttribute('data-target'));
                    if (input) {
                        var isHidden = input.type === 'password';
                        input.type = isHidden ? 'text' : 'password';
                        var icon = eyeBtn.querySelector('i');
                        if (icon) icon.className = isHidden ? 'far fa-eye-slash' : 'far fa-eye';
                    }
                    return;
                }

                /* Sign Up header button loading spinner on immediate redirect */
                var signupBtn = e.target.closest('.js-signup-redirect');
                if (signupBtn && !e.metaKey && !e.ctrlKey && !e.shiftKey) {
                    signupBtn.classList.add('is-loading');
                    return;
                }

                /* Vacancy card click + opaque white SVG arc spinner overlay (immediate nav) */
                var card = e.target.closest('.clc-vacancy-card[data-url]');
                if (card && !e.metaKey && !e.ctrlKey && !e.shiftKey) {
                    var url = card.getAttribute('data-url');
                    if (url) {
                        e.preventDefault();
                        card.classList.add('is-loading');
                        requestAnimationFrame(function () { window.location.href = url; });
                    }
                }
            });

            if (backdrop) backdrop.addEventListener('click', closeDrawer);
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape' && drawer && drawer.classList.contains('open')) closeDrawer();
            });

            /* Global native form submission loading state for x-button (with safe reset) */
            document.addEventListener('submit', function (e) {
                var form = e.target;
                if (!form || form.hasAttribute('wire:submit')) return;
                var btn = e.submitter || form.querySelector('[data-async-btn]');
                if (!btn) return;
                btn.classList.add('is-loading');
                btn.disabled = true;
            });

            @if(session('open_signin_drawer'))
                setTimeout(openDrawer, 120);
            @endif

            window.addEventListener('pageshow', function () {
                document.querySelectorAll('.clc-vacancy-card.is-loading, .js-signup-redirect.is-loading').forEach(function (el) {
                    el.classList.remove('is-loading');
                });
                document.querySelectorAll('[data-async-btn].is-loading').forEach(function (btn) {
                    btn.classList.remove('is-loading');
                    btn.disabled = false;
                });
            });
        })();
    </script>
    @stack('scripts')
</body>
</html>
