<div>
    @if(! $isApproved)
        @if(! empty($hasExpiredLicense))
            <div class="rise" style="max-width:680px;margin:36px auto 0;">
                <div class="card" style="padding:36px 32px;text-align:center;border:1px solid {{ ! empty($hasPendingRenewal) ? 'var(--pri)' : 'var(--red)' }};">
                    <div style="width:68px;height:68px;border-radius:18px;background:{{ ! empty($hasPendingRenewal) ? 'var(--pri-soft)' : 'var(--red-bg, #FEECEC)' }};color:{{ ! empty($hasPendingRenewal) ? 'var(--pri)' : 'var(--red)' }};display:inline-flex;align-items:center;justify-content:center;margin-bottom:18px;">
                        {!! \App\Support\DashboardIcons::svg('award', 'lg') !!}
                    </div>

                    @if(! empty($hasPendingRenewal))
                        <div style="margin-bottom:14px;">
                            <span class="chip" style="background:var(--pri-soft);color:var(--pri);font-weight:700;padding:5px 14px;border-radius:999px;font-size:12px;">
                                New Licence Submitted · Under Review
                            </span>
                        </div>
                        <h2 style="margin:0 0 10px;font-size:23px;font-weight:800;color:var(--tx);">
                            Renewed Licence Received — Awaiting Approval
                        </h2>
                        <p style="margin:0 auto 22px;max-width:520px;font-size:14.5px;line-height:1.65;color:var(--mut);">
                            Your previous practising licence expired, and your newly submitted licence
                            (<strong style="color:var(--tx);">{{ $pendingRenewal?->registration_number }}</strong>) is currently under review.
                            Full access to all dashboard features will be restored automatically once your renewed licence is approved.
                        </p>
                        <div style="display:flex;justify-content:center;gap:10px;flex-wrap:wrap;">
                            <a href="{{ route('professional.licenses') }}" class="btn sec">View Submitted Licence</a>
                        </div>
                    @else
                        <div style="margin-bottom:14px;">
                            <span class="chip" style="background:var(--red-bg, #FEECEC);color:var(--red);font-weight:700;padding:5px 14px;border-radius:999px;font-size:12px;">
                                Practising Licence Expired
                            </span>
                        </div>
                        <h2 style="margin:0 0 10px;font-size:23px;font-weight:800;color:var(--tx);">
                            Your Practising Licence Has Expired
                        </h2>
                        <p style="margin:0 auto 22px;max-width:520px;font-size:14.5px;line-height:1.65;color:var(--mut);">
                            Licence <strong style="color:var(--tx);">{{ $expiredLicense?->registration_number }}</strong>
                            @if($expiredLicense?->expiry_date) (expired {{ $expiredLicense->expiry_date->format('d M Y') }}) @endif
                            is no longer active. All workspace features are temporarily paused until you upload a renewed licence and it is approved.
                        </p>
                        <div style="display:flex;justify-content:center;gap:10px;flex-wrap:wrap;">
                            <a href="{{ route('professional.licenses') }}" class="btn">Renew Practising Licence Now</a>
                        </div>
                    @endif
                </div>
            </div>
        @else
            <x-pending-approval-banner
                account-type="Lab Specialist"
                :account-name="auth()->user()->name"
                :email="auth()->user()->email"
            />
        @endif
    @else
    <div class="ph rise">
        <div>
            <h2>Welcome back, {{ auth()->user()->name }}</h2>
            <p>Manage your verified medical laboratory credentials, employment availability, and job applications.</p>
        </div>
        <div class="sp"></div>
        <a href="{{ route('jobs.index') }}" class="btn">Browse Lab Jobs</a>
        <a href="{{ route('professional.profile') }}" class="btn sec">Update Profile</a>
    </div>

    <!-- Quick Availability & Profile Completeness Strip -->
    <div class="card rise" style="margin-bottom:18px;display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:16px;padding:16px 20px;">
        <div>
            <div style="font-size:12px;font-weight:700;color:var(--mut);text-transform:uppercase;letter-spacing:.4px;margin-bottom:6px;">
                Employment Availability
            </div>
            <div style="display:flex;flex-wrap:wrap;gap:6px;">
                @foreach(\App\Enums\AvailabilityStatus::cases() as $avail)
                    @php($isCurrentAvail = $profile->availability_status === $avail)
                    <button type="button"
                            wire:click="setAvailability('{{ $avail->value }}')"
                            wire:loading.attr="disabled"
                            class="btn sm {{ $isCurrentAvail ? '' : 'sec' }}"
                            style="border-radius:999px;">
                        {{ $avail->label() }}
                    </button>
                @endforeach
            </div>
        </div>
        <div style="min-width:220px;flex:0 1 280px;">
            <div style="display:flex;justify-content:space-between;font-size:12px;font-weight:700;margin-bottom:6px;">
                <span style="color:var(--mut);">Profile Completeness</span>
                <span style="color:var(--pri);">{{ $stats['completeness'] }}%</span>
            </div>
            <div class="progress-track">
                <div class="progress-fill" style="width:{{ $stats['completeness'] }}%"></div>
            </div>
        </div>
    </div>

    @if($latestLicense && $latestLicense->status === \App\Enums\LicenseStatus::Expired)
        <div class="alert-soft rise" style="margin-bottom:16px;border-color:var(--red);display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap">
            <div>
                <b style="color:var(--red)">Your Practising Licence Has Expired</b><br>
                Registration <b>{{ $latestLicense->registration_number }}</b> expired on {{ $latestLicense->expiry_date?->format('d M Y') }}. Upload your renewed licence to restore your verified status.
            </div>
            <a href="{{ route('professional.licenses') }}" class="btn sm dng">Renew Licence</a>
        </div>
    @elseif($expiringSoon)
        <div class="alert-soft rise" style="margin-bottom:16px;border-color:var(--org);display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap">
            <div>
                <b>Licence Expiry Reminder ({{ $daysLeft }} day(s) remaining)</b><br>
                Licence <b>{{ $latestLicense->registration_number }}</b> expires on {{ $latestLicense->expiry_date?->format('d M Y') }}. Submit your renewal early.
            </div>
            <a href="{{ route('professional.licenses') }}" class="btn sm">Update Licence</a>
        </div>
    @endif

    <!-- Phoenix KPI Chips -->
    <div class="chips rise" style="margin:0 0 20px">
        <div class="chip2">
            <div class="bl" style="background:var(--pri-soft);color:var(--pri)">{!! \App\Support\DashboardIcons::svg('award') !!}</div>
            <div>
                <b>{{ $latestLicense ? $latestLicense->status->label() : 'Not Submitted' }}</b>
                <span>HLPC Licence Status</span>
            </div>
        </div>
        <div class="chip2">
            <div class="bl" style="background:var(--grn-bg);color:var(--grn)">{!! \App\Support\DashboardIcons::svg('briefcase') !!}</div>
            <div><b>{{ $stats['applications'] }}</b><span>Job Applications</span></div>
        </div>
        <div class="chip2">
            <div class="bl" style="background:var(--cy-bg);color:var(--cy)">{!! \App\Support\DashboardIcons::svg('star') !!}</div>
            <div><b>{{ $stats['shortlisted'] }}</b><span>Shortlisted / Active</span></div>
        </div>
        <div class="chip2">
            <div class="bl" style="background:var(--org-bg);color:var(--org)">{!! \App\Support\DashboardIcons::svg('file') !!}</div>
            <div><b>{{ $stats['documents'] }}</b><span>Private Documents</span></div>
        </div>
    </div>

    <!-- Profile Completeness Card -->
    <div class="card rise" style="margin-bottom:20px">
        <div class="sechd" style="margin-bottom:10px">
            <div>
                <h4>Profile Completeness: {{ $stats['completeness'] }}%</h4>
                <p class="sub-t">Complete your profile, upload academic certificates &amp; HLPC licence to rank higher in hospital talent searches.</p>
            </div>
            <div class="sp"></div>
            <span class="bdg {{ $profile->availability_status?->badgeClass() ?? 'ok' }}">{{ $profile->availability_status?->label() }}</span>
        </div>
        <div class="progress-track"><div class="progress-fill" style="width:{{ $stats['completeness'] }}%"></div></div>
    </div>

    <div class="dgrid rise">
        <!-- Recent Applications -->
        <div class="card">
            <div class="sechd">
                <div><h4>My Recent Applications</h4><p class="sub-t">Latest status updates from employers</p></div>
                <div class="sp"></div>
                <a href="{{ route('professional.applications') }}" class="btn sm sec">View All</a>
            </div>
            <div class="tw">
                <table>
                    <thead><tr><th>Vacancy</th><th>Institution</th><th>Status</th></tr></thead>
                    <tbody>
                        @forelse($applications as $app)
                            <tr>
                                <td><div class="t">{{ \Illuminate\Support\Str::limit($app->jobVacancy->title, 36) }}</div></td>
                                <td>{{ $app->jobVacancy->institution->name }}</td>
                                <td><span class="bdg {{ $app->status->badgeClass() }}">{{ $app->status->label() }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="3"><div class="empty">You haven't applied to any vacancies yet.</div></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Recommended Active Jobs -->
        <div class="card">
            <div class="sechd">
                <div><h4>Recommended Lab Vacancies</h4><p class="sub-t">Approved roles currently open</p></div>
                <div class="sp"></div>
                <a href="{{ route('jobs.index') }}" class="btn sm soft">Job Market</a>
            </div>
            <div class="tw">
                <table>
                    <thead><tr><th>Position</th><th>Region</th><th></th></tr></thead>
                    <tbody>
                        @forelse($recommendedJobs as $job)
                            <tr>
                                <td>
                                    <div class="t">{{ \Illuminate\Support\Str::limit($job->title, 36) }}</div>
                                    <div class="s">{{ $job->institution->name }} · Due {{ $job->application_deadline?->format('d M') }}</div>
                                </td>
                                <td>{{ $job->region?->name ?? 'Tanzania' }}</td>
                                <td style="text-align:right"><a href="{{ route('jobs.show', $job->slug) }}" class="btn sm soft">Apply</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="3"><div class="empty">No open vacancies right now.</div></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    @endif
</div>
