<div>
    <section class="clc-breadcrumb-banner">
        <div class="container">
            <h1>{{ $vacancy->title }}</h1>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('jobs.index') }}">Jobs</a></li>
                    <li class="breadcrumb-item active">{{ \Illuminate\Support\Str::limit($vacancy->title, 40) }}</li>
                </ol>
            </nav>
        </div>
    </section>

    <section class="pt-80 pb-100">
        <div class="container">
            @if(session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif
            @if(session('error'))
                <div class="alert alert-danger">{{ session('error') }}</div>
            @endif

            <div class="row g-4">
                <div class="col-lg-8">
                    <div class="clc-card mb-4">
                        <div class="d-flex flex-wrap gap-2 mb-3">
                            <span class="clc-badge clc-badge-blue">{{ $vacancy->employment_type->label() }}</span>
                            @if($vacancy->specialization)<span class="clc-badge clc-badge-blue">{{ $vacancy->specialization->name }}</span>@endif
                            @if($vacancy->require_active_license)<span class="clc-badge clc-badge-verified"><i class="fas fa-shield-alt"></i> Active HLPC Licence Required</span>@endif
                        </div>

                        <h4 style="color:#0C1F42" class="mb-3">Job Description</h4>
                        <div class="text-secondary mb-4" style="white-space:pre-line">{{ $vacancy->description }}</div>

                        <h4 style="color:#0C1F42" class="mb-3">Requirements &amp; Qualifications</h4>
                        <div class="text-secondary" style="white-space:pre-line">{{ $vacancy->requirements }}</div>
                    </div>

                    <!-- Apply Section -->
                    <div class="clc-card" id="apply-box">
                        <h4 style="color:#0C1F42" class="mb-3">Apply for This Position</h4>
                        @guest
                            <p class="text-secondary">Please sign in or register as a Medical Laboratory Professional to submit your application and track status updates.</p>
                            <a href="javascript:void(0);" class="btn me-2 js-open-signin"><span class="btn-text" data-text="Sign In to Apply"></span></a>
                            <a href="{{ route('register', ['role' => 'professional']) }}" class="btn btn-outline-primary">Register Professional Account</a>
                        @else
                            @if(! auth()->user()->isProfessional())
                                <div class="alert alert-info mb-0">Only Medical Laboratory Professional accounts can apply for job vacancies.</div>
                            @elseif($hasApplied)
                                <div class="alert alert-success mb-0">
                                    <strong>Application Submitted!</strong> You have already applied for this role.
                                    <a href="{{ route('professional.applications') }}" class="alert-link ms-1">Track Application Status →</a>
                                </div>
                            @else
                                <form wire:submit="apply">
                                    @if($cvDocuments->isNotEmpty())
                                        <div class="mb-3">
                                            <label class="form-label fw-semibold">Select Uploaded CV</label>
                                            <select wire:model="cv_document_id" class="form-select">
                                                <option value="">-- Choose an existing CV or upload new below --</option>
                                                @foreach($cvDocuments as $doc)
                                                    <option value="{{ $doc->id }}">{{ $doc->title }} ({{ $doc->original_name }})</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    @endif

                                    <div class="mb-3">
                                        <label class="form-label fw-semibold">Upload New CV (PDF/DOC/DOCX, max 5MB — Stored Privately)</label>
                                        <input type="file" wire:model="new_cv_file" class="form-control">
                                        @error('new_cv_file')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label fw-semibold">Cover Letter / Statement of Suitability</label>
                                        <textarea wire:model="cover_letter" rows="5" class="form-control" required placeholder="Briefly highlight your laboratory discipline, HLPC licence standing, and diagnostic equipment experience..."></textarea>
                                        @error('cover_letter')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                                    </div>

                                    <x-button type="submit" target="apply" variant="pill">Submit Application</x-button>
                                </form>
                            @endif
                        @endguest
                    </div>
                </div>

                <div class="col-lg-4">
                    <div class="clc-card mb-4">
                        <h5 style="color:#0C1F42" class="mb-3">Vacancy Summary</h5>
                        <ul class="list-unstyled small mb-0">
                            <li class="mb-2"><strong>Institution:</strong> {{ $vacancy->institution->name }}</li>
                            <li class="mb-2"><strong>Location:</strong> {{ $vacancy->region?->name ?? 'Tanzania' }}</li>
                            <li class="mb-2"><strong>Cadre:</strong> {{ $vacancy->cadre_required?->label() ?? 'Qualified Lab Professional' }}</li>
                            <li class="mb-2"><strong>Min Experience:</strong> {{ $vacancy->min_experience_years }} year(s)</li>
                            <li class="mb-2"><strong>Salary:</strong> <span class="text-primary fw-bold">{{ $vacancy->formattedSalary() }}</span></li>
                            <li class="mb-2"><strong>Deadline:</strong> {{ $vacancy->application_deadline?->format('d M Y') }}</li>
                            <li><strong>Views:</strong> {{ number_format($vacancy->views_count) }}</li>
                        </ul>
                    </div>

                    <div class="clc-card">
                        <h5 style="color:#0C1F42" class="mb-2">About the Employer</h5>
                        <p class="fw-bold mb-1">{{ $vacancy->institution->name }}</p>
                        @if($vacancy->institution->isVerified())
                            <span class="clc-badge clc-badge-verified mb-2"><i class="fas fa-check-circle"></i> Admin Verified Institution</span>
                        @endif
                        <p class="small text-secondary mb-0">{{ $vacancy->institution->description }}</p>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>
