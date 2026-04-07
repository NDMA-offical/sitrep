 @php
    use Carbon\Carbon;
    $groupedDeaths = [];
    $groupedInjuries = [];
    $provinceStats = [];
    //Latest Strip Record 
    // Get all provinces
    $allProvinces = \App\Models\Province::all();
    foreach ($allProvinces as $province) {
        $provinceName = $province->name;

        // Find sitrep data for this province
        $sitrepData = $sitrep->firstWhere('province_id', $province->id);
        $deaths = $sitrepData ? json_decode($sitrepData->deaths, true) : [];
        $injuries = $sitrepData ? json_decode($sitrepData->injuries, true) : [];

        
        // Prepare district-level deaths
        if (is_array($deaths) && count($deaths) > 0) {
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
        } else {
            // No deaths data — add a single row with '-'
            $groupedDeaths[$provinceName][] = [
                'district' => '-',
                'male' => 0,
                'female' => 0,
                'children' => 0,
                'cause' => '-',
                'remarks' => '-',
            ];
            $provinceStats[$provinceName]['deaths'] = 0;
        }
        // Prepare district-level injuries
        if (is_array($injuries) && count($injuries) > 0) {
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
        } else {
            // No injuries data — add a single row with '-'
            $groupedInjuries[$provinceName][] = [
                'district' => '-',
                'male' => 0,
                'female' => 0,
                'children' => 0,
                'remarks' => '-',
            ];
            $provinceStats[$provinceName]['injuries'] = 0;
        }
    }
    //Data for Death Donut Chart
    // Convert cause list to associative map [id => title]
    $causeMap = collect($causesList)->pluck('title', 'id')->toArray();
    
    $causeCounts = [];
    foreach ($groupedDeaths as $province => $entries) {
        foreach ($entries as $entry) {
            $causeId = $entry['cause'] ?? '-';

            // Skip if cause is '-'
            if ($causeId === '-') continue;

            // Skip if causeId not in causeMap
            if (!isset($causeMap[$causeId])) {
                continue;
            }

            $label = $causeMap[$causeId];

            if (!isset($causeCounts[$label])) {
                $causeCounts[$label] = 0;
            }

            $causeCounts[$label] += ($entry['male'] ?? 0) + ($entry['female'] ?? 0) + ($entry['children'] ?? 0);
        }
    }
    $causeLabels = array_keys($causeCounts);
    $causeValues = array_values($causeCounts);
    //Data for Bar Chart of death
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
                if(!isset($causeMap[$causeId])){
                    continue;
                }
                $label = $causeMap[$causeId];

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
    $CdeathImg = null;
    $CinjuryImg = null;
    foreach ($allSitrep as $sitrepCm) {
        $province = $sitrepCm->province->name;
        $Cudeaths = json_decode($sitrepCm->deaths, true);
        $Cuinjuries = json_decode($sitrepCm->injuries, true);
        if($sitrepCm->cumulative_death_image){
            $CdeathImg = $sitrepCm->cumulative_death_image;
        }
        if($sitrepCm->cumulative_injuri_image){
            $CinjuryImg = $sitrepCm->cumulative_injuri_image;
        }
        if (!isset($provinceCumStats[$province])) {
            $provinceCumStats[$province] = ['deaths' => 0, 'injuries' => 0];
        }

        // Aggregate deaths
        if (is_array($Cudeaths)) {
            foreach ($Cudeaths as $entry) {
                $provinceCumStats[$province]['deaths'] += (int)($entry['male'] ?? 0)
                                                    + (int)($entry['female'] ?? 0)
                                                    + (int)($entry['children'] ?? 0);

                // $provinceCumStats['deaths_image'] = $entry[];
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
<!-- Deceased & Injuries Section  -->
<div class="page-content ">
    <section class="row">
        <div class="col-md-12">
            <!-- <div class="container-fluid position-relative">
                <div class="title-wrapper text-center">
                    MONSOON SITREP - 2025
                </div>
                <a href="https://www.ndma.gov.pk/sitreps" class="archive-link">Archive</a>
            </div> -->
            <div class="container-fluid">
                <div class="row g-4">
                    <!-- Single Data -->
                    <div class="col-md-6" style="display:none">
                        
                        <div class="card p-3 bg-white ">
                            <div class="loss-summary col-md-12">
                                <div class="loss-icon">
                                    <img class="head_img" src="{{ asset('/mazer/static/images/icons/1a.png') }}" alt="">
                                </div>
                                <div class="loss-content">
                                    <h3 class="loss-title">Human Losses
                                        @if(request('to_date'))
                                            
                                        @else
                                            -  Last 6 Hours
                                        @endif
                                    </h3>
                                    <div class="loss-date">{{Carbon::parse($lastSitrep?->date)->format('j F Y')}}</div>
                                    <div class="loss-details">
                                        <span>Deceased: <strong id="last-death"></strong></span>
                                        <span>Injured: <strong id="last-injuri"></strong></span>
                                    </div>
                                </div>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-12">
                                        <div class="row">
                                            <div class="col-md-8">
                                                <div id="provinceBarChart" class="mb-2"></div>
                                            </div>
                                            <div class="col-md-4">
                                                <div id="causeOfDeathDonutChart" class="mb-2"></div>
                                            </div>
                                        </div>
                                        <hr>
                                    </div>
                                    <h4> <img class="icon_mf" src="{{ asset('/mazer/static/images/icons/mf.png') }}" alt=""> Gender-wise Details</h4>
                                    <div class="col-md-12">
                                        <div class="row">
                                            <div class="col-md-8">
                                                <table class="table table-bordered mt-3">
                                                    <thead class="table-secondary text-center">
                                                        <tr>
                                                            <th rowspan="2" class="vl">Province</th>
                                                            <th colspan="4">Deceased</th>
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
                                                            $grandMale = $grandFemale = $grandChildren = $grandLastDeathsTotal = 0;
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
                                                                $grandLastDeathsTotal = $grandMale + $grandFemale + $grandChildren;
                                                        @endphp
                                                            @endforeach
                                                            {{-- Province Total Row --}}
                                                    @php
                                                        $provinceClass = strtolower(str_replace([' ', '&'], ['-', ''], $province));
                                                        @endphp
        
                                                        <tr class="total province-{{ $provinceClass }}">
                                                            <td class="count"><strong>{{ $province }}</strong></td>
                                                            <td>{{ $totalMale }}</td>
                                                            <td>{{ $totalFemale }}</td>
                                                            <td>{{ $totalChildren }}</td>
                                                            <td class="count"><strong>{{ $totalMale + $totalFemale + $totalChildren }}</strong></td>
                                                        </tr>
                                                        @empty
                                                        <tr>
                                                            <td colspan="5" class="text-center text-muted">N/A</td>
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
                                                <div class="col-md-4">
                                                    <div class="card mt-3">
                                                        <div class="card-content death-map-card">
                                                            <div class="card-body map-card">
                                                                <h4 class="card-title">Map of Deceased</h4>
                                                            </div>
                                                            <img class="img-fluid w-100 border open-modal-image" src="{{ asset('mazer') }}/static/images/map-pak.png"  alt="Card image cap" 
                                                                data-type="death" 
                                                                map-type="death"
                                                                date-from="{{ Carbon::parse($lastSitrep?->date)->format('j F Y') }}"
                                                                date-to="{{ Carbon::parse($lastSitrep?->date)->format('j F Y') }}"
                                                                style="cursor: pointer;"
                                                                >
                                                        </div>
                                                    </div>
                                                </div>
                                        </div>
                                        <div class="row">
                                            <div class="col-md-8">
                                            
                                                 <table class="table table-bordered">
                                                    <thead class="table-secondary text-center">
                                                        <tr>
                                                            <th rowspan="2" class="vl">Province</th>
                                                            <th colspan="4">Injured</th>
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
                                                            $grandMale = $grandFemale = $grandChildren = $grandLastInjuriTotal = 0;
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
                                                                    $grandLastInjuriTotal =$grandMale + $grandFemale + $grandChildren;
                                                                @endphp
                                                            @endforeach
                                                            {{-- Province Total Row --}}
                                                            @php
                                                                $provinceClass = strtolower(str_replace([' ', '&'], ['-', ''], $province));
                                                            @endphp
                                                            <tr class="total province-{{ $provinceClass }}">
                                                                <td><strong>{{ $province }}</strong></td>
                                                                <td>{{ $totalMale }}</td>
                                                                <td>{{ $totalFemale }}</td>
                                                                <td>{{ $totalChildren }}</td>
                                                                <td class="count"><strong>{{ $totalMale + $totalFemale + $totalChildren }}</strong></td>
                                                            </tr>
                                                        @empty
                                                            <tr>
                                                                <td colspan="5" class="text-center text-muted">N/A</td>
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
                                                <div class="col-md-4">
                                                    <div class="card">
                                                        <div class="card-content injuried-card-content">
                                                            <div class="card-body map-card-injuried">
                                                                <h4 class="card-title">Map of Injured</h4>
                                                            </div>
                                                            <img class="img-fluid w-100 border open-modal-image" src="{{ asset('mazer') }}/static/images/map-pak.png" alt="Card image cap" 
                                                                data-type="injuri" 
                                                                map-type="Injuri"
                                                                date-from="{{ Carbon::parse($lastSitrep?->date)->format('j F Y') }}"
                                                                date-to="{{ Carbon::parse($lastSitrep?->date)->format('j F Y') }}"
                                                                style="cursor: pointer;"
                                                                >
                                                        </div>
                                                    </div>
                                                </div>
                                           
                                        </div>
                                    </div>
                                    </div>
                                    <!-- <div class="col-md-4 col-sm-4 col-lg-4">
                                        
                                        <div class="mt-5">
                                            <a href="https://nwfc.pmd.gov.pk/new/daily-rainfall.php" target="_blank" class="btn btn-primary btn-link col-md-12 mb-3">Last 24 Hours Rainfall</a>
                                            <a href="https://ffd.pmd.gov.pk/dashboard" target="_blank" class="btn btn-primary btn-link col-md-12 mb-3 mt-3">River Flows</a>
                                            <a href="https://ffd.pmd.gov.pk/bulletin/B" target="_blank" class="btn btn-primary btn-link col-md-12 mb-3 mt-3">Dams Level</a>
                                            <a href="https://nwfc.pmd.gov.pk/new/daily-forecast.php" target="_blank" class="btn btn-primary btn-link col-md-12 mb-3 mt-3">Next 24 Hours Forecast</a>
                                            @if(!empty($sitrep[0]->current_death_image))
                                            <div class="card mt-4">
                                                <div class="card-content">
                                                    <div class="card-body map-card">
                                                        <h4 class="card-title">Deseased Map</h4>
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
                                    </div> -->
                                </div>
                            </div>

                        </div>
                    <!-- </div> -->

                    <!-- Cumulative Data -->
                    <!-- <div class="col-md-12">    -->
                    <div class="col-md-10 offset-md-1">
                        <div class="card card-custom p-3 bg-white">

                            <div class="loss-summary2 col-md-12">
                                <div class="loss-icon">
                                    <img class="head_img" src="{{ asset('/mazer/static/images/icons/2b.png') }}" alt="">
                                </div>
                                <div class="loss-content">
                                    <h3 class="loss-title">Human Losses - Cumulative</h3>
                                    <div class="loss-date">{{Carbon::parse($allSitrep->min('date'))->format('j F Y')}} to {{Carbon::parse($allSitrep->max('date'))->format('j F Y')}} </div>
                                    <div class="loss-details2">
                                        <span>Deceased: <strong id="cum-death"></strong></span>
                                        <span>Injured: <strong id="cum-injuri"></strong></span>
                                    </div>
                                </div>      
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-12">
                                        <div class="row">
                                            <div class="col-md-8">
                                                <div id="provinceCumBarChart" class="mb-2"></div>
                                            </div>
                                            <div class="col-md-4">
                                                <div id="causeOfDeathCumDonutChart" class="mb-2"></div>
                                            </div>
                                        </div>
                                        <hr>
                                    </div>
                                    <h4> <img class="icon_mf" src="{{ asset('/mazer/static/images/icons/mf.png') }}" alt=""> Gender-wise Details </h4>
                                    <div class="col-md-12">
                                        <div class="row">
                                                <div class="col-md-8">
                                                    <table class="table table-bordered">
                                                        <thead class="table-secondary text-center">
                                                            <tr>
                                                                <th rowspan="2" class="vl">Province</th>
                                                                <th colspan="4">Deceased</th>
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
                                                            @php
                                                            $provinceClass = strtolower(str_replace([' ', '&'], ['-', ''], $province));
                                                            @endphp
                                                            <tr class="total province-{{ $provinceClass }}">
                                                                <td><strong>{{ $province }}</strong></td>
                                                                <td class="text-center">{{ $data['deaths_male'] }}</td>
                                                                <td class="text-center">{{ $data['deaths_female'] }}</td>
                                                                <td class="text-center">{{ $data['deaths_children'] }}</td>
                                                                <td class="text-center"><strong>{{ $deathsTotal }}</strong></td>
                                                            </tr>
                                                            @empty
                                                            <tr>
                                                                <td colspan="5" class="text-center text-muted">N/A</td>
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
                                                </div>
                                                <div class="col-md-4">
                                                    <div class="card">
                                                        <div class="card-content">
                                                            <div class="card-body map-card text-center" style="width:65%; height:auto; display:block; margin:0 auto;">
                                                                <h4 class="card-title mb-3">Map of Deceased</h4>

                                                                <img 
                                                                    class="border open-modal-image" 
                                                                    src="{{ asset('mazer/static/images/map-pak.png') }}" 
                                                                    alt="Deceased Map"
                                                                    data-type="death" 
                                                                    map-type="Cdeath"
                                                                    date-from="{{ \Carbon\Carbon::parse($allSitrep->min('date'))->format('Y-m-d') }}"
                                                                    date-to="{{ \Carbon\Carbon::parse($allSitrep->max('date'))->format('Y-m-d') }}"
                                                                    style="cursor: pointer; width:100%; height:auto; display:block; margin:0 auto;"
                                                                >
                                                            </div>
                                                        </div>
                                                    </div>

                                                </div>
                                        </div>
                                        <div class="row">
                                                <div class="col-md-8">
                                                    <table class="table table-bordered">
                                                        <thead class="table-secondary text-center">
                                                            <tr>
                                                                <th rowspan="2" class="vl">Province</th>
                                                                <th colspan="4">Injured</th>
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
                                                            @php
                                                            $provinceClass = strtolower(str_replace([' ', '&'], ['-', ''], $province));
                                                            @endphp
                                                            <tr class="total province-{{ $provinceClass }}">
                                                                <td><strong>{{ $province }}</strong></td>
                                                                <td class="text-center">{{ $data['injuries_male'] }}</td>
                                                                <td class="text-center">{{ $data['injuries_female'] }}</td>
                                                                <td class="text-center">{{ $data['injuries_children'] }}</td>
                                                                <td class="text-center"><strong>{{ $injuriesTotal }}</strong></td>
                                                            </tr>
                                                            @empty
                                                            <tr>
                                                                <td colspan="5" class="text-center text-muted">N/A</td>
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
                                                <div class="col-md-4">
                                                    <div class="card">
                                                        <div class="card-content">
                                                            <div class="card-body  map-card-injuried text-center" style="width:65%; height:auto; display:block; margin:0 auto;">
                                                                <h4 class="card-title">Map of Injured</h4>
                                                            
                                                                <img 
                                                                    class="border open-modal-image" 
                                                                    src="{{ asset('mazer') }}/static/images/map-pak.png" 
                                                                    alt="Injuries Map"
                                                                    data-type="injuri" 
                                                                    map-type="CInjuri" 
                                                                    date-from="{{ \Carbon\Carbon::parse($allSitrep->min('date'))->format('Y-m-d') }}"
                                                                    date-to="{{ \Carbon\Carbon::parse($allSitrep->max('date'))->format('Y-m-d') }}"
                                                                    style="cursor: pointer; width:100%; height:auto; display:block; margin:0 auto;"
                                                                >
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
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
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<!-- <script>
document.querySelectorAll('.open-modal-image').forEach(function(img) {
    // img.addEventListener('click', function() {
    //     const src = this.getAttribute('src');
    //     document.getElementById('modalImage').setAttribute('src', src);
    //     // Show the modal
    //     const modal = new bootstrap.Modal(document.getElementById('imageModal'));
    //     modal.show();
    // });
     img.addEventListener('click', function() {
        const src = this.getAttribute('src');
        // document.getElementById('modalImage').setAttribute('src', src);
        // Show the modal
        // const modal = new bootstrap.Modal(document.getElementById('imageModal'));
        const modalElement = document.getElementById('imageModal');
        const modal = new bootstrap.Modal(modalElement);
        modal.show();
    });
});
</script> -->

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const grandLastDeathsTotal = @json($grandLastDeathsTotal);
        const grandLastInjuriTotal = @json($grandLastInjuriTotal);
        const grandDeathsTotal = @json($grandDeathsTotal);
        const grandInjuriesTotal = @json($grandInjuriesTotal);
        console.log(grandLastDeathsTotal);
        $('#last-death').text(grandLastDeathsTotal)
        $('#last-injuri').text(grandLastInjuriTotal)
        $('#cum-death').text(grandDeathsTotal)
        $('#cum-injuri').text(grandInjuriesTotal)
        // Deaths & Injuries in Provinces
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
                    name: 'Injured',
                    data: {!! json_encode($injuriesData) !!}
                }
            ],
            colors: ['#62359e', '#ff531fd1'], // Blue and Orange
            xaxis: {
                categories: {!! json_encode($provinces) !!},
                labels: {
                    style: {
                        fontSize: '14px',
                        fontWeight: 'bold',
                        fontFamily: 'Arial, sans-serif',
                        colors: '#000' // Set x-axis label color to black
                    }
                }
            },
            plotOptions: {
                bar: {
                    horizontal: false,
                    columnWidth: '85%',
                    endingShape: 'flat',
                    dataLabels: {
                      position: 'top', // top, center, bottom
                    },
                }
            },
            dataLabels: {
                enabled: true,
                offsetY: -20,
                style: {
                    fontSize: '14px',
                    colors: ['#000'] // Set data label color to black
                }
            },
            legend: {
                position: 'bottom',
                fontSize: '14px',
                labels: {
                    colors: '#000' // Set legend text color to black
                }
            },
            title: {
                text: 'Province-wise Details',
                align: 'center',
                style: {
                    fontSize: '18px',
                    fontWeight: 'bold',
                    color: '#000' // Set title color to black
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
                    name: 'Deceased',
                    data: {!! json_encode($CudeathsData) !!}
                },
                {
                    name: 'Injured',
                    data: {!! json_encode($CuinjuriesData) !!}
                }
            ],
            colors: ['#62359e', '#ff531fd1'], // Blue and Orange
            xaxis: {
                categories: {!! json_encode($provinces) !!},
                labels: {
                    style: {
                        fontSize: '14px',
                        fontWeight: 'bold',
                        fontFamily: 'Arial, sans-serif',
                        colors: '#000' // Set x-axis label color to black
                    }
                }
            },
            plotOptions: {
                bar: {
                    horizontal: false,
                    columnWidth: '80%',
                    endingShape: 'flat',
                    dataLabels: {
                      position: 'top', // top, center, bottom
                    },
                }
            },
            dataLabels: {
                enabled: true,
                offsetY: -20,
                style: { fontSize: '14px', colors: ['#000'] }
            },
            legend: {
                position: 'bottom',
                fontSize: '14px'
            },
            title: {
                text: 'Cumulative Province-wise Details',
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
              '#4BC0C0', // teal
              '#FF6384', // pink-red
              '#FFCE56', // yellow
              '#9966FF', // violet
              '#36A2EB', // blue
              '#3efb55', // red
              '#FF9F40', // orange
              '#00A86B', // jade green
              '#8B4513', // saddle brown
              '#6A5ACD'  // slate blue
            ],
            legend: {
                position: 'bottom',
                fontSize: '14px',
            },
            dataLabels: {
                enabled: true,
                formatter: function (val, opts) {
                    return val.toFixed(1) + '%';
                },
                style: {
                    colors: ['#000'],
                },
                dropShadow: {
                    enabled: false
                }
            },
            tooltip: {
                y: {
                    formatter: function (val) {
                        return val;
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

        const donutCOptions = {
            chart: {
                type: 'donut',
                height: 380,
                toolbar: { show: false }
            },
            series: {!! json_encode($causeCValues) !!},
            labels: {!! json_encode($causeCLabels) !!},
            colors: [
              '#4BC0C0', // teal
              '#FF6384', // pink-red
              '#FFCE56', // yellow
              '#9966FF', // violet
              '#36A2EB', // blue
              '#3efb55', // red
              '#FF9F40', // orange
              '#00A86B', // jade green
              '#8B4513', // saddle brown
              '#6A5ACD'  // slate blue
            ],
            legend: {
                position: 'bottom',
                fontSize: '14px'
            },
            dataLabels: {
                enabled: true,
                formatter: function (val, opts) {
                    return val.toFixed(1) + '%';
                },
                style: {
                    colors: ['#000'],
                },
                dropShadow: {
                    enabled: false
                }
            },
            tooltip: {
                y: {
                    formatter: function (val) {
                        return val;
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
        const causeCumChart = new ApexCharts(document.querySelector("#causeOfDeathCumDonutChart"), donutCOptions);
        causeCumChart.render();

    })
</script>