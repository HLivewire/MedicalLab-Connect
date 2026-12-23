@extends('layouts.front')
@section('title', 'Verified Healthcare Institutions')
@section('content')
    <section class="clc-breadcrumb-banner">
        <div class="container">
            <h1>Verified Hospitals &amp; Private Laboratories</h1>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>
                    <li class="breadcrumb-item active">Verified Institutions</li>
                </ol>
            </nav>
        </div>
    </section>
    <section class="pt-100 pb-100">
        <div class="container">
            <div class="row gy-4">
                @forelse($institutions as $inst)
                    <div class="col-lg-4 col-md-6">
                        <div class="clc-card h-100 d-flex flex-column">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <span class="clc-badge clc-badge-blue">{{ $inst->institution_type->label() }}</span>
                                <span class="clc-badge clc-badge-verified"><i class="fas fa-check-circle"></i> Verified</span>
                            </div>
                            <h4 class="mb-2" style="font-size:19px;color:#0C1F42">{{ $inst->name }}</h4>
                            <p class="small text-muted mb-2">
                                <i class="fas fa-map-marker-alt me-1 text-primary"></i>{{ $inst->address ?: ($inst->region?->name ?? 'Tanzania') }}
                            </p>
                            <p class="small text-secondary flex-grow-1">{{ \Illuminate\Support\Str::limit($inst->description, 130) }}</p>
                            <div class="pt-3 border-top d-flex justify-content-between align-items-center small">
                                <span class="text-muted">Reg: {{ $inst->registration_number ?: 'On File' }}</span>
                                <a href="{{ route('jobs.index') }}" class="fw-bold text-primary">{{ $inst->job_vacancies_count }} Job(s)</a>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="col-12 text-center py-5 text-muted">No verified institutions listed yet.</div>
                @endforelse
            </div>
            <div class="mt-4">{{ $institutions->links() }}</div>
        </div>
    </section>
@endsection
