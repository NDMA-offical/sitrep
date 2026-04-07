<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>SITREP</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
<style>
    html, body {
        margin: 0;
        padding: 0;
        overflow-x: hidden;
        height: 100%;
    }
    .right-section {
        border-left: 4px solid #41b8d6 !important;
    }
    .top-heading {
        padding: 14px;
        background: #41b8d6;
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
        font-weight: 700;
        text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.2);
    }
    .btn-link {
        background: #41b8d6;
        color: #000;
        font-weight: 700;
        text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.2);
        text-decoration: none
    }
    .btn-link:hover {
        background: #41b8d6;
        color: #000;
        font-weight: 700;
        text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.2);
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
    }
    .card {
        border: none;
    }
    .map-card{
        background: #41b8d6;
        padding: 2px;
        text-align: center;
    }
    .table-secondary{
        --bs-table-bg: #fd913752;
    }
</style>
  
</head>
<body>
    @php
        $groupedDeaths = [];
        $groupedInjuries = [];
        //Latest Strip Record 
        foreach ($sitrep as $sitrepData) {
            $provinceName = $sitrepData->province->name;
            $deaths = json_decode($sitrepData->deaths, true);
            $injuries = json_decode($sitrepData->injuries, true);
            
            if (is_array($deaths)) {
                foreach ($deaths as $entry) {
                    $districtId = $entry['district_id'] ?? null;

                    if (!$districtId) continue;

                    $district = \App\Models\District::find($districtId);
                    $districtName = $district ? $district->name : 'Unknown District';

                    $groupedDeaths[$provinceName][] = [
                        'district' => $districtName,
                        'male' => (int) ($entry['male'] ?? 0),
                        'female' => (int) ($entry['female'] ?? 0),
                        'children' => (int) ($entry['children'] ?? 0),
                        'cause' => !empty($entry['cause_of_death']) ? $entry['cause_of_death'] : '-',
                        'remarks' => !empty($entry['remarks']) ? $entry['remarks'] : '-',
                    ];
                }
            }
            if (is_array($injuries)) {
                foreach ($injuries as $entry) {
                    $districtId = $entry['district_id'] ?? null;

                    if (!$districtId) continue;

                    $district = \App\Models\District::find($districtId);
                    $districtName = $district ? $district->name : 'Unknown District';

                    $groupedInjuries[$provinceName][] = [
                        'district' => $districtName,
                        'male' => (int) ($entry['male'] ?? 0),
                        'female' => (int) ($entry['female'] ?? 0),
                        'children' => (int) ($entry['children'] ?? 0),
                        'cause' => !empty($entry['cause_of_injury']) ? $entry['cause_of_injury'] : '-',
                        'remarks' => !empty($entry['remarks']) ? $entry['remarks'] : '-',
                    ];
                }
            }
        }
        //Data for Death Donut Chart
        // Convert cause list to associative map [id => title]
        $causeMap = collect($causesList)->pluck('title', 'id')->toArray();

        $causeCounts = [];

        foreach ($groupedDeaths as $province => $entries) {
            foreach ($entries as $entry) {
                $causeId = $entry['cause'] ?? '-';

                // Match with causeMap, otherwise fallback
                $label = isset($causeMap[$causeId]) ? $causeMap[$causeId] : 'Unknown';

                if (!isset($causeCounts[$label])) {
                    $causeCounts[$label] = 0;
                }

                $causeCounts[$label]++;
            }
        }

        $causeLabels = array_keys($causeCounts);
        $causeValues = array_values($causeCounts);
        //Data for Bar Chart of death
        $provinceStats = [];

        // Aggregate Deaths
        foreach ($groupedDeaths as $province => $entries) {
            $totalDeaths = 0;
            foreach ($entries as $entry) {
                $totalDeaths += ($entry['male'] ?? 0) + ($entry['female'] ?? 0) + ($entry['children'] ?? 0);
            }
            $provinceStats[$province]['deaths'] = $totalDeaths;
        }

        // Aggregate Injuries
        foreach ($groupedInjuries as $province => $entries) {
            $totalInjuries = 0;
            foreach ($entries as $entry) {
                $totalInjuries += ($entry['male'] ?? 0) + ($entry['female'] ?? 0) + ($entry['children'] ?? 0);
            }

            if (!isset($provinceStats[$province]['deaths'])) {
                $provinceStats[$province]['deaths'] = 0;
            }

            $provinceStats[$province]['injuries'] = $totalInjuries;
        }

        // Ensure all keys exist
        foreach ($provinceStats as $province => &$data) {
            if (!isset($data['injuries'])) {
                $data['injuries'] = 0;
            }
        }

        // Prepare for chart
        $provinces = array_keys($provinceStats);
        $deathsData = array_column($provinceStats, 'deaths');
        $injuriesData = array_column($provinceStats, 'injuries');

        //Cumulative Records 
        $provinceCStats = [];
        foreach ($allSitrep as $sitrepCData) {
            $provinceCName = $sitrepCData->province->name;
            $cdeaths = json_decode($sitrepCData->deaths, true);
            $cinjuries = json_decode($sitrepCData->injuries, true);
            
            // Initialize if not already
            if (!isset($provinceCStats[$provinceCName])) {
                $provinceCStats[$provinceCName] = [
                    'deaths_male' => 0, 'deaths_female' => 0, 'deaths_children' => 0,
                    'injuries_male' => 0, 'injuries_female' => 0, 'injuries_children' => 0,
                ];
            }
            // dd($provinceCStats);
            // Add deaths
            if (is_array($cdeaths)) {
                foreach ($cdeaths as $entry) {
                    $provinceCStats[$provinceCName]['deaths_male'] += (int) ($entry['male'] ?? 0);
                    $provinceCStats[$provinceCName]['deaths_female'] += (int) ($entry['female'] ?? 0);
                    $provinceCStats[$provinceCName]['deaths_children'] += (int) ($entry['children'] ?? 0);
                }
            }

            // Add injuries
            if (is_array($cinjuries)) {
                foreach ($cinjuries as $entry) {
                    $provinceCStats[$provinceCName]['injuries_male'] += (int) ($entry['male'] ?? 0);
                    $provinceCStats[$provinceCName]['injuries_female'] += (int) ($entry['female'] ?? 0);
                    $provinceCStats[$provinceCName]['injuries_children'] += (int) ($entry['children'] ?? 0);
                }
            }
        }

        // Grand totals
        $grand = [
            'deaths_male' => 0, 'deaths_female' => 0, 'deaths_children' => 0,
            'injuries_male' => 0, 'injuries_female' => 0, 'injuries_children' => 0,
        ];
        //Data for Death Donut Chart
        $causeCCounts = [];

        foreach ($allSitrep as $sitrepCum) {
            $Cdeaths = json_decode($sitrepCum->deaths, true);

            if (is_array($Cdeaths)) {
                foreach ($Cdeaths as $entry) {
                    // Use correct key: cause_of_death if that’s how it is in your JSON
                    $causeId = $entry['cause_of_death'] ?? '-';

                    $label = isset($causeMap[$causeId]) ? $causeMap[$causeId] : 'Unknown';

                    if (!isset($causeCCounts[$label])) {
                        $causeCCounts[$label] = 0;
                    }

                    $total = (int)($entry['male'] ?? 0)
                        + (int)($entry['female'] ?? 0)
                        + (int)($entry['children'] ?? 0);

                    $causeCCounts[$label] += $total;
                }
            }
        }

        $causeCLabels = array_keys($causeCCounts);
        $causeCValues = array_values($causeCCounts);


        $provinceCumStats = [];

        foreach ($allSitrep as $sitrepCm) {
            $province = $sitrepCm->province->name;
            $Cudeaths = json_decode($sitrepCm->deaths, true);
            $Cuinjuries = json_decode($sitrepCm->injuries, true);

            if (!isset($provinceCumStats[$province])) {
                $provinceCumStats[$province] = ['deaths' => 0, 'injuries' => 0];
            }

            // Aggregate deaths
            if (is_array($Cudeaths)) {
                foreach ($Cudeaths as $entry) {
                    $provinceCumStats[$province]['deaths'] += (int)($entry['male'] ?? 0)
                                                        + (int)($entry['female'] ?? 0)
                                                        + (int)($entry['children'] ?? 0);
                }
            }

            // Aggregate injuries
            if (is_array($Cuinjuries)) {
                foreach ($Cuinjuries as $entry) {
                    $provinceCumStats[$province]['injuries'] += (int)($entry['male'] ?? 0)
                                                            + (int)($entry['female'] ?? 0)
                                                            + (int)($entry['children'] ?? 0);
                }
            }
        }

        $Cprovinces = array_keys($provinceCumStats);
        $CudeathsData = array_column($provinceCumStats, 'deaths');
        $CuinjuriesData = array_column($provinceCumStats, 'injuries');


    @endphp
  <div class="page-content ">
    <section class="row">
        <div class="col-md-12">
            <div class="container-fluid">
                <div class="row g-4">
                    <!-- Deaths -->
                    <div class="col-md-6">
                        <div class="card p-3 bg-white ">
                            <h3 class="mb-3 mt-3 text-center col-md-12 top-heading">
                                Last 24 Hours Losses
                            </h3>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-8">
                                        <div id="provinceBarChart" class="mb-2"></div>
                                        <table class="table table-bordered mt-4">
                                            <thead class="table-secondary text-center">
                                                <tr>
                                                    <th rowspan="2">Province / Region</th>
                                                    <th colspan="4">Deaths</th>
                                                </tr>
                                                <tr>
                                                    <th>Male</th>
                                                    <th>Female</th>
                                                    <th>Children</th>
                                                    <th>Total</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @php
                                                    $grandMale = $grandFemale = $grandChildren = 0; 
                                                    $causeOptions = [];
                                                    foreach ($causesList as $cause) {
                                                        $causeOptions[$cause['id']] = $cause['title'];
                                                    }
                                                @endphp
                                                @forelse($groupedDeaths as $province => $districts)
                                                    @php
                                                        $rowspan = count($districts); $first = true; 
                                                        $showProvince = true;
                                                        $totalMale = $totalFemale = $totalChildren = 0;
                                                    @endphp
                                                    @foreach($districts as $data)
                                                        @php
                                                            $showProvince = false;
                                                            $totalMale += $data['male'];
                                                            $totalFemale += $data['female'];
                                                            $totalChildren += $data['children'];
        
                                                            $grandMale += $data['male'];
                                                            $grandFemale += $data['female'];
                                                            $grandChildren += $data['children'];
                                                        @endphp
                                                    @endforeach
                                                    {{-- Province Total Row --}}
                                                    <tr class="total">
                                                        <td class="count"><strong>{{ $province }}</strong></td>
                                                        <td>{{ $totalMale }}</td>
                                                        <td>{{ $totalFemale }}</td>
                                                        <td>{{ $totalChildren }}</td>
                                                        <td class="count"><strong>{{ $totalMale + $totalFemale + $totalChildren }}</strong></td>
                                                    </tr>
                                                @empty
                                                    <tr>
                                                        <td colspan="5" class="text-center text-muted">No data available for selected date range.</td>
                                                    </tr>
                                                @endforelse
                                                {{-- Grand Total Row --}}
                                                <tr class="grand-total">
                                                    <td><strong>Grand Total</strong></td>
                                                    <td class="count"><strong>{{ $grandMale }}</strong></td>
                                                    <td class="count"><strong>{{ $grandFemale }}</strong></td>
                                                    <td class="count"><strong>{{ $grandChildren }}</strong></td>
                                                    <td class="count"><strong>{{ $grandMale + $grandFemale + $grandChildren }}</strong></td>
                                                </tr>
                                            </tbody>
                                        </table>
                                        <table class="table table-bordered">
                                            <thead class="table-secondary text-center">
                                                <tr>
                                                    <th rowspan="2">Province / Region</th>
                                                    <th colspan="4">Injuries</th>
                                                </tr>
                                                <tr>
                                                    <th>Male</th>
                                                    <th>Female</th>
                                                    <th>Children</th>
                                                    <th>Total</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @php 
                                                    $grandMale = $grandFemale = $grandChildren = 0;
                                                @endphp
                                                @forelse($groupedInjuries as $province => $districts)
                                                    @php 
                                                        $rowspan = count($districts); $first = true; 
                                                        $totalMale = $totalFemale = $totalChildren = 0;
                                                    @endphp
                                                    @foreach($districts as $data)
                                                    @php
                                                        $showProvince = false;
                                                        $totalMale += $data['male'];
                                                        $totalFemale += $data['female'];
                                                        $totalChildren += $data['children'];

                                                        $grandMale += $data['male'];
                                                        $grandFemale += $data['female'];
                                                        $grandChildren += $data['children'];
                                                    @endphp
                                                    @endforeach
                                                    {{-- Province Total Row --}}
                                                    <tr class="total">
                                                        <td><strong>{{ $province }}</strong></td>
                                                        <td>{{ $totalMale }}</td>
                                                        <td>{{ $totalFemale }}</td>
                                                        <td>{{ $totalChildren }}</td>
                                                        <td class="count"><strong>{{ $totalMale + $totalFemale + $totalChildren }}</strong></td>
                                                    </tr>
                                                @empty
                                                    <tr>
                                                        <td colspan="5" class="text-center text-muted">No data available for selected date range.</td>
                                                    </tr>
                                                @endforelse
                                                {{-- Grand Total Row --}}
                                                <tr class="grand-total">
                                                    <td><strong>Grand Total</strong></td>
                                                    <td class="count"><strong>{{ $grandMale }}</strong></td>
                                                    <td class="count"><strong>{{ $grandFemale }}</strong></td>
                                                    <td class="count"><strong>{{ $grandChildren }}</strong></td>
                                                    <td class="count"><strong>{{ $grandMale + $grandFemale + $grandChildren }}</strong></td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                    <div class="col-md-4 col-sm-4 col-lg-4">
                                        <div id="causeOfDeathDonutChart" class="mb-2"></div>
                                        <div class="mt-5">
                                            <a href="https://nwfc.pmd.gov.pk/new/daily-rainfall.php" target="_blank" class="btn btn-primary btn-link col-md-12 mb-3">Last 24 Hours Rainfall</a>
                                            <a href="https://ffd.pmd.gov.pk/dashboard" target="_blank" class="btn btn-primary btn-link col-md-12 mb-3 mt-3">River Flows</a>
                                            <a href="https://ffd.pmd.gov.pk/bulletin/B" target="_blank" class="btn btn-primary btn-link col-md-12 mb-3 mt-3">Dams Level</a>
                                            <a href="https://nwfc.pmd.gov.pk/new/daily-forecast.php" target="_blank" class="btn btn-primary btn-link col-md-12 mb-3 mt-3">Next 24 Hours Forecast</a>
                                             @if(!empty($sitrep[0]->current_death_image))
                                                 <div class="card mt-4">
                                                    <div class="card-content">
                                                        <div class="card-body map-card">
                                                            <h4 class="card-title">Death Map</h4>
                                                        </div>
                                                        <img class="img-fluid w-100 border" src="{{ asset('storage/' . $sitrep[0]->current_death_image) }}" alt="Card image cap">
                                                    </div>
                                                </div>
                                            @endif
                                            @if(!empty($sitrep[0]->current_injuri_image))
                                                <div class="card mt-4">
                                                    <div class="card-content">
                                                        <div class="card-body map-card">
                                                            <h4 class="card-title">Injuries Map</h4>
                                                        </div>
                                                        <img class="img-fluid w-100 border" src="{{ asset('storage/' . $sitrep[0]->current_injuri_image) }}" alt="Card image cap">
                                                    </div>
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>

                        </div>
                    </div>

                    <!-- Injuries -->
                    <div class="col-md-6 right-section">
                        <div class="card card-custom p-3 bg-white">
                            <h3 class="mb-3 mt-3 text-center col-md-12 top-heading">
                                Cumulative Losses
                            </h3>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-8">
                                        <div id="provinceCumBarChart" class="mb-2"></div>
                                        <table class="table table-bordered mt-4">
                                            <thead class="table-secondary text-center">
                                                <tr>
                                                    <th rowspan="2">Province / Region</th>
                                                    <th colspan="4">Deaths</th>
                                                </tr>
                                                <tr>
                                                    <th>Male</th>
                                                    <th>Female</th>
                                                    <th>Children</th>
                                                    <th>Total</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                            @forelse($provinceCStats as $province => $data)
                                                @php
                                                    $deathsTotal = $data['deaths_male'] + $data['deaths_female'] + $data['deaths_children'];
                                                    
                                                    // Add to grand totals
                                                    $grand['deaths_male'] += $data['deaths_male'];
                                                    $grand['deaths_female'] += $data['deaths_female'];
                                                    $grand['deaths_children'] += $data['deaths_children'];
                                                @endphp
                                                <tr>
                                                    <td><strong>{{ $province }}</strong></td>
                                                    <td class="text-center">{{ $data['deaths_male'] }}</td>
                                                    <td class="text-center">{{ $data['deaths_female'] }}</td>
                                                    <td class="text-center">{{ $data['deaths_children'] }}</td>
                                                    <td class="text-center">{{ $deathsTotal }}</td>
                                                </tr>    
                                            @empty
                                                <tr>
                                                    <td colspan="5" class="text-center text-muted">No data available for selected date range.</td>
                                                </tr>
                                            @endforelse
                                                 {{-- Grand Total Row --}}
                                                    @php
                                                        $grandDeathsTotal = $grand['deaths_male'] + $grand['deaths_female'] + $grand['deaths_children'];
                                                    @endphp
                                                    <tr class="grand-total">
                                                        <td><strong>Grand Total</strong></td>
                                                        <td class="count"><strong>{{ $grand['deaths_male'] }}</strong></td>
                                                        <td class="count"><strong>{{ $grand['deaths_female'] }}</strong></td>
                                                        <td class="count"><strong>{{ $grand['deaths_children'] }}</strong></td>
                                                        <td class="count"><strong>{{ $grandDeathsTotal }}</strong></td>
                                                    </tr>
                                            </tbody>
                                        </table>
                                        <table class="table table-bordered mt-4">
                                            <thead class="table-secondary text-center">
                                                <tr>
                                                    <th rowspan="2">Province / Region</th>
                                                    <th colspan="4">Injuries</th>
                                                </tr>
                                                <tr>
                                                    <th>Male</th>
                                                    <th>Female</th>
                                                    <th>Children</th>
                                                    <th>Total</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                            @forelse($provinceCStats as $province => $data)
                                                @php
                                                    $injuriesTotal = $data['injuries_male'] + $data['injuries_female'] + $data['injuries_children'];

                                                    // Add to grand totals
                                                    $grand['injuries_male'] += $data['injuries_male'];
                                                    $grand['injuries_female'] += $data['injuries_female'];
                                                    $grand['injuries_children'] += $data['injuries_children'];
                                                @endphp
                                                <tr>
                                                    <td><strong>{{ $province }}</strong></td>
                                                    <td class="text-center">{{ $data['injuries_male'] }}</td>
                                                    <td class="text-center">{{ $data['injuries_female'] }}</td>
                                                    <td class="text-center">{{ $data['injuries_children'] }}</td>
                                                    <td class="text-center">{{ $injuriesTotal }}</td>
                                                </tr>    
                                            @empty
                                                    <tr>
                                                        <td colspan="5" class="text-center text-muted">No data available for selected date range.</td>
                                                    </tr>
                                                @endforelse
                                                 {{-- Grand Total Row --}}
                                                    @php
                                                        $grandInjuriesTotal = $grand['injuries_male'] + $grand['injuries_female'] + $grand['injuries_children'];
                                                    @endphp
                                                    <tr class="grand-total">
                                                        <td><strong>Grand Total</strong></td>
                                                        <td class="count"><strong>{{ $grand['injuries_male'] }}</strong></td>
                                                        <td class="count"><strong>{{ $grand['injuries_female'] }}</strong></td>
                                                        <td class="count"><strong>{{ $grand['injuries_children'] }}</strong></td>
                                                        <td class="count"><strong>{{ $grandInjuriesTotal }}</strong></td>
                                                    </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                    <div class="col-md-4 col-sm-4 col-lg-4">
                                        <div id="causeOfDeathCumDonutChart" class="mb-2"></div>
                                        <div class="mt-5">
                                            @if(!empty($sitrep[0]->cumulative_death_image))
                                                <div class="card mt-4">
                                                    <div class="card-content">
                                                        <div class="card-body map-card">
                                                            <h4 class="card-title">Deaths Map</h4>
                                                        </div>
                                                        <img class="img-fluid w-100 border" src="{{ asset('storage/' . $sitrep[0]->cumulative_death_image) }}" alt="Card image cap">
                                                    </div>
                                                </div>
                                            @endif
                                            @if(!empty($sitrep[0]->cumulative_injuri_image))
                                                <div class="card mt-4">
                                                    <div class="card-content">
                                                        <div class="card-body map-card">
                                                            <h4 class="card-title">Injuries Map</h4>
                                                        </div>
                                                        <img class="img-fluid w-100 border" src="{{ asset('storage/' . $sitrep[0]->cumulative_injuri_image) }}" alt="Card image cap">
                                                    </div>
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </section>
</div>












<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
    <script src="http://127.0.0.1:8000/mazer/extensions/perfect-scrollbar/perfect-scrollbar.min.js"></script>
    <script src="http://127.0.0.1:8000/mazer/compiled/js/app.js"></script>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        // Deaths & Injuries in Provinces
        const barOptions = {
            chart: {
                type: 'bar',
                height: 350,
                toolbar: { show: false }
            },
            series: [
                {
                    name: 'Deaths',
                    data: {!! json_encode($deathsData) !!}
                },
                {
                    name: 'Injuries',
                    data: {!! json_encode($injuriesData) !!}
                }
            ],
            colors: ['#007bff', '#fd7e14'], // Blue and Orange
            xaxis: {
                categories: {!! json_encode($provinces) !!},
                labels: { style: { fontSize: '14px' } }
            },
            plotOptions: {
                bar: {
                    horizontal: false,
                    columnWidth: '55%',
                    endingShape: 'flat'
                }
            },
            dataLabels: {
                enabled: true,
                style: { fontSize: '12px' }
            },
            legend: {
                position: 'bottom',
                fontSize: '14px'
            },
            title: {
                text: 'Last 24 Hours Deaths & Injuries in Provinces',
                align: 'center',
                style: {
                    fontSize: '18px',
                    fontWeight: 'bold'
                }
            }
        };
        const provinceChart = new ApexCharts(document.querySelector("#provinceBarChart"), barOptions);
        provinceChart.render();

        const barCOptions = {
            chart: {
                type: 'bar',
                height: 350,
                toolbar: { show: false }
            },
            series: [
                {
                    name: 'Deaths',
                    data: {!! json_encode($CudeathsData) !!}
                },
                {
                    name: 'Injuries',
                    data: {!! json_encode($CuinjuriesData) !!}
                }
            ],
            colors: ['#007bff', '#fd7e14'], // Blue and Orange
            xaxis: {
                categories: {!! json_encode($provinces) !!},
                labels: { style: { fontSize: '14px' } }
            },
            plotOptions: {
                bar: {
                    horizontal: false,
                    columnWidth: '55%',
                    endingShape: 'flat'
                }
            },
            dataLabels: {
                enabled: true,
                style: { fontSize: '12px' }
            },
            legend: {
                position: 'bottom',
                fontSize: '14px'
            },
            title: {
                text: 'Cumulative Deaths & Injuries in Provinces',
                align: 'center',
                style: {
                    fontSize: '18px',
                    fontWeight: 'bold'
                }
            }
        };
        const provinceCumChart = new ApexCharts(document.querySelector("#provinceCumBarChart"), barCOptions);
        provinceCumChart.render();

        // cause of Death 
        const donutOptions = {
            chart: {
                type: 'donut',
                height: 380,
                toolbar: { show: false }
            },
            series: {!! json_encode($causeValues) !!},
            labels: {!! json_encode($causeLabels) !!},
            colors: [
                '#4BC0C0', '#FF6384', '#FFCE56',
                '#9966FF', '#36A2EB', '#dc3545'
            ],
            legend: {
                position: 'bottom',
                fontSize: '14px'
            },
            dataLabels: {
                enabled: true,
                formatter: function (val, opts) {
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
        };
        const causeChart = new ApexCharts(document.querySelector("#causeOfDeathDonutChart"), donutOptions);
        causeChart.render();

        const donutCOptions = {
            chart: {
                type: 'donut',
                height: 380,
                toolbar: { show: false }
            },
            series: {!! json_encode($causeCValues) !!},
            labels: {!! json_encode($causeCLabels) !!},
            colors: [
                '#4BC0C0', '#FF6384', '#FFCE56',
                '#9966FF', '#36A2EB', '#dc3545'
            ],
            legend: {
                position: 'bottom',
                fontSize: '14px'
            },
            dataLabels: {
                enabled: true,
                formatter: function (val, opts) {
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
        };
        const causeCumChart = new ApexCharts(document.querySelector("#causeOfDeathCumDonutChart"), donutCOptions);
        causeCumChart.render();

    })
</script>
</body>
</html>
