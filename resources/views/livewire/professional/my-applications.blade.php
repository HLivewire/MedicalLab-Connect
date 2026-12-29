<div>
    <div class="ph rise">
        <div>
            <h2>My Job Applications</h2>
            <p>Track real-time application progress, employer feedback, and status timelines.</p>
        </div>
        <div class="sp"></div>
        <input type="text" wire:model.live.debounce.300ms="search" placeholder="Search job or hospital..." style="height:36px;border-radius:8px;border:1px solid var(--bd);background:var(--card);padding:0 12px;min-width:210px">
        <select wire:model.live="statusFilter" style="height:36px;border-radius:8px;border:1px solid var(--bd);background:var(--card);padding:0 10px">
            <option value="">All Statuses</option>
            @foreach(\App\Enums\ApplicationStatus::cases() as $st)
                <option value="{{ $st->value }}">{{ $st->label() }}</option>
            @endforeach
        </select>
        <a href="{{ route('jobs.index') }}" class="btn sm">Find More Jobs</a>
    </div>

    <div class="card rise">
        <div class="tw">
            <table>
                <thead>
                    <tr>
                        <th>Vacancy &amp; Institution</th>
                        <th>Applied</th>
                        <th>Status</th>
                        <th>Latest Update</th>
                        <th style="text-align:right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($applications as $app)
                        <tr>
                            <td>
                                <div class="t"><a href="{{ route('jobs.show', $app->jobVacancy->slug) }}" target="_blank">{{ $app->jobVacancy->title }}</a></div>
                                <div class="s">{{ $app->jobVacancy->institution->name }} · {{ $app->jobVacancy->region?->name ?? 'Tanzania' }}</div>
                            </td>
                            <td>{{ $app->applied_at?->format('d M Y') }}</td>
                            <td><span class="bdg {{ $app->status->badgeClass() }}">{{ $app->status->label() }}</span></td>
                            <td>
                                @if($h = $app->statusHistories->first())
                                    <div class="s"><b>{{ $h->to_status->label() }}</b> ({{ $h->created_at?->format('d M') }}){{ $h->note ? ' — '.\Illuminate\Support\Str::limit($h->note, 55) : '' }}</div>
                                @else
                                    <span class="s">Submitted</span>
                                @endif
                            </td>
                            <td style="text-align:right">
                                <div class="act" style="justify-content:flex-end">
                                    <button type="button" wire:click="viewDetails({{ $app->id }})" class="btn sm sec">Timeline</button>
                                    @if(! in_array($app->status->value, ['hired', 'withdrawn', 'rejected'], true))
                                        <button type="button"
                                                @click="clcConfirm($wire, 'withdraw', [{{ $app->id }}], { title: 'Withdraw application?', text: 'Are you sure you want to withdraw your application for {{ addslashes($app->jobVacancy->title) }}?', confirmText: 'Yes, withdraw' })"
                                                class="btn sm dng">
                                            Withdraw
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5"><div class="empty">No job applications found.</div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div style="margin-top:14px">{{ $applications->links() }}</div>
    </div>

    @if($viewingApplication)
        <div class="modal-backdrop-lw" wire:keydown.escape.window="closeDetails">
            <div class="modal-box-lw">
                <div class="sechd" style="margin-bottom:14px">
                    <div>
                        <h4 style="margin:0">{{ $viewingApplication->jobVacancy->title }}</h4>
                        <p class="sub-t">{{ $viewingApplication->jobVacancy->institution->name }} · {{ $viewingApplication->jobVacancy->region?->name ?? 'Tanzania' }}</p>
                    </div>
                    <div class="sp"></div>
                    <button type="button" wire:click="closeDetails" class="btn sm sec">Close</button>
                </div>

                @if($viewingApplication->employer_notes)
                    <div class="alert-soft" style="margin-bottom:14px;border-color:var(--pri)">
                        <b>Employer Feedback / Interview Note:</b><br>
                        {{ $viewingApplication->employer_notes }}
                    </div>
                @endif

                <div style="margin-bottom:16px">
                    <div style="font-size:12px;font-weight:700;color:var(--mut);text-transform:uppercase;margin-bottom:8px;">Status History</div>
                    @forelse($viewingApplication->statusHistories as $h)
                        <div style="padding:8px 12px;border-left:3px solid var(--pri);background:var(--bg);border-radius:0 8px 8px 0;margin-bottom:8px;">
                            <div style="display:flex;justify-content:space-between;font-size:13px;">
                                <b>{{ $h->to_status->label() }}</b>
                                <span class="s">{{ $h->created_at?->format('d M Y H:i') }}</span>
                            </div>
                            @if($h->note)<div class="s" style="margin-top:3px">{{ $h->note }}</div>@endif
                        </div>
                    @empty
                        <div class="s">Application submitted on {{ $viewingApplication->applied_at?->format('d M Y') }}.</div>
                    @endforelse
                </div>

                @if($viewingApplication->cover_letter)
                    <div>
                        <div style="font-size:12px;font-weight:700;color:var(--mut);text-transform:uppercase;margin-bottom:6px;">Your Cover Letter</div>
                        <div style="background:var(--bg);border:1px solid var(--bd);border-radius:8px;padding:12px;font-size:13px;line-height:1.6;white-space:pre-line;">{{ $viewingApplication->cover_letter }}</div>
                    </div>
                @endif
            </div>
        </div>
    @endif
</div>
