<div>
    <section class="clc-breadcrumb-banner">
        <div class="container">
            <h1>Medical Laboratory Professionals</h1>
            <nav aria-label="breadcrumb"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li><li class="breadcrumb-item active">Professionals Directory</li></ol></nav>
        </div>
    </section>

    <section class="pt-80 pb-100">
        <div class="container">
            <div class="clc-filter-bar">
                <div class="row g-3 align-items-center">
                    <div class="col-lg-4"><input type="text" wire:model.live.debounce.300ms="search" class="form-control" placeholder="Name, headline, qualification..."></div>
                    <div class="col-lg-3">
                        <select wire:model.live="specialization" class="form-select">
                            <option value="">All Specializations</option>
                            @foreach($specializations as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach
                        </select>
                    </div>
                    <div class="col-lg-3">
                        <select wire:model.live="region" class="form-select">
                            <option value="">All Regions</option>
                            @foreach($regions as $r)<option value="{{ $r->id }}">{{ $r->name }}</option>@endforeach
                        </select>
                    </div>
                    <div class="col-lg-2">
                        <select wire:model.live="availability" class="form-select">
                            <option value="">Any Availability</option>
                            @foreach($availabilities as $a)<option value="{{ $a->value }}">{{ $a->label() }}</option>@endforeach
                        </select>
                    </div>
                </div>
            </div>

            <div class="row gy-4">
                @forelse($professionals as $prof)
                    <div class="col-xl-3 col-md-6">
                        <div class="clc-card h-100 d-flex flex-column text-center">
                            <img src="{{ $prof->avatarUrl() }}" alt="{{ $prof->user->name }}" class="rounded-circle mx-auto mb-3" style="width:92px;height:92px;object-fit:cover;border:3px solid #E5EDFF;background:#E5EDFF">
                            <h5 class="mb-1" style="color:#0C1F42;">
                                <a href="{{ route('professionals.show', $prof->slug) }}" style="color:#0C1F42;">{{ $prof->user->name }}</a>
                            </h5>
                            <p class="small text-primary fw-semibold mb-2">{{ $prof->cadre?->label() ?? 'Lab Professional' }}</p>
                            <p class="small text-muted flex-grow-1">
                                {{ $prof->region?->name ?? 'Tanzania' }} · {{ $prof->years_of_experience }} yrs exp<br>
                                <span class="text-secondary">{{ $prof->specializations->pluck('name')->take(2)->implode(', ') }}</span>
                            </p>
                            <a href="{{ route('professionals.show', $prof->slug) }}" class="btn btn-sm mt-2">View Profile</a>
                        </div>
                    </div>
                @empty
                    <div class="col-12 text-center py-5 text-muted">No professionals matched your filters.</div>
                @endforelse
            </div>

            <div class="mt-4">{{ $professionals->links() }}</div>
        </div>
    </section>
</div>
