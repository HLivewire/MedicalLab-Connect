<div>
    <div class="ph rise">
        <div>
            <h2>Platform Applications Monitor</h2>
            <p>Track recruitment pipelines and hiring outcomes across all hospitals and private laboratories.</p>
        </div>
        <div class="sp"></div>
        <input type="text" wire:model.live.debounce.300ms="search" placeholder="Search candidate or job..." style="height:36px;border-radius:8px;border:1px solid var(--bd);background:var(--card);padding:0 12px">
        <select wire:model.live="statusFilter" style="height:36px;border-radius:8px;border:1px solid var(--bd);background:var(--card);padding:0 10px">
            <option value="">All Statuses</option>
            @foreach(\App\Enums\ApplicationStatus::cases() as $s)<option value="{{ $s->value }}">{{ $s->label() }}</option>@endforeach
        </select>
    </div>

    <div class="card rise">
        <div class="tw">
            <table>
                <thead><tr><th>Candidate</th><th>Vacancy</th><th>Employer</th><th>Licence</th><th>Applied</th><th>Status</th></tr></thead>
                <tbody>
                    @forelse($applications as $app)
                        <tr>
                            <td><div class="t">{{ $app->professionalProfile->user->name }}</div><div class="s">{{ $app->professionalProfile->user->email }}</div></td>
                            <td>{{ $app->jobVacancy->title }}</td>
                            <td>{{ $app->jobVacancy->institution->name }}</td>
                            <td>
                                @if($lic = $app->professionalProfile->latestLicense)
                                    <span class="bdg {{ $lic->status->badgeClass() }}">{{ $lic->status->label() }}</span>
                                @else
                                    <span class="bdg wr">None</span>
                                @endif
                            </td>
                            <td>{{ $app->applied_at?->format('d M Y') }}</td>
                            <td><span class="bdg {{ $app->status->badgeClass() }}">{{ $app->status->label() }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="6"><div class="empty">No applications recorded yet.</div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div style="margin-top:14px">{{ $applications->links() }}</div>
    </div>
</div>
