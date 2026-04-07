@php
    use Carbon\Carbon;

    // Dynamic heading dates
    $startDate = $allSitrep->min('date') ? Carbon::parse($allSitrep->min('date'))->format('j F Y') : 'N/A';
    $endDate = $allSitrep->max('date') ? Carbon::parse($allSitrep->max('date'))->format('j F Y') : 'N/A';

    $groupedHouses = [];
    $groupedRoads = [];
    $groupedBridges = [];

    foreach ($allSitrep as $sitrepData) {
        $provinceName = $sitrepData->province->name;
        $houses = json_decode($sitrepData->houses_livestocks, true);
        $roadsData = json_decode($sitrepData->roads, true);
        $bridgesData = json_decode($sitrepData->bridges, true);

        if (is_array($houses)) {
            foreach ($houses as $districtId => $entry) {
                $district = \App\Models\District::find($districtId);
                $districtName = $district ? $district->name : 'Unknown District';

                $partial = $full = $livestock_perished = 0;

                $entries = isset($entry[0]) ? $entry : [$entry];
                foreach ($entries as $e) {
                    $partial += $e['partial'] ?? 0;
                    $full += $e['full'] ?? 0;
                    $livestock_perished += $e['livestock_perished'] ?? 0;
                }

                $groupedHouses[$provinceName][] = [
                    'district' => $districtName,
                    'full' => $full,
                    'partial' => $partial,
                    'livestock_perished' => $livestock_perished,
                ];
            }
        }

        if (is_array($roadsData)) {
            foreach ($roadsData as $districtId => $roadEntry) {
                $district = \App\Models\District::find($districtId);
                $districtName = $district ? $district->name : 'Unknown District';
                $provinceName = $district && $district->province ? $district->province->name : $provinceName;

                unset($roadEntry['remarks']);

                $groupedRoads[$provinceName][] = [
                    'district' => $districtName,
                    'data' => $roadEntry,
                ];
            }
        }

        if (is_array($bridgesData)) {
            foreach ($bridgesData as $districtId => $bridgeEntry) {
                $district = \App\Models\District::find($districtId);
                $districtName = $district ? $district->name : 'Unknown District';
                $provinceName = $district && $district->province ? $district->province->name : $provinceName;

                unset($bridgeEntry['remarks']);

                $groupedBridges[$provinceName][] = [
                    'district' => $districtName,
                    'data' => $bridgeEntry,
                ];
            }
        }
    }
    
    //Data for Bar Chart for House Damaged
    $provinceCHouseStats = [];
    
    foreach ($groupedHouses as $province => $house) {
        $totalCFull = 0;
        $totalCPartial = 0;
        $totalCLivestock = 0;

        foreach ($house as $entry) {
            $totalCFull += ($entry['full'] ?? 0);
            $totalCPartial += ($entry['partial'] ?? 0);
            $totalCLivestock += ($entry['livestock_perished'] ?? 0);
        }

        $provinceCHouseStats[$province]['full'] = $totalCFull;
        $provinceCHouseStats[$province]['partial'] = $totalCPartial;
        $provinceCHouseStats[$province]['livestock_perished'] = $totalCLivestock;
    }


    // Prepare for chart
    $provinces = array_keys($provinceCHouseStats);
    $partialCData = array_column($provinceCHouseStats, 'partial');
    $fullCData = array_column($provinceCHouseStats, 'full');
    $livestockCData = array_column($provinceCHouseStats, 'livestock_perished');

    $totalCDamaged = array_sum($partialCData) + array_sum($fullCData);
@endphp
<div class="mx-5">
    @if(count($groupedHouses) > 0)
    <h5 class="mb-3 sub-heading-custom"> 
        Cumulative Damages of Infrastructure & Private Properties - (From {{ $startDate }} to {{ $endDate }})
    </h5>
    <div class="row">
        <div class="col-md-6">
            @if((count($fullCData) > 0 &&  array_sum($fullCData) > 0) || (count($partialCData) > 0 && array_sum($partialCData) > 0))
                <div id="HouseCBarChart"></div>
            @endif
        </div>
        <div class="col-md-6">
            @if(count($livestockCData) > 0 &&  array_sum($livestockCData) > 0)
                <div id="livestockCBarChart"></div>
            @endif
        </div>
    </div>
    <table class="table table-bordered">
        <thead class="table-secondary text-center">
            <tr>
                <th rowspan="2">Province</th>
                <th rowspan="2">Roads (KMs)</th>
                <th rowspan="2">Bridges</th>
                <th colspan="3">House Damage</th>
                <th rowspan="2">Livestock Perished</th>
            </tr>
            <tr>
                <th>Full</th>
                <th>Partial</th>
                <th>Total</th>
            </tr>
        </thead>
        <tbody>
            @php
                $provinces = collect(array_merge(
                    array_keys($groupedRoads),
                    array_keys($groupedBridges),
                    array_keys($groupedHouses)
                ))->unique()->values();

                $grand = [
                    'roads' => 0,
                    'bridges' => 0,
                    'full' => 0,
                    'partial' => 0,
                    'livestock' => 0
                ];
            @endphp

            @foreach ($provinces as $province)
                @php
                    // Roads
                    $roadsTotal = 0;
                    if (!empty($groupedRoads[$province])) {
                        foreach ($groupedRoads[$province] as $r) {
                            foreach ($r['data'] as $val) {
                                $roadsTotal += (float) $val;
                            }
                        }
                    }

                    // Bridges
                    $bridgesTotal = 0;
                    if (!empty($groupedBridges[$province])) {
                        foreach ($groupedBridges[$province] as $b) {
                            foreach ($b['data'] as $val) {
                                $bridgesTotal += (float) $val;
                            }
                        }
                    }

                    // Houses
                    $full = $partial = $livestock = 0;
                    if (!empty($groupedHouses[$province])) {
                        foreach ($groupedHouses[$province] as $h) {
                            $full += $h['full'];
                            $partial += $h['partial'];
                            $livestock += $h['livestock_perished'];
                        }
                    }

                    $houseTotal = $full + $partial;

                    // Accumulate grand totals
                    $grand['roads'] += $roadsTotal;
                    $grand['bridges'] += $bridgesTotal;
                    $grand['full'] += $full;
                    $grand['partial'] += $partial;
                    $grand['livestock'] += $livestock;
                @endphp
                <tr>
                    <td><strong>{{ $province }}</strong></td>
                    <td class="text-center">{{ $roadsTotal > 0 ? $roadsTotal : '-' }}</td>
                    <td class="text-center">{{ $bridgesTotal > 0 ? $bridgesTotal : '-' }}</td>
                    <td class="text-center">{{ $full }}</td>
                    <td class="text-center">{{ $partial }}</td>
                    <td class="text-center">{{ $houseTotal }}</td>
                    <td class="text-center">{{ $livestock }}</td>
                </tr>
            @endforeach

            <tr class="grand-total">
                <td><strong>Grand Total</strong></td>
                <td class="text-center"><strong>{{ $grand['roads'] }}</strong></td>
                <td class="text-center"><strong>{{ $grand['bridges'] }}</strong></td>
                <td class="text-center"><strong>{{ $grand['full'] }}</strong></td>
                <td class="text-center"><strong>{{ $grand['partial'] }}</strong></td>
                <td class="text-center"><strong>{{ $grand['full'] + $grand['partial'] }}</strong></td>
                <td class="text-center"><strong>{{ $grand['livestock'] }}</strong></td>
            </tr>
        </tbody>
    </table>
    @endif
</div>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        // House Damaged in Provinces
        const partialCData = {!! json_encode($partialCData) !!};
        const fullCData = {!! json_encode($fullCData) !!};

        const hasCData = Array.isArray(partialCData) && partialCData.some(value => value !== 0);
        const hasCData1 = Array.isArray(fullCData) && fullCData.some(value => value !== 0);
        if(hasCData || hasCData1){
            const barCHouseOptions = {
                chart: {
                    type: 'bar',
                    height: 350,
                    toolbar: { show: false }
                },
                series: [
                    {
                        name: 'Partial',
                        data: {!! json_encode($partialCData) !!}
                    },
                    {
                        name: 'Full',
                        data: {!! json_encode($fullCData) !!}
                    }
                ],
                colors: ['#c5c1f6','#9694ff'], // Blue and Orange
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
                    style: { fontSize: '12px', colors: ['#000'] }
                },
                legend: {
                    position: 'bottom',
                    fontSize: '14px'
                },
                title: {
                    text: 'Cumulative House Damaged',
                    align: 'center',
                    style: {
                        fontSize: '18px',
                        fontWeight: 'bold'
                    }
                }
            };
            const houseCChart = new ApexCharts(document.querySelector("#HouseCBarChart"), barCHouseOptions);
            houseCChart.render();
        }

        // Livestock Damaged in Provinces
        const livestockCData = {!! json_encode($livestockCData) !!};
        const hasCLivestockData = Array.isArray(livestockCData) && livestockCData.some(value => value !== 0);
        if(hasCLivestockData){
            const barLivestockCOptions = {
                chart: {
                    type: 'bar',
                    height: 350,
                    toolbar: { show: false }
                },
                series: [
                    {
                        name: 'Livestock Perished',
                        data: {!! json_encode($livestockCData) !!}
                    }
                ],
                colors: ['#279ffd'], // Blue and Orange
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
                    style: { fontSize: '12px', colors: ['#000'] }
                },
                legend: {
                    position: 'bottom',
                    fontSize: '14px'
                },
                title: {
                    text: 'Livestock Perished',
                    align: 'center',
                    style: {
                        fontSize: '18px',
                        fontWeight: 'bold'
                    }
                }
            };
            const livetockCChart = new ApexCharts(document.querySelector("#livestockCBarChart"), barLivestockCOptions);
            livetockCChart.render();
        }
    });
</script>