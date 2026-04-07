@php
    use Carbon\Carbon;

    // Generate dynamic date range heading
    $startDate = $allSitrep->min('date') ? Carbon::parse($allSitrep->min('date'))->format('j F Y') : 'N/A';
    $endDate = $allSitrep->max('date') ? Carbon::parse($allSitrep->max('date'))->format('j F Y') : 'N/A';

    // Get all provinces list
    $allProvinces = \App\Models\Province::pluck('name')->toArray();

    // Get all activity IDs
    $allActivityIds = $floodReliefActivities->pluck('id')->toArray();

    // Initialize groupedFlood to have all provinces and all activities set to 0 first
    $groupedFlood = [];
    foreach ($allProvinces as $provinceName) {
        foreach ($allActivityIds as $activityId) {
            $groupedFlood[$provinceName][$activityId] = 0;
        }
    }

    // Now loop and sum actual data
    foreach ($allSitrep as $sitrepData) {
        $provinceName = $sitrepData->province->name;
        $floodData = json_decode($sitrepData->flood_reliefs, true);

        if (is_array($floodData)) {
            foreach ($floodData as $districtId => $floodEntry) {
                $district = \App\Models\District::find($districtId);
                $province = $district && $district->province ? $district->province->name : $provinceName;

                unset($floodEntry['remarks']); // remove remarks

                foreach ($floodEntry as $activityId => $value) {
                    $groupedFlood[$province][$activityId] += (int) $value;
                }
            }
        }
    }


    // Initialize grand totals
    $grandCTotals = [];
    foreach ($floodReliefActivities as $activity) {
        $grandCTotals[$activity->id] = 0;
    }

    //Data for Bar Chart for Flood Relief Activities
    $allProvinces = \App\Models\Province::all();
    $provincesC = $allProvinces->pluck('name')->toArray(); 
    $activityCCategories = $floodReliefActivities->pluck('name')->toArray(); // for legends

    $activitySeriesData = [];

    foreach ($floodReliefActivities as $activity) {
        $activityId = $activity->id;
        $activityData = [];

        foreach ($provincesC as $province) {
            // Value for this province and this activity
            $value = $groupedFlood[$province][$activityId] ?? 0;
            $activityData[] = $value;

            // Also update grand totals if needed
            $grandCTotals[$activityId] = ($grandCTotals[$activityId] ?? 0) + $value;
        }

        $activitySeriesData[] = [
            'name' => $activity->name,
            'data' => $activityData
        ];
    }

    // Total if needed
    $grandTotalCFloodItems = 0;
    foreach ($activitySeriesData as $activitySeries) {
        $grandTotalCFloodItems += array_sum($activitySeries['data']);
    }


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

@endphp

<div class="mx-5">
    @if(count($groupedFlood) > 0)
        <h5 class="mb-3 sub-heading-custom"> 
            Cumulative Flood Relief Activities - (From {{ $startDate }} to {{ $endDate }})
        </h5>
        <div class="row floodChrt">
                <div id="floodActivityCChart"></div>
        </div>
        <table class="table table-bordered">
            <thead class="table-secondary text-center">
                <tr>
                    <th style="width: 200px;">Flood Activity Item</th> 
                    @foreach ($groupedFlood as $province => $activities)
                        <th>{{ $province }}</th>
                    @endforeach
                    <!-- <th>Total</th> -->
                </tr>
            </thead>
            <tbody>
                @php
                    $provinceTotals = []; // total per province (column)
                    $grandTotalAll = 0;   // grand total
                @endphp

                @foreach ($floodReliefActivities as $activity)
                    @php
                        $activityId = $activity->id;
                        $activityRowTotal = 0; // total per activity row
                    @endphp
                    <tr>
                        <td><strong>{{ $activity->name }}</strong></td>
                        @foreach ($groupedFlood as $province => $provinceActivities)
                            @php
                                $value = $provinceActivities[$activityId] ?? 0;
                                $activityRowTotal += $value;
                                $provinceTotals[$province] = ($provinceTotals[$province] ?? 0) + $value;
                            @endphp
                            <td class="text-center">{{ $value > 0 ? $value : 0 }}</td>
                        @endforeach
                        <!-- <td class="text-center"><strong>{{ $activityRowTotal }}</strong></td> -->
                    </tr>
                    @php $grandTotalAll += $activityRowTotal; @endphp
                @endforeach

                {{-- Grand Total Row --}}
                <!-- <tr class="grand-total">
                    <td><strong>Grand Total</strong></td>
                    @foreach ($groupedFlood as $province => $activities)
                        <td class="text-center"><strong>{{ $provinceTotals[$province] }}</strong></td>
                    @endforeach
                    <td class="text-center"><strong>{{ $grandTotalAll }}</strong></td>
                </tr> -->
            </tbody>
        </table>

    @endif
</div>
<div class="mx-5">
    <h5><strong>Cumulative Federal Support</strong></h5>
    <table class="table table-bordered">
        <thead class="table-secondary text-center">
            <tr>
                <th  style="width: 200px;">Relief Items</th>
                @foreach ($groupedCFederal as $province => $activities)
                <th>{{ $province }}</th>
                @endforeach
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

            {{-- Loop through activities directly --}}
            @foreach ($floodReliefActivities as $activity)
                @php 
                    $rowTotal = 0;
                @endphp
                <tr>
                    <td class="item-name"><strong>{{ $activity->name }}</strong></td>
                    @foreach ($groupedCFederal as $province => $provinceActivities)
                        @php 
                            $value = $provinceActivities[$activity->id] ?? 0;
                            $grandFCTotals[$activity->id] += $value;
                            $grandFCLastTotal += $value;
                            $provinceClass = strtolower(str_replace([' ', '&'], ['-', ''], $province));
                        @endphp
                        <td class="text-center">
                            {{ $value > 0 ? number_format($value) : '-' }}
                        </td>
                    @endforeach
                </tr>
            @endforeach

        </tbody>
    </table>
</div>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const seriesData = {!! json_encode($activitySeriesData) !!};
const categories = {!! json_encode($provincesC) !!}; // Provinces on x-axis

const hasData = seriesData.some(series => Array.isArray(series.data) && series.data.length > 0);

if (hasData) {
    const floodActivityCBarOptions = {
        chart: {
            type: 'bar',
            stacked: true,
            height: 500,
            toolbar: { show: false }
        },
        series: seriesData, // activities as series
        xaxis: {
            categories: categories,
            labels: {
                style: { fontSize: '14px' }
            }
        },
        plotOptions: {
            bar: {
                horizontal: true,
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
            text: 'Total Flood Items',
            align: 'center',
            style: {
                fontSize: '18px',
                fontWeight: 'bold',
                color: '#000'
            }
        },
        colors: [
            '#4BC0C0', '#FF9F40', '#FF6384', '#36A2EB',
            '#9966FF', '#00C49F', '#F7786B', '#F3BA2F', '#8DD1E1'
        ],
        fill: {
            opacity: 1
        },
        tooltip: {
            y: {
                formatter: function (val) {
                    return val;
                }
            }
        }
    };

    const floodActivityCChart = new ApexCharts(document.querySelector("#floodActivityCChart"), floodActivityCBarOptions);
    floodActivityCChart.render();
}

    })
</script>