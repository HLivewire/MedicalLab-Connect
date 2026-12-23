<div>
    <section class="clc-breadcrumb-banner">
        <div class="container">
            <h1>Medical Laboratory Job Marketplace</h1>
            <nav aria-label="breadcrumb"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li><li class="breadcrumb-item active">Job Vacancies</li></ol></nav>
        </div>
    </section>

    <section class="pt-80 pb-100">
        <div class="container">
            <div class="clc-filter-bar">
                <div class="row g-3">
                    <div class="col-lg-4">
                        <input type="text" wire:model.live.debounce.300ms="search" class="form-control" placeholder="Search job title, hospital, or keyword...">
                    </div>
                    <div class="col-lg-3 col-md-4">
                        <select wire:model.live="specialization" class="form-select">
                            <option value="">All Specializations</option>
                            @foreach($specializations as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach
                        </select>
                    </div>
                    <div class="col-lg-3 col-md-4">
                        <select wire:model.live="region" class="form-select">
                            <option value="">All Tanzanian Regions</option>
                            @foreach($regions as $r)<option value="{{ $r->id }}">{{ $r->name }}</option>@endforeach
                        </select>
                    </div>
                    <div class="col-lg-2 col-md-4">
                        <select wire:model.live="type" class="form-select">
                            <option value="">All Types</option>
                            @foreach($types as $t)<option value="{{ $t->value }}">{{ $t->label() }}</option>@endforeach
                        </select>
                    </div>
                </div>
            </div>

            <div class="row gy-4">
                @forelse($jobs as $job)
                    <div class="col-lg-4 col-md-6" wire:key="board-job-{{ $job->id }}">
                        <div class="clc-vacancy-card h-100 d-flex flex-column" data-url="{{ route('jobs.show', $job->slug) }}" role="link" tabindex="0">
                            <div class="clc-card-loader" aria-hidden="true">
                                <div class="clc-arc-disc">
                                    <svg class="clc-arc-svg" viewBox="0 0 50 50">
                                        <circle class="clc-arc-track" cx="25" cy="25" r="20"></circle>
                                        <circle class="clc-arc-head" cx="25" cy="25" r="20"></circle>
                                    </svg>
                                </div>
                            </div>

                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <span class="clc-badge clc-badge-blue">{{ $job->employment_type->label() }}</span>
                                <small class="text-muted"><i class="far fa-calendar-alt me-1"></i>Due {{ $job->application_deadline?->format('d M Y') }}</small>
                            </div>
                            <h4 class="mb-2 clc-vacancy-title" style="font-size:19px;color:#0C1F42;transition:color .2s ease;">
                                {{ $job->title }}
                            </h4>
                            <p class="small text-muted mb-2">
                                <i class="fas fa-hospital text-primary me-1"></i>{{ $job->institution->name }}
                            </p>
                            <p class="small text-muted mb-3">
                                <i class="fas fa-map-marker-alt text-primary me-1"></i>{{ $job->region?->name ?? 'Tanzania' }}
                                @if($job->specialization)
                                    <span class="ms-2"><i class="fas fa-microscope text-primary me-1"></i>{{ $job->specialization->name }}</span>
                                @endif
                            </p>
                            <p class="small text-secondary flex-grow-1">{{ \Illuminate\Support\Str::limit(strip_tags($job->description), 120) }}</p>
                            <div class="d-flex justify-content-end align-items-center pt-3 border-top mt-2">
                                <a href="{{ route('jobs.show', $job->slug) }}" class="link-btn">View &amp; Apply <i class="fas fa-angle-double-right"></i></a>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="col-12 text-center py-5 text-muted">
                        <h5>No open laboratory vacancies matched your filter.</h5>
                        <p class="small">Try adjusting your region, specialization, or search keyword.</p>
                    </div>
                @endforelse
            </div>

            <div class="mt-4">{{ $jobs->links() }}</div>
        </div>
    </section>
</div>
