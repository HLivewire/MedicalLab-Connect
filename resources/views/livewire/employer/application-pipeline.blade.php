<div>
    <div class="ph rise">
        <div>
            <h2>Applications &amp; Recruitment Pipeline</h2>
            <p>Review candidates, download attached CVs securely, shortlist top applicants, and send automated status updates.</p>
        </div>
        <div class="sp"></div>
        <select wire:model.live="vacancyFilter" style="height:36px;border-radius:8px;border:1px solid var(--bd);background:var(--card);padding:0 10px">
            <option value="">All Vacancies</option>
            @foreach($vacancies as $v)<option value="{{ $v->id }}">{{ \Illuminate\Support\Str::limit($v->title, 34) }}</option>@endforeach
        </select>
        <select wire:model.live="statusFilter" style="height:36px;border-radius:8px;border:1px solid var(--bd);background:var(--card);padding:0 10px">
            <option value="">All Statuses</option>
            @foreach(\App\Enums\ApplicationStatus::cases() as $s)<option value="{{ $s->value }}">{{ $s->label() }}</option>@endforeach
        </select>
    </div>

    <div class="card rise">
        <div class="tw">
            <table>
                <thead><tr><th>Candidate</th><th>Vacancy</th><th>Licence</th><th>Applied</th><th>Status</th><th style="text-align:right">Actions</th></tr></thead>
                <tbody>
                    @forelse($applications as $app)
                        <tr>
                            <td>
                                <div class="t"><a href="{{ route('professionals.show', $app->professionalProfile->slug) }}" target="_blank">{{ $app->professionalProfile->user->name }}</a></div>
                                <div class="s">{{ $app->professionalProfile->cadre?->label() }} · {{ $app->professionalProfile->years_of_experience }} yrs · {{ $app->professionalProfile->region?->name }}</div>
                                @if($app->cover_letter)
                                    <div class="s" style="margin-top:3px">"{{ \Illuminate\Support\Str::limit($app->cover_letter, 90) }}"</div>
                                @endif
                            </td>
                            <td>{{ \Illuminate\Support\Str::limit($app->jobVacancy->title, 34) }}</td>
                            <td>
                                @if($lic = $app->professionalProfile->latestLicense)
                                    <span class="bdg {{ $lic->status->badgeClass() }}">{{ $lic->status->label() }}</span>
                                    <div class="s">{{ $lic->registration_number }}</div>
                                @else
                                    <span class="bdg wr">Not Listed</span>
                                @endif
                            </td>
                            <td>{{ $app->applied_at?->format('d M Y') }}</td>
                            <td><span class="bdg {{ $app->status->badgeClass() }}">{{ $app->status->label() }}</span></td>
                            <td style="text-align:right">
                                <div class="act" style="justify-content:flex-end">
                                    @if($app->cvDocument)
                                        <a href="{{ route('documents.professional.download', $app->cvDocument) }}" class="btn sm sec">CV</a>
                                    @endif
                                    <button wire:click="openStatusModal({{ $app->id }})" class="btn sm">Update Status</button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6"><div class="empty">No matching applications found.</div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div style="margin-top:14px">{{ $applications->links() }}</div>
    </div>

    @if($selectedApplicationId)
        <div class="modal-backdrop-lw">
            <div class="modal-box-lw">
                <div class="sechd" style="margin-bottom:14px">
                    <h4>Update Application Status</h4>
                    <div class="sp"></div>
                    <button wire:click="$set('selectedApplicationId', null)" class="btn sm sec">Close</button>
                </div>
                <form wire:submit="updateStatus">
                    <div class="fld">
                        <label>Pipeline Stage</label>
                        <select wire:model="newStatus" required>
                            @foreach(\App\Enums\ApplicationStatus::cases() as $s)
                                <option value="{{ $s->value }}">{{ $s->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="fld">
                        <label>Feedback / Interview Note (Sent to Candidate)</label>
                        <textarea wire:model="statusNote" rows="4" placeholder="e.g. Congratulations! You have been shortlisted for an interview on Friday at 10:00 AM EAT..."></textarea>
                    </div>
                    <div style="display:flex;gap:10px;justify-content:flex-end">
                        <button type="button" wire:click="$set('selectedApplicationId', null)" class="btn sec">Cancel</button>
                        <x-button type="submit" target="updateStatus">Save &amp; Notify Candidate</x-button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
