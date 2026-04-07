{{-- Date Filter Form --}}
@php
    $groupedFlood = [];

    foreach ($sitrep as $sitrepData) {
        $provinceName = $sitrepData->province->name;
        $floodData = json_decode($sitrepData->flood_reliefs, true);

        if (is_array($floodData)) {
            foreach ($floodData as $districtId => $floodEntry) {
                $district = \App\Models\District::find($districtId);
                $districtName = $district ? $district->name : 'Unknown District';
                $provinceName = $district && $district->province ? $district->province->name : 'Unknown Province';

                $remarks = $floodEntry['remarks'] ?? '-';
                unset($floodEntry['remarks']); // remove remarks so only activity IDs remain

                $groupedFlood[$provinceName][] = [
                    'district' => $districtName,
                    'data' => $floodEntry,
                    'remarks' => $remarks
                ];
            }
        }
    }

    $provinces = array_keys($groupedFlood); 
    $activityCategories = $provinces;
   
    $restructuredSeries = [];

    foreach ($activityCategories as $activityId => $activityName) {
        $dataPerActivity = [];

        foreach ($provinces as $province) {
            //$activityId = $activity->id;
            $provinceTotal = 0;

            if (!empty($groupedFlood[$province])) {
                foreach ($groupedFlood[$province] as $entry) {
                    $provinceTotal += (int) ($entry['data'][$activityId] ?? 0);
                }
            }

            $dataPerActivity[] = $provinceTotal;
        }

        $restructuredSeries[] = [
            'name' => $activityName,
            'data' => $dataPerActivity
        ];
    }

    $grandTotalFloodItems = 0;
    foreach ($restructuredSeries as $provinceSeries) {
        $grandTotalFloodItems += array_sum($provinceSeries['data']);
    }
@endphp

<div class="row floodChrt">
    @if(count($groupedFlood) > 0)
        <div id="floodActivityChart"></div>
    @endif
</div>
<div class="mx-5">
        @if(count($groupedFlood) > 0)
            <table class="table table-bordered">
                <thead class="table-secondary">
                    <tr>
                        <th rowspan="2">Province </th>
                        @foreach ($floodReliefActivities as $activity)
                            <th>{{ $activity->name }}</th>
                        @endforeach
                        <th>Remarks</th>
                    </tr>
                </thead>
                <tbody>
                    @php
                        // Grand totals initialization
                        $grandTotals = [];
                        $grandRowTotal = 0;

                        foreach ($floodReliefActivities as $activity) {
                            $grandTotals[$activity->id] = 0;
                        }
                    @endphp

                    @forelse($groupedFlood as $province => $districts)
                        @php
                            $showProvince = true;
                            $provinceTotals = [];
                            $provinceRowTotal = 0;

                            foreach ($floodReliefActivities as $activity) {
                                $provinceTotals[$activity->id] = 0;
                            }
                            @endphp

                        @foreach($districts as $data)
                                @php $rowTotal = 0; @endphp
                                <tr>
                                    <td>{{ $showProvince ? $province : '' }}</td>

                                    @foreach ($floodReliefActivities as $flood)
                                        @php
                                            $value = $data['data'][$flood->id] ?? 0;
                                            $provinceTotals[$flood->id] += (int) $value;
                                            $grandTotals[$flood->id] += (int) $value;
                                            $rowTotal += (int) $value;
                                        @endphp
                                        <td class="count">{{ $value ?: '-' }}</td>
                                    @endforeach
                                    <td>{{ $data['remarks'] ?? '-' }}</td>
                                </tr>
                                @php
                                    $showProvince = false;
                                    $provinceRowTotal += $rowTotal;
                                    $grandRowTotal += $rowTotal;
                                @endphp
                            @endforeach
                            {{-- Province Total Row --}}
                            <tr class="total">
                                <td><strong>Total </strong></td>
                                @foreach ($floodReliefActivities as $flood)
                                    <td class="count"><strong>{{ $provinceTotals[$flood->id] }}</strong></td>
                                @endforeach
                                <td></td>
                            </tr>
                    @empty
                        <tr>
                            <td colspan="{{ 1 + count($floodReliefActivities) }}" class="text-center text-muted">
                            N/A
                            </td>
                        </tr>
                    @endforelse

                    {{-- Grand Total Row --}}
                    <tr class="grand-total">
                        <td colspan="1"><strong>Grand Total</strong></td>
                        @foreach ($floodReliefActivities as $flood)
                            <td class="count"><strong>{{ $grandTotals[$flood->id] }}</strong></td>
                        @endforeach
                        <td></td>
                    </tr>
                </tbody>
            </table>
        @endif
    @if($sitrep[0]->flood_relief_remarks)
        <p class="text-dark"><strong>{{$sitrep[0]->flood_relief_remarks}}</strong></p>
    @else
        <p class="text-dark mx-3"><strong>NTR</strong></p>
    @endif
</div>
<script>
   document.addEventListener('DOMContentLoaded', function () {
    const restructuredSeries = {!! json_encode($restructuredSeries) !!};
    const hasData = restructuredSeries.some(series => Array.isArray(series.data) && series.data.length > 0);

    if (hasData) {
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
                    text: 'Total Flood Items',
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
    }
});


</script>