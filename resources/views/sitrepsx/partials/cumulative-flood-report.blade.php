@php
    use Carbon\Carbon;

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

<div class="mx-5">
    @if(count($groupedFlood) > 0)
        <h6 class="mb-3"> 
            <span class="text-decoration-underline">
                Cumulative Flood Relief Activities - (From {{ $startDate }} to {{ $endDate }})
            </span>
        </h6>
        <div class="row floodChrt">
            @if(array_sum($restructuredCSeries) > 0)
                <div id="floodActivityCChart"></div>
            @endif
        </div>
        <table class="table table-bordered">
            <thead class="table-secondary text-center">
                <tr>
                    <th>Province / Region</th>
                    @foreach ($floodReliefActivities as $activity)
                        <th>{{ $activity->name }}</th>
                    @endforeach
                    <th>Total</th>
                </tr>
            </thead>
            <tbody>
                @forelse($groupedFlood as $province => $activities)
                    @php $provinceTotal = 0; @endphp
                    <tr>
                        <td><strong>{{ $province }}</strong></td>
                        @foreach ($floodReliefActivities as $activity)
                            @php
                                $value = $activities[$activity->id] ?? 0;
                                $provinceTotal += $value;
                                $grandTotals[$activity->id] += $value;
                            @endphp
                            <td class="text-center">{{ $value > 0 ? $value : '-' }}</td>
                        @endforeach
                        <td class="text-center"><strong>{{ $provinceTotal }}</strong></td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ 2 + count($floodReliefActivities) }}" class="text-center text-muted">
                            No data available for selected date range.
                        </td>
                    </tr>
                @endforelse

                {{-- Grand Total Row --}}
                <tr class="grand-total">
                    <td><strong>Grand Total</strong></td>
                    @php $grandTotal = 0; @endphp
                    @foreach ($floodReliefActivities as $activity)
                        @php $grandTotal += $grandTotals[$activity->id]; @endphp
                        <td class="text-center"><strong>{{ $grandTotals[$activity->id] }}</strong></td>
                    @endforeach
                    <td class="text-center"><strong>{{ $grandTotal }}</strong></td>
                </tr>
            </tbody>
        </table>
    @endif
</div>
<script>
    document.addEventListener('DOMContentLoaded', function () {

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
                text: 'Total Flood Items: {{ $grandTotalCFloodItems }}',
                align: 'center',
                style: {
                    fontSize: '18px',
                    fontWeight: 'bold',
                    color: '#000'
                }
            },
            colors: ['#FF5733', '#FFC300', '#28B463', '#3498DB', '#9B59B6', '#17A589', '#E67E22']
        };
        const floodActivityCChart = new ApexCharts(document.querySelector("#floodActivityCChart"), floodActivityCBarOptions);
        floodActivityCChart.render();
    })
</script>