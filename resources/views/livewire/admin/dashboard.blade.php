<div>
    <div class="ph rise">
        <div>
            <h2>Welcome, {{ auth()->user()->name }}</h2>
            <p>Clinical Lab Connect executive status — live metrics from Tanzania's medical laboratory recruitment platform.</p>
        </div>
        <div class="sp"></div>
        <a href="{{ route('admin.licenses') }}" class="btn">Verify Licences</a>
        <a href="{{ route('admin.reports') }}" class="btn sec">Analytical Reports</a>
    </div>

    @if($kpis['pending_licenses'] + $kpis['pending_institutions'] + $kpis['pending_vacancies'] + $kpis['open_complaints'] > 0)
        <div class="alert-soft rise" style="display:flex;flex-wrap:wrap;align-items:center;gap:12px;margin-bottom:18px;border-color:var(--org)">
            <div style="flex:1;min-width:240px">
                <b>Action Queue Needs Review:</b>
                {{ $kpis['pending_licenses'] }} pending licence(s) ·
                {{ $kpis['pending_institutions'] }} pending institution(s) ·
                {{ $kpis['pending_vacancies'] }} pending job ad(s) ·
                {{ $kpis['open_complaints'] }} open complaint(s).
            </div>
            <a href="{{ route('admin.licenses') }}" class="btn sm">Licences</a>
            <a href="{{ route('admin.institutions') }}" class="btn sm sec">Institutions</a>
            <a href="{{ route('admin.jobs') }}" class="btn sm sec">Jobs</a>
        </div>
    @endif

    <!-- Phoenix KPI Chips (Exact NahauAfrica Dashboard Pattern) -->
    <div class="chips rise" style="margin:0 0 20px">
        <div class="chip2">
            <div class="bl" style="background:var(--pri-soft);color:var(--pri)">{!! \App\Support\DashboardIcons::svg('users') !!}</div>
            <div><b>{{ number_format($kpis['professionals']) }}</b><span>Lab Professionals</span></div>
        </div>
        <div class="chip2">
            <div class="bl" style="background:var(--grn-bg);color:var(--grn)">{!! \App\Support\DashboardIcons::svg('building') !!}</div>
            <div><b>{{ number_format($kpis['verified_institutions']) }} / {{ number_format($kpis['institutions']) }}</b><span>Verified Institutions</span></div>
        </div>
        <div class="chip2">
            <div class="bl" style="background:var(--cy-bg);color:var(--cy)">{!! \App\Support\DashboardIcons::svg('briefcase') !!}</div>
            <div><b>{{ number_format($kpis['active_vacancies']) }}</b><span>Active Vacancies</span></div>
        </div>
        <div class="chip2">
            <div class="bl" style="background:var(--org-bg);color:var(--org)">{!! \App\Support\DashboardIcons::svg('inbox') !!}</div>
            <div><b>{{ number_format($kpis['total_applications']) }}</b><span>Applications ({{ $kpis['hired_count'] }} Hired)</span></div>
        </div>
    </div>

    <!-- Top3 Layout (Exact NahauAfrica .top3 + .cards4) -->
    <div class="top3 rise">
        <div class="card">
            <h4>Registrations &amp; Applications (6 Months)</h4>
            <p class="sub-t">Monthly platform growth across Tanzanian lab users and job applications</p>
            <div class="cwrap" id="clcGrowthChart" style="margin-top:14px"></div>
        </div>
        <div class="cards4">
            <div class="card stat">
                <div class="hd"><b>Verified Professionals</b></div>
                <div class="l2">Active HLPC Standing</div>
                <div class="big">{{ number_format($kpis['verified_professionals']) }}</div>
                <span class="tag g">{{ $verificationPct }}% verified</span>
            </div>
            <div class="card stat">
                <div class="hd"><b>Shortlisted / Interview</b></div>
                <div class="l2">Active recruitment pipeline</div>
                <div class="big">{{ number_format($kpis['shortlisted_count']) }}</div>
            </div>
            <div class="card stat">
                <div class="hd"><b>Pending Blog Reviews</b></div>
                <div class="l2">Editorial approval queue</div>
                <div class="big">{{ number_format($kpis['pending_posts']) }}</div>
                @if($kpis['pending_posts'])<span class="tag o">needs review</span>@endif
            </div>
            <div class="card stat">
                <div class="hd"><b>Open Complaints</b></div>
                <div class="l2">Support &amp; compliance desk</div>
                <div class="big">{{ number_format($kpis['open_complaints']) }}</div>
                @if($kpis['open_complaints'])<span class="tag o">action needed</span>@endif
            </div>
        </div>
    </div>

    <!-- Secondary Charts Grid (.dgrid) -->
    <div class="dgrid rise" style="margin-bottom:20px">
        <div class="card">
            <h4>Professional Licence Health</h4>
            <p class="sub-t">Breakdown of Active, Pending Verification, Expired, and Rejected licences</p>
            <div id="clcLicenseDonut" style="margin-top:14px"></div>
            <div style="margin-top:14px;padding-top:12px;border-top:1px solid var(--bd);display:flex;flex-direction:column;gap:6px;">
                <div class="lg-row"><i style="background:var(--pri)"></i>Expired · New Licence Submitted<span><span class="bdg ok">{{ $kpis['renewal_submitted'] }}</span></span></div>
                <div class="lg-row"><i style="background:var(--red)"></i>Expired · Renewal Not Submitted<span><span class="bdg {{ $kpis['renewal_not_submitted'] > 0 ? 'er' : 'en' }}">{{ $kpis['renewal_not_submitted'] }}</span></span></div>
            </div>
        </div>
        <div class="card">
            <h4>Professional Verification Rate</h4>
            <p class="sub-t">Percentage of registered laboratory professionals with verified credentials</p>
            <div id="clcVerifyGauge"></div>
            <div class="lg-row"><i style="background:var(--pri)"></i>Verified Professionals<span>{{ $kpis['verified_professionals'] }}</span></div>
            <div class="lg-row"><i style="background:var(--hov)"></i>Pending / Unverified<span>{{ max(0, $kpis['professionals'] - $kpis['verified_professionals']) }}</span></div>
        </div>
    </div>

    <!-- Recent Activity Tables -->
    <div class="dgrid rise">
        <div class="card">
            <div class="sechd">
                <div><h4>Recent Registrations</h4><p class="sub-t">Latest users across all roles</p></div>
                <div class="sp"></div>
                <a href="{{ route('admin.users') }}" class="btn sm sec">Manage Users</a>
            </div>
            <div class="tw">
                <table>
                    <thead><tr><th>User</th><th>Role</th><th>Status</th><th>Joined</th></tr></thead>
                    <tbody>
                        @foreach($recentUsers as $u)
                            <tr>
                                <td><div class="t">{{ $u->name }}</div><div class="s">{{ $u->email }}</div></td>
                                <td><span class="bdg en">{{ $u->role->label() }}</span></td>
                                <td><span class="bdg {{ $u->status->badgeClass() }}">{{ $u->status->label() }}</span></td>
                                <td>{{ $u->created_at?->format('d M Y') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="sechd">
                <div><h4>Latest Job Applications</h4><p class="sub-t">Platform-wide recruitment activity</p></div>
                <div class="sp"></div>
                <a href="{{ route('admin.applications') }}" class="btn sm sec">Monitor All</a>
            </div>
            <div class="tw">
                <table>
                    <thead><tr><th>Candidate</th><th>Vacancy</th><th>Status</th></tr></thead>
                    <tbody>
                        @forelse($recentApplications as $app)
                            <tr>
                                <td><div class="t">{{ $app->professionalProfile->user->name }}</div><div class="s">{{ $app->applied_at?->diffForHumans() }}</div></td>
                                <td><div class="t">{{ \Illuminate\Support\Str::limit($app->jobVacancy->title, 30) }}</div><div class="s">{{ $app->jobVacancy->institution->name }}</div></td>
                                <td><span class="bdg {{ $app->status->badgeClass() }}">{{ $app->status->label() }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="3"><div class="empty">No applications yet.</div></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    @push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            if (window.CLC) {
                CLC.gbars(document.getElementById('clcGrowthChart'), @json($months), [
                    { name: 'New Users', vals: @json($regSeries) },
                    { name: 'Job Applications', vals: @json($appSeries), color: '#9DB6FF' }
                ]);
                CLC.donut(document.getElementById('clcLicenseDonut'), @json($licenseBreakdown));
                CLC.gauge(document.getElementById('clcVerifyGauge'), {{ $verificationPct }});
            }
        });
    </script>
    @endpush
</div>
