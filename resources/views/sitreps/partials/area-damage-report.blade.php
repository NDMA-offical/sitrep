{{-- Date Filter Form --}}
@php
    $groupedAreas = [];
    
    foreach ($sitrep as $sitrepData) {
        $provinceName = $sitrepData->province->name;
        $areas = json_decode($sitrepData->area, true);

        if (is_array($areas)) {
            foreach ($areas as $districtId => $areaEntry) {
                $district = \App\Models\District::find($districtId);
                $districtName = $district ? $district->name : 'Unknown District';
                $provinceName = $district && $district->province ? $district->province->name : 'Unknown Province';

                $remarks = $areaEntry['remarks'] ?? '-';
                unset($areaEntry['remarks']); // remove remarks so only road IDs remain

                $groupedAreas[$provinceName][] = [
                    'district' => $districtName,
                    'data' => $areaEntry,
                ];
            }
        }
    }

@endphp
<div class="row">
    <div class="col-md-8">
        @if((count($fullData) > 0 &&  array_sum($fullData) > 0) || (count($partialData) > 0 && array_sum($partialData) > 0))
            <div id="HouseBarChart"></div>
        @endif
    </div>
    
    <div class="col-md-8">
        @if(count($livestockData) > 0 && array_sum($livestockData) > 0)
            <div id="livestockBarChart"></div>
        @endif
    </div>
</div>
<div class="mx-5">
    <h5 class="sub-heading-custom">Houses Damage and Livestock</h5>
    @if(count($groupedHouses) > 0)
        <table class="table table-bordered">
            <thead class="table-secondary text-center">
                <tr>
                    <th rowspan="2">Province</th>
                    <th rowspan="2">District</th>
                    <th colspan="3">House Damage</th>
                    <th rowspan="2">Livestock</th>
                </tr>
                <tr>
                    <th>Partial</th>
                    <th>Full</th>
                    <th>Total</th>
                </tr>
            </thead>
            <tbody>
                @php
                    $grandPartial = $grandFull = $grandLivestock = 0;
                @endphp
                @forelse($groupedHouses as $province => $districts)
                    @php
                        $rowspan = count($districts); $first = true; 
                        $totalPartial = $totalFull = $totalLivestock = 0;
                    @endphp
                    @foreach($districts as $data)
                    <tr>
                        @if($first)
                            <td rowspan="{{ $rowspan }}"><strong>{{ $province }}</strong></td>
                            @php $first = false; @endphp
                        @endif
                        <td>{{ $data['district'] }}</td>
                        <td class="text-center">{{ $data['partial'] }}</td>
                        <td class="text-center">{{ $data['full'] }}</td>
                        <td class="text-center">{{ $data['partial'] + $data['full'] }}</td>
                        <td class="text-center">{{ $data['livestock_perished'] }}</td>
                    </tr>
                    @php
                        $showProvince = false;
                        $totalPartial += $data['partial'];
                        $totalFull += $data['full'];
                        $totalLivestock += $data['livestock_perished'];

                        $grandPartial += $data['partial'];
                        $grandFull += $data['full'];
                        $grandLivestock += $data['livestock_perished'];
                    @endphp
                    @endforeach
                    {{-- Province Total Row --}}
                    <tr class="total">
                        <td></td>
                        <td><strong>Total</strong></td>
                        <td class="count"><strong>{{ $totalPartial }}</strong></td>
                        <td class="count"><strong>{{ $totalFull }}</strong></td>
                        <td class="count"><strong>{{ $totalPartial + $totalFull }}</strong></td>
                        <td class="count"><strong>{{ $totalLivestock }}</strong></td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center text-muted">N/A</td>
                    </tr>
                @endforelse
                {{-- Grand Total Row --}}
                <tr class="grand-total">
                    <td colspan='2'><strong>Grand Total</strong></td>
                    <td class="count"><strong>{{ $grandPartial }}</strong></td>
                    <td class="count"><strong>{{ $grandFull }}</strong></td>
                    <td class="count"><strong>{{ $grandPartial + $grandFull }}</strong></td>
                    <td class="count"><strong>{{ $grandLivestock }}</strong></td>
                </tr>
            </tbody>
        </table>
    @endif
    @if((isset($sitrep[0]->houses_livestock_remarks) && $sitrep[0]->houses_livestock_remarks) || count($groupedHouses) > 0)
        <p class="text-dark"><strong>{!! $sitrep[0]->houses_livestock_remarks !!}</strong></p>
    @else
        <p class="text-dark mx-3"><strong>NTR</strong></p>
    @endif
    <h5 class="mt-4" class="sub-heading-custom">Roads Damaged</h5>
    @if(count($groupedRoads) > 0)
        <table class="table table-bordered">
            <thead class="table-secondary">
                <tr>
                    <th rowspan="2">Province</th>
                    <th rowspan="2">District</th>
                    <th colspan="{{ $roads->count() }}" class="text-center">Roads / Tracks</th>
                </tr>
                <tr>
                    @foreach ($roads as $road)
                        <th>{{ $road->name }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @php
                    // Initialize grand totals
                    $grandTotals = [];

                    foreach ($roads as $road) {
                        $grandTotals[$road->id] = 0;
                    }

                @endphp

                @forelse($groupedRoads as $province => $districts)
                    @php
                        $showProvince = true;

                        // Province-wise totals
                        $provinceTotals = [];
                        foreach ($roads as $road) {
                            $provinceTotals[$road->id] = 0;
                        }
                    @endphp

                    @foreach($districts as $data)
                        <tr>
                            <td><strong>{{ $showProvince ? $province : '' }}</strong></td>
                            <td>{{ $data['district'] ?? '-' }}</td>

                            @foreach ($roads as $road)
                                @php
                                    $value = $data['data'][$road->id] ?? '';
                                    if (is_numeric($value)) {
                                        $provinceTotals[$road->id] = ($provinceTotals[$road->id] ?? 0) + (float) $value;
                                        $grandTotals[$road->id] = ($grandTotals[$road->id] ?? 0) + (float) $value;
                                    }
                                @endphp
                                <td class="count">{{ $value ?: '-' }}</td>
                            @endforeach

                        </tr>
                        @php $showProvince = false; @endphp
                    @endforeach
                    {{-- Province Total Row --}}
                    <tr class="total">
                        <td></td>
                        <td><strong>Total</strong></td>
                        @foreach ($roads as $road)
                            <td class="abc-{{$road->id}} count"><strong>{{ $provinceTotals[$road->id]> 0 ? $provinceTotals[$road->id] : '-' }}</strong></td>
                        @endforeach
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ 2 + count($roads) }}" class="text-center text-muted">
                        N/A
                        </td>
                    </tr>
                @endforelse

                {{-- Grand Total Row --}}
                @if(count($groupedRoads))
                    <tr class="grand-total">
                        <td colspan="2"><strong>Grand Total</strong></td>
                        @foreach ($roads as $road)
                            <td class="count"><strong>{{ $grandTotals[$road->id] > 0 ? $grandTotals[$road->id] : '-' }}</strong></td>
                        @endforeach
                    </tr>
                @endif
            </tbody>
        </table>
    @endif
    @if((isset($sitrep[0]->road_remarks) && $sitrep[0]->road_remarks) || count($groupedRoads) > 0)
        <p class="text-dark"><strong>{!! $sitrep[0]->road_remarks !!}</strong></p>
    @else
        <p class="text-dark mx-3"><strong>NTR</strong></p>
    @endif
    <h5 class="mt-4" class="sub-heading-custom">Bridges Damaged</h5>
    @if(count($groupedBridges) > 0)
        <table class="table table-bordered">
            <thead class="table-secondary">
                <tr>
                    <th rowspan="2">Province</th>
                    <th rowspan="2">District</th>
                    <th colspan="{{ $bridges->count() }}" class="text-center">Bridges</th>
                </tr>
                <tr>
                    @foreach ($bridges as $bridge)
                        <th>{{ $bridge->name }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @php
                    // Initialize grand totals
                    $grandTotals = [];

                    foreach ($bridges as $bridge) {
                        $grandTotals[$bridge->id] = 0;
                    }
                @endphp

                @forelse($groupedBridges as $province => $districts)
                    @php
                        $showProvince = true;

                        // Province-wise totals
                        $provinceTotals = [];
                        foreach ($bridges as $bridge) {
                            $provinceTotals[$bridge->id] = 0;
                        }
                    @endphp

                    @foreach($districts as $data)
                        <tr>
                            <td><strong>{{ $showProvince ? $province : '' }}</strong></td>
                            <td>{{ $data['district'] ?? '-' }}</td>

                            @foreach ($bridges as $bridge)
                                @php
                                    $value = $data['data'][$bridge->id] ?? '';
                                    $provinceTotals[$bridge->id] += (float) $value;
                                    $grandTotals[$bridge->id] += (float) $value;
                                @endphp
                                <td class="count">{{ $value ?: '-' }}</td>
                            @endforeach
                        </tr>
                        @php $showProvince = false; @endphp
                    @endforeach
                    {{-- Province Total Row --}}
                    <tr class="total">
                        <td></td>
                        <td><strong>Total</strong></td>
                        @foreach ($bridges as $bridge)
                            <td class="abc-{{$bridge->id}} count"><strong>{{ $provinceTotals[$bridge->id] > 0 ?  $provinceTotals[$bridge->id] : '-'}}</strong></td>
                            @endforeach
                        </tr>
                @empty
                <tr>
                    <td colspan="{{ 2 + count($bridges) }}" class="text-center text-muted">
                        N/A
                    </td>
                </tr>
                @endforelse

                {{-- Grand Total Row --}}
                @if(count($groupedBridges))
                <tr class="grand-total">
                        <td colspan="2"><strong>Total</strong></td>
                        @foreach ($bridges as $bridge)
                            <td class="count"><strong>{{ $grandTotals[$bridge->id] > 0 ? $grandTotals[$bridge->id] : '-' }}</strong></td>
                        @endforeach
                    </tr>
                @endif
            </tbody>

        </table>
    @endif
    
    @if((isset($sitrep[0]->bridge_remarks) && $sitrep[0]->bridge_remarks) || count($groupedBridges) > 0)
        <p class="text-dark"><strong>{!! $sitrep[0]->bridge_remarks !!}</strong></p>
    @else
        <p class="text-dark mx-3"><strong>NTR</strong></p>
    @endif

</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const partialData = {!! json_encode($partialData) !!};
        const fullData = {!! json_encode($fullData) !!};

        const hasData = Array.isArray(partialData) && partialData.some(value => value !== 0);
        const hasData1 = Array.isArray(fullData) && fullData.some(value => value !== 0);

        if (hasData || hasData1) {
            // House Damaged in Provinces
            const barHouseOptions = {
                chart: {
                    type: 'bar',
                    height: 350,
                    toolbar: { show: false }
                },
                series: [
                    {
                        name: 'Partial',
                        data: {!! json_encode($partialData) !!}
                    },
                    {
                        name: 'Full',
                        data: {!! json_encode($fullData) !!}
                    }
                ],
                colors: [ '#c5c1f6','#9694ff'], // Blue and Orange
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
                    text: 'House Damaged',
                    align: 'center',
                    style: {
                        fontSize: '18px',
                        fontWeight: 'bold'
                    }
                }
            };
            const houseChart = new ApexCharts(document.querySelector("#HouseBarChart"), barHouseOptions);
            houseChart.render();
        }
        const livestockData = {!! json_encode($livestockData) !!};
        const hasLivestockData = Array.isArray(livestockData) && livestockData.some(value => value !== 0);
        if(hasLivestockData){
            const barLivestockOptions = {
                chart: {
                    type: 'bar',
                    height: 350,
                    toolbar: { show: false }
                },
                series: [
                    {
                        name: 'Livestock Perished',
                        data: {!! json_encode($livestockData) !!}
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
            const livetockChart = new ApexCharts(document.querySelector("#livestockBarChart"), barLivestockOptions);
            livetockChart.render();
            // Livestock Damaged in Provinces
        }
    })
</script>