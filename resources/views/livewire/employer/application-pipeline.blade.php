<div>
    <div class="ph rise">
        <div>
            <h2>Applications &amp; Recruitment Pipeline</h2>
            <p>Search candidates, preview attached CVs inline, read cover letters, shortlist top talent, and send status updates.</p>
        </div>
        <div class="sp"></div>
        <input type="text" wire:model.live.debounce.300ms="search" placeholder="Search candidate or job..." style="height:36px;border-radius:8px;border:1px solid var(--bd);background:var(--card);padding:0 12px;min-width:200px">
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
                                        @if(in_array(strtolower(pathinfo($app->cvDocument->file_path, PATHINFO_EXTENSION)), ['pdf', 'jpg', 'jpeg', 'png', 'webp']))
                                            <button type="button" wire:click="previewCv({{ $app->id }})" class="btn sm sec">Preview CV</button>
                                        @else
                                            <a href="{{ route('documents.professional.download', $app->cvDocument) }}" class="btn sm sec">CV</a>
                                        @endif
                                    @endif
                                    <button type="button" wire:click="openStatusModal({{ $app->id }})" class="btn sm">Review</button>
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

    @if($selectedApplication)
        <div class="modal-backdrop-lw" wire:keydown.escape.window="$set('selectedApplicationId', null)">
            <div class="modal-box-lw">
                <div class="sechd" style="margin-bottom:14px">
                    <div>
                        <h4 style="margin:0">{{ $selectedApplication->professionalProfile->user->name }}</h4>
                        <p class="sub-t">Applied for {{ $selectedApplication->jobVacancy->title }} · {{ $selectedApplication->applied_at?->format('d M Y') }}</p>
                    </div>
                    <div class="sp"></div>
                    <button type="button" wire:click="$set('selectedApplicationId', null)" class="btn sm sec">Close</button>
                </div>

                @if($selectedApplication->cover_letter)
                    <div style="margin-bottom:16px">
                        <div style="font-size:12px;font-weight:700;color:var(--mut);text-transform:uppercase;margin-bottom:6px;">Candidate Cover Letter</div>
                        <div style="background:var(--bg);border:1px solid var(--bd);border-radius:8px;padding:12px;font-size:13px;line-height:1.6;max-height:180px;overflow-y:auto;white-space:pre-line;">{{ $selectedApplication->cover_letter }}</div>
                    </div>
                @endif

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

    <x-document-preview-modal
        :url="$previewUrl"
        :download-url="$previewDownloadUrl"
        :title="$previewTitle"
        :is-image="$previewIsImage"
    />
</div>
