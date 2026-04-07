@php
    $groupedVillage = [];
    $provinceStats = [];

    // 🔹 Get all provinces
    $allProvinces = \App\Models\Province::all();

    foreach ($allProvinces as $province) {
        $provinceName = $province->name;

        // 🔹 Get ALL sitreps for this province
        $provinceSitreps = $sitrep->where('province_id', $province->id);

        if ($provinceSitreps->isEmpty()) {
            // No sitrep at all → fallback row
            $groupedVillage[$provinceName][] = [
                'district' => '-',
                'no_of_village' => 0,
                'no_of_people_affected' => 0,
                'remarks' => '-',
            ];
            continue;
        }

        // 🔹 District aggregation holder
        $districtAggregates = [];

        foreach ($provinceSitreps as $sitrepData) {
            $villageData = json_decode($sitrepData->village, true);
            if (!is_array($villageData)) {
                continue;
            }

            foreach ($villageData as $districtId => $entry) {
                $district = \App\Models\District::find($districtId);
                $districtName = $district ? $district->name : 'Unknown District';

                // Normalize entries
                $entries = isset($entry[0]) ? $entry : [$entry];

                foreach ($entries as $e) {
                    $districtAggregates[$districtName]['no_of_village'] =
                        ($districtAggregates[$districtName]['no_of_village'] ?? 0) + (int)($e['no_of_village'] ?? 0);

                    $districtAggregates[$districtName]['no_of_people_affected'] =
                        ($districtAggregates[$districtName]['no_of_people_affected'] ?? 0) + (int)($e['no_of_people_affected'] ?? 0);

                    if (!empty($e['remarks'])) {
                        $districtAggregates[$districtName]['remarks'][] = $e['remarks'];
                    }
                }
            }
        }

        // 🔹 Push aggregated rows per district
        if (!empty($districtAggregates)) {
            foreach ($districtAggregates as $districtName => $data) {
                $groupedVillage[$provinceName][] = [
                    'district' => $districtName,
                    'no_of_village' => $data['no_of_village'] ?? 0,
                    'no_of_people_affected' => $data['no_of_people_affected'] ?? 0,
                    'remarks' => !empty($data['remarks'])
                        ? implode(', ', array_unique($data['remarks']))
                        : '-',
                ];
            }
        } else {
            $groupedVillage[$provinceName][] = [
                'district' => '-',
                'no_of_village' => 0,
                'no_of_people_affected' => 0,
                'remarks' => '-',
            ];
        }
    }

    // 🔹 Collect all provinces from dataset
    $provinces = array_unique(array_keys($groupedVillage ?? []));

    // 🔹 Initialize totals
    $totals = [];
    $grandTotals = [
        'no_of_village' => 0,
        'no_of_people_affected' => 0,
        'total' => 0
    ];

    foreach ($provinces as $province) {
        $relief = collect($groupedVillage[$province] ?? []);

        $totals[$province] = [
            'no_of_village' => $relief->sum('no_of_village'),
            'no_of_people_affected' => $relief->sum('no_of_people_affected'),
        ];

        $grandTotals['no_of_village'] += $totals[$province]['no_of_village'];
        $grandTotals['no_of_people_affected'] += $totals[$province]['no_of_people_affected'];
        $grandTotals['total'] += $totals[$province]['no_of_village'];
    }

    use Carbon\Carbon;

    //Cumulative Report
    $groupedCVillage = [];
    // Group all sitreps by province_id
    $groupedSitreps = $allSitrep->groupBy('province_id');
    foreach ($allProvinces as $province) {
        $provinceId = $province->id;
        $provinceName = $province->name;
         // Get all sitreps for this province
        $provinceSitreps = $groupedSitreps->get($provinceId, collect());

        // Initialize province totals to zero
        $groupedCVillage[$provinceName] = [
            'no_of_village' => 0,
            'no_of_people_affected'  => 0,
        ];

        // If no sitreps, skip aggregation (will remain 0)
        if ($provinceSitreps->isEmpty()) {
            continue;
        }
         // Loop over all sitreps for this province
        foreach ($provinceSitreps as $sitrepData) {
            $villageCData = json_decode($sitrepData->village ?? '[]', true);
            // Village Inundated
            // =====================
            if (is_array($villageCData)) {
                foreach ($villageCData as $districtId => $entry) {
                    $entries = isset($entry[0]) ? $entry : [$entry];

                    foreach ($entries as $e) {
                        $groupedCVillage[$provinceName]['no_of_village'] += $e['no_of_village'] ?? 0;
                        $groupedCVillage[$provinceName]['no_of_people_affected']  += $e['no_of_people_affected'] ?? 0;
                    }
                }
            }
        }

    }
   

    // Combine all provinces
    $provincesC = array_unique(array_merge(
        array_keys($groupedCVillage)
    ));

    // Totals setup
    $totalsC = [];
    $grandCTotals = [
        'no_of_village' => 0,
        'no_of_people_affected' => 0,
        'total' => 0
    ];

    foreach ($provincesC as $province) {
        $relief = $groupedCVillage[$province] ?? ['no_of_village' => 0, 'no_of_people_affected' => 0];
        
        $totalsC[$province] = [
            'no_of_village' => $relief['no_of_village'],
            'no_of_people_affected' => $relief['no_of_people_affected'],
        ];

        $grandCTotals['no_of_village'] += $relief['no_of_village'];
        $grandCTotals['no_of_people_affected'] += $relief['no_of_people_affected'];
        $grandCTotals['total'] += $relief['no_of_village'];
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
                    <!-- Deaths -->
                    <div class="col-md-6 mt-0">
                        <hr>
                        <div class="card p-3 bg-white ">


                            <div class="loss-summary col-md-12">
                                <div class="loss-icon">
                                    <img class="head_img" src="{{ asset('/mazer/static/images/icons/village1.png') }}" alt="">
                                </div>
                                <div class="loss-content">
                                    <h3 class="loss-title">Village Inundated </h3>
                                    <div class="loss-date">
                                        @if(request('to_date'))
                                            {{Carbon::parse($sitrep->min('date'))->format('j F Y')}} to {{Carbon::parse($sitrep->max('date'))->format('j F Y')}}
                                        @else
                                            {{Carbon::parse($lastSitrep?->date)->format('j F Y')}}
                                        @endif
                                    </div>
                                    <div class="loss-details5">
                                        <span>Village: <strong id="last-Rescue-item">{{number_format($grandTotals['no_of_village'])}}</strong></span>
                                        <span>People Affected: <strong id="last-Rescue-item">{{number_format($grandTotals['no_of_people_affected'])}}</strong></span>
                                    </div>
                                </div>
                            </div>

                            
                            <div class="card-body">
                                <div class="row">
                                    <div id="villageChart" class="mb-2"></div>
                                    <div class="col-md-8">
                                        <table class="table table-bordered">
                                            <thead class="table-secondary text-center">
                                                <tr>
                                                    <th class="vl">Province</th>
                                                    <th>No. of  Village Affected</th>
                                                    <th>No. of  Persons Affected</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach($provinces as $province)
                                                    @php
                                                       $provinceClass = strtolower(str_replace([' ', '&'], ['-', ''], $province));
                                                    @endphp

                                                    <tr class="total province-{{ $provinceClass }}">
                                                        <td><strong>{{ $province }}</stong></td>
                                                        <td class="text-center">{{ number_format($totals[$province]['no_of_village']) }}</td>
                                                        <td class="text-center">{{ number_format($totals[$province]['no_of_people_affected']) }}</td>
                                                    </tr>
                                                @endforeach
                                                <tr class="fw-bold table-light">
                                                    <td class="text-center">Grand Total</td>
                                                    <td class="text-center">{{ number_format($grandTotals['no_of_village']) }}</td>
                                                    <td class="text-center">{{ number_format($grandTotals['no_of_people_affected']) }}</td>
                                                </tr>
                                            </tbody>
                                        </table>                                        
                                    </div>
                                    <div class="col-md-4">
                                        <div class="card">
                                            <div class="card-content injuried-card-content">
                                                <div class="card-body map-card-injuried">
                                                    <h4 class="card-title">Village Inundated Map</h4>
                                                </div>
                                                <img 
                                                    class="img-fluid w-100 border open-modal-image" 
                                                    src="{{ asset('mazer') }}/static/images/map-pak.png" 
                                                    alt="Damage Map"
                                                    data-type="village" 
                                                    map-type="village"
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

                    <!-- Injuries -->
                    <div class="col-md-6 right-section mt-0">
                        <hr>
                        <div class="card p-3 bg-white ">



                            <div class="loss-summary2 col-md-12">
                                <div class="loss-icon">
                                    <img class="head_img" src="{{ asset('/mazer/static/images/icons/village.png') }}" alt="">
                                </div>
                                <div class="loss-content">
                                    <h3 class="loss-title">Village Inundated - Cumulative</h3>
                                    <div class="loss-date">{{Carbon::parse($allSitrep->min('date'))->format('j F Y')}} to {{Carbon::parse($allSitrep->max('date'))->format('j F Y')}}</div>
                                    <div class="loss-details6">
                                        <span>Village: <strong id="last-Rescue-item">{{number_format($grandCTotals['no_of_village'])}}</strong></span>
                                        <span>People Affected: <strong id="last-Rescue-item">{{number_format($grandCTotals['no_of_people_affected'])}}</strong></span>
                                    </div>
                                </div>
                            </div>

                            
                            <div class="card-body">
                                <div class="row">
                                    <div id="villageCumChart" class="mb-2"></div>
                                    <div class="col-md-8">
                                        <table class="table table-bordered">
                                            <thead class="table-secondary text-center">
                                                <tr>
                                                    <th class="vl">Province</th>
                                                    <th>No. of  Village Affected</th>
                                                    <th>No. of  Persons Affected</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach($provincesC as $province)
                                                @php
                                                $provinceClass = strtolower(str_replace([' ', '&'], ['-', ''], $province));
                                                @endphp

                                                <tr class="total province-{{ $provinceClass }}">
                                                        <td><strong>{{ $province }}</strong></td>
                                                        <td class="text-center">{{ number_format($totalsC[$province]['no_of_village']) }}</td>
                                                        <td class="text-center">{{ number_format($totalsC[$province]['no_of_people_affected']) }}</td>
                                                    </tr>
                                                @endforeach
                                                <tr class="fw-bold table-light">
                                                    <td class="text-center">Grand Total</td>
                                                    <td class="text-center">{{ number_format($grandCTotals['no_of_village']) }}</td>
                                                    <td class="text-center">{{ number_format($grandCTotals['no_of_people_affected']) }}</td>
                                                </tr>
                                            </tbody>
                                        </table>                                        
                                    </div>
                                    <div class="col-md-4">
                                        <div class="card">
                                            <div class="card-content injuried-card-content">
                                                <div class="card-body map-card-injuried">
                                                    <h4 class="card-title">Village Inundated Map</h4>
                                                </div>
                                                <img 
                                                    class="img-fluid w-100 border open-modal-image" 
                                                    src="{{ asset('mazer') }}/static/images/map-pak.png" 
                                                    alt="Damage Map"
                                                    data-type="village" 
                                                    map-type="Cvillage"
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
    var chart24h = new ApexCharts(document.querySelector("#villageChart"), {
        chart: {
            type: 'bar',
            height: 350,
            toolbar: {
                show: false // disable the toolbar (removes export options)
            }
        },
        series: [
            {
                name: "No. of Village Affected",
                data: @json(array_values(array_map(fn($p) => $totals[$p]['no_of_village'], $provinces)))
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
    var chartCumulative = new ApexCharts(document.querySelector("#villageCumChart"), {
        chart: {
            type: 'bar',
            height: 350,
            toolbar: {
                show: false // disable the toolbar (removes export options)
            }
        },
        series: [
            {
                name: "No. of  Village Affected",
                data: @json(array_values(array_map(fn($p) => $totalsC[$p]['no_of_village'], $provincesC)))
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

