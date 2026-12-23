<div>
    <div class="ph rise">
        <div>
            <h2>My Job Applications</h2>
            <p>Track real-time application progress and status timelines from hospitals and private laboratories.</p>
        </div>
        <div class="sp"></div>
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
                        <th>Timeline</th>
                        <th style="text-align:right">Action</th>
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
                                @foreach($app->statusHistories->take(2) as $h)
                                    <div class="s"><b>{{ $h->to_status->label() }}</b> ({{ $h->created_at?->format('d M') }}){{ $h->note ? ' — '.$h->note : '' }}</div>
                                @endforeach
                            </td>
                            <td style="text-align:right">
                                @if(!in_array($app->status->value, ['hired', 'withdrawn', 'rejected']))
                                    <button wire:click="withdraw({{ $app->id }})" wire:confirm="Withdraw this application?" class="btn sm dng">Withdraw</button>
                                @endif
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
</div>
