<div>
    <div class="row gy-4">
        @forelse($jobs as $job)
            <div class="col-lg-4 col-md-6" wire:key="home-job-{{ $job->id }}">
                <div class="clc-vacancy-card h-100 d-flex flex-column" data-url="{{ route('jobs.show', $job->slug) }}" role="link" tabindex="0">
                    <div class="clc-card-loader" aria-hidden="true">
                        <div class="clc-arc-disc">
                            <svg class="clc-arc-svg" viewBox="0 0 50 50">
                                <circle class="clc-arc-track" cx="25" cy="25" r="20"></circle>
                                <circle class="clc-arc-head" cx="25" cy="25" r="20"></circle>
                            </svg>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
                        <span class="clc-badge clc-badge-blue">{{ $job->employment_type->label() }}</span>
                        <small class="text-muted"><i class="far fa-clock me-1"></i>Due {{ $job->application_deadline?->format('d M Y') }}</small>
                    </div>
                    <h4 class="mb-2 clc-vacancy-title" style="font-size:19px;color:#0C1F42;transition:color .2s ease;">
                        {{ $job->title }}
                    </h4>
                    <p class="text-muted small mb-2">
                        <i class="fas fa-hospital me-1 text-primary"></i>{{ $job->institution->name }}
                        @if($job->region)
                            <span class="ms-2"><i class="fas fa-map-marker-alt me-1 text-primary"></i>{{ $job->region->name }}</span>
                        @endif
                    </p>
                    @if($job->specialization)
                        <p class="small text-muted mb-2"><i class="fas fa-microscope me-1 text-primary"></i>{{ $job->specialization->name }}</p>
                    @endif
                    <p class="small text-secondary flex-grow-1">{{ \Illuminate\Support\Str::limit(strip_tags($job->description), 115) }}</p>
                    <div class="d-flex justify-content-end align-items-center pt-3 border-top mt-2">
                        <a href="{{ route('jobs.show', $job->slug) }}" class="link-btn">View &amp; Apply <i class="fas fa-angle-double-right"></i></a>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12 text-center py-4 text-muted">No active vacancies published yet.</div>
        @endforelse
    </div>

    @if($hasMore)
        <div class="text-center mt-5">
            <button type="button" wire:click="loadMore" wire:loading.attr="disabled" class="clc-more-btn">
                <span wire:loading.remove wire:target="loadMore">More</span>
                <span wire:loading.inline-flex wire:target="loadMore" class="align-items-center gap-2">
                    <span class="clc-btn-spinner"></span>
                </span>
            </button>
        </div>
    @endif
</div>
