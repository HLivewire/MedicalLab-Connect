<div>
    <section class="clc-breadcrumb-banner">
        <div class="container">
            <h1>{{ $profile->user->name }}</h1>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('professionals.index') }}">Professionals</a></li>
                    <li class="breadcrumb-item active">{{ $profile->user->name }}</li>
                </ol>
            </nav>
        </div>
    </section>

    <section class="pt-80 pb-100">
        <div class="container">
            <div class="row g-4">
                <div class="col-lg-4">
                    <div class="clc-card text-center">
                        <img src="{{ $profile->avatarUrl() }}" alt="{{ $profile->user->name }}" class="rounded-circle mb-3" style="width:128px;height:128px;object-fit:cover;border:4px solid #E5EDFF;background:#E5EDFF">
                        <h4 style="color:#0C1F42">{{ $profile->user->name }}</h4>
                        <p class="text-primary fw-semibold mb-2">{{ $profile->cadre?->label() }}</p>
                        <div class="d-flex justify-content-center flex-wrap gap-2 mb-3">
                            <span class="clc-badge clc-badge-blue">{{ $profile->availability_status?->label() }}</span>
                        </div>
                        <ul class="list-unstyled text-start small border-top pt-3 mb-0">
                            <li class="mb-2"><strong>Location:</strong> {{ $profile->region?->name ?? 'Tanzania' }}{{ $profile->district ? ', '.$profile->district->name : '' }}</li>
                            <li class="mb-2"><strong>Experience:</strong> {{ $profile->years_of_experience }} year(s)</li>
                            <li><strong>Highest Qualification:</strong> {{ $profile->highest_qualification ?: '—' }}</li>
                        </ul>
                    </div>
                </div>

                <div class="col-lg-8">
                    <div class="clc-card mb-4">
                        <h4 style="color:#0C1F42" class="mb-2">{{ $profile->headline ?: 'Medical Laboratory Professional' }}</h4>
                        <p class="text-secondary mb-3">{{ $profile->bio ?: 'Registered medical laboratory practitioner in Tanzania.' }}</p>

                        @if($profile->specializations->isNotEmpty())
                            <h6 class="fw-bold mt-3">Laboratory Specializations</h6>
                            <div class="d-flex flex-wrap gap-2 mb-3">
                                @foreach($profile->specializations as $s)
                                    <span class="clc-badge clc-badge-blue">{{ $s->name }}</span>
                                @endforeach
                            </div>
                        @endif

                        @if($profile->skills->isNotEmpty())
                            <h6 class="fw-bold mt-3">Technical &amp; Equipment Competencies</h6>
                            <div class="d-flex flex-wrap gap-2">
                                @foreach($profile->skills as $sk)
                                    <span class="badge bg-light text-dark border px-3 py-2">{{ $sk->name }}</span>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    <div class="clc-card mb-4">
                        <h5 style="color:#0C1F42" class="mb-3">Work Experience</h5>
                        @forelse($profile->workExperiences as $exp)
                            <div class="pb-3 mb-3 border-bottom">
                                <div class="fw-bold">{{ $exp->job_title }} — {{ $exp->organization_name }}</div>
                                <div class="small text-muted">{{ $exp->start_date?->format('M Y') }} – {{ $exp->is_current ? 'Present' : $exp->end_date?->format('M Y') }}</div>
                                @if($exp->responsibilities)<p class="small text-secondary mt-1 mb-0">{{ $exp->responsibilities }}</p>@endif
                            </div>
                        @empty
                            <p class="small text-muted mb-0">No work experience listed.</p>
                        @endforelse
                    </div>

                    <div class="clc-card">
                        <h5 style="color:#0C1F42" class="mb-3">Educational Background</h5>
                        @forelse($profile->educations as $edu)
                            <div class="pb-2 mb-2 border-bottom">
                                <div class="fw-bold">{{ $edu->qualification_level }} in {{ $edu->field_of_study }}</div>
                                <div class="small text-muted">{{ $edu->institution_name }} ({{ $edu->start_year }} – {{ $edu->end_year ?? 'Present' }})</div>
                            </div>
                        @empty
                            <p class="small text-muted mb-0">No academic background listed.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>
