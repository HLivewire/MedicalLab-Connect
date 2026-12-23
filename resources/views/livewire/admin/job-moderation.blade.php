<div>
    <div class="ph rise">
        <div>
            <h2>Job Advertisement Approvals</h2>
            <p>Review employer job postings for accuracy, HLPC compliance, and clarity before going live.</p>
        </div>
        <div class="sp"></div>
        <select wire:model.live="filter" style="height:36px;border-radius:8px;border:1px solid var(--bd);background:var(--card);padding:0 10px">
            <option value="">All Approval States</option>
            @foreach(\App\Enums\JobApprovalStatus::cases() as $s)<option value="{{ $s->value }}">{{ $s->label() }}</option>@endforeach
        </select>
    </div>

    <div class="card rise">
        <div class="tw">
            <table>
                <thead><tr><th>Vacancy</th><th>Institution &amp; Location</th><th>Deadline</th><th>Approval</th><th>Apps</th><th style="text-align:right">Actions</th></tr></thead>
                <tbody>
                    @forelse($jobs as $job)
                        <tr>
                            <td>
                                <div class="t">{{ $job->title }}</div>
                                <div class="s">{{ $job->employment_type->label() }} · {{ $job->formattedSalary() }}</div>
                                @if($job->rejection_reason)<div class="s" style="color:var(--red)">Rejected: {{ $job->rejection_reason }}</div>@endif
                            </td>
                            <td>{{ $job->institution->name }}<div class="s">{{ $job->region?->name ?? 'Tanzania' }}</div></td>
                            <td>{{ $job->application_deadline?->format('d M Y') }}</td>
                            <td><span class="bdg {{ $job->approval_status->badgeClass() }}">{{ $job->approval_status->label() }}</span></td>
                            <td><b>{{ $job->applications_count }}</b></td>
                            <td style="text-align:right">
                                <div class="act" style="justify-content:flex-end">
                                    <a href="{{ route('jobs.show', $job->slug) }}" target="_blank" class="btn sm sec">Preview</a>
                                    <button wire:click="approve({{ $job->id }})" class="btn sm">Approve</button>
                                    <button wire:click="startReject({{ $job->id }})" class="btn sm dng">Reject</button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6"><div class="empty">No job advertisements found.</div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div style="margin-top:14px">{{ $jobs->links() }}</div>
    </div>

    @if($rejectingId)
        <div class="modal-backdrop-lw">
            <div class="modal-box-lw">
                <h4 style="margin-bottom:12px">Reject Job Advertisement</h4>
                <form wire:submit="reject">
                    <div class="fld">
                        <label>Reason for Rejection</label>
                        <textarea wire:model="rejectionReason" rows="3" required></textarea>
                        @error('rejectionReason')<span class="err-msg">{{ $message }}</span>@enderror
                    </div>
                    <div style="display:flex;gap:10px;justify-content:flex-end">
                        <button type="button" wire:click="$set('rejectingId', null)" class="btn sec">Cancel</button>
                        <x-button type="submit" target="reject" variant="danger">Confirm Rejection</x-button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
