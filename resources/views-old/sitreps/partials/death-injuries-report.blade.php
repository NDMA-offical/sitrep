{{-- Date Filter Form --}}
    @php
        $groupedDeaths = [];
        $groupedInjuries = [];
        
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

                $causeCounts[$label] += ($entry['male'] ?? 0) + ($entry['female'] ?? 0) + ($entry['children'] ?? 0);
            }
        }

        $causeLabels = array_keys($causeCounts);
        $causeValues = array_values($causeCounts);
        

        //Data for Injury Donut Chart
        // Convert cause list to associative map [id => title]
        $causeMap = collect($causesList)->pluck('title', 'id')->toArray();

        $causeInjuryCounts = [];

        foreach ($groupedInjuries as $province => $entries) {
            foreach ($entries as $entry) {
                $causeId = $entry['cause'] ?? '-';

                // Match with causeMap, otherwise fallback
                $label = isset($causeMap[$causeId]) ? $causeMap[$causeId] : 'Unknown';

                if (!isset($causeInjuryCounts[$label])) {
                    $causeInjuryCounts[$label] = 0;
                }

                $causeInjuryCounts[$label]++;
            }
        }

        $causeInjuryValues = array_values($causeInjuryCounts);


        //Data for Bar Chart of death
        // Get all provinces from DB (or however you have them)
$allProvinces = \App\Models\Province::all()->pluck('name');

// Initialize
$provinceStats = [];

foreach ($allProvinces as $provinceName) {
    $totalDeaths = 0;
    $totalInjuries = 0;

    // Deaths
    if (isset($groupedDeaths[$provinceName])) {
        foreach ($groupedDeaths[$provinceName] as $entry) {
            $totalDeaths += ($entry['male'] ?? 0) + ($entry['female'] ?? 0) + ($entry['children'] ?? 0);
        }
    }

    // Injuries
    if (isset($groupedInjuries[$provinceName])) {
        foreach ($groupedInjuries[$provinceName] as $entry) {
            $totalInjuries += ($entry['male'] ?? 0) + ($entry['female'] ?? 0) + ($entry['children'] ?? 0);
        }
    }

    $provinceStats[$provinceName] = [
        'deaths' => $totalDeaths,
        'injuries' => $totalInjuries,
    ];
}

// Prepare for chart
$provinces = $allProvinces->values()->all(); // array of names
$deathsData = array_column($provinceStats, 'deaths');
$injuriesData = array_column($provinceStats, 'injuries');

        // dd($deathsData);
    @endphp
<div class="mx-5"> 
    <!-- Graph  -->
    <div class="row print-flex">
        
        <div class="col-md-12 col-sm-12  print-30">
            @if(array_sum($causeValues) > 0)
                <div id="causeOfDeathDonutChart"></div>
            @endif
        </div>
    
        <div class="col-md-12 col-sm-12 print-70">
            @if(array_sum($deathsData) > 0 || array_sum($injuriesData) > 0)
                <div id="provinceBarChart"></div>
            @endif
        </div>
    </div>
    <!-- Death Table  -->
    <h5 class="sub-heading-custom">Deceased </h5>
    <table class="table table-bordered">
        <thead class="table-secondary text-center">
            <tr>
                <th rowspan="2">Province</th>
                <th rowspan="2">District</th>
                <th colspan="4">Deceased</th>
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
                    <tr>
                        @if($first)
                            <td rowspan="{{ $rowspan }}"><strong>{{ $province }}</strong></td>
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
                    <td></td>
                    <td><strong>Total</strong></td>
                    <td class="count"><strong>{{ $totalMale }}</strong></td>
                    <td class="count"><strong>{{ $totalFemale }}</strong></td>
                    <td class="count"><strong>{{ $totalChildren }}</strong></td>
                    <td class="count"><strong>{{ $totalMale + $totalFemale + $totalChildren }}</strong></td>
                    <td></td>
                    <td></td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="text-center text-muted">N/A</td>
                </tr>
            @endforelse
            {{-- Grand Total Row --}}
            <tr class="grand-total">
                <td colspan='2'><strong>Grand Total</strong></td>
                <td class="count"><strong>{{ $grandMale }}</strong></td>
                <td class="count"><strong>{{ $grandFemale }}</strong></td>
                <td class="count"><strong>{{ $grandChildren }}</strong></td>
                <td class="count"><strong>{{ $grandMale + $grandFemale + $grandChildren }}</strong></td>
                <td></td>
                <td></td>
            </tr>
        </tbody>
    </table>
    @if($sitrep[0]->death_remarks)
        <p class="text-dark"><strong>{{$sitrep[0]->death_remarks}}</strong></p>
    @else
        <!-- <p class="text-dark mx-3"><strong>NTR</strong></p> -->
    @endif
    <!-- injury Table  -->
    <h5 class="mt-4 sub-heading-custom">Injuries</h5>
    
    <table class="table table-bordered">
        <thead class="table-secondary text-center">
            <tr>
                <th rowspan="2">Province</th>
                <th rowspan="2">District</th>
                <th colspan="4">Injuries</th>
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
                $grandMale = $grandFemale = $grandChildren = 0;
            @endphp
            @forelse($groupedInjuries as $province => $districts)
                @php 
                    $rowspan = count($districts); $first = true; 
                    $totalMale = $totalFemale = $totalChildren = 0;
                @endphp
                @foreach($districts as $data)
                <tr>
                    @if($first)
                        <td rowspan="{{ $rowspan }}"><strong>{{ $province }}</strong></td>
                        @php $first = false; @endphp
                    @endif
                    <td>{{ $data['district'] }}</td>
                    <td class="text-center">{{ $data['male'] }}</td>
                    <td class="text-center">{{ $data['female'] }}</td>
                    <td class="text-center">{{ $data['children'] }}</td>
                    <td class="text-center">{{ $data['male'] + $data['female'] + $data['children'] }}</td>
                    <td>{{ $data['remarks'] }}</td>
                </tr>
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
                    <td></td>
                    <td><strong>Total</strong></td>
                    <td class="count"><strong>{{ $totalMale }}</strong></td>
                    <td class="count"><strong>{{ $totalFemale }}</strong></td>
                    <td class="count"><strong>{{ $totalChildren }}</strong></td>
                    <td class="count"><strong>{{ $totalMale + $totalFemale + $totalChildren }}</strong></td>
                    <td></td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="text-center text-muted">N/A</td>
                </tr>
            @endforelse
            {{-- Grand Total Row --}}
            <tr class="grand-total">
                <td colspan='2'><strong>Grand Total</strong></td>
                <td class="count"><strong>{{ $grandMale }}</strong></td>
                <td class="count"><strong>{{ $grandFemale }}</strong></td>
                <td class="count"><strong>{{ $grandChildren }}</strong></td>
                <td class="count"><strong>{{ $grandMale + $grandFemale + $grandChildren }}</strong></td>
                <td></td>
            </tr>
        </tbody>
    </table>
    @if($sitrep[0]->injuri_remarks)
    <p class="text-dark"><strong>{{$sitrep[0]->injuri_remarks}}</strong></p>
    @else
        <!-- <p class="text-dark mx-3"><strong>NTR</strong></p> -->
    @endif
</div>
<script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const deathsData = {!! json_encode($deathsData) !!}
        const injuriesData = {!! json_encode($injuriesData) !!}
        const causeValues = {!! json_encode($causeValues) !!}
        const hasDeathData = Array.isArray(deathsData) && deathsData.some(value => value !== 0);
        const hasInjuriData = Array.isArray(injuriesData) && injuriesData.some(value => value !== 0);
        const hasCauseData = Array.isArray(causeValues) && causeValues.some(value => value !== 0);
        if(hasDeathData || hasInjuriData){
            // Deaths & Injuries
            const barOptions = {
                chart: {
                    type: 'bar',
                    height: 350,
                    toolbar: { show: false }
                },
                series: [
                    {
                        name: 'Deceased',
                        data: {!! json_encode($deathsData) !!}
                    },
                    {
                        name: 'Injuries',
                        data: {!! json_encode($injuriesData) !!}
                    }
                ],
                colors: ['#ff7976','#62359e'], // Blue and Orange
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
                    style: { fontSize: '12px', colors: ['#red'] }
                },
                legend: {
                    position: 'bottom',
                    fontSize: '14px'
                },
                title: {
                    text: 'Deceased & Injuries',
                    align: 'center',
                    style: {
                        fontSize: '18px',
                        fontWeight: 'bold'
                    }
                }
            };
            const provinceChart = new ApexCharts(document.querySelector("#provinceBarChart"), barOptions);
            provinceChart.render();
        }
        if(hasCauseData){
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
                    style: { colors: ['#000']},
                    formatter: function (val, opts) {
                        return val.toFixed(1) + '%';
                    }
                },
                tooltip: {
                    y: {
                        formatter: function (val) {
                            return val ;
                        }
                    }
                },
                title: {
                    text: 'Cause of Death',
                    align: 'center',
                    style: {
                        fontSize: '18px',
                        fontWeight: 'bold'
                    }
                }
            };
            const causeChart = new ApexCharts(document.querySelector("#causeOfDeathDonutChart"), donutOptions);
            causeChart.render();
        }
    })
</script>