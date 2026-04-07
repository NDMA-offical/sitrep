@extends('layouts.app')

@section('title', __('Monsoon Sitrep'))

@section('content')
    <div class="page-content">
        <section class="row">
            <div class="col-md-12">
                {{-- Date Filter Form --}}
                <div class="card mb-4">
                    <div class="card-body">
                        <form id="dateFilterForm" method="GET" action="{{ route('sitrep.report') }}">
                            <div class="row g-3 align-items-end">
                                <div class="col-md-3">
                                    <label for="date_from" class="form-label">Date From</label>
                                    <input type="date" id="date_from" name="date_from"
                                           class="form-control"
                                           value="{{ request('date_from') ?? date('Y-m-d') }}">
                                </div>
                                <div class="col-md-3">
                                    <label for="date_to" class="form-label">Date To</label>
                                    <input type="date" id="date_to" name="date_to"
                                           class="form-control"
                                           value="{{ request('date_to') ?? date('Y-m-d') }}">
                                </div>
                                <div class="col-md-2">
                                    <button type="submit" class="btn btn-primary w-100">Submit</button>
                                </div>
                                <div class="col-md-2">
                                     <button type="button" id="resetFilterBtn" class="btn btn-secondary w-100"
                                        onclick="window.location.href='{{ route('sitrep.dailyReport') }}'">
                                        Clear
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
                    @php
                        $groupedDeaths = [];
                        $groupedInjuries = [];
                        $groupedHouses = [];
                        $groupedRoads = [];
                        $groupedBridges = [];
                        $groupedFlood = [];
                        $groupedReliefCamps = [];
                        $groupedMedicalCamps = [];
                        $groupedRescueOperation = [];

                        foreach ($sitrep as $sitrepData) {
                            $provinceName = $sitrepData->province->name;
                            $deaths = json_decode($sitrepData->deaths, true);
                            $injuries = json_decode($sitrepData->injuries, true);
                            $houses = json_decode($sitrepData->houses_livestocks, true);
                            $roadsData = json_decode($sitrepData->roads, true);
                            $bridgesData = json_decode($sitrepData->bridges, true);
                            $floodData = json_decode($sitrepData->flood_reliefs, true);
                            $reliefCampData = json_decode($sitrepData->relief_camps, true);
                            $medicalCampData = json_decode($sitrepData->medical_camps, true);
                            $rescueCampData = json_decode($sitrepData->rescue_operation, true);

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
                            if (is_array($houses)) {
                                foreach ($houses as $districtId => $entry) {
                                    $district = \App\Models\District::find($districtId);
                                    $districtName = $district ? $district->name : 'Unknown District';

                                    // Handle multiple entries per district
                                    $partial = $full = $livestock_perished = 0;
                                    $remarks = [];

                                    $entries = isset($entry[0]) ? $entry : [$entry];
                                    foreach ($entries as $e) {
                                        $partial += $e['pa$partial'] ?? 0;
                                        $full += $e['full'] ?? 0;
                                        $livestock_perished += $e['livestock_perished'] ?? 0;
                                        if (!empty($e['remarks'])) $remarks[] = $e['remarks'];
                                    }

                                    $groupedHouses[$provinceName][] = [
                                        'district' => $districtName,
                                        'full' => $full,
                                        'partial' => $partial,
                                        'livestock_perished' => $livestock_perished,
                                        'remarks' => count($remarks) ? implode(', ', array_unique($remarks)) : '-',
                                    ];
                                }
                            }
                            if (is_array($roadsData)) {
                                foreach ($roadsData as $districtId => $roadEntry) {
                                    $district = \App\Models\District::find($districtId);
                                    $districtName = $district ? $district->name : 'Unknown District';
                                    $provinceName = $district && $district->province ? $district->province->name : 'Unknown Province';

                                    $remarks = $roadEntry['remarks'] ?? '-';
                                    unset($roadEntry['remarks']); // remove remarks so only road IDs remain

                                    $groupedRoads[$provinceName][] = [
                                        'district' => $districtName,
                                        'data' => $roadEntry, // keys = road_id, values = road info
                                        'remarks' => $remarks
                                    ];
                                }
                            }
                            if (is_array($bridgesData)) {
                                foreach ($bridgesData as $districtId => $bridgeEntry) {
                                    $district = \App\Models\District::find($districtId);
                                    $districtName = $district ? $district->name : 'Unknown District';
                                    $provinceName = $district && $district->province ? $district->province->name : 'Unknown Province';

                                    $remarks = $bridgeEntry['remarks'] ?? '-';
                                    unset($bridgeEntry['remarks']); // remove remarks so only bridge IDs remain

                                    $groupedBridges[$provinceName][] = [
                                        'district' => $districtName,
                                        'data' => $bridgeEntry,
                                        'remarks' => $remarks
                                    ];
                                }
                            }
                            if (is_array($floodData)) {
                                foreach ($floodData as $districtId => $floodEntry) {
                                    $district = \App\Models\District::find($districtId);
                                    $districtName = $district ? $district->name : 'Unknown District';
                                    $provinceName = $district && $district->province ? $district->province->name : 'Unknown Province';

                                    $remarks = $floodEntry['remarks'] ?? '-';
                                    unset($floodEntry['remarks']); // remove remarks so only bridge IDs remain

                                    $groupedFlood[$provinceName][] = [
                                        'district' => $districtName,
                                        'data' => $floodEntry,
                                        'remarks' => $remarks
                                    ];
                                }
                            }
                            if (is_array($reliefCampData)) {
                                foreach ($reliefCampData as $districtId => $entry) {
                                    $district = \App\Models\District::find($districtId);
                                    $districtName = $district ? $district->name : 'Unknown District';

                                    // Handle multiple entries per district
                                    $no_of_camps = $population = 0;
                                    $causes = [];
                                    $remarks = [];

                                    $entries = isset($entry[0]) ? $entry : [$entry];
                                    foreach ($entries as $e) {
                                        $no_of_camps += $e['no_of_camps'] ?? 0;
                                        $population += $e['population'] ?? 0;
                                        if (!empty($e['remarks'])) $remarks[] = $e['remarks'];
                                    }

                                    $groupedReliefCamps[$provinceName][] = [
                                        'district' => $districtName,
                                        'no_of_camps' => $no_of_camps,
                                        'population' => $population,
                                        'remarks' => count($remarks) ? implode(', ', array_unique($remarks)) : '-',
                                    ];
                                }
                            }
                            if (is_array($medicalCampData)) {
                                foreach ($medicalCampData as $districtId => $entry) {
                                    $district = \App\Models\District::find($districtId);
                                    $districtName = $district ? $district->name : 'Unknown District';

                                    // Handle multiple entries per district
                                    $no_of_camps = $patient = 0;
                                    $remarks = [];

                                    $entries = isset($entry[0]) ? $entry : [$entry];
                                    foreach ($entries as $e) {
                                        $no_of_camps += $e['no_of_camps'] ?? 0;
                                        $patient += $e['patient'] ?? 0;
                                        if (!empty($e['remarks'])) $remarks[] = $e['remarks'];
                                    }

                                    $groupedMedicalCamps[$provinceName][] = [
                                        'district' => $districtName,
                                        'no_of_camps' => $no_of_camps,
                                        'patient' => $patient,
                                        'remarks' => count($remarks) ? implode(', ', array_unique($remarks)) : '-',
                                    ];
                                }
                            }
                            if (is_array($rescueCampData)) {
                                foreach ($rescueCampData as $districtId => $entry) {
                                    $district = \App\Models\District::find($districtId);
                                    $districtName = $district ? $district->name : 'Unknown District';

                                    // Handle multiple entries per district
                                    $no_of_operation = $no_of_people_rescue = 0;
                                    $remarks = [];

                                    $entries = isset($entry[0]) ? $entry : [$entry];
                                    foreach ($entries as $e) {
                                        $no_of_operation += $e['no_of_operation'] ?? 0;
                                        $no_of_people_rescue += $e['no_of_people_rescue'] ?? 0;
                                        if (!empty($e['remarks'])) $remarks[] = $e['remarks'];
                                    }

                                    $groupedRescueOperation[$provinceName][] = [
                                        'district' => $districtName,
                                        'no_of_operation' => $no_of_operation,
                                        'no_of_people_rescue' => $no_of_people_rescue,
                                        'remarks' => count($remarks) ? implode(', ', array_unique($remarks)) : '-',
                                    ];
                                }
                            }

                        }

                        //Data for Donut Chart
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

                    @endphp
                <div class="card mt-4">
                    <h3 class="mb-3 mt-3 text-center">
                        MONSOON {{ $from->format('Y') }} SITREP REPORT
                    </h3>
                    <h6 class="text-center">
                        ({{ $from->format('d F Y') }} – {{ $to->format('d F Y') }})
                    </h6>

                    <div class="card-body">
                        <h5>1. <span class="text-decoration-underline">Casualties and Injuries (Last 24 Hours)</span></h5>
                        <div class="mx-5">
                            <div class="row">
                                <div class="col-md-4">
                                    <h6 class="mb-3">Cause Of Death</h6>
                                    <div id="causeOfDeathDonutChart"></div>
                                </div>
                                <div class="col-md-8">
                                    <h6 class="mb-3">Last 24 Hours Deaths & Injuries in Province</h6>
                                    <div id="provinceBarChart"></div>
                                </div>
                            </div>
                            <h6>a. <span class="text-decoration-underline">Deaths </span></h6>
                            <table class="table table-bordered">
                                <thead class="table-secondary text-center">
                                    <tr>
                                        <th rowspan="2">Province / Region</th>
                                        <th rowspan="2">District</th>
                                        <th colspan="4">Deaths</th>
                                        <th rowspan="2">Cause of Death</th>
                                        <th rowspan="2">Remarks</th>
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
                                         $causeOptions = [];
                                        foreach ($causesList as $cause) {
                                            $causeOptions[$cause['id']] = $cause['title'];
                                        }
                                    @endphp
                                    @forelse($groupedDeaths as $province => $districts)
                                        @php $rowspan = count($districts); $first = true; @endphp
                                        @foreach($districts as $data)
                                            <tr>
                                                @if($first)
                                                    <td rowspan="{{ $rowspan }}">{{ $province }}</td>
                                                    @php $first = false; @endphp
                                                @endif
                                                <td>{{ $data['district'] }}</td>
                                                <td class="text-center">{{ $data['male'] }}</td>
                                                <td class="text-center">{{ $data['female'] }}</td>
                                                <td class="text-center">{{ $data['children'] }}</td>
                                                <td class="text-center">{{ $data['male'] + $data['female'] + $data['children'] }}</td>
                                                <td>{{ $causeOptions[$data['cause']] ?? '-' }}</td>
                                                <td>{{ $data['remarks'] }}</td>
                                            </tr>
                                        @endforeach
                                    @empty
                                        <tr>
                                            <td colspan="7" class="text-center text-muted">No data available for selected date range.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                
                            <h6 class="mt-4">b. <span class="text-decoration-underline">Injuries</span></h6>
                            <table class="table table-bordered">
                                <thead class="table-secondary text-center">
                                    <tr>
                                        <th rowspan="2">Province / Region</th>
                                        <th rowspan="2">District</th>
                                        <th colspan="4">Injuries</th>
                                        <th rowspan="2">Cause of Injury</th>
                                        <th rowspan="2">Remarks</th>
                                    </tr>
                                    <tr>
                                        <th>Male</th>
                                        <th>Female</th>
                                        <th>Children</th>
                                        <th>Total</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($groupedInjuries as $province => $districts)
                                        @php $rowspan = count($districts); $first = true; @endphp
                                        @foreach($districts as $data)
                                        <tr>
                                            @if($first)
                                                <td rowspan="{{ $rowspan }}">{{ $province }}</td>
                                                @php $first = false; @endphp
                                            @endif
                                            <td>{{ $data['district'] }}</td>
                                            <td class="text-center">{{ $data['male'] }}</td>
                                            <td class="text-center">{{ $data['female'] }}</td>
                                            <td class="text-center">{{ $data['children'] }}</td>
                                            <td class="text-center">{{ $data['male'] + $data['female'] + $data['children'] }}</td>
                                            <td>{{ $causeOptions[$data['cause']] ?? '-' }}</td>
                                            <td>{{ $data['remarks'] }}</td>
                                        </tr>
                                        @endforeach
                                    @empty
                                        <tr>
                                            <td colspan="7" class="text-center text-muted">No data available for selected date range.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        <h5>2. <span class="text-decoration-underline">Damage to Infrastructure & Private Property (Last 24 Hours)</span></h5>
                        <div class="mx-5">
                            <h6>a. <span class="text-decoration-underline">Houses Damage and Livestock</span></h6>
                            <table class="table table-bordered">
                                <thead class="table-secondary text-center">
                                    <tr>
                                        <th rowspan="2">Province / Region</th>
                                        <th rowspan="2">District</th>
                                        <th colspan="3">House Damage</th>
                                        <th rowspan="2">Livestock</th>
                                    </tr>
                                    <tr>
                                        <th>Partial</th>
                                        <th>Full</th>
                                        <th>Total</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($groupedHouses as $province => $districts)
                                        @php $rowspan = count($districts); $first = true; @endphp
                                        @foreach($districts as $data)
                                        <tr>
                                            @if($first)
                                                <td rowspan="{{ $rowspan }}">{{ $province }}</td>
                                                @php $first = false; @endphp
                                            @endif
                                            <td>{{ $data['district'] }}</td>
                                            <td class="text-center">{{ $data['partial'] }}</td>
                                            <td class="text-center">{{ $data['full'] }}</td>
                                            <td class="text-center">{{ $data['partial'] + $data['full'] }}</td>
                                            <td class="text-center">{{ $data['livestock_perished'] }}</td>
                                        </tr>
                                        @endforeach
                                    @empty
                                        <tr>
                                            <td colspan="7" class="text-center text-muted">No data available for selected date range.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                            <h6 class="mt-4">b. <span class="text-decoration-underline">Roads, Bridges and Other Infrastructure Damaged in Last 24 hours</span></h6>
                            <table class="table table-bordered">
                                <thead class="table-secondary">
                                    <tr>
                                        <th rowspan="2">Province / Region</th>
                                        <th rowspan="2">District</th>
                                        <th colspan="{{ $roads->count() }}" class="text-center">Roads / Tracks</th>
                                        <th colspan="{{ $bridges->count() }}" class="text-center">Bride</th>
                                    </tr>
                                    <tr>
                                        @foreach ($roads as $road)
                                            <th>{{ $road->name }}</th>
                                        @endforeach
                                        @foreach ($bridges as $bridge)
                                            <th>{{ $bridge->name }}</th>
                                        @endforeach
                                    </tr>
                                </thead>
                               <tbody>
                                    @php
                                        // Initialize grand totals
                                        $grandTotals = [];

                                        foreach ($roads as $road) {
                                            $grandTotals[$road->id] = 0;
                                        }

                                        foreach ($bridges as $bridge) {
                                            $grandTotals[$bridge->id] = 0;
                                        }
                                    @endphp

                                    @forelse($groupedRoads as $province => $districts)
                                        @php
                                            $showProvince = true;

                                            // Province-wise totals
                                            $provinceTotals = [];
                                            foreach ($roads as $road) {
                                                $provinceTotals[$road->id] = 0;
                                            }
                                        @endphp

                                        @foreach($districts as $data)
                                            <tr>
                                                <td>{{ $showProvince ? $province : '' }}</td>
                                                <td>{{ $data['district'] ?? '-' }}</td>

                                                @foreach ($roads as $road)
                                                    @php
                                                        $value = $data['data'][$road->id] ?? '';
                                                        $provinceTotals[$road->id] += (float) $value;
                                                        $grandTotals[$road->id] += (float) $value;
                                                    @endphp
                                                    <td class="count">{{ $value ?: '-' }}</td>
                                                @endforeach

                                                @foreach ($bridges as $bridge)
                                                    @php
                                                        $value = $data['data'][$bridge->id] ?? '';
                                                        $grandTotals[$bridge->id] += (float) $value;
                                                    @endphp
                                                    <td class="count">{{ $value ?: '-' }}</td>
                                                @endforeach
                                            </tr>
                                            @php $showProvince = false; @endphp
                                        @endforeach
                                    @empty
                                        <tr>
                                            <td colspan="{{ 2 + count($roads) + count($bridges) }}" class="text-center text-muted">
                                                No data available for selected date range.
                                            </td>
                                        </tr>
                                    @endforelse

                                    {{-- Grand Total Row --}}
                                    @if(count($groupedRoads))
                                        <tr class="grand-total">
                                            <td colspan="2"><strong>Total</strong></td>
                                            @foreach ($roads as $road)
                                                <td class="count"><strong>{{ $grandTotals[$road->id] }}</strong></td>
                                            @endforeach
                                            @foreach ($bridges as $bridge)
                                                <td class="count"><strong>{{ $grandTotals[$bridge->id] }}</strong></td>
                                            @endforeach
                                        </tr>
                                    @endif
                                </tbody>

                            </table>
                        </div>
                        <h5>6. <span class="text-decoration-underline">Flood Relief Activities (Last 24 hours)</span></h5>
                        <div class="mx-5">
                            <table class="table table-bordered">
                                <thead class="table-secondary">
                                    <tr>
                                        <th rowspan="2">Province / Region</th>
                                        @foreach ($floodReliefActivities as $activity)
                                            <th>{{ $activity->name }}</th>
                                        @endforeach
                                    </tr>
                                </thead>
                                <tbody>
                                    @php
                                        $grandTotals = array_fill_keys($floodReliefActivities->pluck('id')->toArray(), 0);
                                    @endphp

                                    @forelse($groupedFlood as $province => $districts)
                                        @php
                                            $provinceTotals = array_fill_keys($floodReliefActivities->pluck('id')->toArray(), 0);

                                            foreach ($districts as $data) {
                                                foreach ($floodReliefActivities as $flood) {
                                                    $value = $data['data'][$flood->id] ?? 0;
                                                    $provinceTotals[$flood->id] += (int) $value;
                                                    $grandTotals[$flood->id] += (int) $value;
                                                }
                                            }
                                        @endphp
                                        <tr>
                                            <td>{{ $province }}</td>
                                            @foreach ($floodReliefActivities as $flood)
                                                <td class="text-center">{{ $provinceTotals[$flood->id] }}</td>
                                            @endforeach
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="{{ 1 + count($floodReliefActivities) }}" class="text-center text-muted">
                                                No data available for selected date range.
                                            </td>
                                        </tr>
                                    @endforelse

                                    {{-- Grand Total Row --}}
                                    @if(count($groupedFlood))
                                        <tr class="grand-total">
                                            <td><strong>Total</strong></td>
                                            @foreach ($floodReliefActivities as $flood)
                                                <td class="text-center"><strong>{{ $grandTotals[$flood->id] }}</strong></td>
                                            @endforeach
                                        </tr>
                                    @endif
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>
    {{-- Add other sections similarly: Roads/Bridges, Flood Relief Activities, Rescue Ops, etc. --}}
@endsection

<script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>

<script>
    document.addEventListener('DOMContentLoaded', function () {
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
            text: 'Last 24 hours Deaths & Injuries in Provinces',
            align: 'center',
            style: {
                fontSize: '18px',
                fontWeight: 'bold'
            }
        }
    };

    const provinceChart = new ApexCharts(document.querySelector("#provinceBarChart"), barOptions);
    provinceChart.render();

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

})
</script>