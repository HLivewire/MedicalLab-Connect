<div>
    @if(! $isApproved)
        <x-pending-approval-banner
            account-type="Hospital / Private Laboratory"
            :account-name="$institution?->name ?? auth()->user()->name"
            :email="auth()->user()->email"
        />
    @else
    <div class="ph rise">
        <div>
            <h2>{{ $institution->name }}</h2>
            <p>
                {{ $institution->institution_type->label() }}
                @if($institution->region) · {{ $institution->region->name }} @endif
                @if($institution->tin_number) · TIN: <b>{{ $institution->tin_number }}</b> @endif
            </p>
        </div>
        <div class="sp"></div>
        <a href="{{ route('employer.vacancies') }}" class="btn">Post / Manage Jobs</a>
        <a href="{{ route('employer.applications') }}" class="btn sec">Applications{{ ($stats['pending_review'] ?? 0) > 0 ? ' ('.$stats['pending_review'].' New)' : '' }}</a>
        <a href="{{ route('employer.talent') }}" class="btn sec">Search Lab Talent</a>
    </div>

    @if($licenseExpired)
        <div class="alert-soft rise" style="margin-bottom:16px;border-color:var(--red);display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap">
            <div>
                <b style="color:var(--red)">Operating Licence Has Expired</b><br>
                Your facility operating licence expired on <b>{{ $institution->license_expiry_date?->format('d M Y') }}</b>. Upload your renewed licence in Institution Profile to maintain uninterrupted hiring.
            </div>
            <a href="{{ route('employer.institution') }}" class="btn sm dng">Renew Licence</a>
        </div>
    @elseif($licenseExpiringSoon)
        <div class="alert-soft rise" style="margin-bottom:16px;border-color:var(--org);display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap">
            <div>
                <b>Operating Licence Expiry Reminder ({{ $licenseDaysLeft }} day(s) left)</b><br>
                Your facility licence expires on <b>{{ $institution->license_expiry_date?->format('d M Y') }}</b>. Upload your renewal document early.
            </div>
            <a href="{{ route('employer.institution') }}" class="btn sm">Update Licence</a>
        </div>
    @endif

    @if(! $institution->isVerified())
        <div class="alert-soft rise" style="margin-bottom:16px;border-color:var(--org);display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap">
            <div>
                <b>Institution Verification Status: {{ $institution->verification_status->label() }}</b><br>
                Upload your MoH/facility registration documents so administrators can verify your institution and unlock public job posting.
                @if($institution->rejection_reason)
                    <br><span style="color:var(--red)">Note: {{ $institution->rejection_reason }}</span>
                @endif
            </div>
            <a href="{{ route('employer.institution') }}" class="btn sm">Submit Documents</a>
        </div>
    @endif

    <div class="chips rise" style="margin:0 0 20px">
        <div class="chip2">
            <div class="bl" style="background:var(--pri-soft);color:var(--pri)">{!! \App\Support\DashboardIcons::svg('briefcase') !!}</div>
            <div><b>{{ $stats['active_vacancies'] }}</b><span>Open Vacancies</span></div>
        </div>
        <div class="chip2">
            <div class="bl" style="background:var(--cy-bg);color:var(--cy)">{!! \App\Support\DashboardIcons::svg('inbox') !!}</div>
            <div><b>{{ $stats['total_applications'] }}</b><span>Total Applications</span></div>
        </div>
        <div class="chip2">
            <div class="bl" style="background:var(--org-bg);color:var(--org)">{!! \App\Support\DashboardIcons::svg('star') !!}</div>
            <div><b>{{ $stats['shortlisted'] }}</b><span>Shortlisted / Interview</span></div>
        </div>
        <div class="chip2">
            <div class="bl" style="background:var(--grn-bg);color:var(--grn)">{!! \App\Support\DashboardIcons::svg('check') !!}</div>
            <div><b>{{ $stats['hired'] }}</b><span>Hired Professionals</span></div>
        </div>
    </div>

    <div class="dgrid rise">
        <div class="card">
            <div class="sechd">
                <div><h4>Recent Incoming Applications</h4><p class="sub-t">Candidates who applied to your vacancies</p></div>
                <div class="sp"></div>
                <a href="{{ route('employer.applications') }}" class="btn sm soft">Manage Pipeline</a>
            </div>
            <div class="tw">
                <table>
                    <thead><tr><th>Candidate</th><th>Vacancy</th><th>Licence</th><th>Status</th></tr></thead>
                    <tbody>
                        @forelse($recentApplications as $app)
                            <tr>
                                <td><div class="t">{{ $app->professionalProfile->user->name }}</div><div class="s">{{ $app->applied_at?->diffForHumans() }}</div></td>
                                <td>{{ \Illuminate\Support\Str::limit($app->jobVacancy->title, 30) }}</td>
                                <td>
                                    @if($lic = $app->professionalProfile->latestLicense)
                                        <span class="bdg {{ $lic->status->badgeClass() }}">{{ $lic->status->label() }}</span>
                                    @else
                                        <span class="bdg wr">None</span>
                                    @endif
                                </td>
                                <td><span class="bdg {{ $app->status->badgeClass() }}">{{ $app->status->label() }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="4"><div class="empty">No applications received yet.</div></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="sechd">
                <div><h4>My Posted Vacancies</h4><p class="sub-t">Approval &amp; applicant counts</p></div>
                <div class="sp"></div>
                <a href="{{ route('employer.vacancies') }}" class="btn sm sec">Manage</a>
            </div>
            <div class="tw">
                <table>
                    <thead><tr><th>Title</th><th>Approval</th><th>Applicants</th></tr></thead>
                    <tbody>
                        @forelse($vacancies as $v)
                            <tr>
                                <td><div class="t">{{ \Illuminate\Support\Str::limit($v->title, 36) }}</div><div class="s">Due {{ $v->application_deadline?->format('d M Y') }}</div></td>
                                <td><span class="bdg {{ $v->approval_status->badgeClass() }}">{{ $v->approval_status->label() }}</span></td>
                                <td><b>{{ $v->applications_count }}</b></td>
                            </tr>
                        @empty
                            <tr><td colspan="3"><div class="empty">No vacancies posted yet.</div></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    @endif
</div>
