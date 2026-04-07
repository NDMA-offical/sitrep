@php
    use Carbon\Carbon;
    use App\Models\FederalRelief;
    use App\Models\Province;
    use App\Models\District;

    $groupedFlood = [];

    // 🔹 Get all provinces
    $allProvinces = Province::all();

    /**
    * ===============================
    * Provincial - SITREP BASED
    * ===============================
    */
    foreach ($allProvinces as $province) {
        $provinceName = $province->name;

        $provinceSitreps = $sitrep->where('province_id', $province->id);

        if ($provinceSitreps->isEmpty()) {
            $groupedFlood[$provinceName][] = [
                'district' => '-',
                'data' => [],
                'remarks' => '-'
            ];
            continue;
        }

        $districtAggregates = [];

        foreach ($provinceSitreps as $sitrepData) {
            $floodData = json_decode($sitrepData->flood_reliefs, true);
            if (!is_array($floodData)) continue;

            foreach ($floodData as $districtId => $floodEntry) {
                $district = District::find($districtId);
                $districtName = $district ? $district->name : 'Unknown District';
                $provinceName = $district && $district->province ? $district->province->name : $provinceName;

                $remarks = $floodEntry['remarks'] ?? null;
                unset($floodEntry['remarks']);

                foreach ($floodEntry as $activityId => $val) {
                    $districtAggregates[$districtName]['data'][$activityId] =
                        ($districtAggregates[$districtName]['data'][$activityId] ?? 0) + (int) $val;
                }

                if ($remarks) {
                    $districtAggregates[$districtName]['remarks'][] = $remarks;
                }
            }
        }

        if (!empty($districtAggregates)) {
            foreach ($districtAggregates as $districtName => $data) {
                $groupedFlood[$provinceName][] = [
                    'district' => $districtName,
                    'data' => $data['data'] ?? [],
                    'remarks' => !empty($data['remarks'])
                        ? implode(', ', array_unique($data['remarks']))
                        : '-',
                ];
            }
        } else {
            $groupedFlood[$provinceName][] = [
                'district' => '-',
                'data' => [],
                'remarks' => '-'
            ];
        }
    }

    // Chart for Provincial Sitrep
    $activityCategories = $floodReliefActivities->pluck('name')->toArray();
    $provinces = array_keys($groupedFlood);
    $restructuredSeries = [];

    foreach ($provinces as $province) {
        $dataPerActivity = [];
        foreach ($floodReliefActivities as $activity) {
            $activityId = $activity->id;
            $provinceTotal = 0;
            if (!empty($groupedFlood[$province])) {
                foreach ($groupedFlood[$province] as $entry) {
                    if (!empty($entry['data'][$activityId])) {
                        $provinceTotal += (int) $entry['data'][$activityId];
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

    $grandTotalFloodItems = collect($restructuredSeries)->sum(function ($s) {
        return array_sum($s['data']);
    });


    /**
    * ===============================
    * Provincial - CUMULATIVE
    * ===============================
    */
    $startDate = $allSitrep->min('date') ? Carbon::parse($allSitrep->min('date'))->format('j F Y') : 'N/A';
    $endDate   = $allSitrep->max('date') ? Carbon::parse($allSitrep->max('date'))->format('j F Y') : 'N/A';

    $groupedSitreps = $allSitrep->groupBy('province_id');
    $groupedCFlood = [];

    foreach ($allProvinces as $province) {
        $provinceId = $province->id;
        $provinceName = $province->name;
        $provinceSitreps = $groupedSitreps->get($provinceId, collect());

        $activitySums = [];
        foreach ($floodReliefActivities as $activity) {
            $activitySums[$activity->id] = 0;
        }

        foreach ($provinceSitreps as $sitrep) {
            $floodCData = json_decode($sitrep->flood_reliefs, true);
            if (is_array($floodCData)) {
                foreach ($floodCData as $districtData) {
                    if (is_array($districtData)) {
                        foreach ($districtData as $itemId => $value) {
                            if ($itemId === 'remarks') continue;
                            if (isset($activitySums[$itemId])) {
                                $activitySums[$itemId] += intval($value);
                            }
                        }
                    }
                }
            }
        }
        $groupedCFlood[$provinceName] = $activitySums;
    }

    $grandTotals = [];
    foreach ($floodReliefActivities as $activity) {
        $grandTotals[$activity->id] = 0;
    }

    $activityCCategories = $floodReliefActivities->pluck('name')->toArray();
    $provinces = array_keys($groupedCFlood);
    $restructuredCSeries = [];

    foreach ($provinces as $province) {
        $dataPerActivity = [];
        foreach ($floodReliefActivities as $activity) {
            $activityId = $activity->id;
            $value = $groupedCFlood[$province][$activityId] ?? 0;
            $dataPerActivity[] = $value;
            $grandTotals[$activityId] += $value;
        }
        $restructuredCSeries[] = [
            'name' => $province,
            'data' => $dataPerActivity
        ];
    }

    $grandTotalCFloodItems = collect($restructuredCSeries)->sum(function ($s) {
        return array_sum($s['data']);
    });


    /**
    * ===============================
    * Federal - SITREP STYLE
    * ===============================
    */
    $federalGrouped = [];

    foreach ($allProvinces as $province) {
        $provinceName = $province->name;
        $provinceFederal = $federalReliefSingle->where('province_id', $province->id);

        $districtAggregates = [];
        foreach ($provinceFederal as $record) {
            $floodData = $record->flood_reliefs ?? [];
            foreach ($floodData as $districtId => $floodEntry) {
                if (!is_array($floodEntry)) continue;

                $district = District::find($districtId);
                $districtName = $district ? $district->name : 'Unknown District';

                $remarks = $floodEntry['remarks'] ?? null;
                unset($floodEntry['remarks']);

                foreach ($floodEntry as $activityId => $val) {
                    $districtAggregates[$districtName]['data'][$activityId] =
                        ($districtAggregates[$districtName]['data'][$activityId] ?? 0) + (int) $val;
                }

                if ($remarks) {
                    $districtAggregates[$districtName]['remarks'][] = $remarks;
                }
            }
        }

        if (!empty($districtAggregates)) {
            foreach ($districtAggregates as $districtName => $data) {
                $federalGrouped[$provinceName][] = [
                    'district' => $districtName,
                    'data' => $data['data'] ?? [],
                    'remarks' => !empty($data['remarks'])
                        ? implode(', ', array_unique($data['remarks']))
                        : '-',
                ];
            }
        } else {
            $federalGrouped[$provinceName][] = [
                'district' => '-',
                'data' => [],
                'remarks' => '-'
            ];
        }
    }
    
    $activityFCategories = $floodReliefActivities->pluck('name')->toArray();
    $fProvinces = array_keys($federalGrouped);
    $restructuredFSeries = [];

    foreach ($fProvinces as $province) {
        $dataPerActivity = [];
        foreach ($floodReliefActivities as $activity) {
            $activityId = $activity->id;
            $provinceTotal = 0;
            if (!empty($federalGrouped[$province])) {
                foreach ($federalGrouped[$province] as $entry) {
                    if (!empty($entry['data'][$activityId])) {
                        $provinceTotal += (int) $entry['data'][$activityId];
                    }
                }
            }
            $dataPerActivity[] = $provinceTotal;
        }
        $restructuredFSeries[] = [
            'name' => $province,
            'data' => $dataPerActivity
        ];
    }

    $grandTotalFFloodItems = collect($restructuredFSeries)->sum(function ($s) {
        return array_sum($s['data']);
    });

    /**
    * ===============================
    * Federal - CUMULATIVE
    * ===============================
    */
    $groupedCFederal = [];

    foreach ($allProvinces as $province) {
        $provinceId = $province->id;
        $provinceName = $province->name;

        $activityFSums = [];
        foreach ($floodReliefActivities as $activity) {
            $activityFSums[$activity->id] = 0;
        }

        $provinceFederal = $federalReliefs->where('province_id', $provinceId);

        foreach ($provinceFederal as $Fsitrep) {
            $floodCFData = $Fsitrep->flood_reliefs ?? [];
            foreach ($floodCFData as $districtData) {
                if (!is_array($districtData)) continue;

                foreach ($districtData as $itemId => $value) {
                    if ($itemId === 'remarks') continue;
                    if (isset($activityFSums[$itemId])) {
                        $activityFSums[$itemId] += intval($value);
                    }
                }
            }
        }

        $groupedCFederal[$provinceName] = $activityFSums;
    }

    $grandFTotals = [];
    foreach ($floodReliefActivities as $activity) {
        $grandFTotals[$activity->id] = 0;
    }

    $restructuredFCSeries = [];
    foreach (array_keys($groupedCFederal) as $province) {
        $dataPerActivity = [];
        foreach ($floodReliefActivities as $activity) {
            $activityId = $activity->id;
            $value = $groupedCFederal[$province][$activityId] ?? 0;
            $dataPerActivity[] = $value;
            $grandFTotals[$activityId] += $value;
        }
        $restructuredFCSeries[] = [
            'name' => $province,
            'data' => $dataPerActivity
        ];
    }

    $grandTotalFFloodItemsC = collect($restructuredFCSeries)->sum(function ($s) {
        return array_sum($s['data']);
    });
@endphp

<style>
    .table-responsive td,
    .table-responsive th {
        white-space: nowrap;
    }
    .table-relief-div{
        padding-left: 0px;
        padding-right: 0px;
        width: 77%;
    }
    .map-relief-div{
        padding-right: 0px;
        padding-left: 5px;
        width: 22%;
    }
    .item-name{
        text-align: left;
        white-space: normal !important;
        width: 20% !important;
    }
    .map-relief-title {
        font-size: larger;
    }
     @media (max-width: 768px) {
        .table-relief-div{
            width: 100%;
        }
        .map-relief-div{
            width: 100%;
        }
    }
</style>
<div class="page-content ">
    <section class="row">
        <div class="col-md-12">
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
                    'rgb(255 205 153)', // light blue
                    'rgb(177 186 255)', // light yellow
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
            <div class="container-fluid">
                <div class="row g-4">
                    <!-- Daily Flood Activity -->
                    <div class="col-md-6 mt-0">
                        <hr>
                        <div class="card p-3 bg-white ">
                             <div class="loss-summary col-md-12">
                                <div class="loss-icon">
                                    <img class="head_img" src="{{ asset('/mazer/static/images/icons/f1.png') }}" alt="">
                                </div>
                                <div class="loss-content">
                                    <h3 class="loss-title">Relief Items</h3>
                                    
                                    <div class="loss-date">
                                        @if(request('to_date'))
                                            {{Carbon::parse($minDate)->format('j F Y')}} to {{Carbon::parse($maxDate)->format('j F Y')}}
                                        @else
                                            {{Carbon::parse($lastSitrep?->date)->format('j F Y')}}
                                        @endif
                                    </div>
                                    <div class="loss-details6">
                                       <span>Relief Items: <strong id="last-relief-item"></strong></span>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="card-body">
                                <div class="row">
                                    <div id="floodActivityChart" class="mb-2"></div>
                                    <div class="col-md-9 col-sm-12 table-relief-div">
                                        <div class=" table-responsive">
                                            <table class="table table-bordered">
                                                <thead class="table-secondary text-center">
                                                    <tr>
                                                        <th class="vl">Relief Items</th>
                                                        @foreach ($groupedFlood as $province => $districts)
                                                            <th>{{ $province }}</th>
                                                        @endforeach
                                                        <th>Total</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @php
                                                        // Province + activity totals
                                                        $provinceActivityTotals = [];
                                                        $grandTotals = [];
                                                        $grandLastTotal = 0;

                                                        foreach ($floodReliefActivities as $activity) {
                                                            $activityId = $activity->id;
                                                            $provinceActivityTotals[$activityId] = [];
                                                            $grandTotals[$activityId] = 0;

                                                            foreach ($groupedFlood as $province => $districts) {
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
                                                     @foreach ($activitiesByCategory as $categoryName => $activities)
                                                        @php 
                                                            $bg = $colorMap[$categoryName]; 
                                                            $activities = $activities->sortBy('order');
                                                        @endphp
                                                        {{-- Row per Activity --}}
                                                        @foreach ($activities as $activity)
                                                            <tr>
                                                                <td style="background-color: {{ $bg }};" class="item-name"><strong>{{ $activity->name }}</strong></td>
                                                                @foreach ($groupedFlood as $province => $districts)
                                                                    @php 
                                                                        $provinceClass = strtolower(str_replace([' ', '&'], ['-', ''], $province));
                                                                    @endphp
                                                                    <td class="text-center" style="background-color: {{ $bg }};">
                                                                        {{ number_format($provinceActivityTotals[$activity->id][$province]) }}
                                                                    </td>
                                                                @endforeach
                                                                <td style="background-color: {{ $bg }};"><strong>{{ number_format($grandTotals[$activity->id]) }}</strong></td>
                                                            </tr>
                                                        @endforeach
                                                    @endforeach

                                                </tbody>
                                            </table>

                                        </div>
                                    </div>
                                    <div class="col-md-3 col-sm-12 map-relief-div">
                                        <div class="card">
                                            <div class="card-content injuried-card-content">
                                                <div class="card-body map-card-injuried">
                                                    <h4 class="card-title map-relief-title">Items Distribution</h4>
                                                </div>
                                                <img 
                                                    class="img-fluid w-100 border open-modal-image" 
                                                    src="{{ asset('mazer') }}/static/images/map-pak.png" 
                                                    alt="Damage Map"
                                                    data-type="relief" 
                                                    map-type="relief"
                                                    date-from="{{ Carbon::parse(request('from_date'))->format('j F Y') }}"
                                                    date-to="{{ Carbon::parse(request('to_date'))->format('j F Y') }}"
                                                    style="cursor: pointer;"
                                                >
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="mt-5"></div>
                                <div class="row ">
                                    <div id="floodFActivityChart" class="mb-2"></div>
                                    <h5><strong>Federal Support</strong></h5> 
                                    <div class="col-md-9 col-sm-12 table-relief-div">
                                        <div class=" table-responsive">
                                            <table class="table table-bordered">
                                                <thead class="table-secondary text-center">
                                                    <tr>
                                                        <th class="vl">Relief Items</th>
                                                        @foreach ($federalGrouped as $province => $districts)
                                                            <th>{{ $province }}</th>
                                                        @endforeach
                                                        <th>Total</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @php
                                                        // Province + activity totals
                                                        $provinceActivityTotals = [];
                                                        $grandFTotals = [];
                                                        $grandFLastTotal = 0;

                                                        foreach ($floodReliefActivities as $activity) {
                                                            $activityId = $activity->id;
                                                            $provinceActivityTotals[$activityId] = [];
                                                            $grandFTotals[$activityId] = 0;

                                                            foreach ($federalGrouped as $province => $districts) {
                                                                $Ftotal = 0;

                                                                foreach ($districts as $data) {
                                                                    $entry = $data['data'];
                                                                    $value = isset($entry[$activityId]) ? (int)$entry[$activityId] : 0;
                                                                    $Ftotal += $value;
                                                                }

                                                                $provinceActivityTotals[$activityId][$province] = $Ftotal;
                                                                $grandFTotals[$activityId] += $Ftotal;
                                                                $grandFLastTotal += $Ftotal;
                                                            }
                                                        }
                                                    @endphp

                                                    {{-- Row per Activity --}}
                                                     @foreach ($activitiesByCategory as $categoryName => $activities)
                                                        @php 
                                                            $bg = $colorMap[$categoryName]; 
                                                            $activities = $activities->sortBy('order');
                                                        @endphp
                                                        @foreach ($activities as $activity)
                                                            <tr>
                                                                <td style="background-color: {{ $bg }};" class="item-name"><strong>{{ $activity->name }}</strong></td>
                                                                @foreach ($federalGrouped as $province => $districts)
                                                                    @php 
                                                                        $provinceClass = strtolower(str_replace([' ', '&'], ['-', ''], $province));
                                                                    @endphp
                                                                    <td class="text-center" style="background-color: {{ $bg }};">
                                                                        {{ number_format($provinceActivityTotals[$activity->id][$province]) }}
                                                                    </td>
                                                                @endforeach
                                                                <td style="background-color: {{ $bg }};"><strong>{{ number_format($grandFTotals[$activity->id]) }}</strong></td>
                                                            </tr>
                                                        @endforeach
                                                    @endforeach
                                                </tbody>
                                            </table>

                                        </div>
                                    </div>
                                    <div class="col-md-3 col-sm-12 map-relief-div">
                                        <div class="card">
                                            <div class="card-content injuried-card-content">
                                                <div class="card-body map-card-injuried">
                                                    <h4 class="card-title map-relief-title">Items Distribution</h4>
                                                </div>
                                                <img 
                                                    class="img-fluid w-100 border open-modal-image" 
                                                    src="{{ asset('mazer') }}/static/images/map-pak.png" 
                                                    alt="Damage Map"
                                                    data-type="Frelief" 
                                                    map-type="fRelief"
                                                    date-from="{{ Carbon::parse($minDate)->format('j F Y') }}"
                                                    date-to="{{ Carbon::parse($maxDate)->format('j F Y') }}"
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
                    <div class="col-md-6 right-section mt-0">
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
                                    <div class="col-md-9 col-sm-12 table-relief-div">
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
                                                     @foreach ($activitiesByCategory as $categoryName => $activities)
                                                        @php 
                                                            $bg = $colorMap[$categoryName]; 
                                                            $activities = $activities->sortBy('order');
                                                        @endphp
                                                        @foreach ($activities as $activity)
                                                            @php
                                                                $rowTotal = 0;
                                                            @endphp
                                                            <tr>
                                                                <td style="background-color: {{ $bg }};" class="item-name"><strong>{{ $activity->name }}</strong></td>
                                                                @foreach ($groupedCFlood as $province => $provinceActivities)
                                                                    @php 
                                                                        $provinceClass = strtolower(str_replace([' ', '&'], ['-', ''], $province));
                                                                        $value = $provinceActivities[$activity->id] ?? 0;
                                                                        $grandCTotals[$province][$activity->id] = ($grandCTotals[$province][$activity->id] ?? 0) + $value;
                                                                        $rowTotal += $value;
                                                                    @endphp
                                                                    <td class="text-center" style="background-color: {{ $bg }};">{{ $value > 0 ? number_format($value) : '-' }}</td>
                                                                @endforeach
                                                                <td style="background-color: {{ $bg }};"><strong>{{ $rowTotal > 0 ? number_format($rowTotal) : '-' }}</strong></td>
                                                            </tr>
                                                        @endforeach
                                                    @endforeach

                                                    {{-- Grand Total Row --}}
                                                    <!--<tr class="grand-total">-->
                                                    <!--    <td><strong>Grand Total</strong></td>-->
                                                        @foreach ($groupedCFlood as $province => $provinceActivities)
                                                            @php
                                                                $provinceTotal = 0;
                                                                foreach ($floodReliefActivities as $activity) {
                                                                    $provinceTotal += $provinceActivities[$activity->id] ?? 0;
                                                                }
                                                                $grandCumTotal += $provinceTotal;
                                                            @endphp
                                                            <!--<td class="text-center"><strong>{{ $provinceTotal }}</strong></td>-->
                                                        @endforeach
                                                    <!--</tr>-->
                                                </tbody>
                                            </table>
                                      
                                        </div>
                                    </div>
                                    <div class="col-md-3 col-sm-12 map-relief-div">
                                        <div class="card">
                                            <div class="card-content injuried-card-content">
                                                <div class="card-body map-card-injuried">
                                                    <h4 class="card-title map-relief-title">Items Distribution</h4>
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
                                <div class="row ">
                                    <div id="floodFCActivityChart" class="mb-2"></div>
                                    <h5><strong>Cumulative Federal Support</strong></h5> 
                                    <div class="col-md-9 table-relief-div">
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
                                                        // Totals per activity
                                                        $grandFCTotals = [];
                                                        foreach ($floodReliefActivities as $activity) {
                                                            $grandFCTotals[$activity->id] = 0;
                                                        }

                                                        $grandFCLastTotal = 0;
                                                    @endphp
                                                     {{-- Loop through categories --}}
                                                    @foreach ($activitiesByCategory as $categoryName => $activities)
                                                        @php 
                                                            $bg = $colorMap[$categoryName]; 
                                                            $activities = $activities->sortBy('order');
                                                        @endphp
                                                        {{-- Row per Activity --}}
                                                        @foreach ($activities as $activity)
                                                            @php 
                                                                $rowTotal = 0;
                                                            @endphp
                                                            <tr>
                                                                <td style="background-color: {{ $bg }};" class="item-name"><strong>{{ $activity->name }}</strong></td>
                                                                @foreach ($groupedCFederal as $province => $provinceActivities)
                                                                    @php 
                                                                        $value = $provinceActivities[$activity->id] ?? 0;
                                                                        $grandFCTotals[$activity->id] += $value;
                                                                        $rowTotal += $value;
                                                                        $grandFCLastTotal += $value;
                                                                        $provinceClass = strtolower(str_replace([' ', '&'], ['-', ''], $province));
                                                                    @endphp
                                                                    <td class="text-center"  style="background-color: {{ $bg }};">
                                                                        {{ $value > 0 ? number_format($value) : '-' }}
                                                                    </td>
                                                                @endforeach
                                                                <td  style="background-color: {{ $bg }};"><strong>{{ $rowTotal > 0 ? number_format($rowTotal) : '-' }}</strong></td>
                                                            </tr>
                                                        @endforeach
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                    <div class="col-md-3 map-relief-div">
                                        <div class="card">
                                            <div class="card-content injuried-card-content">
                                                <div class="card-body map-card-injuried">
                                                    <h4 class="card-title map-relief-title">Items Distribution</h4>
                                                </div>
                                                <img 
                                                    class="img-fluid w-100 border open-modal-image" 
                                                    src="{{ asset('mazer') }}/static/images/map-pak.png" 
                                                    alt="Damage Map"
                                                    data-type="Frelief" 
                                                    map-type="fRCelief"
                                                    date-from="{{ \Carbon\Carbon::parse($allSitrep->min('date'))->format('j F Y') }}"
                                                    date-to="{{ \Carbon\Carbon::parse($allSitrep->max('date'))->format('j F Y') }}"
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
        $('#last-relief-item').text(Number(grandLastTotal).toLocaleString());
        const grandTotal = @json($grandCumTotal);
        $('#cum-relief-item').text(Number(grandTotal).toLocaleString());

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
                text: 'Provincial Support',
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