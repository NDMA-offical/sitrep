{{-- Date Filter Form --}}
@php
    $groupedFlood = [];

    // Default activities
    $defaultActivityData = [];
    foreach ($floodReliefActivities as $activity) {
        $defaultActivityData[$activity->id] = 0;
    }

    foreach ($sitrep as $sitrepData) {
        $provinceName = $sitrepData->province->name;
        $floodData = json_decode($sitrepData->flood_reliefs, true);

        if (is_array($floodData) && count($floodData) > 0) {
            foreach ($floodData as $floodEntry) {
                
                $remarks = $floodEntry['remarks'] ?? '-';
                unset($floodEntry['remarks']);

                //$mergedData = array_merge($defaultActivityData, $floodEntry);

                $groupedFlood[$provinceName][] = [
                    'data' => $floodEntry,
                    'remarks' => $remarks,
                ];
            }
        }
    }
    // Get all provinces (ensure all appear even if no data)
    $allProvinces = \App\Models\Province::pluck('name')->toArray();
    $activityCategories = $floodReliefActivities->pluck('name')->toArray();

    $activitySeriesData = [];

    foreach ($floodReliefActivities as $activity) {
        $activityId = $activity->id;
        $activityName = $activity->name;
        $dataPerProvince = [];

        foreach ($allProvinces as $province) {
            $activityTotal = 0;

            if (!empty($groupedFlood[$province])) {
                foreach ($groupedFlood[$province] as $entry) {
                    $activityTotal += (int) ($entry['data'][$activityId] ?? 0);
                }
            }

            $dataPerProvince[] = $activityTotal;
        }

        $activitySeriesData[] = [
            'name' => $activityName,
            'data' => $dataPerProvince
        ];
    }

    // You also have this if needed
    $provinceNames = $allProvinces;



@endphp

<div class="row floodChrt">
    @if(count($groupedFlood) > 0)
        <div id="floodActivityChart"></div>
    @endif
</div>

<div class="mx-5">
    @if(count($groupedFlood) > 0)
        <table class="table table-bordered">
            <thead class="table-secondary text-center">
                <tr>
                    <th style="width:300px">Flood Items</th>
                    @foreach ($groupedFlood as $province => $districts)
                        <th>{{ $province }}</th>
                    @endforeach
                    <th>Total</th>
                </tr>
            </thead>
            <tbody>
                @php
                    // Prepare totals per province
                    $provinceTotals = [];
                    $grandTotalPerActivity = [];
                @endphp

                @foreach ($floodReliefActivities as $activity)
                    @php
                        $activityId = $activity->id;
                        $activityRowTotal = 0;
                    @endphp
                    <tr>
                        <td><strong>{{ $activity->name }}</strong></td>
                        @foreach ($groupedFlood as $province => $districts)
                            @php
                                $provinceActivityTotal = 0;

                                foreach ($districts as $data) {
                                    $provinceActivityTotal += (int) ($data['data'][$activityId] ?? 0);
                                }

                                // Store province total
                                $provinceTotals[$province] = ($provinceTotals[$province] ?? 0) + $provinceActivityTotal;
                                $activityRowTotal += $provinceActivityTotal;

                                // Store per activity grand total if needed later
                                $grandTotalPerActivity[$activityId] = ($grandTotalPerActivity[$activityId] ?? 0) + $provinceActivityTotal;
                            @endphp
                            <td class="text-center">{{ $provinceActivityTotal ?: '-' }}</td>
                        @endforeach
                        <td class="text-center"><strong>{{ $activityRowTotal }}</strong></td>
                    </tr>
                @endforeach

                {{-- Grand Total Row --}}
                <tr class="grand-total">
                    <td><strong>Grand Total</strong></td>
                    @foreach ($groupedFlood as $province => $districts)
                        <td class="text-center"><strong>{{ $provinceTotals[$province] }}</strong></td>
                    @endforeach
                    <td class="text-center"><strong>{{ array_sum($provinceTotals) }}</strong></td>
                </tr>
            </tbody>
        </table>

    @endif

    @if((isset($sitrep[0]->flood_relief_remarks) && $sitrep[0]->flood_relief_remarks) || count($groupedFlood) > 0)
        <p class="text-dark"><strong>{!! $sitrep[0]->flood_relief_remarks !!}</strong></p>
    @else
        <p class="text-dark mx-3"><strong>NTR</strong></p>
    @endif
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
   const seriesData = {!! json_encode($activitySeriesData) !!};
    const categories = {!! json_encode($provinceNames) !!};

    const hasData = seriesData.some(series => Array.isArray(series.data) && series.data.some(val => val > 0));

    if (hasData) {
        const floodActivityBarOptions = {
            chart: {
                type: 'bar',
                height: 500,
                stacked: true,
                toolbar: { show: false }
            },
            series: seriesData, // ✅ each activity as a series
            xaxis: {
                categories: categories, // ✅ provinces as categories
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
                formatter: function (val, { series, seriesIndex, dataPointIndex }) {
                    return val; // simpler
                },
                style: { fontSize: '12px', colors: ['#000'] }
            },
            legend: {
                position: 'bottom',
                fontSize: '14px'
            },
            title: {
                text: 'Total Flood Items by Province and Activity',
                align: 'center',
                style: {
                    fontSize: '18px',
                    fontWeight: 'bold'
                }
            },
            colors: [
                '#4BC0C0', '#FF9F40', '#FF6384', '#36A2EB',
                '#9966FF', '#00C49F', '#F7786B', '#F3BA2F', '#8DD1E1'
            ]
        };

        const floodActivityChart = new ApexCharts(document.querySelector("#floodActivityChart"), floodActivityBarOptions);
        floodActivityChart.render();
    }

});
</script>