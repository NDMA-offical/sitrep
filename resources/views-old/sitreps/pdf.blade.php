<!DOCTYPE html>
<html>
<head>
    <title>SITREP PDF</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 12px; margin: 20px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #000; padding: 4px; text-align: center; }
        th { background-color: #d0e3f0; }
        .heading { font-size: 14px; font-weight: bold; margin-top: 20px; }
        .note { color: red; font-size: 11px; margin-top: 5px; }
        .section-title { margin-top: 15px; font-weight: bold; }
    </style>
</head>
<body>
    <div style="text-align: center;">
        <h4>MONSOON 2024 DAILY SITUATION REPORT NO - {{ $data['report_no'] }}</h4>
        <p>(PERIOD COVERED: 1300 HOURS {{ $data['from_date'] }} TO 1300 HOURS {{ $data['to_date'] }})</p>
    </div>

    <div class="heading">1. Casualties and Injuries (Last 24 hours)</div>

    <div class="section-title">a. Deaths</div>
    <table>
        <thead>
            <tr>
                <th>Province / Region</th>
                <th>District</th>
                <th colspan="4">Deaths</th>
                <th>Remarks</th>
            </tr>
            <tr>
                <th></th>
                <th></th>
                <th>M</th>
                <th>F</th>
                <th>C</th>
                <th>T</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            @foreach ($data['deaths'] as $row)
            <tr>
                <td>{{ $row['province'] ?? '-' }}</td>
                <td>{{ $row['district'] ?? '-' }}</td>
                <td>{{ $row['male'] ?? 0 }}</td>
                <td>{{ $row['female'] ?? 0 }}</td>
                <td>{{ $row['children'] ?? 0 }}</td>
                <td>{{ $row['total'] ?? 0 }}</td>
                <td>{{ $row['remarks'] ?? '' }}</td>
            </tr>
            @endforeach
            <tr>
                <th colspan="2">Total</th>
                <th>{{ $totals['deaths_m'] ?? 0 }}</th>
                <th>{{ $totals['deaths_f'] ?? 0 }}</th>
                <th>{{ $totals['deaths_c'] ?? 0 }}</th>
                <th>{{ $totals['deaths_t'] ?? 0 }}</th>
                <th></th>
            </tr>
        </tbody>
    </table>
    @if (!empty($remarks['deaths']))
        <div class="note">{{ $remarks['deaths'] }}</div>
    @endif

    <div class="section-title">b. Injuries</div>
    <table>
        <thead>
            <tr>
                <th>Province / Region</th>
                <th>District</th>
                <th colspan="4">Injuries</th>
                <th>Remarks</th>
            </tr>
            <tr>
                <th></th>
                <th></th>
                <th>M</th>
                <th>F</th>
                <th>C</th>
                <th>T</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            @foreach ($data['injuries'] as $row)
            <tr>
                <td>{{ $row['province'] ?? '-' }}</td>
                <td>{{ $row['district'] ?? '-' }}</td>
                <td>{{ $row['male'] ?? 0 }}</td>
                <td>{{ $row['female'] ?? 0 }}</td>
                <td>{{ $row['children'] ?? 0 }}</td>
                <td>{{ $row['total'] ?? 0 }}</td>
                <td>{{ $row['remarks'] ?? '' }}</td>
            </tr>
            @endforeach
            <tr>
                <th colspan="2">Total</th>
                <th>{{ $totals['injuries_m'] ?? 0 }}</th>
                <th>{{ $totals['injuries_f'] ?? 0 }}</th>
                <th>{{ $totals['injuries_c'] ?? 0 }}</th>
                <th>{{ $totals['injuries_t'] ?? 0 }}</th>
                <th></th>
            </tr>
        </tbody>
    </table>
    @if (!empty($remarks['injuries']))
        <div class="note">{{ $remarks['injuries'] }}</div>
    @endif

</body>
</html>
