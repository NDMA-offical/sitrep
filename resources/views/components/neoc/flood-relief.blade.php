@php
    use Carbon\Carbon;
    $groupedLastFlood = [];
    
    // Get all provinces
    $allProvinces = \App\Models\Province::all();

    /**
     * Fetch Data from last Sitrep 
    */ 
    foreach ($allProvinces as $province) {
        $provinceName = $province->name;

        // Find sitrep data for this province
        $sitrepData = $sitrep->firstWhere('province_id', $province->id);
        $floodData = $sitrepData ? json_decode($sitrepData->flood_reliefs, true) : [];
         if (!is_array($floodData)) {
            $floodData = [];
        }
        
        if (is_array($floodData) & count($floodData) > 0) {
            foreach ($floodData as $districtId => $floodEntry) {
                $district = \App\Models\District::find($districtId);
                $districtName = $district ? $district->name : 'Unknown District';
                $provinceName = $district && $district->province ? $district->province->name : 'Unknown Province';

                $remarks = $floodEntry['remarks'] ?? '-';
                unset($floodEntry['remarks']); // remove remarks so only bridge IDs remain

                $groupedLastFlood[$provinceName][] = [
                    'district' => $districtName,
                    'data' => $floodEntry,
                    'remarks' => $remarks
                ];
            }
        }else{
            $groupedLastFlood[$provinceName][] = [
                'district' => '-',
                'data' => [],
                'remarks' => '-'
            ];
        }
    }
    //Data for Bar Chart for Flood Relief Activities
    $pro = \App\Models\Province::get();
    $activityCategories = $floodReliefActivities->pluck('name')->toArray(); // x-axis labels
    $provinces = array_keys($groupedLastFlood); // series
    $restructuredSeries = [];

    foreach ($provinces as $province) {
        $dataPerActivity = [];

        foreach ($floodReliefActivities as $activity) {
            $activityId = $activity->id;
            $provinceTotal = 0;

            if (!empty($groupedLastFlood[$province])) {
                foreach ($groupedLastFlood[$province] as $entry) {
                    if(!empty($entry['data'])){
                         // $provinceTotal += (int) $entry['data'][$activityId] ?? 0;
                       $provinceTotal = 0;
                    }else{
                        $provinceTotal += 0;
                    }
                }
            }

            $dataPerActivity[] = $provinceTotal;
        }

        $restructuredSeries[] = [
            'name' => $province,
            'data' => $dataPerActivity
        ];
    }
    $grandTotalFloodItems = 0;
    foreach ($restructuredSeries as $provinceSeries) {
        $grandTotalFloodItems += array_sum($provinceSeries['data']);
    }

    
    /**
     * Get All Cumulative Data 
     */

    // Generate dynamic date range heading
    $startDate = $allSitrep->min('date') ? Carbon::parse($allSitrep->min('date'))->format('j F Y') : 'N/A';
    $endDate = $allSitrep->max('date') ? Carbon::parse($allSitrep->max('date'))->format('j F Y') : 'N/A';

    /**
     * Calculate Cumulative Data
     */
    $groupedSitreps = $allSitrep->groupBy('province_id');

    $groupedCFlood = [];
    $groupedCFederal = [];

    foreach ($allProvinces as $province) {
        $provinceId = $province->id;
        $provinceName = $province->name;

        // Get sitreps for province
        $provinceSitreps = $groupedSitreps->get($provinceId, collect());

        // Initialize all activities to 0
        $activitySums = [];
        $activityFSums = [];
        foreach ($floodReliefActivities as $activity) {
            $activitySums[$activity->id] = 0;
            $activityFSums[$activity->id] = 0;
        }

        // Sum up
        foreach ($provinceSitreps as $sitrep) {
            $floodCData = json_decode($sitrep->flood_reliefs, true);

            if (is_array($floodCData)) {
                foreach ($floodCData as $districtId => $districtData) {
                    if (is_array($districtData)) {
                        foreach ($districtData as $itemId => $value) {
                            if ($itemId === 'remarks') {
                                continue;
                            }
                            $count = intval($value);
                            if (isset($activitySums[$itemId])) {
                                $activitySums[$itemId] += $count;
                            }
                        }
                    }
                }
            }
        }


        // Get only federal records for this province
        $provinceFederal = $federalReliefs->where('province_id', $provinceId);

        foreach ($provinceFederal as $Fsitrep) {
            $floodCFData = $Fsitrep->flood_reliefs ?? [];

            foreach ($floodCFData as $districtId => $districtData) {
                if (!is_array($districtData)) continue;

                foreach ($districtData as $itemId => $value) {
                    if ($itemId === 'remarks') continue;

                    $count = intval($value);
                    if (isset($activityFSums[$itemId])) {
                        $activityFSums[$itemId] += $count;
                    }
                }
            }
        }


        $groupedCFlood[$provinceName] = $activitySums;
        $groupedCFederal[$provinceName] = $activityFSums;
    }

    // Initialize grand totals
    $grandTotals = [];
    foreach ($floodReliefActivities as $activity) {
        $grandTotals[$activity->id] = 0;
    }
  

    //Data for Bar Chart for Flood Relief Activities
    $activityCCategories = $floodReliefActivities->pluck('name')->toArray(); // x-axis labels
    $provinces = array_keys($groupedCFlood); // series

    $restructuredCSeries = [];

    foreach ($provinces as $province) {
        $dataPerActivity = [];

        foreach ($floodReliefActivities as $activity) {
            $activityId = $activity->id;



            // Directly use groupedCFlood structure
            $value = $groupedCFlood[$province][$activityId] ?? 0;


            // Add to data per province for this activity
            $dataPerActivity[] = $value;

            // Also update grand total
            $grandTotals[$activityId] += $value;
        }

        $restructuredCSeries[] = [
            'name' => $province,
            'data' => $dataPerActivity
        ];
    }

    $grandTotalCFloodItems = 0;
    foreach ($restructuredCSeries as $provinceSeries) {
        $grandTotalCFloodItems += array_sum($provinceSeries['data']);
    }
    // Data for Bar Chart for Federal Flood Relief Activities
    $activityFCategories = $floodReliefActivities->pluck('name')->toArray(); // x-axis labels
    $fProvinces = array_keys($groupedCFederal); // series

    $restructuredFSeries = [];

    $grandFTotals = [];
    foreach ($floodReliefActivities as $activity) {
        $grandFTotals[$activity->id] = 0;
    }

    foreach ($fProvinces as $province) {
        $dataPerActivity = [];

        foreach ($floodReliefActivities as $activity) {
            $activityId = $activity->id;

            // Use groupedCFederal structure
            $value = $groupedCFederal[$province][$activityId] ?? 0;

            // Add to data per province for this activity
            $dataPerActivity[] = $value;

            // Also update grand total
            $grandFTotals[$activityId] += $value;
        }

        $restructuredFSeries[] = [
            'name' => $province,
            'data' => $dataPerActivity
        ];
    }

    $grandTotalFFloodItems = 0;
    foreach ($restructuredFSeries as $provinceSeries) {
        $grandTotalFFloodItems += array_sum($provinceSeries['data']);
    }


@endphp
<style>
    .table-responsive td,
    .table-responsive th {
        white-space: nowrap;
    }
</style>
<div class="page-content ">
    <section class="row">
        <div class="col-md-12">
        
            <div class="container-fluid">
                <div class="row g-4">
                    <!-- Daily Flood Activity -->
                    <div class="col-md-6 mt-0" style="display:none">
                        <hr>
                        <div class="card p-3 bg-white ">
                             <div class="loss-summary col-md-12">
                                <div class="loss-icon">
                                    <img class="head_img" src="{{ asset('/mazer/static/images/icons/f1.png') }}" alt="">
                                </div>
                                <div class="loss-content">
                                    <h3 class="loss-title">Relief Items 
                                        @if(request('to_date'))
                                            
                                        @else
                                            -  Last 6 Hours
                                        @endif
                                    </h3>
                                    <div class="loss-date">{{Carbon::parse($lastSitrep?->date)->format('j F Y')}}</div>
                                    <div class="loss-details6">
                                       <span>Relief Items: <strong id="last-relief-item"></strong></span>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="card-body">
                                <div class="row">
                                    <div id="floodActivityChart" class="mb-2"></div>
                                    <div class="col-md-9">
                                        <div class=" table-responsive">
                                            <table class="table table-bordered">
                                                <thead class="table-secondary text-center">
                                                    <tr>
                                                        <th class="vl">Relief Items</th>
                                                        @foreach ($groupedLastFlood as $province => $districts)
                                                            <th>{{ $province }}</th>
                                                        @endforeach
                                                        <th>Total</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @php
                                                        // Prepare province totals per activity
                                                        $provinceActivityTotals = [];
                                                        $grandTotals = [];
                                                        $grandLastTotal = 0;
                                                        foreach ($floodReliefActivities as $activity) {
                                                            $activityId = $activity->id;
                                                            $provinceActivityTotals[$activityId] = [];
                                                            $grandTotals[$activityId] = 0;

                                                            foreach ($groupedLastFlood as $province => $districts) {
                                                                $total = 0;
                                                                foreach ($districts as $data) {
                                                                    $entry = $data['data'];
                                                                    $value = isset($entry[$activityId]) ? (int)$entry[$activityId] : 0;
                                                                    $total += $value;
                                                                }
                                                                $provinceActivityTotals[$activityId][$province] = $total;
                                                                $grandTotals[$activityId] += $total;
                                                                $grandLastTotal += $total;
                                                            }
                                                        }
                                                    @endphp

                                                    @foreach ($floodReliefActivities as $activity)
                                                        <tr>
                                                            <td><strong>{{ $activity->name }}</strong></td>
                                                            @foreach ($groupedLastFlood as $province => $districts)
                                                                @php 
                                                                    $provinceClass = strtolower(str_replace([' ', '&'], ['-', ''], $province));
                                                                @endphp
                                                                <td class="total province-{{ $provinceClass }}">{{ $provinceActivityTotals[$activity->id][$province] }}</td>
                                                            @endforeach
                                                            <td><strong>{{ $grandTotals[$activity->id] }}</strong></td>
                                                        </tr>
                                                    @endforeach

                                                    {{-- Total per province row --}}
                                                    <!--<tr class="grand-total">-->
                                                    <!--    <td><strong>Grand Total</strong></td>-->
                                                        @php
                                                            $provinceColumnTotals = [];
                                                        @endphp
                                                        @foreach ($groupedLastFlood as $province => $districts)
                                                            @php
                                                                $provinceSum = 0;
                                                                foreach ($floodReliefActivities as $activity) {
                                                                    $provinceSum += $provinceActivityTotals[$activity->id][$province];
                                                                }
                                                                $provinceColumnTotals[$province] = $provinceSum;
                                                            @endphp
                                                            <!--<td class="count"><strong>{{ $provinceSum }}</strong></td>-->
                                                        @endforeach
                                                    <!--</tr>-->
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="card">
                                            <div class="card-content injuried-card-content">
                                                <div class="card-body map-card-injuried">
                                                    <h4 class="card-title">Relief Map</h4>
                                                </div>
                                                <img 
                                                    class="img-fluid w-100 border open-modal-image" 
                                                    src="{{ asset('mazer') }}/static/images/map-pak.png" 
                                                    alt="Damage Map"
                                                    data-type="relief" 
                                                    map-type="relief"
                                                    date-from="{{ \Carbon\Carbon::parse($lastSitrep?->date)->format('Y-m-d') }}"
                                                    date-to="{{ \Carbon\Carbon::parse($lastSitrep?->date)->format('Y-m-d') }}"
                                                    style="cursor: pointer;"
                                                >
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                        </div>
                    </div>

                    <!-- Comuative Flood Activity -->
                    <div class="col-md-10 offset-md-1">
                        <hr>
                        <div class="card p-3 bg-white ">
                            <div class="loss-summary2 col-md-12">
                                <div class="loss-icon">
                                    <img class="head_img" src="{{ asset('/mazer/static/images/icons/f2.png') }}" alt="">
                                </div>
                                <div class="loss-content">
                                    <h3 class="loss-title">Relief Items - Cumulative</h3>
                                    <div class="loss-date">{{Carbon::parse($allSitrep->min('date'))->format('j F Y')}} to {{Carbon::parse($allSitrep->max('date'))->format('j F Y')}}</div>
                                    <div class="loss-details4">
                                       <span>Relief Items: <strong id="cum-relief-item"></strong></span>
                                    </div>
                                </div>
                            </div>
                      
                            <div class="card-body">
                                <div class="row">
                                    <div id="floodActivityCChart" class="mb-2"></div>
                                    <div class="col-md-9">
                                        @php 
                                            $grandCTotals = [];
                                            foreach ($floodReliefActivities as $activity) {
                                                $grandCTotals[$activity->id] = 0;
                                            }
                                            $grandCumTotal = 0;
                                        @endphp
                                        <div class=" table-responsive">
                                            <table class="table table-bordered">
                                                <thead class="table-secondary text-center">
                                                    <tr>
                                                        <th class="vl">Relief Items</th>
                                                        @foreach ($groupedCFlood as $province => $activities)
                                                            <th>{{ $province }}</th>
                                                        @endforeach
                                                        <th>Total</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @php
                                                        // 1) Sort activities by category "order" (nulls go last)
                                                        $sortedActivities = $floodReliefActivities->sortBy(function ($activity) {
                                                            return optional($activity->ReliefCategory)->order ?? PHP_INT_MAX;
                                                        });

                                                        // 2) Group by category name (dynamic)
                                                        $activitiesByCategory = $sortedActivities->groupBy(function ($activity) {
                                                            return optional($activity->ReliefCategory)->name ?: 'Uncategorized';
                                                        });

                                                        // 3) Fixed pastel RGB palette
                                                        $palette = [
                                                            'rgb(255, 230, 230)', // light red
                                                            'rgb(230, 255, 230)', // light green
                                                            'rgb(230, 230, 255)', // light blue
                                                            'rgb(255, 255, 230)', // light yellow
                                                            'rgb(255, 230, 255)', // light pink
                                                            'rgb(230, 255, 255)', // light cyan
                                                            'rgb(245, 235, 255)', // lavender
                                                        ];

                                                        // 4) Assign colors to each category
                                                        $colorMap = [];
                                                        $i = 0;
                                                        foreach ($activitiesByCategory->keys() as $catName) {
                                                            $colorMap[$catName] = $palette[$i % count($palette)];
                                                            $i++;
                                                        }
                                                    @endphp

                                                    {{-- Loop through categories --}}
                                                    @foreach ($activitiesByCategory as $categoryName => $activities)
                                                        @php 
                                                            $bg = $colorMap[$categoryName]; 
                                                            // Ensure activities inside each category are sorted properly (e.g., by order asc)
                                                            $activities = $activities->sortBy('order'); 
                                                        @endphp

                                                        {{-- Activity rows --}}
                                                        @foreach ($activities as $activity)
                                                            @php $rowTotal = 0; @endphp
                                                            <tr>
                                                                <td style="background-color: {{ $bg }};"><strong>{{ $activity->name }}</strong></td>
                                                                @foreach ($groupedCFlood as $province => $provinceActivities)
                                                                    @php 
                                                                        $provinceClass = strtolower(str_replace([' ', '&'], ['-', ''], $province));
                                                                        $value = $provinceActivities[$activity->id] ?? 0;

                                                                        $grandCTotals[$province][$activity->id] = ($grandCTotals[$province][$activity->id] ?? 0) + $value;
                                                                        $rowTotal += $value;
                                                                    @endphp
                                                                    <td class="text-center" style="background-color: {{ $bg }};">
                                                                        {{ $value > 0 ? $value : '-' }}
                                                                    </td>
                                                                @endforeach
                                                                <td style="background-color: {{ $bg }};"><strong>{{ $rowTotal > 0 ? $rowTotal : '-' }}</strong></td>
                                                            </tr>
                                                        @endforeach
                                                    @endforeach
                                                </tbody>

                                            </table>
                                      
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="card">
                                            <div class="card-content injuried-card-content">
                                                <div class="card-body map-card-injuried">
                                                    <h4 class="card-title">Relief Map</h4>
                                                </div>
                                                <img 
                                                    class="img-fluid w-100 border open-modal-image" 
                                                    src="{{ asset('mazer') }}/static/images/map-pak.png" 
                                                    alt="Damage Map"
                                                    data-type="relief" 
                                                    map-type="Crelief"
                                                    date-from="{{ \Carbon\Carbon::parse($allSitrep->min('date'))->format('Y-m-d') }}"
                                                    date-to="{{ \Carbon\Carbon::parse($allSitrep->max('date'))->format('Y-m-d') }}"
                                                    style="cursor: pointer;"
                                                >
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="mt-5"></div>
                                <div class="row">
                                    <div id="floodActivityFChart" class="mb-2"></div>
                                    <div class="col-md-12">
                                        @php 
                                            $grandCTotals = [];
                                            foreach ($floodReliefActivities as $activity) {
                                                $grandCTotals[$activity->id] = 0;
                                            }
                                            $grandCumTotal = 0;
                                        @endphp
                                        <div class=" table-responsive">
                                            <table class="table table-bordered">
                                                <thead class="table-secondary text-center">
                                                    <tr>
                                                        <th class="vl">Relief Items</th>
                                                        @foreach ($groupedCFederal as $province => $activities)
                                                            <th>{{ $province }}</th>
                                                        @endforeach
                                                        <th>Total</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @php
                                                        // 1) Sort activities by category "order" (nulls go last)
                                                        $sortedActivities = $floodReliefActivities->sortBy(function ($activity) {
                                                            return optional($activity->ReliefCategory)->order ?? PHP_INT_MAX;
                                                        });

                                                        // 2) Group by category name (dynamic)
                                                        $activitiesByCategory = $sortedActivities->groupBy(function ($activity) {
                                                            return optional($activity->ReliefCategory)->name ?: 'Uncategorized';
                                                        });

                                                        // 3) Fixed pastel RGB palette
                                                        $palette = [
                                                            'rgb(255, 230, 230)', // light red
                                                            'rgb(230, 255, 230)', // light green
                                                            'rgb(230, 230, 255)', // light blue
                                                            'rgb(255, 255, 230)', // light yellow
                                                            'rgb(255, 230, 255)', // light pink
                                                            'rgb(230, 255, 255)', // light cyan
                                                            'rgb(245, 235, 255)', // lavender
                                                        ];

                                                        // 4) Assign colors to each category
                                                        $colorMap = [];
                                                        $i = 0;
                                                        foreach ($activitiesByCategory->keys() as $catName) {
                                                            $colorMap[$catName] = $palette[$i % count($palette)];
                                                            $i++;
                                                        }
                                                    @endphp

                                                    {{-- Loop through categories --}}
                                                    @foreach ($activitiesByCategory as $categoryName => $activities)
                                                        @php 
                                                            $bg = $colorMap[$categoryName]; 
                                                            // Ensure activities inside each category are sorted properly (e.g., by order asc)
                                                            $activities = $activities->sortBy('order'); 
                                                        @endphp

                                                        {{-- Activity rows --}}
                                                        @foreach ($activities as $activity)
                                                            @php $rowTotal = 0; @endphp
                                                            <tr>
                                                                <td style="background-color: {{ $bg }};"><strong>{{ $activity->name }}</strong></td>
                                                                @foreach ($groupedCFederal as $province => $provinceActivities)
                                                                    @php 
                                                                        $provinceClass = strtolower(str_replace([' ', '&'], ['-', ''], $province));
                                                                        $value = $provinceActivities[$activity->id] ?? 0;

                                                                        $grandCTotals[$province][$activity->id] = ($grandCTotals[$province][$activity->id] ?? 0) + $value;
                                                                        $rowTotal += $value;
                                                                    @endphp
                                                                    <td class="text-center" style="background-color: {{ $bg }};">
                                                                        {{ $value > 0 ? $value : '-' }}
                                                                    </td>
                                                                @endforeach
                                                                <td style="background-color: {{ $bg }};"><strong>{{ $rowTotal > 0 ? $rowTotal : '-' }}</strong></td>
                                                            </tr>
                                                        @endforeach
                                                    @endforeach
                                                </tbody>

                                            </table>
                                      
                                        </div>
                                    </div>
                                    <div class="col-md-3" style="display:none">
                                        <div class="card">
                                            <div class="card-content injuried-card-content">
                                                <div class="card-body map-card-injuried">
                                                    <h4 class="card-title">Federal Relief Map</h4>
                                                </div>
                                                <img 
                                                    class="img-fluid w-100 border open-modal-image" 
                                                    src="{{ asset('mazer') }}/static/images/map-pak.png" 
                                                    alt="Damage Map"
                                                    data-type="Frelief" 
                                                    map-type="Frelief"
                                                    date-from="{{ \Carbon\Carbon::parse($allSitrep->min('date'))->format('Y-m-d') }}"
                                                    date-to="{{ \Carbon\Carbon::parse($allSitrep->max('date'))->format('Y-m-d') }}"
                                                    style="cursor: pointer;"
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
    </section>
</div>

<script>
   document.addEventListener('DOMContentLoaded', function () {
        const grandLastTotal = @json($grandLastTotal);
        $('#last-relief-item').text(grandLastTotal )
        const grandTotal = @json($grandCumTotal);
        $('#cum-relief-item').text(grandTotal )

        const floodActivityBarOptions = {

            chart: {
                type: 'bar',
                height: 400,
                toolbar: { show: false }
                },
            series: {!! json_encode($restructuredSeries) !!}, // [{name: province, data: [...]}, ...]
            xaxis: {
                categories: {!! json_encode($activityCategories) !!}, // Activity names on x-axis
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
                    columnWidth: '60%',
                    endingShape: 'flat'

                }
            },
            dataLabels: {
                enabled: false,
                style: { fontSize: '12px', colors: ['#000'] }
            },
            legend: {
                position: 'bottom',


                fontSize: '14px'
            },
            title: {
                text: 'Province-wise Details',
                align: 'center',
                style: {
                    fontSize: '18px',
                    fontWeight: 'bold'
                }
            },
            colors: [
                    '#4BC0C0',
                    '#fbff2bc7',
                    '#FF6384',
                    '#36A2EB',
                    '#9966FF',
                    '#00C49F',
                    '#F7786B',
                    '#F3BA2F',
                    '#8DD1E1'
                ], // pastel tones
        };


        const floodActivityChart = new ApexCharts(document.querySelector("#floodActivityChart"), floodActivityBarOptions);
        floodActivityChart.render();

        // Flood Activity  in Provinces
        const floodActivityCBarOptions = {

            chart: {
                type: 'bar',
                height: 400,
                toolbar: { show: false }
            },
            series: {!! json_encode($restructuredCSeries) !!}, // [{name: province, data: [...]}, ...]
            xaxis: {
                categories: {!! json_encode($activityCCategories) !!}, // Activity names on x-axis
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
                    columnWidth: '60%',
                    endingShape: 'flat'
                }
            },
            dataLabels: {
                enabled: false,
                style: { fontSize: '12px',colors: ['#000']}
            },
            legend: {
                position: 'bottom',
                fontSize: '14px'
            },
            title: {
                text: 'Cumulative Provincial Support',
                align: 'center',
                style: {
                    fontSize: '18px',
                    fontWeight: 'bold',
                    color: '#000'
                }
            },
             colors: [
                '#4BC0C0',
                '#fbff2bc7',
                '#FF6384',
                '#F7786B',
                '#F3BA2F',
                '#8DD1E1'
            ],
        };


        // Federal Relief Efforts
        const floodActivityCChart = new ApexCharts(document.querySelector("#floodActivityCChart"), floodActivityCBarOptions);
        floodActivityCChart.render();


        // Flood Activity  in Provinces
        const floodActivityFBarOptions = {

            chart: {
                type: 'bar',
                height: 400,
                toolbar: { show: false }
            },
            series: {!! json_encode($restructuredFSeries) !!}, // [{name: province, data: [...]}, ...]
            xaxis: {
                categories: {!! json_encode($activityFCategories) !!}, // Activity names on x-axis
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
                    columnWidth: '60%',
                    endingShape: 'flat'
                }
            },
            dataLabels: {
                enabled: false,
                style: { fontSize: '12px',colors: ['#000']}
            },
            legend: {
                position: 'bottom',
                fontSize: '14px'
            },
            title: {
                text: 'Cumulative Federal Support',
                align: 'center',
                style: {
                    fontSize: '18px',
                    fontWeight: 'bold',
                    color: '#000'
                }
            },
             colors: [
                '#4BC0C0',
                '#fbff2bc7',
                '#FF6384',
                '#F7786B',
                '#F3BA2F',
                '#8DD1E1'
            ],
        };



        const floodActivityFChart = new ApexCharts(document.querySelector("#floodActivityFChart"), floodActivityFBarOptions);
        floodActivityFChart.render();




   })
</script>