@php
    use Carbon\Carbon;
    $singleRoads = [];
    $singleBridges = [];
    
    foreach ($sitrep as $sitrepData) {
        $provinceName = $sitrepData->province->name;
        $roadsSData = json_decode($sitrepData->roads, true);
        $bridgesSData = json_decode($sitrepData->bridges, true);

        if (is_array($roadsSData)) {
            foreach ($roadsSData as $districtId => $roadEntry) {
                $district = \App\Models\District::find($districtId);
                $districtName = $district ? $district->name : 'Unknown District';
                $provinceName = $district && $district->province ? $district->province->name : 'Unknown Province';

                $remarks = $roadEntry['remarks'] ?? '-';
                unset($roadEntry['remarks']); // remove remarks so only road IDs remain

                $singleRoads[$provinceName][] = [
                    'district' => $districtName,
                    'data' => $roadEntry, // keys = road_id, values = road info
                    'remarks' => $remarks
                ];
            }
        }
        if (is_array($bridgesSData)) {
            foreach ($bridgesSData as $districtId => $bridgeEntry) {
                $district = \App\Models\District::find($districtId);
                $districtName = $district ? $district->name : 'Unknown District';
                $provinceName = $district && $district->province ? $district->province->name : 'Unknown Province';

                $remarks = $bridgeEntry['remarks'] ?? '-';
                unset($bridgeEntry['remarks']); // remove remarks so only bridge IDs remain

                $singleBridges[$provinceName][] = [
                    'district' => $districtName,
                    'data' => $bridgeEntry,
                    'remarks' => $remarks
                ];
            }
        }
    }


   
    // Cumulative Data
    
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
    $totalCLiveStock = 0;
    // Aggregate data
    foreach ($groupedHouses as $province => $house) {
        $totalCFull = 0;
        $totalCPartial = 0;
        $totalCLivestock = 0;
        foreach ($house as $entry) {
            $totalCFull += ($entry['full'] ?? 0);
            $totalCPartial += ($entry['partial'] ?? 0);
            $totalCLivestock += ($entry['livestock_perished'] ?? 0);
            $totalCLiveStock += $totalCLivestock;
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


<div class="page-content ">
    <section class="row">
        <div class="col-md-12">
        
            <div class="container-fluid">
                <div class="row g-4">
                    <!-- House, Roads, Bridge, Livestock -->
                    <div class="col-md-6 mt-0">
                        <hr>
                        <div class="card p-3 bg-white ">


                            <div class="loss-summary col-md-12">
                                <div class="loss-icon">
                                    <img class="head_img" src="{{ asset('/mazer/static/images/icons/road.png') }}" alt="">
                                </div>
                                <div class="loss-content">
                                    <h3 class="loss-title">Roads & Bridges Damages</h3>
                                    <div class="loss-date">
                                        @if(request('to_date'))
                                            {{Carbon::parse($sitrep->min('date'))->format('j F Y')}} to {{Carbon::parse($sitrep->max('date'))->format('j F Y')}}
                                        @else
                                            {{Carbon::parse($lastSitrep?->date)->format('j F Y')}}
                                        @endif
                                    </div>
                                    <div class="loss-details4">
                                        <span>Roads (km): <strong id="last-roads"></strong></span>
                                        <span>Bridges: <strong id="last-bridges"></strong></span>
                                    </div>
                                </div>
                            </div>


                            
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-12">
                                        <div id="roadDamageChart" class="mb-2"></div>
                                        <div class="row">
                                            <div class="col-md-8">
                                                <table class="table table-bordered">
                                                    <thead class="table-secondary text-center">
                                                        <tr>
                                                            <th rowspan="2">Province</th>
                                                            <th rowspan="2">Roads (km)</th>
                                                            <th rowspan="2">Bridges</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        @php
                                                            $grandRoadTotal = 0;
                                                            $grandBridgeTotal = 0;
                                                            $bridgeTotals = [];
                                                            $roadTotals = [];
                                                            $provinceNames = [];
                                                            $grand = [
                                                                'roads' => 0,
                                                                'bridges' => 0,
                                                            ];
                                                        @endphp

                                                        @foreach ($provinces as $province)
                                                            @php
                                                                // Calculate total roads for this province
                                                                $roadsTotal = 0;
                                                                if (!empty($singleRoads[$province])) {
                                                                    foreach ($singleRoads[$province] as $r) {
                                                                        foreach ($r['data'] as $val) {
                                                                            $roadsTotal += (float) $val;
                                                                        }
                                                                    }
                                                                }

                                                                // Calculate total bridges for this province
                                                                $bridgesTotal = 0;
                                                                if (!empty($singleBridges[$province])) {
                                                                    foreach ($singleBridges[$province] as $b) {
                                                                        foreach ($b['data'] as $val) {
                                                                            $bridgesTotal += (float) $val;
                                                                        }
                                                                    }
                                                                }

                                                                // Accumulate grand totals
                                                                $grand['roads'] += $roadsTotal;
                                                                $grand['bridges'] += $bridgesTotal;
                                                                $grandRoadTotal += $roadsTotal;
                                                                $grandBridgeTotal += $bridgesTotal;
                                                                $provinceNames[] = $province;
                                                                $roadTotals[] = round($roadsTotal,2);
                                                                $bridgeTotals[] = round($bridgesTotal,2);
                                                            
                                                               $provinceClass = strtolower(str_replace([' ', '&'], ['-', ''], $province));
                                                            @endphp
        
                                                            <tr class="total province-{{ $provinceClass }}">
                                                                <td><strong>{{ $province }}</strong></td>
                                                                <td class="text-center">{{ $roadsTotal > 0 ? $roadsTotal : '-' }}</td>
                                                                <td class="text-center">{{ $bridgesTotal > 0 ? $bridgesTotal : '-' }}</td>
                                                            </tr>
                                                        @endforeach

                                                        <tr class="grand-total">
                                                            <td><strong>Grand Total</strong></td>
                                                            <td><strong>{{ $grand['roads'] }}</strong></td>
                                                            <td><strong>{{ $grand['bridges'] }}</strong></td>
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
                                                            data-type="road" 
                                                            map-type="road"
                                                            date-from="{{ Carbon::parse($sitrep->min('date'))->format('j F Y') }}"
                                                            date-to="{{ Carbon::parse($sitrep->max('date'))->format('j F Y') }}"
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
                    <div class="col-md-6 right-section mt-0">
                        <hr>
                        <div class="card p-3 bg-white ">

                            <div class="loss-summary2 col-md-12">
                                <div class="loss-icon">
                                    <img class="head_img" src="{{ asset('/mazer/static/images/icons/road1.png') }}" alt="">
                                </div>
                                <div class="loss-content">
                                    <h3 class="loss-title">Roads & Bridges Damages - Cumulative</h3>
                                    <div class="loss-date">{{Carbon::parse($allSitrep->min('date'))->format('j F Y')}} to {{Carbon::parse($allSitrep->max('date'))->format('j F Y')}}</div>
                                    <div class="loss-details3">
                                         <span>Roads (km): <strong id="cum-roads"></strong></span>
                                        
                                        <span>Bridges: <strong id="cum-bridges"></strong></span>
                                    </div>
                                </div>
                            </div>                    
                           
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-12 p-0">
                                        <div id="cumBarRoadChart" class="mb-2"></div>
                                        <div class="row">
                                            <div class="col-md-8">
                                                <table class="table table-bordered">
                                                    <thead class="table-secondary text-center">
                                                        <tr>
                                                            <th rowspan="2">Province</th>
                                                            <th rowspan="2">Roads (km)</th>
                                                            <th rowspan="2">Bridges</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        @php
                                                            $grandRoadsCTotal = 0;
                                                            $grandBridgeCTotal = 0;
                                                            $bridgeCTotals = [];
                                                            $roadCTotals = [];
                                                            $provinceCNames = [];
                                                            $grandC = [
                                                                'roads' => 0,
                                                                'bridges' => 0
                                                            ];
                                                        @endphp

                                                        @foreach ($provinces as $province)
                                                            @php
                                                                // Roads
                                                                $roadsCTotal = 0;
                                                                if (!empty($groupedRoads[$province])) {
                                                                    foreach ($groupedRoads[$province] as $r) {
                                                                        foreach ($r['data'] as $val) {
                                                                            $roadsCTotal += (float) $val;
                                                                        }
                                                                    }
                                                                   
                                                                }

                                                                // Bridges
                                                                $bridgesCTotal = 0;
                                                                if (!empty($groupedBridges[$province])) {
                                                                    foreach ($groupedBridges[$province] as $b) {
                                                                        foreach ($b['data'] as $val) {
                                                                            $bridgesCTotal += (float) $val;
                                                                        }
                                                                    }
                                                                    
                                                                }


                                                                // Accumulate grand totals
                                                                $grandC['roads'] += $roadsCTotal;
                                                                $grandC['bridges'] += $bridgesCTotal;
                                                                $grandRoadsCTotal += $roadsCTotal;
                                                                $grandBridgeCTotal += $bridgesCTotal;
                                                                $provinceCNames[] = $province;
                                                                $roadCTotals[] = round($roadsCTotal,2);
                                                                $bridgeCTotals[] = round($bridgesCTotal,2);
                                                            
                                                               $provinceClass = strtolower(str_replace([' ', '&'], ['-', ''], $province));
                                                            @endphp
        
                                                            <tr class="total province-{{ $provinceClass }}">
                                                                <td><strong>{{ $province }}</strong></td>
                                                                <td class="text-center">{{ $roadsCTotal > 0 ? $roadsCTotal : '-' }}</td>
                                                                <td class="text-center">{{ $bridgesCTotal > 0 ? $bridgesCTotal : '-' }}</td>
                                                            </tr>
                                                        @endforeach

                                                        <tr class="grand-total">
                                                            <td><strong>Grand Total</strong></td>
                                                            <td><strong>{{ $grandC['roads'] }}</strong></td>
                                                            <td><strong>{{ $grandC['bridges'] }}</strong></td>
                                                        </tr>
                                                    </tbody>
                                                </table>
                                      
                                            </div>
                                            <div class="col-md-4">
                                                <div class="card">
                                                     <div class="card-content injuried-card-content"style="border: 1px solid #fbabaa">
                                                        <div class="card-body map-card-injuried" style="background: #fbabaa">
                                                            <h4 class="card-title">Damages Zonation</h4>
                                                        </div>
                                                        <img 
                                                            class="img-fluid w-100 border open-modal-image" 
                                                            src="{{ asset('mazer') }}/static/images/map-pak.png" 
                                                            alt="Damage Map"
                                                            data-type="road" 
                                                            map-type="Croad"
                                                            date-from="{{ \Carbon\Carbon::parse($allSitrep->min('date'))->format('Y-m-d') }}"
                                                            date-to="{{ \Carbon\Carbon::parse($allSitrep->max('date'))->format('Y-m-d') }}"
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
            </div>
        </div>
    </section>
</div>
<script>
   document.addEventListener('DOMContentLoaded', function () {
        const grandRoadTotal = @json($grandRoadTotal);
        const grandBridgeTotal = @json($grandBridgeTotal);
        $('#last-roads').text(Number(grandRoadTotal).toLocaleString());
        $('#last-bridges').text(Number(grandBridgeTotal).toLocaleString());
        const grandRoadsCTotal = @json($grandRoadsCTotal);
        const grandBridgeCTotal = @json($grandBridgeCTotal);
        console.log(grandRoadsCTotal, grandBridgeCTotal, grandBridgeTotal, grandRoadTotal)
        $('#cum-roads').text(Number(grandRoadsCTotal).toLocaleString());
        $('#cum-bridges').text(Number(grandBridgeCTotal).toLocaleString());
        // Province-wise Roads & Bridges Chart
        const barTotalsOptions = {
            chart: {
                type: 'bar',
                height: 400,
                toolbar: { show: false }
            },
            series: [
                {
                    name: 'Bridges',
                    data: {!! json_encode($bridgeTotals) !!}
                },
                {
                    name: 'Roads (km)',
                    data: {!! json_encode($roadTotals) !!}
                }
            ],
            colors: ['#2ecc71', '#f3ab37ff'], // Green = Bridges, Orange = Roads
            xaxis: {
                categories: {!! json_encode($provinceNames) !!},
                labels: {
                    style: {
                        fontSize: '14px',
                        fontWeight: 'bold',
                        fontFamily: 'Arial, sans-serif',
                        colors: '#000'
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
                text: 'Province-wise Details',
                align: 'center',
                style: {
                    fontSize: '18px',
                    fontWeight: 'bold'
                }
            }
        };

        const provinceTotalsChart = new ApexCharts(
            document.querySelector("#roadDamageChart"),
            barTotalsOptions
        );
        provinceTotalsChart.render();
        // Province-wise Roads & Bridges Chart Cumulative
        const barCTotalsOptions = {
            chart: {
                type: 'bar',
                height: 400,
                toolbar: { show: false }
            },
            series: [
                {
                    name: 'Bridges',
                    data: {!! json_encode($bridgeCTotals) !!}
                },
                {
                    name: 'Roads (km)',
                    data: {!! json_encode($roadCTotals) !!}
                }
            ],
            colors: ['#2ecc71', '#f39c12'], // Green = Bridges, Orange = Roads
            xaxis: {
                categories: {!! json_encode($provinceCNames) !!},
                labels: {
                    style: {
                        fontSize: '14px',
                        fontWeight: 'bold',
                        fontFamily: 'Arial, sans-serif',
                        colors: '#000'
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

        const cumulativeTotalsChart = new ApexCharts(
            document.querySelector("#cumBarRoadChart"),
            barCTotalsOptions
        );
        cumulativeTotalsChart.render();
        


   })
</script>