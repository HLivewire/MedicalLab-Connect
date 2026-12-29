@php
    use App\Support\DashboardIcons;
    use App\Support\DashboardPanel;

    $u = auth()->user();
    $isApproved = $u->isAccountApproved();
    $nav = DashboardPanel::nav($u);
    $homeUrl = route($u->role->dashboardRoute());
    $initials = $u->initials();
    $unreadNotifications = $isApproved ? $u->unreadNotifications()->latest()->take(6)->get() : collect();
    $unreadCount = $isApproved ? $u->unreadNotifications()->count() : 0;

    $flat = [];
    foreach ($nav as $it) {
        if (isset($it['url']) && empty($it['locked'])) {
            $flat[] = [$it['label'], $it['url'], $it['key']];
        }
    }
    $cur = url()->current();
    $activeKey = null;
    $bestLen = 0;
    foreach ($flat as $f) {
        $isHome = $f[1] === $homeUrl;
        $match = $isHome ? ($cur === $f[1]) : ($cur === $f[1] || str_starts_with($cur, $f[1].'/'));
        if ($match && strlen($f[1]) > $bestLen) {
            $activeKey = $f[2];
            $bestLen = strlen($f[1]);
        }
    }
@endphp
<!doctype html>
<html lang="en" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Dashboard' }} · Clinical Lab Connect</title>
    <link rel="icon" type="image/png" href="{{ asset('front/uploads/favicon_1770292662.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Nunito+Sans:wght@400;600;700;800&display=swap" rel="stylesheet" media="print" onload="this.media='all'">
    <link rel="stylesheet" href="{{ asset('front/css/fontawesome-all.min.css') }}">
    <link rel="stylesheet" href="{{ asset('dashboard/css/clc-admin.css') }}">
    @livewireStyles
    <style>
        /* Seamless Phoenix form & layout helpers matching NahauAfrica exact palette */
        .clc-logo-link { display:flex; align-items:center; gap:9px; font-weight:800; font-size:15px; color:var(--tx); letter-spacing:-.02em; white-space:nowrap; }
        .clc-logo-mark { width:32px; height:32px; border-radius:8px; background:var(--pri); color:#fff; display:grid; place-items:center; flex:none; font-size:14px; }
        .form-grid { display:grid; grid-template-columns:repeat(auto-fit, minmax(230px, 1fr)); gap:14px; }
        .fld { display:flex; flex-direction:column; gap:5px; margin-bottom:12px; }
        .fld label { font-size:12px; font-weight:700; color:var(--mut); }
        .fld input, .fld select, .fld textarea {
            width:100%; border:1px solid var(--bd); background:var(--card); color:var(--tx);
            border-radius:8px; padding:8px 11px; font-size:13.5px; transition:border-color .15s, box-shadow .15s;
        }
        .fld input:focus, .fld select:focus, .fld textarea:focus {
            outline:0; border-color:var(--pri); box-shadow:0 0 0 3px var(--pri-soft);
        }
        .err-msg { color:var(--red); font-size:12px; font-weight:600; }
        .pill-list { display:flex; flex-wrap:wrap; gap:6px; }
        .pill-check { display:inline-flex; align-items:center; gap:6px; padding:5px 10px; border-radius:999px; border:1px solid var(--bd); background:var(--bg); font-size:12px; font-weight:600; cursor:pointer; }
        .pill-check input { width:auto; margin:0; }
        .clc-tabs { display:flex; flex-wrap:wrap; gap:6px; margin-bottom:18px; border-bottom:1px solid var(--bd); padding-bottom:10px; }
        .clc-tab { border:1px solid var(--bd); background:var(--card); color:var(--mut); border-radius:8px; padding:7px 14px; font-size:13px; font-weight:700; transition:all .15s; }
        .clc-tab.on { background:var(--pri); border-color:var(--pri); color:#fff; }
        .progress-track { height:9px; border-radius:99px; background:var(--hov); overflow:hidden; }
        .progress-fill { height:100%; background:var(--pri); border-radius:99px; transition:width .4s ease; }
        .modal-backdrop-lw { position:fixed; inset:0; background:rgba(15,17,26,.55); z-index:120; display:flex; align-items:center; justify-content:center; padding:18px; }
        .modal-box-lw { background:var(--card); border:1px solid var(--bd); border-radius:14px; width:100%; max-width:680px; max-height:88vh; overflow-y:auto; padding:22px; box-shadow:var(--shadow); }
        /* Reusable x-button Width-Locked Loading Spinner + Pagination Polish */
        .clc-action-btn {
            display: inline-grid;
            place-items: center;
            border: 0;
            border-radius: 8px;
            font-weight: 700;
            font-size: 13px;
            cursor: pointer;
            transition: background-color .18s ease, opacity .18s ease;
            text-decoration: none;
            white-space: nowrap;
        }
        .clc-btn--md { height: 38px; padding: 0 16px; }
        .clc-btn--sm { height: 31px; padding: 0 12px; font-size: 12px; }
        .clc-btn--primary { background: var(--pri); color: #fff; }
        .clc-btn--primary:hover:not(:disabled) { background: var(--pri-h); }
        .clc-btn--secondary { background: var(--hov); color: var(--tx); border: 1px solid var(--bd); }
        .clc-btn--danger { background: var(--red); color: #fff; }
        .clc-btn--soft { background: var(--pri-soft); color: var(--pri); }
        .clc-action-btn:disabled { opacity: .78; cursor: not-allowed; }
        .clc-action-btn__label, .clc-action-btn__spinner { grid-area: 1 / 1; display: inline-flex; align-items: center; gap: 6px; }
        .clc-action-btn__spinner {
            width: 16px; height: 16px; border-radius: 50%;
            border: 2.2px solid rgba(255,255,255,.35); border-top-color: currentColor;
            opacity: 0; visibility: hidden; animation: clcDashSpin .68s linear infinite;
        }
        .clc-action-btn.is-loading .clc-action-btn__label { visibility: hidden; }
        .clc-action-btn.is-loading .clc-action-btn__spinner { opacity: 1; visibility: visible; }
        @keyframes clcDashSpin { to { transform: rotate(360deg); } }
        .dash-logo-img { height: 34px; width: auto; display: block; }
        .dash-logo-img--light { display: var(--ll); }
        .dash-logo-img--dark { display: var(--ld); }
        /* Bulletproof Phoenix Dark & Light Pagination Styling (Bootstrap 5 Markup Compatibility) */
        nav[role="navigation"] svg, .pagination svg { width: 14px !important; height: 14px !important; }
        nav.d-flex, nav[role="navigation"] {
            display: flex; align-items: center; justify-content: space-between; width: 100%; gap: 12px; flex-wrap: wrap;
        }
        nav[role="navigation"] .d-sm-none { display: none !important; }
        nav[role="navigation"] .d-none.d-sm-flex {
            display: flex !important; align-items: center; justify-content: space-between; width: 100%; gap: 14px; flex-wrap: wrap;
        }
        nav[role="navigation"] .small.text-muted, nav[role="navigation"] p.small {
            margin: 0; font-size: 12.5px; color: var(--mut); font-weight: 600;
        }
        nav[role="navigation"] .fw-semibold { color: var(--tx); font-weight: 700; }
        .pagination { display: flex; flex-wrap: wrap; align-items: center; list-style: none; padding: 0; margin: 0; gap: 6px; }
        .pagination .page-item { list-style: none; margin: 0; }
        .pagination .page-link {
            display: inline-flex; align-items: center; justify-content: center; min-width: 34px; height: 34px;
            padding: 0 11px; border-radius: 8px; border: 1px solid var(--bd); background: var(--card); color: var(--tx);
            font-size: 12.5px; font-weight: 700; text-decoration: none; cursor: pointer;
            transition: background-color .15s ease, border-color .15s ease, color .15s ease;
        }
        .pagination .page-link:hover { background: var(--hov); border-color: var(--pri); color: var(--pri); }
        .pagination .page-item.active .page-link { background: var(--pri); border-color: var(--pri); color: #fff; }
        .pagination .page-item.disabled .page-link { opacity: .4; pointer-events: none; cursor: not-allowed; }
        @media (max-width: 640px) {
            nav[role="navigation"] .d-none.d-sm-flex { display: none !important; }
            nav[role="navigation"] .d-sm-none {
                display: flex !important; align-items: center; justify-content: space-between; width: 100%;
            }
        }
    </style>
    <script>
        try {
            var t = localStorage.getItem('clc_theme');
            if (t === 'dark' || t === 'light') document.documentElement.setAttribute('data-theme', t);
        } catch (e) {}
    </script>
</head>
<body>
<script>try { if (localStorage.getItem('clc_col') === '1') document.body.classList.add('sb-c'); } catch (e) {}</script>

<!-- Fixed Topbar (NahauAfrica Phoenix UI) -->
<header class="tb">
    <div class="tb-l">
        <button class="burger" id="burger" aria-label="Toggle menu">
            {!! DashboardIcons::svg('menu', 'lg') !!}
        </button>
        <a class="clc-logo-link" href="{{ $homeUrl }}" aria-label="Medical Lab Connect">
            <img src="{{ asset('front/uploads/logo-dark.png') }}" alt="Medical Lab Connect" class="dash-logo-img dash-logo-img--light">
            <img src="{{ asset('front/uploads/logo-light.png') }}" alt="Medical Lab Connect" class="dash-logo-img dash-logo-img--dark">
        </a>
    </div>

    @if($isApproved)
    <div class="search" id="searchBox">
        {!! DashboardIcons::svg('search') !!}
        <input id="gs" type="search" autocomplete="off" placeholder="Quick jump to any section…" aria-label="Quick search">
        <kbd>/</kbd>
        <div class="sres" id="sres" role="listbox"></div>
    </div>
    @endif

    <div class="tb-r">
        <button class="ib theme hide-s" id="themeBtn" aria-label="Toggle light/dark theme">
            <svg class="ic s" viewBox="0 0 24 24"><circle cx="12" cy="12" r="5"/><path d="M12 1v2M12 21v2M4.22 4.22l1.42 1.42M18.36 18.36l1.42 1.42M1 12h2M21 12h2M4.22 19.78l1.42-1.42M18.36 5.64l1.42-1.42"/></svg>
            <svg class="ic m" viewBox="0 0 24 24"><path d="M21 12.79A9 9 0 1111.21 3 7 7 0 0021 12.79z"/></svg>
        </button>

        <a class="backsite" href="{{ route('home') }}" target="_blank" rel="noopener" title="Visit Public Website">
            {!! DashboardIcons::svg('globe', 'sm') !!}<span>Visit Site</span>
        </a>

        @if($isApproved)
        <div class="dwrap">
            <button class="ib" data-dd="ddN" aria-label="Notifications" aria-haspopup="true">
                {!! DashboardIcons::svg('bell') !!}
                @if($unreadCount > 0)<span class="dot"></span>@endif
            </button>
            <div class="dd dd-n" id="ddN" role="menu">
                <div class="dd-h">
                    <b>Notifications</b>
                    @if($unreadCount > 0)<span class="dd-cnt">{{ $unreadCount }}</span>@endif
                </div>
                <div class="nlist">
                    @forelse($unreadNotifications as $n)
                        <a class="nrow un" href="{{ $n->data['url'] ?? route('dashboard.notifications') }}">
                            <span class="av" aria-hidden="true">{{ strtoupper(mb_substr($n->data['title'] ?? 'N', 0, 1)) }}</span>
                            <div class="nrow-body">
                                <b>{{ $n->data['title'] ?? 'Notification' }}</b>
                                <span>{{ \Illuminate\Support\Str::limit($n->data['message'] ?? '', 85) }}</span>
                                <small>{{ $n->created_at?->diffForHumans() }}</small>
                            </div>
                        </a>
                    @empty
                        <div class="empty" style="padding:20px">You're all caught up!</div>
                    @endforelse
                </div>
                <div class="dd-f"><a href="{{ route('dashboard.notifications') }}">View all notifications</a></div>
            </div>
        </div>
        @endif

        <div class="dwrap">
            <button class="ib" data-dd="ddP" aria-label="My Account" aria-haspopup="true">
                <span class="av">{{ $initials }}</span>
            </button>
            <div class="dd dd-p" id="ddP" role="menu">
                <div class="pcard">
                    <span class="av lgv">{{ $initials }}</span>
                    <b>{{ $u->name }}</b>
                    <span class="chip">{{ $isApproved ? $u->role->label() : 'Pending Approval' }}</span>
                </div>
                <div class="pm" style="margin-top:8px">
                    <a class="pmx" href="{{ $homeUrl }}">{!! DashboardIcons::svg('home') !!}Dashboard</a>
                    @if($isApproved)
                        @if($u->isProfessional())
                            <a class="pmx" href="{{ route('professional.profile') }}">{!! DashboardIcons::svg('user') !!}My Profile</a>
                        @elseif($u->isEmployer())
                            <a class="pmx" href="{{ route('employer.institution') }}">{!! DashboardIcons::svg('building') !!}Institution Profile</a>
                        @endif
                    @endif
                    <a class="pmx js-theme" href="#" role="button">{!! DashboardIcons::svg('sun') !!}Toggle Theme</a>
                    @if($isApproved)
                        <a class="pmx" href="{{ route('dashboard.notifications') }}">{!! DashboardIcons::svg('bell') !!}Notifications</a>
                    @endif
                </div>
                <form method="POST" action="{{ route('logout') }}" style="margin:0">
                    @csrf
                    <button type="submit" class="so">{!! DashboardIcons::svg('logout', 'sm') !!}Sign Out</button>
                </form>
                <div class="pf">Clinical Lab Connect · Tanzania</div>
            </div>
        </div>
    </div>
</header>

<!-- Collapsible Role-Aware Sidebar -->
<aside class="side" id="side" aria-label="Main Navigation">
    <nav class="sb" id="nav">
        @foreach($nav as $it)
            @if(isset($it['section']))
                <div class="sl">{{ $it['section'] }}</div>
            @elseif(! empty($it['locked']))
                <span class="ni" style="opacity:.45;cursor:not-allowed;pointer-events:none;" title="Available once your uploaded documents are approved" aria-disabled="true">
                    {!! DashboardIcons::svg($it['icon']) !!}
                    <span class="lb">{{ $it['label'] }}</span>
                    <svg viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" style="margin-left:auto;opacity:.75;"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                </span>
            @else
                <a class="ni{{ $activeKey === $it['key'] ? ' on' : '' }}" href="{{ $it['url'] }}" title="{{ $it['label'] }}">
                    {!! DashboardIcons::svg($it['icon']) !!}
                    <span class="lb">{{ $it['label'] }}</span>
                    @if(isset($it['badge']) && (int) $it['badge'] > 0)
                        <span class="bd">{{ (int) $it['badge'] }}</span>
                    @endif
                </a>
            @endif
        @endforeach
    </nav>
    <div class="sf">
        <button id="collapseBtn" type="button" aria-label="Collapse sidebar">
            <svg class="ic" viewBox="0 0 24 24"><path d="M11 17l-5-5 5-5M18 17l-5-5 5-5"/></svg>
            <span>Collapsed View</span>
        </button>
    </div>
</aside>
<div class="scrim" id="scrim"></div>

<main class="main">
    <div class="content" id="content">
        @yield('content')
        {{ $slot ?? '' }}
    </div>
</main>

<script>
    window.NH = window.CLC = {
        csrf: document.querySelector('meta[name=csrf-token]').content,
        go: @json(collect($flat)->map(fn ($f) => [$f[0], $f[1]])->values()),
        flash: @json(session('success')),
        err: @json(session('error'))
    };
</script>
<script src="{{ asset('dashboard/js/sweetalert2.all.min.js') }}"></script>
<script src="{{ asset('dashboard/js/clc-admin.js') }}"></script>
<script>
    (function () {
        document.addEventListener('submit', function (e) {
            var form = e.target;
            if (!form || form.hasAttribute('wire:submit') || form.hasAttribute('wire:submit.prevent')) return;
            var btn = (e.submitter && e.submitter.matches('[data-async-btn]'))
                ? e.submitter
                : form.querySelector('button[type="submit"][data-async-btn]');
            if (!btn) return;
            btn.classList.add('is-loading');
            btn.disabled = true;
        });
        window.addEventListener('pageshow', function () {
            document.querySelectorAll('[data-async-btn].is-loading').forEach(function (btn) {
                btn.classList.remove('is-loading');
                btn.disabled = false;
            });
        });
    })();
</script>
@livewireScripts
@stack('scripts')
</body>
</html>
