@php
    use Carbon\Carbon;

    $provinceStats = [];
    $grand = [
        'deaths_male' => 0, 'deaths_female' => 0, 'deaths_children' => 0,
        'injuries_male' => 0, 'injuries_female' => 0, 'injuries_children' => 0,
    ];

    $startDate = $allSitrep->min('date') ? Carbon::parse($allSitrep->min('date'))->format('j F Y') : 'N/A';
    $endDate = $allSitrep->max('date') ? Carbon::parse($allSitrep->max('date'))->format('j F Y') : 'N/A';

    // Cause Map
    $causeMap = collect($causesList)->pluck('title', 'id')->toArray();
    $causeCounts = [];

    foreach ($allSitrep as $sitrepData) 
    {
        $provinceName = $sitrepData->province->name;

        $deaths = json_decode($sitrepData->deaths, true);
        $injuries = json_decode($sitrepData->injuries, true);

        if (!isset($provinceStats[$provinceName])) {
            $provinceStats[$provinceName] = [
                'deaths_male' => 0, 'deaths_female' => 0, 'deaths_children' => 0,
                'injuries_male' => 0, 'injuries_female' => 0, 'injuries_children' => 0,
            ];
        }

        if (is_array($deaths)) {
            foreach ($deaths as $entry) {
                $provinceStats[$provinceName]['deaths_male'] += (int) ($entry['male'] ?? 0);
                $provinceStats[$provinceName]['deaths_female'] += (int) ($entry['female'] ?? 0);
                $provinceStats[$provinceName]['deaths_children'] += (int) ($entry['children'] ?? 0);

                $causeId = $entry['cause_of_death'] ?? '-';
                $label = $causeMap[$causeId] ?? 'Unknown';
                
                if (!isset($causeCounts[$label])) {
                    $causeCounts[$label] = 0;
                }

                $causeCounts[$label] += (int) ($entry['male'] ?? 0) + (int) ($entry['female'] ?? 0) + (int) ($entry['children'] ?? 0);
            }
        }

        if (is_array($injuries)) {
            foreach ($injuries as $entry) {
                $provinceStats[$provinceName]['injuries_male'] += (int) ($entry['male'] ?? 0);
                $provinceStats[$provinceName]['injuries_female'] += (int) ($entry['female'] ?? 0);
                $provinceStats[$provinceName]['injuries_children'] += (int) ($entry['children'] ?? 0);
            }
        }
    }
    
    // Prepare chart data from $provinceStats
    $provinces = array_keys($provinceStats);
    $deathsData = [];
    $injuriesData = [];

    foreach ($provinceStats as $province => $data) {
        $deathsData[] = $data['deaths_male'] + $data['deaths_female'] + $data['deaths_children'];
        $injuriesData[] = $data['injuries_male'] + $data['injuries_female'] + $data['injuries_children'];
    }

    // For donut chart
    $causeLabels = array_keys($causeCounts);
    $causeValues = array_values($causeCounts);
@endphp

<div class="mx-5">
    @if(count($allSitrep) > 0)
        <h6>
            <span class="text-decoration-underline">
                Cumulative Casualties - Deaths / Injuries - (From {{ $startDate }} to {{ $endDate }})
            </span>
        </h6>
        <div class="row">
            <div class="col-md-6">
                @if(array_sum($causeValues) > 0)
                    <div id="causeOfCDeathDonutChart"></div>
                @endif
            </div>
            <div class="col-md-6">
                @if(array_sum($deathsData) > 0 || array_sum($injuriesData) > 0)
                    <div id="provinceCBarChart"></div>
                @endif
            </div>
        </div>
        <table class="table table-bordered">
            <thead class="table-secondary text-center">
                <tr>
                    <th rowspan="2">Province / Region</th>
                    <th colspan="4">Deaths</th>
                    <th colspan="4">Injuries</th>
                </tr>
                <tr>
                    <th>Male</th>
                    <th>Female</th>
                    <th>Children</th>
                    <th>Total</th>
                    <th>Male</th>
                    <th>Female</th>
                    <th>Children</th>
                    <th>Total</th>
                </tr>
            </thead>
            <tbody>
                @foreach($provinceStats as $province => $data)
                    @php
                        $deathsTotal = $data['deaths_male'] + $data['deaths_female'] + $data['deaths_children'];
                        $injuriesTotal = $data['injuries_male'] + $data['injuries_female'] + $data['injuries_children'];

                        $grand['deaths_male'] += $data['deaths_male'];
                        $grand['deaths_female'] += $data['deaths_female'];
                        $grand['deaths_children'] += $data['deaths_children'];
                        $grand['injuries_male'] += $data['injuries_male'];
                        $grand['injuries_female'] += $data['injuries_female'];
                        $grand['injuries_children'] += $data['injuries_children'];
                    @endphp
                    <tr>
                        <td><strong>{{ $province }}</strong></td>
                        <td class="text-center">{{ $data['deaths_male'] }}</td>
                        <td class="text-center">{{ $data['deaths_female'] }}</td>
                        <td class="text-center">{{ $data['deaths_children'] }}</td>
                        <td class="text-center">{{ $deathsTotal }}</td>
                        <td class="text-center">{{ $data['injuries_male'] }}</td>
                        <td class="text-center">{{ $data['injuries_female'] }}</td>
                        <td class="text-center">{{ $data['injuries_children'] }}</td>
                        <td class="text-center">{{ $injuriesTotal }}</td>
                    </tr>
                @endforeach

                @php
                    $grandDeathsTotal = $grand['deaths_male'] + $grand['deaths_female'] + $grand['deaths_children'];
                    $grandInjuriesTotal = $grand['injuries_male'] + $grand['injuries_female'] + $grand['injuries_children'];
                @endphp
                <tr class="grand-total">
                    <td><strong>Grand Total</strong></td>
                    <td class="count"><strong>{{ $grand['deaths_male'] }}</strong></td>
                    <td class="count"><strong>{{ $grand['deaths_female'] }}</strong></td>
                    <td class="count"><strong>{{ $grand['deaths_children'] }}</strong></td>
                    <td class="count"><strong>{{ $grandDeathsTotal }}</strong></td>
                    <td class="count"><strong>{{ $grand['injuries_male'] }}</strong></td>
                    <td class="count"><strong>{{ $grand['injuries_female'] }}</strong></td>
                    <td class="count"><strong>{{ $grand['injuries_children'] }}</strong></td>
                    <td class="count"><strong>{{ $grandInjuriesTotal }}</strong></td>
                </tr>
            </tbody>
        </table>

    @endif
</div>

{{-- Load ApexCharts CDN --}}
<script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const provinceChart = new ApexCharts(document.querySelector("#provinceCBarChart"), {
        chart: {
            type: 'bar',
            height: 350,
            toolbar: { show: false }
        },
        series: [
            { name: 'Deaths', data: {!! json_encode($deathsData) !!} },
            { name: 'Injuries', data: {!! json_encode($injuriesData) !!} }
        ],
        colors: ['#ff7976','#5dd9b4'],
        xaxis: {
            categories: {!! json_encode($provinces) !!},
            labels: { style: { fontSize: '14px' } }
        },
        plotOptions: {
            bar: {
                horizontal: false,
                columnWidth: '75%',
                endingShape: 'flat'
            }
        },
        dataLabels: {
            enabled: true,
            style: { fontSize: '12px', colors: ['#000'] }
        },
        legend: {
            position: 'bottom',
            fontSize: '14px'
        },
        title: {
            text: 'Deaths & Injuries',
            align: 'center',
            style: { fontSize: '18px', fontWeight: 'bold' }
        }
    });
    provinceChart.render();

    const causeChart = new ApexCharts(document.querySelector("#causeOfCDeathDonutChart"), {
        chart: {
            type: 'pie',
            height: 380,
            toolbar: { show: false }
        },
        series: {!! json_encode($causeValues) !!},
        labels: {!! json_encode($causeLabels) !!},
       colors: [
                '#4BC0C0', // teal
                '#FF6384', // pink-red
                '#FFCE56', // yellow
                '#9966FF', // violet
                '#36A2EB', // blue
                '#dc3545'  // red
            ],
        legend: {
            position: 'bottom',
            fontSize: '14px'
        },
        dataLabels: {
            enabled: true,
            style: {colors: ['#000']},
            formatter: function (val) {
                return val.toFixed(1) + '%';
            }
        },
        tooltip: {
            y: {
                formatter: function (val) {
                    return val + " deaths";
                }
            }
        },
        title: {
            text: 'Causes of Deaths',
            align: 'center',
            style: {
                fontSize: '18px',
                fontWeight: 'bold'
            }
        }
    });
    causeChart.render();
});
</script>
