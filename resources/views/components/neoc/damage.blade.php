@php
    use Carbon\Carbon;

    $provinceStats = [];
    $provinceRoadTotals = [];
    $provinceBridgeTotals = [];
    $grandTotals = [];

    foreach ($sitrep as $sitrepData) {
        $province = $sitrepData->province->name;

        // Init
        if (!isset($provinceStats[$province])) {
            $provinceStats[$province] = [
                'partial' => 0,
                'full' => 0,
                'livestock' => 0,
            ];
        }

        // House damage & livestock
        $houses = json_decode($sitrepData->houses_livestocks, true);
        if (is_array($houses)) {
            foreach ($houses as $entry) {
                $entries = isset($entry[0]) ? $entry : [$entry];
                foreach ($entries as $e) {
                    $provinceStats[$province]['partial'] += (int) ($e['partial'] ?? 0);
                    $provinceStats[$province]['full'] += (int) ($e['full'] ?? 0);
                    $provinceStats[$province]['livestock'] += (int) ($e['livestock_perished'] ?? 0);
                }
            }
        }

        // Roads
        $roadsData = json_decode($sitrepData->roads, true);
        if (is_array($roadsData)) {
            foreach ($roadsData as $entry) {
                $remarks = $entry['remarks'] ?? '';
                unset($entry['remarks']);
                foreach ($entry as $roadId => $val) {
                    $provinceRoadTotals[$province][$roadId] = ($provinceRoadTotals[$province][$roadId] ?? 0) + (int)$val;
                    $grandTotals['roads'][$roadId] = ($grandTotals['roads'][$roadId] ?? 0) + (int)$val;
                }
            }
        }

        // Bridges
        $bridgesData = json_decode($sitrepData->bridges, true);
        if (is_array($bridgesData)) {
            foreach ($bridgesData as $entry) {
                $remarks = $entry['remarks'] ?? '';
                unset($entry['remarks']);
                foreach ($entry as $bridgeId => $val) {
                    $provinceBridgeTotals[$province][$bridgeId] = ($provinceBridgeTotals[$province][$bridgeId] ?? 0) + (int)$val;
                    $grandTotals['bridges'][$bridgeId] = ($grandTotals['bridges'][$bridgeId] ?? 0) + (int)$val;
                }
            }
        }
    }

    $groupedHouses = [];

    foreach ($allSitrep as $sitrepData) {
        $provinceName = $sitrepData->province->name;
        $houses = json_decode($sitrepData->houses_livestocks, true);

        if (is_array($houses)) {
            foreach ($houses as $districtId => $entry) {
                $partial = $full = $livestock_perished = 0;

                $entries = isset($entry[0]) ? $entry : [$entry];
                foreach ($entries as $e) {
                    $partial += $e['partial'] ?? 0;
                    $full += $e['full'] ?? 0;
                    $livestock_perished += $e['livestock_perished'] ?? 0;
                }

                // Initialize province entry if not set
                if (!isset($groupedHouses[$provinceName])) {
                    $groupedHouses[$provinceName] = [
                        'full' => 0,
                        'partial' => 0,
                        'livestock_perished' => 0,
                    ];
                }

                // Accumulate values
                $groupedHouses[$provinceName]['full'] += $full;
                $groupedHouses[$provinceName]['partial'] += $partial;
                $groupedHouses[$provinceName]['livestock_perished'] += $livestock_perished;
            }
        }
    }


   $provincesLast = array_values(array_keys($provinceStats));

    $partialData = array_values(array_map(function($p) {
        return $p['partial'] ?? 0;
    }, $provinceStats));

    $fullData = array_values(array_map(function($p) {
        return $p['full'] ?? 0;
    }, $provinceStats));

    $totalHouseDamage = array_sum($partialData) + array_sum($fullData);

    // Cumulative Bar Chart
    
    $provinces = array_keys($groupedHouses);

    $partialCData = [];
    $fullCData = [];
    $totalCDamaged = 0;

    foreach ($groupedHouses as $province => $data) {
        $partial = (int) ($data['partial'] ?? 0);
        $full = (int) ($data['full'] ?? 0);
        $partialCData[] = $partial;
        $fullCData[] = $full;
        $totalCDamaged += $partial + $full;
    }

@endphp


<div class="page-content ">
    <section class="row">
        <div class="col-md-12">
        
            <div class="container-fluid">
                <div class="row g-4">
                    <!-- House, Roads, Bridge, Livestock -->
                    <div class="col-md-6 mt-0" style="display:none;">
                        <hr>
                        <div class="card p-3 bg-white ">


                            <div class="loss-summary col-md-12">
                                <div class="loss-icon">
                                    <img class="head_img house" src="{{ asset('/mazer/static/images/icons/4.png') }}" alt="">
                                </div>
                                <div class="loss-content">
                                    <h3 class="loss-title">Damages 
                                        @if(request('to_date'))
                                            
                                        @else
                                            -  Last 6 Hours
                                        @endif
                                    </h3>
                                    <div class="loss-date">{{Carbon::parse($lastSitrep?->date)->format('j F Y')}}</div>
                                    <div class="loss-details4">
                                        <span><img class="inner_img" src="{{ asset('/mazer/static/images/icons/house.png') }}" alt=""> Houses: <strong id="last-house"></strong></span>
                                        <span><img class="inner_img" src="{{ asset('/mazer/static/images/icons/5.png') }}" alt=""> Livestock: <strong id="last-livestock"></strong></span>
                                    </div>
                                </div>
                            </div>


                            
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-12">
                                        <div id="houseDamageChart" class="mb-2"></div>
                                            @php 
                                                // Totals
                                                $grand = [
                                                    'partial' => 0,
                                                    'full' => 0,
                                                    'total' => 0,
                                                    'livestock' => 0
                                                    //'roads' => 0,
                                                    //'bridges' => 0
                                                ];
                                                $grandLastHouse = 0;
                                                $grandLastLivestock = 0;
                                            @endphp
                                        <div class="row">
                                            <div class="col-md-8">
                                                <table class="table table-bordered">
                                                    <thead class="table-secondary text-center">
                                                        <tr>
                                                            <th rowspan="2" class="vl">Province</th>
                                                            <th colspan="3">House Damage</th>
                                                            <!-- <th colspan="{{ count($bridges) }}">Bridges</th>
                                                            <th colspan="{{ count($roads) }}">Roads</th> -->
                                                            <th rowspan="2">Livestock</th>
                                                        </tr>
                                                        <tr>
                                                            <th>Partial</th>
                                                            <th>Full</th>
                                                            <th>Total</th>
                                                            <!-- @foreach($bridges as $bridge)
                                                                <th>{{ $bridge->name }}</th>
                                                            @endforeach
                                                            @foreach($roads as $road)
                                                                <th>{{ $road->name }}</th>
                                                            @endforeach -->
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        @foreach($provinceStats as $province => $data)
                                                            @php
                                                                $total = $data['partial'] + $data['full'];
                                                            @endphp
                                                            @php
                                                               $provinceClass = strtolower(str_replace([' ', '&'], ['-', ''], $province));
                                                            @endphp
        
                                                            <tr class="total province-{{ $provinceClass }}">
                                                                <td><strong>{{ $province }}</strong></td>
                                                                <td>{{ $data['partial'] }}</td>
                                                                <td>{{ $data['full'] }}</td>
                                                                <td><strong>{{ $total }}</strong></td>
        
                                                                <!-- {{-- Bridge columns --}}
                                                                @foreach($bridges as $bridge)
                                                                    <td>
                                                                        {{ $provinceBridgeTotals[$province][$bridge->id] ?? '-' }}
                                                                    </td>
                                                                @endforeach
        
                                                                {{-- Road columns --}}
                                                                @foreach($roads as $road)
                                                                    <td>
                                                                        {{ $provinceRoadTotals[$province][$road->id] ?? '-' }}
                                                                    </td>
                                                                @endforeach -->
        
                                                                <td>{{ $data['livestock'] }}</td>
                                                            </tr>
                                                        @endforeach
        
                                                        {{-- Grand total row --}}
                                                        @php
                                                            $grandPartial = array_sum(array_column($provinceStats, 'partial'));
                                                            $grandFull = array_sum(array_column($provinceStats, 'full'));
                                                            $grandLivestock = array_sum(array_column($provinceStats, 'livestock'));
                                                            $grandLastHouse = $grandPartial + $grandFull;
                                                            $grandLastLivestock = $grandLivestock;
                                                        @endphp
                                                        <tr class="grand-total">
                                                            <td><strong>Grand Total</strong></td>
                                                            <td><strong>{{ $grandPartial }}</strong></td>
                                                            <td><strong>{{ $grandFull }}</strong></td>
                                                            <td><strong>{{ $grandPartial + $grandFull }}</strong></td>
        
                                                            <!-- @foreach($bridges as $bridge)
                                                                <td><strong>{{ $grandTotals['bridges'][$bridge->id] ?? '-' }}</strong></td>
                                                            @endforeach
                                                            @foreach($roads as $road)
                                                                <td><strong>{{ $grandTotals['roads'][$road->id] ?? '-' }}</strong></td>
                                                            @endforeach -->
        
                                                            <td><strong>{{ $grandLivestock }}</strong></td>
                                                        </tr>
                                                    </tbody>
                                                </table>
                                            </div>
                                            <div class="col-md-4">
                                                <div class="card">
                                                    <div class="card-content injuried-card-content">
                                                        <div class="card-body map-card-injuried">
                                                            <h4 class="card-title">Damages Zonation</h4>
                                                        </div>
                                                        <img 
                                                            class="img-fluid w-100 border open-modal-image" 
                                                            src="{{ asset('mazer') }}/static/images/map-pak.png" 
                                                            alt="Damage Map"
                                                            data-type="house" 
                                                            map-type="house"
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

                        </div>
                    </div>
                    <!-- House, Roads, Bridge, Livestock Cumulative -->
                    <!-- <div class="col-md-6 right-section mt-0"> -->
                    <div class="col-md-10 offset-md-1">
                        <hr>
                        <div class="card p-3 bg-white ">

                            <div class="loss-summary2 col-md-12">
                                <div class="loss-icon">
                                    <img class="head_img" src="{{ asset('/mazer/static/images/icons/3.png') }}" alt="">
                                </div>
                                <div class="loss-content">
                                    <h3 class="loss-title">Damages - Cumulative</h3>
                                    <div class="loss-date">{{Carbon::parse($allSitrep->min('date'))->format('j F Y')}} to {{Carbon::parse($allSitrep->max('date'))->format('j F Y')}}</div>
                                    <div class="loss-details3">
                                         <span><img class="inner_img" src="{{ asset('/mazer/static/images/icons/house.png') }}" alt=""> Houses: <strong id="cum-house"></strong></span>
                                        
                                        <span><img class="inner_img" src="{{ asset('/mazer/static/images/icons/5.png') }}" alt=""> Livestock: <strong id="cum-livestock"></strong></span>
                                    </div>
                                </div>
                            </div>                    



                           
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-12">
                                        <div id="cumBarChart" class="mb-2"></div>
                                            @php
                                                $grandPartial = $grandFull = $grandLivestock = $grandCumHouse =  $grandCumLivestock = 0;
                                            @endphp
                                        <div class="row">
                                            <div class="col-md-8">
                                                <table class="table table-bordered">
                                                    <thead class="table-secondary text-center">
                                                        <tr>
                                                            <th rowspan="2" class="vl">Province</th>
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
                                                        @forelse($groupedHouses as $province => $data)
                                                            @php
                                                                $total = ($data['partial'] ?? 0) + ($data['full'] ?? 0);
                                                                $grandPartial += $data['partial'] ?? 0;
                                                                $grandFull += $data['full'] ?? 0;
                                                                $grandLivestock += $data['livestock_perished'] ?? 0;
                                                                $grandCumHouse = $grandPartial + $grandFull;
                                                                $grandCumLivestock = $grandLivestock;
                                                                $provinceClass = strtolower(str_replace([' ', '&'], ['-', ''], $province));
                                                            @endphp
                                                            
                                                            <tr class="total province-{{ $provinceClass }}">
                                                                <td><strong>{{ $province }}</strong></td>
                                                                <td class="text-center">{{ $data['partial'] ?? 0 }}</td>
                                                                <td class="text-center">{{ $data['full'] ?? 0 }}</td>
                                                                <td class="text-center"><strong>{{ $total }}</storng></td>
                                                                <td class="text-center">{{ $data['livestock_perished'] ?? 0 }}</td>
                                                            </tr>
                                                        @empty
                                                            <tr>
                                                                <td colspan="5" class="text-center text-muted">No data available.</td>
                                                            </tr>
                                                        @endforelse

                                                        {{-- Grand Total --}}
                                                        <tr class="grand-total">
                                                            <td><strong>Grand Total</strong></td>
                                                            <td class="text-center"><strong>{{ $grandPartial }}</strong></td>
                                                            <td class="text-center"><strong>{{ $grandFull }}</strong></td>
                                                            <td class="text-center"><strong>{{ $grandPartial + $grandFull }}</strong></td>
                                                            <td class="text-center"><strong>{{ $grandLivestock }}</strong></td>
                                                        </tr>
                                                    </tbody>
                                                </table>

                                            </div>
                                            <div class="col-md-4">
                                                <div class="card">
                                                     <div class="card-body map-card text-center" style="width:65%; height:auto; display:block; margin:0 auto;background: #fbabaa">
                                                            <h4 class="card-title">Damages Zonation</h4>
                                                        <img 
                                                            class="img-fluid w-100 border open-modal-image" 
                                                            src="{{ asset('mazer') }}/static/images/map-pak.png" 
                                                            alt="Damage Map"
                                                            data-type="house" 
                                                            map-type="Chouse"
                                                            date-from="{{ \Carbon\Carbon::parse($allSitrep->min('date'))->format('Y-m-d') }}"
                                                            date-to="{{ \Carbon\Carbon::parse($allSitrep->max('date'))->format('Y-m-d') }}"
                                                             style="cursor: pointer; width:100%; height:auto; display:block; margin:0 auto;"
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
            </div>
        </div>
    </section>
</div>
<script>
   document.addEventListener('DOMContentLoaded', function () {
        const grandLastHouse = @json($grandLastHouse);
        const grandLastLivestock = @json($grandLastLivestock);
        $('#last-house').text(grandLastHouse)
        $('#last-livestock').text(grandLastLivestock)
        const grandCumHouse = @json($grandCumHouse );
        const grandCumLivestock  = @json($grandCumLivestock );
        $('#cum-house').text(grandCumHouse)
        $('#cum-livestock').text(grandCumLivestock )


        const houseChartOptions = {
            chart: {
                type: 'bar',
                height: 400,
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
            colors: ['#26a0fc','#ff7976'], // Partial = Yellow, Full = Red
            xaxis: {
                categories: {!! json_encode($provincesLast) !!},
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
                    columnWidth: '50%',
                    endingShape: 'flat',
                    dataLabels: {
                      position: 'top', // top, center, bottom
                    },
                }
            },
            dataLabels: {
                enabled: true,
                offsetY: -20,
                style: { fontSize: '14px', colors: ['#000'] }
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
            }
        };

        const houseChart = new ApexCharts(document.querySelector("#houseDamageChart"), houseChartOptions);
        houseChart.render();
         // House Damaged in Provinces Cumulative
        const barCHouseOptions = {
            chart: {
                type: 'bar',
                height: 400,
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
            colors: ['#26a0fc','#ff7976'], // Yellow and Red
            xaxis: {
                categories: {!! json_encode($provinces) !!},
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
                    columnWidth: '55%',
                    endingShape: 'flat',
                    dataLabels: {
                      position: 'top', // top, center, bottom
                    }
                }
            },
            dataLabels: {
                enabled: true,
                offsetY: -20,
                style: { fontSize: '14px', colors: ['#000'] }
            },
            legend: {
                position: 'bottom',
                fontSize: '14px'
            },
            title: {
                text: 'Cumulative Province-wise Details',
                align: 'center',
                style: {
                    fontSize: '18px',
                    fontWeight: 'bold'
                }
            }
        };

        const provinceCumChart = new ApexCharts(document.querySelector("#cumBarChart"), barCHouseOptions);
        provinceCumChart.render();

   })
</script>