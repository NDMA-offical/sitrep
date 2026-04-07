 @php
    use Carbon\Carbon;
     $groupedLastFlood = [];
    
    foreach ($sitrep as $sitrepData) {
        $provinceName = $sitrepData->province->name;
        $floodData = json_decode($sitrepData->flood_reliefs, true);
        
        if (is_array($floodData)) {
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
                    $provinceTotal += (int) $entry['data'][$activityId] ?? 0;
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
    
    
    // Generate dynamic date range heading
    $startDate = $allSitrep->min('date') ? Carbon::parse($allSitrep->min('date'))->format('j F Y') : 'N/A';
    $endDate = $allSitrep->max('date') ? Carbon::parse($allSitrep->max('date'))->format('j F Y') : 'N/A';

    $groupedFlood = [];

    foreach ($allSitrep as $sitrepData) {
        $provinceName = $sitrepData->province->name;
        $floodData = json_decode($sitrepData->flood_reliefs, true);

        if (is_array($floodData)) {
            foreach ($floodData as $districtId => $floodEntry) {
                $district = \App\Models\District::find($districtId);
                $province = $district && $district->province ? $district->province->name : $provinceName;

                unset($floodEntry['remarks']); // remove remarks for clean summation

                foreach ($floodEntry as $activityId => $value) {
                    if (!isset($groupedFlood[$province][$activityId])) {
                        $groupedFlood[$province][$activityId] = 0;
                    }
                    $groupedFlood[$province][$activityId] += (int) $value;
                }
            }
        }
    }

    // Initialize grand totals
    $grandTotals = [];
    foreach ($floodReliefActivities as $activity) {
        $grandTotals[$activity->id] = 0;
    }
     $grandCTotals = [];
    foreach ($floodReliefActivities as $activity) {
        $grandCTotals[$activity->id] = 0;
    }

    //Data for Bar Chart for Flood Relief Activities
    $activityCCategories = $floodReliefActivities->pluck('name')->toArray(); // x-axis labels
    $provinces = array_keys($groupedFlood); // series

    $restructuredCSeries = [];

    foreach ($provinces as $province) {
        $dataPerActivity = [];

        foreach ($floodReliefActivities as $activity) {
            $activityId = $activity->id;

            // Directly use groupedFlood structure
            $value = $groupedFlood[$province][$activityId] ?? 0;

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

@endphp
<div class="page-content ">
    <section class="row">
        <div class="col-md-12">
        
            <div class="container-fluid">
                <div class="row g-4">
                    <!-- Deaths -->
                    <div class="col-md-6">
                        <div class="card p-3 bg-white ">
                             <div class="loss-summary col-md-12">
                                <div class="loss-icon">
                                    <img class="head_img" src="{{ asset('/mazer/static/images/icons/f1.png') }}" alt="">
                                </div>
                                <div class="loss-content">
                                    <h3 class="loss-title">Relief Items - Last 24 Hours</h3>
                                    <div class="loss-date">{{Carbon::parse($lastSitrep->date)->format('j F Y')}}</div>
                                    <div class="loss-details5">
                                       <span>Relief Items: <strong id="last-relief-item">20</strong></span>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-12">
                                        <!--<div id="floodActivityChart" class="mb-2"></div>-->
                                        <table class="table table-bordered mt-4">
                                            <thead class="table-secondary text-center">
                                                <tr>
                                                    <th class="vl">Province</th>
                                                    @foreach ($floodReliefActivities as $activity)
                                                        <th>{{ $activity->name }}</th>
                                                    @endforeach  
                                                    <th>Total</th>
                                                </tr>
                                                
                                            </thead>
                                            <tbody>
                                                @php
                                                    // Grand totals initialization
                                                    $grandTotals = [];
                                                    $grandLastTotal = 0;
                                                    foreach ($floodReliefActivities as $activity) {
                                                        $grandTotals[$activity->id] = 0;
                                                    }
                                                @endphp

                                                @forelse($groupedLastFlood as $province => $districts)
                                                    @php
                                                        $provinceTotals = [];
                                                        foreach ($floodReliefActivities as $activity) {
                                                            $provinceTotals[$activity->id] = 0;
                                                        }
                                                        $provinceClass = strtolower(str_replace([' ', '&'], ['-', ''], $province));
                                                    @endphp

                                                    @foreach($districts as $data)
                                                        @php $entry = $data['data']; @endphp
                                                        @foreach ($floodReliefActivities as $activity)
                                                            @php
                                                                $activityId = $activity->id;
                                                                $value = isset($entry[$activityId]) ? (int) $entry[$activityId] : 0;
                                                                $provinceTotals[$activityId] += $value;
                                                                $grandTotals[$activityId] += $value;
                                                            @endphp
                                                        @endforeach
                                                    @endforeach

                                                    {{-- Province Totals Row --}}
                                                    @php $rowTotal = array_sum($provinceTotals); $grandLastTotal += $rowTotal; @endphp
                                                    <tr class="total province-{{ $provinceClass }}">
                                                        <td>{{ $province }}</td>
                                                        @foreach ($floodReliefActivities as $activity)
                                                            <td class="count">{{ $provinceTotals[$activity->id] }}</td>
                                                        @endforeach
                                                        <td class="count"><strong>{{ $rowTotal }}</strong></td>
                                                    </tr>
                                                @empty
                                                    <tr>
                                                        <td colspan="{{ 2 + count($floodReliefActivities) }}" class="text-center text-muted">
                                                            N/A
                                                        </td>
                                                    </tr>
                                                @endforelse

                                                {{-- Grand Total Row --}}
                                                @php $grandRowTotal = array_sum($grandTotals); @endphp
                                                <tr class="grand-total">
                                                    <td><strong>Grand Total</strong></td>
                                                    @foreach ($floodReliefActivities as $activity)
                                                        <td class="count"><strong>{{ $grandTotals[$activity->id] }}</strong></td>
                                                    @endforeach
                                                    <td class="count"><strong>{{ $grandRowTotal }}</strong></td>
                                                </tr>
                                            </tbody>

                                        </table>
                                        
                                    </div>
                                    
                                </div>
                            </div>

                        </div>
                    </div>

                    <!-- Injuries -->
                    <div class="col-md-6 right-section">
                        <div class="card p-3 bg-white ">



                            <div class="loss-summary2 col-md-12">
                                <div class="loss-icon">
                                    <img class="head_img" src="{{ asset('/mazer/static/images/icons/f2.png') }}" alt="">
                                </div>
                                <div class="loss-content">
                                    <h3 class="loss-title">Relief Items - Commulative</h3>
                                    <div class="loss-date">{{Carbon::parse($allSitrep->min('date'))->format('j F Y')}} to {{Carbon::parse($allSitrep->max('date'))->format('j F Y')}}</div>
                                    <div class="loss-details4">
                                       <span>Relief Items: <strong id="cum-relief-item">20</strong></span>
                                    </div>
                                </div>
                            </div>


                           
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-12">
                                        <!--<div id="floodActivityCChart" class="mb-2"></div>-->
                                         <table class="table table-bordered mt-4">
                                            <thead class="table-secondary text-center">
                                                <tr>
                                                    <th class="vl">Province</th>
                                                    @foreach ($floodReliefActivities as $activity)
                                                        <th>{{ $activity->name }}</th>
                                                    @endforeach
                                                    <th>Total</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @php 
                                                    $grandCumTotal = 0;
                                                @endphp
                                                @forelse($groupedFlood as $province => $activities)
                                                    @php 
                                                        $provinceTotal = 0;
                                                       $provinceClass = strtolower(str_replace([' ', '&'], ['-', ''], $province));
                                                    @endphp
                                                    <tr class="total province-{{ $provinceClass }}">
                                                        <td><strong>{{ $province }}</strong></td>
                                                        @foreach ($floodReliefActivities as $activity)
                                                            @php
                                                                $value = $activities[$activity->id] ?? 0;
                                                                $provinceTotal += $value;
                                                                $grandCTotals[$activity->id] += $value;
                                                                $grandCumTotal += $value;
                                                            @endphp
                                                            <td class="text-center">{{ $value > 0 ? $value : '-' }}</td>
                                                        @endforeach
                                                        <td class="text-center"><strong>{{ $provinceTotal }}</strong></td>
                                                    </tr>
                                                @empty
                                                    <tr>
                                                        <td colspan="{{ 2 + count($floodReliefActivities) }}" class="text-center text-muted">
                                                            N/A
                                                        </td>
                                                    </tr>
                                                @endforelse

                                                {{-- Grand Total Row --}}
                                                <tr class="grand-total">
                                                    <td><strong>Grand Total</strong></td>
                                                    @php $grandTotal = 0; @endphp
                                                    @foreach ($floodReliefActivities as $activity)
                                                        @php $grandTotal += $grandTotals[$activity->id]; @endphp
                                                        <td class="text-center"><strong>{{ $grandCTotals[$activity->id] }}</strong></td>
                                                    @endforeach
                                                    <td class="text-center"><strong>{{ $grandCumTotal }}</strong></td>
                                                </tr>
                                            </tbody>
                                        </table>
                                        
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
                    style: { fontSize: '14px' }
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
                enabled: true,
                style: { fontSize: '12px', colors: ['#000'] }
            },
            legend: {
                position: 'bottom',
                fontSize: '14px'
            },
            title: {
                text: '',
                align: 'center',
                style: {
                    fontSize: '18px',
                    fontWeight: 'bold'
                }
            },
            colors: [
                    '#4BC0C0',
                    '#FF9F40',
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
                    style: { fontSize: '14px' }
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
                enabled: true,
                style: { fontSize: '12px',colors: ['#000']}
            },
            legend: {
                position: 'bottom',
                fontSize: '14px'
            },
            title: {
                text: '',
                align: 'center',
                style: {
                    fontSize: '18px',
                    fontWeight: 'bold',
                    color: '#000'
                }
            },
             colors: [
                '#4BC0C0',
                '#FF9F40',
                '#FF6384',
                '#36A2EB',
                '#9966FF',
                '#00C49F',
                '#F7786B',
                '#F3BA2F',
                '#8DD1E1'
            ],
        };
        const floodActivityCChart = new ApexCharts(document.querySelector("#floodActivityCChart"), floodActivityCBarOptions);
        floodActivityCChart.render();

   })
</script>