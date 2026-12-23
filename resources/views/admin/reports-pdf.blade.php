<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Clinical Lab Connect — Analytical Report</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #1e293b; }
        h1 { color: #0C1F42; font-size: 20px; margin-bottom: 4px; }
        .sub { color: #64748b; margin-bottom: 20px; }
        h2 { color: #286DC8; font-size: 14px; margin-top: 20px; border-bottom: 1px solid #cbd5e1; padding-bottom: 4px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #e2e8f0; padding: 7px 10px; text-align: left; }
        th { background: #f1f5f9; font-weight: bold; }
        .num { text-align: right; font-weight: bold; }
    </style>
</head>
<body>
    <h1>Clinical Lab Connect Tanzania — Analytical Report</h1>
    <div class="sub">Generated on {{ now()->format('d M Y, H:i') }} EAT</div>

    <h2>Platform Executive Summary</h2>
    <table>
        <thead><tr><th>Indicator</th><th class="num">Count</th></tr></thead>
        <tbody>
            @foreach($summary as $label => $value)
                <tr><td>{{ $label }}</td><td class="num">{{ number_format($value) }}</td></tr>
            @endforeach
        </tbody>
    </table>

    <h2>Regional Distribution Across Tanzania</h2>
    <table>
        <thead><tr><th>Region</th><th class="num">Professionals</th><th class="num">Institutions</th><th class="num">Vacancies</th></tr></thead>
        <tbody>
            @foreach($byRegion as $r)
                <tr>
                    <td>{{ $r->name }}</td>
                    <td class="num">{{ $r->professional_profiles_count }}</td>
                    <td class="num">{{ $r->institutions_count }}</td>
                    <td class="num">{{ $r->job_vacancies_count }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
