@extends('layouts.front')
@section('title', 'Laboratory Specializations')
@section('content')
    <section class="clc-breadcrumb-banner">
        <div class="container">
            <h1>Laboratory Specializations</h1>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>
                    <li class="breadcrumb-item active">Specializations</li>
                </ol>
            </nav>
        </div>
    </section>
    <section class="pt-100 pb-100">
        <div class="container">
            <div class="row gy-4">
                @foreach($specializations as $spec)
                    <div class="col-lg-4 col-md-6">
                        <div class="clc-card h-100 d-flex flex-column">
                            <div class="mb-3" style="width:52px;height:52px;border-radius:12px;background:#E5EDFF;color:#286DC8;display:flex;align-items:center;justify-content:center;font-size:22px;">
                                <i class="fas {{ $spec->icon ?: 'fa-microscope' }}"></i>
                            </div>
                            <h4 class="mb-2" style="font-size:19px;color:#0C1F42">{{ $spec->name }}</h4>
                            <p class="small text-muted flex-grow-1">{{ $spec->description }}</p>
                            <div class="d-flex justify-content-between pt-3 border-top small">
                                <a href="{{ route('professionals.index', ['specialization' => $spec->id]) }}">{{ $spec->professional_profiles_count }} Professionals</a>
                                <a href="{{ route('jobs.index', ['specialization' => $spec->id]) }}">{{ $spec->job_vacancies_count }} Vacancies</a>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>
@endsection
