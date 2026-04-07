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

    $provinces = array_keys($groupedFlood); // x-axis categories
    $activityCategories = $floodReliefActivities->pluck('name', 'id')->toArray(); // id => name map

    $restructuredSeries = [];

    foreach ($activityCategories as $activityId => $activityName) {
        $dataPerProvince = [];

        foreach ($provinces as $province) {
            $total = 0;

            if (!empty($groupedFlood[$province])) {
                foreach ($groupedFlood[$province] as $entry) {
                    $total += $entry['data'][$activityId] ?? 0;
                }
            }

            $dataPerProvince[] = $total;
        }

        $restructuredSeries[] = [
            'name' => $activityName,
            'data' => $dataPerProvince
        ];
    }

    $grandTotalFloodItems = collect($restructuredSeries)->sum(function($series) {
        return array_sum($series['data']);
    });
@endphp

<div class="row floodChrt">
    @if(array_sum($restructuredSeries) > 0)
        <div id="floodActivityChart"></div>
    @endif
</div>
<div class="mx-5">
    
        <table class="table table-bordered">
            <thead class="table-secondary">
                <tr>
                    <th rowspan="2">Province / Region</th>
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
                            No data available for selected date range.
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
    
    @if($sitrep[0]->flood_relief_remarks)
        <p class="text-dark"><strong>{{$sitrep[0]->flood_relief_remarks}}</strong></p>
    @else
        <p class="text-dark mx-3"><strong>NTR</strong></p>
    @endif
</div>
<script>
   document.addEventListener('DOMContentLoaded', function () {
    const floodActivityBarOptions = {
        chart: {
            type: 'bar',
            height: 400,
            stacked: true,
             stackType: '100%',
            toolbar: { show: false }
        },
        series: {!! json_encode($restructuredSeries) !!}, // Series = activities
        xaxis: {
            categories: {!! json_encode($provinces) !!}, // X-axis = provinces
            labels: {
                style: { fontSize: '14px', colors: '#000' }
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
            fontSize: '14px',
            labels: {
                colors: '#000'
            }
        },
        title: {
            text: 'Last 24 Hours Total Flood Items: {{ $grandTotalFloodItems }}',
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
], // pastel tones
    };

    const floodActivityChart = new ApexCharts(document.querySelector("#floodActivityChart"), floodActivityBarOptions);
    floodActivityChart.render();
});


</script>