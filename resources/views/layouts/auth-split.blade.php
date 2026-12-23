<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/png" href="{{ asset('front/uploads/logo-dark.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Exo:wght@500;600;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="preload" as="image" href="{{ asset('front/uploads/signup-microscope.webp') }}" fetchpriority="high">
    <title>{{ $title ?? 'Register' }} · Medical Lab Connect</title>
    <link rel="stylesheet" href="{{ asset('front/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('front/css/fontawesome-all.min.css') }}">
    @livewireStyles
    <style>
        * { box-sizing: border-box; }
        [x-cloak] { display: none !important; }
        html, body {
            height: 100%;
            margin: 0;
            font-family: 'Inter', 'Segoe UI', system-ui, -apple-system, sans-serif;
            background: #ffffff;
            overflow: hidden;
        }
        h1, h2, h3, h4, h5, h6 {
            font-family: 'Exo', 'Inter', sans-serif;
        }
        .split-shell {
            display: flex;
            height: 100vh;
            width: 100%;
            overflow: hidden;
        }
        /* Left 50%: Pure Fixed Microscope Photo + Prominent Top-Left Logo */
        .split-left {
            flex: 0 0 50%;
            width: 50%;
            height: 100vh;
            position: sticky;
            top: 0;
            background: #0C1F42 url('{{ asset('front/uploads/signup-microscope.webp') }}') center center / cover no-repeat;
        }
        .split-left::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 150px;
            background: linear-gradient(180deg, rgba(12, 31, 66, 0.72) 0%, rgba(12, 31, 66, 0) 100%);
            pointer-events: none;
        }
        .split-left-logo {
            position: absolute;
            top: 28px;
            left: 34px;
            z-index: 2;
            display: inline-block;
        }
        .split-left-logo img {
            height: 70px;
            width: auto;
            display: block;
            filter: drop-shadow(0 4px 14px rgba(12, 31, 66, 0.35));
        }
        /* Right 50%: Independently Scrollable Panel, Zero Scrollbar */
        .split-right {
            flex: 0 0 50%;
            width: 50%;
            height: 100vh;
            background: #ffffff;
            overflow-y: auto;
            scrollbar-width: none;
            -ms-overflow-style: none;
            padding: 32px 52px 48px;
        }
        .split-right::-webkit-scrollbar { display: none; width: 0; height: 0; }
        .split-form-wrap { width: 100%; max-width: 540px; margin: 0 auto; }

        .back-home-link {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 13.5px;
            font-weight: 600;
            color: #5B677D;
            text-decoration: none;
            transition: color .2s ease;
        }
        .back-home-link:hover { color: #286DC8; }

        /* Material Border-Bottom / Line Tabs with Sliding Active Indicator */
        .line-tabs {
            position: relative;
            display: flex;
            gap: 28px;
            border-bottom: 1.5px solid #E5EAF3;
            margin-bottom: 24px;
        }
        .line-tab-btn {
            position: relative;
            border: 0;
            background: transparent;
            padding: 12px 2px 13px;
            font-size: 15px;
            font-weight: 700;
            color: #6B7890;
            cursor: pointer;
            transition: color .25s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        .line-tab-btn:hover { color: #0C1F42; }
        .line-tab-btn.is-active { color: #286DC8; }
        .line-tab-btn::after {
            content: '';
            position: absolute;
            left: 0;
            right: 0;
            bottom: -1.5px;
            height: 2.5px;
            border-radius: 999px;
            background: #286DC8;
            transform: scaleX(0);
            transform-origin: left center;
            transition: transform .36s cubic-bezier(.22, 1, .36, 1) .04s;
        }
        .line-tab-btn.is-active::after { transform: scaleX(1); }

        /* Smooth Step & Tab Entrance Animation */
        @keyframes clcStepFadeIn {
            from { opacity: 0; transform: translateY(14px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .step-animate {
            animation: clcStepFadeIn .44s cubic-bezier(.22, 1, .36, 1) .08s both;
        }

        /* Premium Clean Inputs (Brand-Blue Focus Border, Zero Outer Glow) */
        .clc-field-label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: #0C1F42;
            margin-bottom: 6px;
        }
        .clc-premium-input {
            width: 100%;
            height: 46px;
            padding: 0 14px;
            border: 1.5px solid #DCE3EE;
            border-radius: 10px;
            background: #F9FBFF;
            color: #0C1F42;
            font-size: 14px;
            font-weight: 500;
            transition: border-color .2s ease, background-color .2s ease;
        }
        .clc-premium-input:hover { border-color: #B4C6E4; }
        .clc-premium-input:focus {
            outline: none;
            border-color: #286DC8;
            background: #ffffff;
            box-shadow: none;
        }
        .clc-err { color: #DC2626; font-size: 12px; font-weight: 600; margin-top: 4px; display: block; }

        /* Premium File Dropzone Input */
        .clc-upload-box {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 12px 15px;
            border: 1.5px dashed #B9CCE9;
            border-radius: 12px;
            background: #F8FBFF;
            cursor: pointer;
            transition: border-color .2s ease, background-color .2s ease;
        }
        .clc-upload-box:hover { border-color: #286DC8; background: #F0F6FF; }
        .clc-upload-box.has-file { border-style: solid; border-color: #286DC8; background: #F2F7FF; }
        .clc-upload-box input[type="file"] { display: none; }
        .clc-upload-icon {
            width: 38px;
            height: 38px;
            border-radius: 9px;
            background: #E5EDFF;
            color: #286DC8;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex: none;
        }

        /* Segmented Date Input (DD / MM / YYYY) */
        .seg-date-group {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 10px;
            height: 46px;
            width: 100%;
            border: 1.5px solid #DCE3EE;
            border-radius: 10px;
            background: #F9FBFF;
            transition: border-color .2s ease, background-color .2s ease;
        }
        .seg-date-group:focus-within {
            border-color: #286DC8;
            background: #ffffff;
        }
        .seg-date-group input {
            border: 0;
            background: transparent;
            text-align: center;
            font-weight: 700;
            font-size: 14px;
            color: #0C1F42;
            padding: 0;
            outline: none;
        }
        .seg-dd, .seg-mm { width: 34px; }
        .seg-yyyy { width: 54px; }
        .seg-sep { color: #94A3B8; font-weight: 700; user-select: none; }

        /* Password Eye Toggle */
        .clc-pw-wrap { position: relative; }
        .clc-pw-wrap .clc-premium-input { padding-right: 42px; }
        .clc-pw-eye {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            border: 0;
            background: transparent;
            color: #6B7890;
            padding: 6px;
            cursor: pointer;
        }
        .clc-pw-eye:hover { color: #286DC8; }

        /* Gender Radio Options */
        .gender-row { display: flex; gap: 18px; align-items: center; height: 46px; }
        .gender-radio {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 14px;
            font-weight: 600;
            color: #0C1F42;
            cursor: pointer;
        }
        .gender-radio input { accent-color: #286DC8; width: 16px; height: 16px; cursor: pointer; }

        /* Premium File Upload Percentage Progress Loader */
        .clc-upload-wrap {
            position: relative;
        }
        .clc-upload-box {
            position: relative;
            overflow: hidden;
        }
        .clc-upload-pct {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 12.5px;
            font-weight: 700;
            color: #286DC8;
            font-variant-numeric: tabular-nums;
            white-space: nowrap;
        }
        .clc-upload-track {
            position: absolute;
            left: 0;
            right: 0;
            bottom: 0;
            height: 3.5px;
            background: #E4ECF8;
            overflow: hidden;
        }
        .clc-upload-bar {
            height: 100%;
            background: #286DC8;
            border-radius: 999px;
            transition: width .18s ease-out;
        }
        .clc-upload-action {
            font-size: 12.5px;
            font-weight: 700;
            color: #286DC8;
            white-space: nowrap;
        }

        /* 6-Box Brand-Bordered OTP Verification Widget */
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
            height: 56px;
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

        /* Reusable x-button Width-Locked Loading Button (Zero Shadow) */
        .clc-action-btn {
            display: inline-grid;
            place-items: center;
            border: 0;
            border-radius: 999px;
            font-weight: 700;
            font-size: 15px;
            cursor: pointer;
            box-shadow: none !important;
            transition: background-color .2s ease, opacity .2s ease;
            white-space: nowrap;
        }
        .clc-btn--md { height: 48px; padding: 0 28px; }
        .clc-btn--sm { height: 38px; padding: 0 18px; font-size: 13.5px; }
        .clc-btn--primary, .clc-btn--pill { background: #286DC8; color: #ffffff; }
        .clc-btn--primary:hover:not(:disabled), .clc-btn--pill:hover:not(:disabled) { background: #1B4998; color: #ffffff; }
        .clc-btn--secondary { background: #EEF3FA; color: #0C1F42; }
        .clc-btn--secondary:hover:not(:disabled) { background: #DFE8F6; }
        .clc-action-btn:disabled { opacity: .8; cursor: not-allowed; }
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
        @keyframes clcSpin { to { transform: rotate(360deg); } }

        @media (max-width: 991.98px) {
            html, body { overflow: auto; }
            .split-shell { flex-direction: column; height: auto; overflow: visible; }
            .split-left { position: relative; width: 100%; flex: none; height: 240px; }
            .split-right { width: 100%; flex: none; height: auto; overflow: visible; padding: 26px 20px 44px; }
        }
    </style>
</head>
<body>
    <div class="split-shell">
        <div class="split-left" aria-label="Medical Laboratory Microscope">
            <a href="{{ route('home') }}" class="split-left-logo" aria-label="Medical Lab Connect Home">
                <img src="{{ asset('front/uploads/logo-light.png') }}" alt="Medical Lab Connect">
            </a>
        </div>
        <div class="split-right">
            <div class="split-form-wrap">
                {{ $slot }}
            </div>
        </div>
    </div>

    @livewireScripts
    <script>
        (function () {
            /* Segmented DD / MM / YYYY auto-advance & numeric-only masking */
            document.addEventListener('input', function (e) {
                var el = e.target;
                if (!el.classList || !el.classList.contains('js-seg-num')) return;
                el.value = el.value.replace(/\D/g, '');
                var max = parseInt(el.getAttribute('maxlength') || '2', 10);
                if (el.value.length >= max) {
                    var nextId = el.getAttribute('data-next');
                    if (nextId) {
                        var nextEl = document.getElementById(nextId);
                        if (nextEl) nextEl.focus();
                    }
                }
            });

            document.addEventListener('keydown', function (e) {
                var el = e.target;
                if (e.key === 'Backspace' && el.classList && el.classList.contains('js-seg-num') && el.value.length === 0) {
                    var prevId = el.getAttribute('data-prev');
                    if (prevId) {
                        var prevEl = document.getElementById(prevId);
                        if (prevEl) prevEl.focus();
                    }
                }
            });

            /* Password eye toggle */
            document.addEventListener('click', function (e) {
                var btn = e.target.closest('.js-toggle-pw');
                if (!btn) return;
                var input = document.getElementById(btn.getAttribute('data-target'));
                if (!input) return;
                var isHidden = input.type === 'password';
                input.type = isHidden ? 'text' : 'password';
                var icon = btn.querySelector('i');
                if (icon) icon.className = isHidden ? 'far fa-eye-slash' : 'far fa-eye';
            });
        })();
    </script>
</body>
</html>
