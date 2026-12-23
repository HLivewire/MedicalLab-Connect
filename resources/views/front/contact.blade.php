@extends('layouts.front')
@section('title', 'Contact & Complaints Desk')
@section('content')
    <section class="clc-breadcrumb-banner">
        <div class="container">
            <h1>Contact &amp; Complaints Desk</h1>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>
                    <li class="breadcrumb-item active">Contact</li>
                </ol>
            </nav>
        </div>
    </section>
    <section class="pt-100 pb-100">
        <div class="container">
            <div class="row g-5">
                <div class="col-lg-5">
                    <h3 style="color:#0C1F42" class="mb-3">Get in Touch</h3>
                    <p class="text-secondary mb-4">Have questions about HLPC licence verification, employer onboarding, or need to report a concern or complaint? Send us a message directly.</p>
                    <div class="clc-card mb-3">
                        <strong><i class="fas fa-map-marker-alt text-primary me-2"></i>Dar es Salaam Office</strong>
                        <p class="small text-muted mb-0 mt-1">Upanga West, Dar es Salaam, Tanzania</p>
                    </div>
                    <div class="clc-card mb-3">
                        <strong><i class="fas fa-envelope text-primary me-2"></i>Support &amp; Verification</strong>
                        <p class="small text-muted mb-0 mt-1">support@clinicallabconnect.co.tz</p>
                    </div>
                    <div class="clc-card">
                        <strong><i class="fas fa-phone-alt text-primary me-2"></i>Telephone</strong>
                        <p class="small text-muted mb-0 mt-1">+255 22 215 0400 (Mon–Fri, 08:00–17:00 EAT)</p>
                    </div>
                </div>
                <div class="col-lg-7">
                    <div class="clc-card p-4 p-md-5">
                        <h4 style="color:#0C1F42" class="mb-3">Submit an Inquiry or Complaint</h4>
                        @if(session('success'))
                            <div class="alert alert-success">{{ session('success') }}</div>
                        @endif
                        @if($errors->any())
                            <div class="alert alert-danger small">{{ $errors->first() }}</div>
                        @endif
                        <form method="POST" action="{{ route('contact.submit') }}">
                            @csrf
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold">Your Name</label>
                                    <input type="text" name="name" value="{{ old('name', auth()->user()?->name) }}" class="form-control" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold">Email Address</label>
                                    <input type="email" name="email" value="{{ old('email', auth()->user()?->email) }}" class="form-control" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold">Category</label>
                                    <select name="category" class="form-select" required>
                                        <option value="General Inquiry">General Inquiry</option>
                                        <option value="Verification Support">Verification Support</option>
                                        <option value="Job Listing Report">Job Listing Complaint / Report</option>
                                        <option value="Institution Dispute">Employer / Institution Complaint</option>
                                        <option value="Content Moderation">Blog / Comment Moderation</option>
                                        <option value="Technical Issue">Technical Issue</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold">Subject</label>
                                    <input type="text" name="title" value="{{ old('title') }}" class="form-control" required>
                                </div>
                                <div class="col-12">
                                    <label class="form-label fw-semibold">Details</label>
                                    <textarea name="description" rows="5" class="form-control" required placeholder="Describe your question or complaint clearly...">{{ old('description') }}</textarea>
                                </div>
                                <div class="col-12">
                                    <x-button type="submit" variant="pill">Submit Message</x-button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
