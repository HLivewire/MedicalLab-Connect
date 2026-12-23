<div>
    <div class="ph rise">
        <div>
            <h2>Analytical Reports &amp; Exports</h2>
            <p>Executive statistics on registered professionals, verified institutions, active vacancies, and recruitment outcomes across Tanzania.</p>
        </div>
        <div class="sp"></div>
        <a href="{{ route('admin.reports.csv') }}" class="btn sec">Export CSV</a>
        <a href="{{ route('admin.reports.pdf') }}" class="btn">Download PDF Report</a>
    </div>

    <div class="chips rise" style="margin:0 0 20px">
        <div class="chip2"><div class="bl" style="background:var(--pri-soft);color:var(--pri)">{!! \App\Support\DashboardIcons::svg('users') !!}</div><div><b>{{ $summary['verified_professionals'] }} / {{ $summary['total_professionals'] }}</b><span>Verified Professionals</span></div></div>
        <div class="chip2"><div class="bl" style="background:var(--grn-bg);color:var(--grn)">{!! \App\Support\DashboardIcons::svg('building') !!}</div><div><b>{{ $summary['verified_institutions'] }} / {{ $summary['total_institutions'] }}</b><span>Verified Institutions</span></div></div>
        <div class="chip2"><div class="bl" style="background:var(--cy-bg);color:var(--cy)">{!! \App\Support\DashboardIcons::svg('briefcase') !!}</div><div><b>{{ $summary['active_vacancies'] }} / {{ $summary['total_vacancies'] }}</b><span>Active Vacancies</span></div></div>
        <div class="chip2"><div class="bl" style="background:var(--org-bg);color:var(--org)">{!! \App\Support\DashboardIcons::svg('award') !!}</div><div><b>{{ $summary['hired'] }} Hired</b><span>of {{ $summary['total_applications'] }} Applications</span></div></div>
    </div>

    <div class="dgrid rise">
        <div class="card">
            <h4 style="margin-bottom:12px">Key Platform Indicators</h4>
            <div class="tw">
                <table>
                    <thead><tr><th>Metric</th><th style="text-align:right">Value</th></tr></thead>
                    <tbody>
                        <tr><td>Registered Medical Laboratory Professionals</td><td style="text-align:right"><b>{{ $summary['total_professionals'] }}</b></td></tr>
                        <tr><td>Active HLPC Licences</td><td style="text-align:right"><span class="bdg ok">{{ $summary['active_licenses'] }}</span></td></tr>
                        <tr><td>Pending Licence Verifications</td><td style="text-align:right"><span class="bdg wr">{{ $summary['pending_licenses'] }}</span></td></tr>
                        <tr><td>Expired Licences</td><td style="text-align:right"><span class="bdg er">{{ $summary['expired_licenses'] }}</span></td></tr>
                        <tr><td>Verified Hospitals &amp; Private Laboratories</td><td style="text-align:right"><b>{{ $summary['verified_institutions'] }}</b></td></tr>
                        <tr><td>Shortlisted Candidates</td><td style="text-align:right"><b>{{ $summary['shortlisted'] }}</b></td></tr>
                        <tr><td>Confirmed Hires</td><td style="text-align:right"><span class="bdg ok">{{ $summary['hired'] }}</span></td></tr>
                        <tr><td>Published Knowledge Hub Articles</td><td style="text-align:right"><b>{{ $summary['published_articles'] }}</b></td></tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <h4 style="margin-bottom:12px">Regional Distribution (Tanzania)</h4>
            <div class="tw">
                <table>
                    <thead><tr><th>Region</th><th>Professionals</th><th>Institutions</th><th>Vacancies</th></tr></thead>
                    <tbody>
                        @forelse($byRegion as $r)
                            <tr>
                                <td><b>{{ $r->name }}</b></td>
                                <td>{{ $r->professional_profiles_count }}</td>
                                <td>{{ $r->institutions_count }}</td>
                                <td>{{ $r->job_vacancies_count }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4"><div class="empty">No regional data yet.</div></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
