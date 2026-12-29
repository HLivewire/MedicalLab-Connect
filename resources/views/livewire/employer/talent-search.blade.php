<div>
    <div class="ph rise">
        <div>
            <h2>Search Medical Laboratory Professionals</h2>
            <p>Filter licensed scientists, technologists, and technicians by qualification, specialization, experience, region, and licence status.</p>
        </div>
        <div class="sp"></div>
        <button wire:click="$toggle('onlyShortlisted')" class="btn sm {{ $onlyShortlisted ? '' : 'sec' }}">
            {{ $onlyShortlisted ? 'Showing Shortlisted ('.count($shortlistedIds).')' : 'My Shortlist ('.count($shortlistedIds).')' }}
        </button>
    </div>

    <div class="card rise" style="margin-bottom:20px">
        <div class="form-grid">
            <div class="fld"><label>Keyword / Name / Qualification</label><input type="text" wire:model.live.debounce.300ms="search" placeholder="e.g. Hematology, MUHAS, Amina..."></div>
            <div class="fld">
                <label>Laboratory Cadre</label>
                <select wire:model.live="cadre">
                    <option value="">All Cadres</option>
                    @foreach($cadres as $c)<option value="{{ $c->value }}">{{ $c->label() }}</option>@endforeach
                </select>
            </div>
            <div class="fld">
                <label>Specialization</label>
                <select wire:model.live="specializationId">
                    <option value="">All Specializations</option>
                    @foreach($specializations as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach
                </select>
            </div>
            <div class="fld">
                <label>Region (Tanzania)</label>
                <select wire:model.live="regionId">
                    <option value="">All Regions</option>
                    @foreach($regions as $r)<option value="{{ $r->id }}">{{ $r->name }}</option>@endforeach
                </select>
            </div>
            <div class="fld">
                <label>Licence Verification Status</label>
                <select wire:model.live="licenseStatus">
                    <option value="">Any Licence Status</option>
                    @foreach($licenseStatuses as $ls)<option value="{{ $ls->value }}">{{ $ls->label() }}</option>@endforeach
                </select>
            </div>
            <div class="fld">
                <label>Availability</label>
                <select wire:model.live="availability">
                    <option value="">Any Availability</option>
                    @foreach(\App\Enums\AvailabilityStatus::cases() as $a)<option value="{{ $a->value }}">{{ $a->label() }}</option>@endforeach
                </select>
            </div>
            <div class="fld">
                <label>Minimum Experience (Years)</label>
                <input type="number" wire:model.live="minExperience" min="0" max="40">
            </div>
        </div>
    </div>

    <div class="card rise">
        <div class="tw">
            <table>
                <thead><tr><th>Professional</th><th>Qualification &amp; Exp</th><th>Location</th><th>Licence Status</th><th>Availability</th><th style="text-align:right">Actions</th></tr></thead>
                <tbody>
                    @forelse($professionals as $prof)
                        @php($isSaved = in_array($prof->id, $shortlistedIds, true))
                        <tr>
                            <td>
                                <div class="t">{{ $prof->user->name }}</div>
                                <div class="s">{{ $prof->headline ?: $prof->cadre?->label() }}</div>
                                <div class="s">{{ $prof->specializations->pluck('name')->implode(', ') }}</div>
                            </td>
                            <td>
                                <div>{{ $prof->highest_qualification ?: '—' }}</div>
                                <div class="s">{{ $prof->years_of_experience }} year(s) exp.</div>
                            </td>
                            <td>{{ $prof->region?->name ?? 'Tanzania' }}</td>
                            <td>
                                @if($lic = $prof->latestLicense)
                                    <span class="bdg {{ $lic->status->badgeClass() }}">{{ $lic->status->label() }}</span>
                                    <div class="s">{{ $lic->registration_number }}</div>
                                @else
                                    <span class="bdg wr">No Licence</span>
                                @endif
                            </td>
                            <td><span class="bdg {{ $prof->availability_status?->badgeClass() ?? 'ok' }}">{{ $prof->availability_status?->label() }}</span></td>
                            <td style="text-align:right">
                                <div class="act" style="justify-content:flex-end">
                                    <a href="{{ route('professionals.show', $prof->slug) }}" target="_blank" class="btn sm soft">Profile</a>
                                    <x-button size="sm"
                                              :variant="$isSaved ? 'danger' : 'primary'"
                                              wire:click="toggleShortlist({{ $prof->id }})"
                                              target="toggleShortlist({{ $prof->id }})">
                                        {{ $isSaved ? 'Unshortlist' : 'Shortlist' }}
                                    </x-button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6"><div class="empty">No medical laboratory professionals matched your criteria.</div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div style="margin-top:14px">{{ $professionals->links() }}</div>
    </div>
</div>
