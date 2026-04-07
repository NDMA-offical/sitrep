@php
    $groupedArea = [];
    $provinceStats = [];

    // 🔹 Get all provinces
    $allProvinces = \App\Models\Province::all();

    foreach ($allProvinces as $province) {
        $provinceName = $province->name;

        // 🔹 Get ALL sitreps for this province
        $provinceSitreps = $sitrep->where('province_id', $province->id);

        if ($provinceSitreps->isEmpty()) {
            $groupedArea[$provinceName][] = [
                'district' => '-',
                'area' => 0,
                'remarks' => '-',
            ];
            continue;
        }

        // 🔹 District aggregation holder
        $districtAggregates = [];

        foreach ($provinceSitreps as $sitrepData) {
            $areaData = json_decode($sitrepData->area, true);
            if (!is_array($areaData)) {
                continue;
            }

            foreach ($areaData as $districtId => $entry) {
                $district = \App\Models\District::find($districtId);
                $districtName = $district ? $district->name : 'Unknown District';

                // Normalize entries
                $entries = isset($entry[0]) ? $entry : [$entry];

                foreach ($entries as $e) {
                    $districtAggregates[$districtName]['area'] =
                        ($districtAggregates[$districtName]['area'] ?? 0) + (int)($e['area'] ?? 0);

                    if (!empty($e['remarks'])) {
                        $districtAggregates[$districtName]['remarks'][] = $e['remarks'];
                    }
                }
            }
        }

        // 🔹 Push aggregated rows per district
        if (!empty($districtAggregates)) {
            foreach ($districtAggregates as $districtName => $data) {
                $groupedArea[$provinceName][] = [
                    'district' => $districtName,
                    'area' => $data['area'] ?? 0,
                    'remarks' => !empty($data['remarks'])
                        ? implode(', ', array_unique($data['remarks']))
                        : '-',
                ];
            }
        } else {
            $groupedArea[$provinceName][] = [
                'district' => '-',
                'area' => 0,
                'remarks' => '-',
            ];
        }
    }

    // 🔹 Collect all provinces from dataset
    $provinces = array_unique(array_keys($groupedArea ?? []));

    // 🔹 Initialize totals
    $totals = [];
    $grandTotals = [
        'area' => 0,
        'total' => 0
    ];

    foreach ($provinces as $province) {
        $relief = collect($groupedArea[$province] ?? []);

        $totals[$province] = [
            'area' => $relief->sum('area')
        ];

        $grandTotals['area'] += $totals[$province]['area'];
        $grandTotals['total'] += $totals[$province]['area'];
    }

    use Carbon\Carbon;

    //Cumulative Report
    $groupedCArea = [];
    // Group all sitreps by province_id
    $groupedSitreps = $allSitrep->groupBy('province_id');
    foreach ($allProvinces as $province) {
        $provinceId = $province->id;
        $provinceName = $province->name;
         // Get all sitreps for this province
        $provinceSitreps = $groupedSitreps->get($provinceId, collect());

        // Initialize province totals to zero
        $groupedCArea[$provinceName] = [
            'area' => 0,
        ];

        // If no sitreps, skip aggregation (will remain 0)
        if ($provinceSitreps->isEmpty()) {
            continue;
        }
         // Loop over all sitreps for this province
        foreach ($provinceSitreps as $sitrepData) {
            $areaCData = json_decode($sitrepData->area ?? '[]', true);
            // Village Inundated
            // =====================
            if (is_array($areaCData)) {
                foreach ($areaCData as $districtId => $entry) {
                    $entries = isset($entry[0]) ? $entry : [$entry];

                    foreach ($entries as $e) {
                        $groupedCArea[$provinceName]['area'] += $e['area'] ?? 0;
                    }
                }
            }
        }

    }
   

    // Combine all provinces
    $provincesC = array_unique(array_merge(
        array_keys($groupedCArea)
    ));

    // Totals setup
    $totalsC = [];
    $grandCTotals = [
        'area' => 0,
        'total' => 0
    ];

    foreach ($provincesC as $province) {
        $relief = $groupedCArea[$province] ?? ['area' => 0];
        
        $totalsC[$province] = [
            'area' => $relief['area']
        ];

        $grandCTotals['area'] += $relief['area'];
        $grandCTotals['total'] += $relief['area'];
    }

    // Heading Dates
    $startDate = $allSitrep->min('date') ? Carbon::parse($allSitrep->min('date'))->format('j F Y') : 'N/A';
    $endDate = $allSitrep->max('date') ? Carbon::parse($allSitrep->max('date'))->format('j F Y') : 'N/A';
@endphp
<div class="page-content ">
    <section class="row">
        <div class="col-md-12">
        
            <div class="container-fluid">
                <div class="row g-4">
                    <!-- Today -->
                    <div class="col-md-6 mt-0">
                        <hr>
                        <div class="card p-3 bg-white ">


                            <div class="loss-summary col-md-12">
                                <div class="loss-icon">
                                    <img class="head_img" src="{{ asset('/mazer/static/images/icons/crop.png') }}" alt="">
                                </div>
                                <div class="loss-content">
                                    <h3 class="loss-title">Inundation Area Damage </h3>
                                    <div class="loss-date">
                                        @if(request('to_date'))
                                            {{Carbon::parse($sitrep->min('date'))->format('j F Y')}} to {{Carbon::parse($sitrep->max('date'))->format('j F Y')}}
                                        @else
                                            {{Carbon::parse($lastSitrep?->date)->format('j F Y')}}
                                        @endif
                                    </div>
                                    <div class="loss-details5">
                                        <span>Land Affected (In Acre): <strong id="last-Rescue-item">{{number_format($grandTotals['area'])}}</strong></span>
                                    </div>
                                </div>
                            </div>

                            
                            <div class="card-body">
                                <div class="row">
                                    <div id="areaChart" class="mb-2"></div>
                                    <div class="col-md-8">
                                        <table class="table table-bordered">
                                            <thead class="table-secondary text-center">
                                                <tr>
                                                    <th class="vl">Province</th>
                                                    <th>Land Affected (In Acre)	</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach($provinces as $province)
                                                    @php
                                                       $provinceClass = strtolower(str_replace([' ', '&'], ['-', ''], $province));
                                                    @endphp

                                                    <tr class="total province-{{ $provinceClass }}">
                                                        <td><strong>{{ $province }}</stong></td>
                                                        <td class="text-center">{{ number_format($totals[$province]['area']) }}</td>
                                                    </tr>
                                                @endforeach
                                                <tr class="fw-bold table-light">
                                                    <td class="text-center">Grand Total</td>
                                                    <td class="text-center">{{ number_format($grandTotals['area']) }}</td>
                                                </tr>
                                            </tbody>
                                        </table>                                        
                                    </div>
                                    <div class="col-md-4">
                                        <div class="card">
                                            <div class="card-content injuried-card-content">
                                                <div class="card-body map-card-injuried">
                                                    <h4 class="card-title">Inundation Area Damage Map</h4>
                                                </div>
                                                <img 
                                                    class="img-fluid w-100 border open-modal-image" 
                                                    src="{{ asset('mazer') }}/static/images/map-pak.png" 
                                                    alt="Damage Map"
                                                    data-type="crop" 
                                                    map-type="crop"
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

                    <!-- Comulative Reoprt -->
                    <div class="col-md-6 right-section mt-0">
                        <hr>
                        <div class="card p-3 bg-white ">



                            <div class="loss-summary2 col-md-12">
                                <div class="loss-icon">
                                    <img class="head_img" src="{{ asset('/mazer/static/images/icons/crop1.png') }}" alt="">
                                </div>
                                <div class="loss-content">
                                    <h3 class="loss-title">Inundation Area - Cumulative</h3>
                                    <div class="loss-date">{{Carbon::parse($allSitrep->min('date'))->format('j F Y')}} to {{Carbon::parse($allSitrep->max('date'))->format('j F Y')}}</div>
                                    <div class="loss-details6">
                                        <span>Land Affected (In Acre): <strong id="last-Rescue-item">{{number_format($grandCTotals['area'])}}</strong></span>
                                    </div>
                                </div>
                            </div>

                            
                            <div class="card-body">
                                <div class="row">
                                    <div id="areaCumChart" class="mb-2"></div>
                                    <div class="col-md-8">
                                        <table class="table table-bordered">
                                            <thead class="table-secondary text-center">
                                                <tr>
                                                    <th class="vl">Province</th>
                                                    <th>Land Affected (In Acre)	</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach($provincesC as $province)
                                                @php
                                                $provinceClass = strtolower(str_replace([' ', '&'], ['-', ''], $province));
                                                @endphp

                                                <tr class="total province-{{ $provinceClass }}">
                                                        <td><strong>{{ $province }}</strong></td>
                                                        <td class="text-center">{{ number_format($totalsC[$province]['area']) }}</td>
                                                    </tr>
                                                @endforeach
                                                <tr class="fw-bold table-light">
                                                    <td class="text-center">Grand Total</td>
                                                    <td class="text-center">{{ number_format($grandCTotals['area']) }}</td>
                                                </tr>
                                            </tbody>
                                        </table>                                        
                                    </div>
                                    <div class="col-md-4">
                                        <div class="card">
                                            <div class="card-content injuried-card-content">
                                                <div class="card-body map-card-injuried">
                                                    <h4 class="card-title">Inundation Area Damage Map</h4>
                                                </div>
                                                <img 
                                                    class="img-fluid w-100 border open-modal-image" 
                                                    src="{{ asset('mazer') }}/static/images/map-pak.png" 
                                                    alt="Damage Map"
                                                    data-type="crop" 
                                                    map-type="Ccrop"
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
    </section>
</div>
<script>
    // Chart 1: 24-Hour
    var chart24h = new ApexCharts(document.querySelector("#areaChart"), {
        chart: {
            type: 'bar',
            height: 350,
            toolbar: {
                show: false // disable the toolbar (removes export options)
            }
        },
        series: [
            {
                name: "Land Affected (In Acre)	",
                data: @json(array_values(array_map(fn($p) => $totals[$p]['area'], $provinces)))
            }
        ],
        colors: ['#e21c23ff'],
        xaxis: {
            categories: @json($provinces),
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
                columnWidth: '45%',
                borderRadius: 0,
                dataLabels: {
                    position: 'top', // top, center, bottom
                }
            }
        },
        dataLabels: {
            enabled: true,
            offsetY: -20,
            style: { fontSize: '16px', colors: ['#000'] }
        },
        title: {
            text: "Province-wise Details",
            align: 'center',
            style: {
                fontSize: '18px',
                fontWeight: 'bold',
                color: '#000' // Set title color to black
            }
        }
    });

    chart24h.render();

    // Chart 2: Cumulative
    var chartCumulative = new ApexCharts(document.querySelector("#areaCumChart"), {
        chart: {
            type: 'bar',
            height: 350,
            toolbar: {
                show: false // disable the toolbar (removes export options)
            }
        },
        series: [
            {
                name: "Land Affected (In Acre)",
                data: @json(array_values(array_map(fn($p) => $totalsC[$p]['area'], $provincesC)))
            }
        ],
        colors: ['#e21c23ff'],
        xaxis: {
            categories: @json($provincesC),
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
                columnWidth: '45%',
                borderRadius: 0,
                dataLabels: {
                    position: 'top', // top, center, bottom
                }
            }
        },
        dataLabels: {
            enabled: true,
            offsetY: -20,
            style: { fontSize: '16px', colors: ['#000'] }
        },
        title: {
            text: "Cumulative Province-wise Details",
            align: 'center',
            style: {
                fontSize: '18px',
                fontWeight: 'bold',
                color: '#000' // Set title color to black
            }
        }
    });

    chartCumulative.render();
</script>

