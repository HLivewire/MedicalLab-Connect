@extends('layouts.front')

@section('title', 'Home')

@section('content')
    <!-- Hero Area (UI/yourdoctor hero-1) -->
    <section class="hero-wrapper hero-1">
        <div class="hero-slider1 overflow-hidden">
            <div class="tg-swiper__slider swiper-container" id="heroSlider1" data-swiper-options='{"effect": "fade", "slidesPerView": "1", "autoHeight": "true"}'>
                <div class="swiper-wrapper">
                    <div class="swiper-slide" style="background-image:url('{{ asset('front/uploads/hero-slide-1.webp') }}');background-size:cover;background-position:center;">
                        <div class="hero-bg-shape1-1"></div>
                        <div class="hero-bg-shape1-2"></div>
                        <div class="container">
                            <div class="row">
                                <div class="col-lg-7">
                                    <div class="hero-style1">
                                        <div class="sub-title" data-ani="slideinup" data-ani-delay="0.1s">
                                            Tanzania's Trusted Medical Laboratory Recruitment Network
                                        </div>
                                        <h1 class="hero-title">
                                            <div class="title1" data-ani="slideinup" data-ani-delay="0.2s">
                                                Connecting Qualified<br>Lab Professionals<br>With Healthcare
                                            </div>
                                        </h1>
                                        <div class="tg-button-wrap" data-ani="slideinup" data-ani-delay="0.5s">
                                            <a href="{{ route('jobs.index') }}" class="btn btn-three">
                                                <span class="btn-text" data-text="Explore Lab Jobs"></span>
                                            </a>
                                            <a href="{{ route('professionals.index') }}" class="btn btn-four">
                                                <span class="btn-text" data-text="Find Lab Talent"></span>
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="swiper-slide" style="background-image:url('{{ asset('front/uploads/hero-slide-2.webp') }}');background-size:cover;background-position:center;">
                        <div class="hero-bg-shape1-1"></div>
                        <div class="hero-bg-shape1-2"></div>
                        <div class="container">
                            <div class="row">
                                <div class="col-lg-7">
                                    <div class="hero-style1">
                                        <div class="sub-title" data-ani="slideinup" data-ani-delay="0.1s">
                                            Verified HLPC Credentials &amp; Institutional Trust
                                        </div>
                                        <h1 class="hero-title">
                                            <div class="title1" data-ani="slideinup" data-ani-delay="0.2s">
                                                Hire Licensed Lab<br>Scientists &amp;<br>Technologists
                                            </div>
                                        </h1>
                                        <div class="tg-button-wrap" data-ani="slideinup" data-ani-delay="0.5s">
                                            <a href="{{ route('register', ['role' => 'employer']) }}" class="btn btn-three">
                                                <span class="btn-text" data-text="Register Institution"></span>
                                            </a>
                                            <a href="{{ route('register', ['role' => 'professional']) }}" class="btn btn-four">
                                                <span class="btn-text" data-text="Create Lab Profile"></span>
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="swiper-slide" style="background-image:url('{{ asset('front/uploads/hero-slide-3.webp') }}');background-size:cover;background-position:center;">
                        <div class="hero-bg-shape1-1"></div>
                        <div class="hero-bg-shape1-2"></div>
                        <div class="container">
                            <div class="row">
                                <div class="col-lg-7">
                                    <div class="hero-style1">
                                        <div class="sub-title" data-ani="slideinup" data-ani-delay="0.1s">
                                            Quality Assurance, Research &amp; Continuing Education
                                        </div>
                                        <h1 class="hero-title">
                                            <div class="title1" data-ani="slideinup" data-ani-delay="0.2s">
                                                Advancing Diagnostic<br>Excellence Across<br>Tanzania
                                            </div>
                                        </h1>
                                        <div class="tg-button-wrap" data-ani="slideinup" data-ani-delay="0.5s">
                                            <a href="{{ route('blog.index') }}" class="btn btn-three">
                                                <span class="btn-text" data-text="Knowledge Hub"></span>
                                            </a>
                                            <a href="{{ route('contact') }}" class="btn btn-four">
                                                <span class="btn-text" data-text="Contact Support"></span>
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="slider-pagination2"></div>
            </div>
        </div>
    </section>

    <!-- About Area (UI/yourdoctor about-area-2) -->
    <section class="about-area-2 pt-120 pb-120 overflow-hidden">
        <div class="container">
            <div class="about-wrap2">
                <div class="row gx-60 gy-5 align-items-center">
                    <div class="col-xl-6">
                        <div class="about-thumb2-1">
                            <div class="img1">
                                <div class="thumb image-anim">
                                    <img src="{{ asset('front/uploads/about-lab-1.webp') }}" alt="Tanzanian Medical Laboratory Specialists" loading="lazy" decoding="async" style="width:100%;height:380px;object-fit:cover;border-radius:12px;">
                                </div>
                            </div>
                            <div class="img2">
                                <div class="thumb image-anim">
                                    <img src="{{ asset('front/uploads/about-lab-2.webp') }}" alt="Clinical Diagnostics & Quality Control" loading="lazy" decoding="async" style="width:100%;height:260px;object-fit:cover;border-radius:12px;">
                                </div>
                            </div>
                            <div class="about-bg-shape2-1">
                                <div class="shape1"></div>
                                <div class="shape2"></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-6">
                        <div class="section__title">
                            <span class="sub-title text-anim">Verified Diagnostic Talent</span>
                            <h2 class="title text-anim2">
                                Bridging Medical Labs<br>&amp; Healthcare Institutions<br>Across Tanzania
                            </h2>
                        </div>
                        <p class="mt-30 mb-40">
                            Clinical Lab Connect empowers hospitals, diagnostic centers, and private laboratory owners to discover, verify, and recruit qualified Health Laboratory Scientists, Technologists, Technicians, and Assistants with confidence.
                        </p>
                        <div class="checklist-wrap">
                            <ul class="list-wrap">
                                <li>Verified academic certificates, HLPC registration numbers, and active practising licence tracking.</li>
                                <li>Dedicated job marketplace with structured application tracking and automated licence expiry alerts.</li>
                                <li>Peer-reviewed Knowledge Hub for laboratory quality assurance, ISO 15189, and diagnostic research.</li>
                            </ul>
                        </div>
                        <div class="tg-button-wrap mt-30">
                            @auth
                                <a href="{{ route(auth()->user()->role->dashboardRoute()) }}" class="btn">
                                    <span class="btn-text" data-text="Get Started Today"></span>
                                </a>
                            @else
                                <a href="javascript:void(0);" class="btn js-open-signin">
                                    <span class="btn-text" data-text="Get Started Today"></span>
                                </a>
                            @endauth
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Why Choose Us (UI/yourdoctor wcu-area-1) -->
    <section class="wcu-area-1 pt-120 pb-120 smoke5-bg">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-xl-8 col-lg-10">
                    <div class="section__title text-center mb-50">
                        <span class="sub-title text-anim">Why Clinical Lab Connect</span>
                        <h2 class="title text-anim2">Built for Trust, Compliance &amp; Laboratory Excellence</h2>
                    </div>
                </div>
            </div>
            <div class="row gy-40">
                <div class="col-xl-3 col-md-6">
                    <div class="wcu-card">
                        <div class="box-icon"><i class="fas fa-user-shield fa-3x" style="color:#286DC8"></i></div>
                        <h4 class="box-title">Licence Verification</h4>
                        <p class="box-text">Every practitioner submits HLPC registration &amp; licence records reviewed by administrators, with automated expiry reminders.</p>
                    </div>
                </div>
                <div class="col-xl-3 col-md-6">
                    <div class="wcu-card">
                        <div class="box-icon"><i class="fas fa-hospital-user fa-3x" style="color:#286DC8"></i></div>
                        <h4 class="box-title">Verified Employers</h4>
                        <p class="box-text">Hospitals and private labs submit supporting registration documents before publishing vacancies or accessing candidate talent.</p>
                    </div>
                </div>
                <div class="col-xl-3 col-md-6">
                    <div class="wcu-card">
                        <div class="box-icon"><i class="fas fa-briefcase-medical fa-3x" style="color:#286DC8"></i></div>
                        <h4 class="box-title">Lab Job Marketplace</h4>
                        <p class="box-text">Filter vacancies by Tanzanian region, laboratory discipline, experience, salary, and apply with tracked status timelines.</p>
                    </div>
                </div>
                <div class="col-xl-3 col-md-6">
                    <div class="wcu-card">
                        <div class="box-icon"><i class="fas fa-book-medical fa-3x" style="color:#286DC8"></i></div>
                        <h4 class="box-title">Knowledge Sharing</h4>
                        <p class="box-text">Moderated articles covering ISO 15189 quality assurance, diagnostic analyzers, biosafety, research, and career growth.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Latest Approved Job Vacancies (10 at a time with centered Load More) -->
    <section class="pt-120 pb-120">
        <div class="container">
            <div class="row justify-content-center mb-50">
                <div class="col-xl-8 col-lg-10">
                    <div class="section__title text-center">
                        <span class="sub-title text-anim">Active Opportunities</span>
                        <h2 class="title text-anim2">Latest Medical Laboratory Vacancies</h2>
                    </div>
                </div>
            </div>
            @livewire('front.home-vacancies')
        </div>
    </section>

    <!-- Featured Medical Laboratory Professionals (UI/yourdoctor team-area-3) -->
    <section class="team-area-3 pt-120 pb-120 overflow-hidden gray-bg position-relative">
        <div class="team-bg-shape3-1 d-xl-block d-none">
            <img src="{{ asset('front/uploads/bg/team-bg-shape3-1.png') }}" alt="">
        </div>
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-xl-7 col-lg-9">
                    <div class="section__title text-center mb-50">
                        <span class="sub-title text-anim">Laboratory Network</span>
                        <h2 class="title text-white text-anim2">Featured Medical Laboratory Professionals</h2>
                    </div>
                </div>
            </div>
            <div class="row gy-40 justify-content-center align-items-stretch">
                @foreach($featuredProfessionals as $prof)
                    <div class="col-xl-3 col-md-6 d-flex">
                        <div class="team-card style3 w-100 h-100 d-flex flex-column">
                            <div class="box-img image-anim" style="flex:0 0 auto;">
                                <a href="{{ route('professionals.show', $prof->slug) }}" class="thumb d-block">
                                    <img src="{{ $prof->avatarUrl() }}" alt="{{ $prof->user->name }}" loading="lazy" decoding="async" style="width:100%;aspect-ratio:1/1;object-fit:cover;object-position:center top;background:#E7EFFC;display:block;">
                                </a>
                            </div>
                            <div class="team-card-details flex-grow-1 d-flex flex-column justify-content-center" style="min-height:112px;padding:20px 16px;">
                                <h4 class="box-title mb-1" style="font-size:19px;line-height:1.3;display:-webkit-box;-webkit-line-clamp:1;-webkit-box-orient:vertical;overflow:hidden;">
                                    <a href="{{ route('professionals.show', $prof->slug) }}">{{ $prof->user->name }}</a>
                                </h4>
                                <span class="box-text d-block" style="font-size:14px;line-height:1.35;">{{ $prof->cadre?->label() ?? 'Lab Specialist' }}</span>
                                @if($prof->region)
                                    <div class="small mt-1" style="color:rgba(255,255,255,.72);">{{ $prof->region->name }}</div>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
            <div class="text-center mt-5">
                <a href="{{ route('professionals.index') }}" class="btn btn-three"><span class="btn-text" data-text="Browse All Lab Specialists"></span></a>
            </div>
        </div>
    </section>

    <!-- Counter Area (UI/yourdoctor counter-area-1) -->
    <section class="counter-area-1 pb-120 pt-120">
        <div class="container">
            <div class="row gy-30 justify-content-center">
                <div class="col-lg-4 col-md-6">
                    <div class="counter-card">
                        <h3 class="counter-card_title"><span class="counter-number">{{ $stats['professionals'] }}</span>+</h3>
                        <p class="counter-card_subtitle">Registered Lab Professionals</p>
                        <p class="counter-card_text">Scientists, technologists, technicians, and laboratory assistants across all 31 regions of Tanzania.</p>
                    </div>
                </div>
                <div class="col-lg-4 col-md-6">
                    <div class="counter-card">
                        <h3 class="counter-card_title"><span class="counter-number">{{ $stats['verified_institutions'] }}</span>+</h3>
                        <p class="counter-card_subtitle">Verified Healthcare Institutions</p>
                        <p class="counter-card_text">Accredited hospitals, diagnostic centers, and private laboratories recruiting licensed talent.</p>
                    </div>
                </div>
                <div class="col-lg-4 col-md-6">
                    <div class="counter-card">
                        <h3 class="counter-card_title"><span class="counter-number">{{ $stats['active_jobs'] }}</span>+</h3>
                        <p class="counter-card_subtitle">Active Laboratory Vacancies</p>
                        <p class="counter-card_text">Admin-approved full-time, contract, and locum roles with transparent application tracking.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Latest Blog Posts (UI/yourdoctor blog-area-3) -->
    <section class="blog-area-3 pt-120 pb-120 smoke5-bg">
        <div class="container">
            <div class="section__title mb-50 text-center">
                <span class="sub-title text-anim">Knowledge Hub</span>
                <h2 class="title text-anim2">Latest Medical Laboratory Articles</h2>
            </div>
            <div class="row gy-30 justify-content-center">
                @foreach($latestPosts as $post)
                    <div class="col-xl-4 col-md-6">
                        <div class="blog__post-item blog__post-item-five">
                            <div class="blog__post-thumb image-anim">
                                <a href="{{ route('blog.show', $post->slug) }}">
                                    <img src="{{ asset($post->featured_image_path ?: 'front/uploads/post_1767608186.png') }}" alt="{{ $post->title }}" loading="lazy" decoding="async">
                                </a>
                            </div>
                            <div class="blog__post-content">
                                <div class="blog__post-meta">
                                    <ul class="list-wrap">
                                        <li><i class="fas fa-calendar"></i> {{ $post->published_at?->format('d M, Y') }}</li>
                                        <li><i class="fas fa-user"></i> {{ $post->author->name }}</li>
                                    </ul>
                                </div>
                                <h3 class="title">
                                    <a href="{{ route('blog.show', $post->slug) }}">{{ \Illuminate\Support\Str::limit($post->title, 58) }}</a>
                                </h3>
                                <div class="blog__post-bottom">
                                    <a href="{{ route('blog.show', $post->slug) }}" class="link-btn">
                                        READ MORE <i class="fas fa-angle-double-right"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>
@endsection
