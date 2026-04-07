@php
    // Get all provinces
    $allProvinces = \App\Models\Province::all();
    $groupedReliefCamps = [];
    $groupedMedicalCamps = [];

    foreach ($allProvinces as $province) {
        $provinceName = $province->name;

        // Get sitrep for this province
       // 🔹 Get ALL sitreps for this province
        $provinceSitreps = $sitrep->where('province_id', $province->id);
        foreach ($provinceSitreps as $sitrepData) {
            $reliefCampData = json_decode($sitrepData->relief_camps ?? '[]', true);
            $medicalCampData = json_decode($sitrepData->medical_camps ?? '[]', true);
            // ==============================
            // Relief Camps
            // ==============================
            if (is_array($reliefCampData) && count($reliefCampData) > 0) {
                foreach ($reliefCampData as $districtId => $entry) {
                    $district = \App\Models\District::find($districtId);
                    $districtName = $district ? $district->name : 'Unknown District';

                    // Handle possible array of entries or single entry
                    $entries = isset($entry[0]) ? $entry : [$entry];

                    $no_of_camps = 0;
                    $population = 0;
                    $remarks = [];

                    foreach ($entries as $e) {
                        $no_of_camps += $e['no_of_camps'] ?? 0;
                        $population += $e['population'] ?? 0;
                        if (!empty($e['remarks'])) {
                            $remarks[] = $e['remarks'];
                        }
                    }

                    $groupedReliefCamps[$provinceName][] = [
                        'district'    => $districtName,
                        'no_of_camps' => $no_of_camps,
                        'population'  => $population,
                        'remarks'     => count($remarks) ? implode(', ', array_unique($remarks)) : '-',
                    ];
                }
            } else {
                $groupedReliefCamps[$provinceName][] = [
                    'district'    => '-',
                    'no_of_camps' => 0,
                    'population'  => 0,
                    'remarks'     => '-',
                ];
            }

            // ==============================
            // Medical Camps
            // ==============================
            if (is_array($medicalCampData) && count($medicalCampData) > 0) {
                foreach ($medicalCampData as $districtId => $entry) {
                    $district = \App\Models\District::find($districtId);
                    $districtName = $district ? $district->name : 'Unknown District';

                    // Handle possible array of entries or single entry
                    $entries = isset($entry[0]) ? $entry : [$entry];

                    $no_of_camps = 0;
                    $patient = 0;
                    $remarks = [];

                    foreach ($entries as $e) {
                        $no_of_camps += $e['no_of_camps'] ?? 0;
                        $patient += $e['patient'] ?? 0;
                        if (!empty($e['remarks'])) {
                            $remarks[] = $e['remarks'];
                        }
                    }

                    $groupedMedicalCamps[$provinceName][] = [
                        'district'    => $districtName,
                        'no_of_camps' => $no_of_camps,
                        'patient'     => $patient,
                        'remarks'     => count($remarks) ? implode(', ', array_unique($remarks)) : '-',
                    ];
                }
            } else {
                $groupedMedicalCamps[$provinceName][] = [
                    'district'    => '-',
                    'no_of_camps' => 0,
                    'patient'     => 0,
                    'remarks'     => '-',
                ];
            }
        }

        
    }

    // Collect all provinces from both datasets
        $provinces = array_unique(array_merge(
            array_keys($groupedReliefCamps ?? []),
            array_keys($groupedMedicalCamps ?? [])
        ));

        // Initialize totals
        $totals = [];
        $grandTotals = [
            'relief_camps' => 0,
            'relief_population' => 0,
            'medical_camps' => 0,
            'medical_patients' => 0,
            'total' => 0
        ];

        foreach ($provinces as $province) {
            $relief = collect($groupedReliefCamps[$province] ?? []);
            $medical = collect($groupedMedicalCamps[$province] ?? []);

            $totals[$province] = [
                'relief_camps' => $relief->sum('no_of_camps'),
                'relief_population' => $relief->sum('population'),
                'medical_camps' => $medical->sum('no_of_camps'),
                'medical_patients' => $medical->sum('patient'),
            ];

            $grandTotals['relief_camps'] += $totals[$province]['relief_camps'];
            $grandTotals['relief_population'] += $totals[$province]['relief_population'];
            $grandTotals['medical_camps'] += $totals[$province]['medical_camps'];
            $grandTotals['medical_patients'] += $totals[$province]['medical_patients'];
            $grandTotals['total'] += $grandTotals['relief_camps'] + $grandTotals['medical_camps'] ;
        }

    use Carbon\Carbon;

    // Group all sitreps by province_id
    $groupedSitreps = $allSitrep->groupBy('province_id');

    $groupedCReliefCamps = [];
    $groupedCMedicalCamps = [];

    foreach ($allProvinces as $province) {
        $provinceId = $province->id;
        $provinceName = $province->name;

        // Get all sitreps for this province
        $provinceSitreps = $groupedSitreps->get($provinceId, collect());

        // Initialize province totals to zero
        $groupedCReliefCamps[$provinceName] = [
            'no_of_camps' => 0,
            'population'  => 0,
        ];
        $groupedCMedicalCamps[$provinceName] = [
            'no_of_camps' => 0,
            'patients'    => 0,
        ];

        // If no sitreps, skip aggregation (will remain 0)
        if ($provinceSitreps->isEmpty()) {
            continue;
        }

        // Loop over all sitreps for this province
        foreach ($provinceSitreps as $sitrepData) {
            $reliefCampData = json_decode($sitrepData->relief_camps ?? '[]', true);
            $medicalCampData = json_decode($sitrepData->medical_camps ?? '[]', true);

            // =====================
            // Relief camps
            // =====================
            if (is_array($reliefCampData)) {
                foreach ($reliefCampData as $districtId => $entry) {
                    $entries = isset($entry[0]) ? $entry : [$entry];

                    foreach ($entries as $e) {
                        $groupedCReliefCamps[$provinceName]['no_of_camps'] += $e['no_of_camps'] ?? 0;
                        $groupedCReliefCamps[$provinceName]['population']  += $e['population'] ?? 0;
                    }
                }
            }

            // =====================
            // Medical camps
            // =====================
            if (is_array($medicalCampData)) {
                foreach ($medicalCampData as $districtId => $entry) {
                    $entries = isset($entry[0]) ? $entry : [$entry];

                    foreach ($entries as $e) {
                        $groupedCMedicalCamps[$provinceName]['no_of_camps'] += $e['no_of_camps'] ?? 0;
                        $groupedCMedicalCamps[$provinceName]['patients']    += $e['patient'] ?? 0;
                    }
                }
            }
        }
    }


    // Combine all provinces
    $provincesC = array_unique(array_merge(
        array_keys($groupedCReliefCamps),
        array_keys($groupedCMedicalCamps)
    ));

    // Totals setup
    $totalsC = [];
    $grandCTotals = [
        'relief_camps' => 0,
        'relief_population' => 0,
        'medical_camps' => 0,
        'medical_patients' => 0,
        'total' => 0
    ];

    foreach ($provincesC as $province) {
        $relief = $groupedCReliefCamps[$province] ?? ['no_of_camps' => 0, 'population' => 0];
        $medical = $groupedCMedicalCamps[$province] ?? ['no_of_camps' => 0, 'patients' => 0];

        $totalsC[$province] = [
            'relief_camps' => $relief['no_of_camps'],
            'relief_population' => $relief['population'],
            'medical_camps' => $medical['no_of_camps'],
            'medical_patients' => $medical['patients'],
        ];

        $grandCTotals['relief_camps'] += $relief['no_of_camps'];
        $grandCTotals['relief_population'] += $relief['population'];
        $grandCTotals['medical_camps'] += $medical['no_of_camps'];
        $grandCTotals['medical_patients'] += $medical['patients'];
        $grandCTotals['total'] += $grandCTotals['relief_camps'] + $grandCTotals['medical_camps'];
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
                                    <img class="head_img" src="{{ asset('/mazer/static/images/icons/m1.png') }}" alt="">
                                </div>
                                <div class="loss-content">
                                    <h3 class="loss-title">Relief & Medical Camps</h3>
                                    <div class="loss-date">
                                        @if(request('to_date'))
                                            {{Carbon::parse($sitrep->min('date'))->format('j F Y')}} to {{Carbon::parse($sitrep->max('date'))->format('j F Y')}}
                                        @else
                                            {{Carbon::parse($lastSitrep?->date)->format('j F Y')}}
                                        @endif
                                    </div>
                                    <div class="loss-details">
                                        <span>Relief & Medical Camps: <strong id="medical-relief-item"></strong></span>
                                    </div>
                                </div>
                            </div>

                          
                            <div class="card-body">
                                <div class="row">
                                    <div id="campChart" class="mb-2"></div>
                                    <div class="col-md-8">
                                        <table class="table table-bordered">
                                            <thead class="table-secondary text-center">
                                                <tr>
                                                    <th class="vl">Province</th>
                                                    <th>No. of Relief Camps</th>
                                                    <th>No. of Persons in Relief Camp</th>
                                                    <th>No. of Medical Camps</th>
                                                    <th>No. of Persons Treated</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @php 
                                                    $grandTotalReliefCamps = 0;
                                                    $grandTotalMedicalCamps = 0; 
                                                @endphp
                                                @foreach($provinces as $province)
                                                    @php
                                                       $provinceClass = strtolower(str_replace([' ', '&'], ['-', ''], $province));
                                                        $grandTotalMedicalCamps += $totals[$province]['medical_camps'];
                                                        $grandTotalReliefCamps += $totals[$province]['relief_camps'];
                                                    @endphp

                                                    <tr class="total province-{{ $provinceClass }}">
                                                        <td><strong>{{ $province }}</strong></td>
                                                        <td class="text-center">{{ number_format($totals[$province]['relief_camps']) }}</td>
                                                        <td class="text-center">{{ number_format($totals[$province]['relief_population']) }}</td>
                                                        <td class="text-center">{{ number_format($totals[$province]['medical_camps']) }}</td>
                                                        <td class="text-center">{{ number_format($totals[$province]['medical_patients']) }}</td>
                                                    </tr>
                                                @endforeach
                                                @php
                                                    $totalCampsCombined = $grandTotalReliefCamps + $grandTotalMedicalCamps;
                                                @endphp
                                                <tr class="fw-bold table-light">
                                                    <td class="text-center">Grand Total </td>
                                                    <td class="text-center">{{ number_format($grandTotals['relief_camps']) }}</td>
                                                    <td class="text-center">{{ number_format($grandTotals['relief_population']) }}</td>
                                                    <td class="text-center">{{ number_format($grandTotals['medical_camps']) }}</td>
                                                    <td class="text-center">{{ number_format($grandTotals['medical_patients']) }}</td>
                                                </tr>
                                            </tbody>
                                        </table>                                        
                                    </div>
                                    <div class="col-md-4">
                                        <div class="card">
                                            <div class="card-content injuried-card-content">
                                                <div class="card-body map-card-injuried">
                                                    <h4 class="card-title">Relief Camp Map</h4>
                                                </div>
                                                <img 
                                                    class="img-fluid w-100 border open-modal-image" 
                                                    src="{{ asset('mazer') }}/static/images/map-pak.png" 
                                                    alt="Relief Camp Map"
                                                    data-type="rcamp" 
                                                    map-type="rcamp"
                                                    date-from="{{Carbon::parse($sitrep->min('date'))->format('j F Y') }}"
                                                    date-to="{{Carbon::parse($sitrep->max('date'))->format('j F Y') }}"
                                                    style="cursor: pointer;"
                                                >
                                            </div>
                                        </div>
                                        <!-- <div class="card mt-4">
                                            <div class="card-content injuried-card-content">
                                                <div class="card-body map-card-injuried">
                                                    <h4 class="card-title">Medical Camp Map</h4>
                                                </div>
                                                <img 
                                                    class="img-fluid w-100 border open-modal-image" 
                                                    src="{{ asset('mazer') }}/static/images/map-pak.png" 
                                                    alt="Medical Camp Map"
                                                    data-type="mcamp" 
                                                    map-type="mcamp"
                                                    date-from="{{ Carbon::parse($sitrep->min('date'))->format('j F Y') }}"
                                                    date-to="{{ Carbon::parse($sitrep->max('date'))->format('j F Y') }}"
                                                    style="cursor: pointer;"
                                                >
                                            </div>
                                        </div> -->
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
                                    <img class="head_img" src="{{ asset('/mazer/static/images/icons/m2.png') }}" alt="">
                                </div>
                                <div class="loss-content">
                                    <h3 class="loss-title">Relief & Medical Camps - Cumulative</h3>
                                    <div class="loss-date">{{Carbon::parse($allSitrep->min('date'))->format('j F Y')}} to {{Carbon::parse($allSitrep->max('date'))->format('j F Y')}}</div>
                                    <div class="loss-details2">
                                        <span>Relief & Medical Camps: <strong id="medical-relief-cum-item"></strong></span>

                                    </div>
                                </div>
                            </div>
                            
                            <div class="card-body">
                                <div class="row">
                                    <div id="campCumChart" class="mb-2"></div>
                                    <div class="col-md-8">
                                        <table class="table table-bordered">
                                            <thead class="table-secondary text-center">
                                                <tr>
                                                    <th class="vl">Province</th>
                                                    <th>No. of Relief Camps</th>
                                                    <th>No. of Persons in Relief Camp</th>
                                                    <th>No. of Medical Camps</th>
                                                    <th>No. of Persons Treated</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @php 
                                                    $grandCTotalMedicalCamps = 0;
                                                    $grandCTotalReliefCamps = 0;
                                                @endphp
                                                @foreach($provincesC as $province)
                                                    @php
                                                    $provinceClass = strtolower(str_replace([' ', '&'], ['-', ''], $province));
                                                    $grandCTotalMedicalCamps += $totalsC[$province]['medical_camps'];
                                                    $grandCTotalReliefCamps += $totalsC[$province]['relief_camps'];
                                                @endphp

                                                <tr class="total province-{{ $provinceClass }}">
                                                        <td><strong>{{ $province }}</strong></td>
                                                        <td class="text-center">{{ number_format($totalsC[$province]['relief_camps']) }}</td>
                                                        <td class="text-center">{{ number_format($totalsC[$province]['relief_population']) }}</td>
                                                        <td class="text-center">{{ number_format($totalsC[$province]['medical_camps']) }}</td>
                                                        <td class="text-center">{{ number_format($totalsC[$province]['medical_patients']) }}</td>
                                                    </tr>
                                                @endforeach
                                                @php
                                                    $totalCampsCCombined = $grandCTotalReliefCamps + $grandCTotalMedicalCamps;
                                                @endphp
                                                <tr class="fw-bold table-light">
                                                    <td class="text-center">Grand Total</td>
                                                    <td class="text-center">{{ number_format($grandCTotals['relief_camps']) }}</td>
                                                    <td class="text-center">{{ number_format($grandCTotals['relief_population']) }}</td>
                                                    <td class="text-center">{{ number_format($grandCTotals['medical_camps']) }}</td>
                                                    <td class="text-center">{{ number_format($grandCTotals['medical_patients']) }}</td>
                                                </tr>
                                            </tbody>
                                        </table>                                        
                                    </div>
                                    <div class="col-md-4">
                                        <div class="card">
                                            <div class="card-content injuried-card-content">
                                                <div class="card-body map-card-injuried">
                                                    <h4 class="card-title">Relief Camp Map</h4>
                                                </div>
                                                <img 
                                                    class="img-fluid w-100 border open-modal-image" 
                                                    src="{{ asset('mazer') }}/static/images/map-pak.png" 
                                                    alt="Damage Map"
                                                    data-type="rcamp" 
                                                    map-type="Crcamp"
                                                    date-from="{{ \Carbon\Carbon::parse($allSitrep->min('date'))->format('Y-m-d') }}"
                                                    date-to="{{ \Carbon\Carbon::parse($allSitrep->max('date'))->format('Y-m-d') }}"
                                                    style="cursor: pointer;"
                                                >
                                            </div>
                                        </div>
                                        <!-- <div class="card mt-4">
                                            <div class="card-content injuried-card-content">
                                                <div class="card-body map-card-injuried">
                                                    <h4 class="card-title">Medical Camp Map</h4>
                                                </div>
                                                <img 
                                                    class="img-fluid w-100 border open-modal-image" 
                                                    src="{{ asset('mazer') }}/static/images/map-pak.png" 
                                                    alt="Damage Map"
                                                    data-type="mcamp" 
                                                    map-type="Cmcamp"
                                                    date-from="{{ \Carbon\Carbon::parse($allSitrep->min('date'))->format('Y-m-d') }}"
                                                    date-to="{{ \Carbon\Carbon::parse($allSitrep->max('date'))->format('Y-m-d') }}"
                                                    style="cursor: pointer;"
                                                >
                                            </div>
                                        </div> -->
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
        const totalCampsCombined = @json($totalCampsCombined);
        $('#medical-relief-item').text(Number(totalCampsCombined).toLocaleString());
        const totalCampsCCombined = @json($totalCampsCCombined);
        $('#medical-relief-cum-item').text(Number(totalCampsCCombined).toLocaleString());
    });
    
     // Chart 1: 24-Hour
    var chart24h = new ApexCharts(document.querySelector("#campChart"), {
        chart: {
            type: 'bar',
            height: 350,
            toolbar: {
                show: false // disable the toolbar (removes export options)
            }
        },
        series: [
            {
                name: "Relief Camps",
                data: @json(array_values(array_map(fn($p) => $totals[$p]['relief_camps'], $provinces)))
            },
            {
                name: "Medical Camps",
                data: @json(array_values(array_map(fn($p) => $totals[$p]['medical_camps'], $provinces)))
            }
        ],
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
        yaxis: {
            forceNiceScale: true,
            labels: {
                formatter: function (val) {
                    return val.toFixed(0);
                }
            }
        },
        dataLabels: {
            enabled: true,
            offsetY: -20,
            style: { fontSize: '14px', colors: ['#000'] }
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
    var chartCumulative = new ApexCharts(document.querySelector("#campCumChart"), {
        chart: {
            type: 'bar',
            height: 350,
            toolbar: {
                show: false // disable the toolbar (removes export options)
            }
        },
        series: [
            {
                name: "Relief Camps",
                data: @json(array_values(array_map(fn($p) => $totalsC[$p]['relief_camps'], $provincesC)))
            },
            {
                name: "Medical Camps",
                data: @json(array_values(array_map(fn($p) => $totalsC[$p]['medical_camps'], $provincesC)))
            }
        ],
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
        yaxis: {
            forceNiceScale: true,
            labels: {
                formatter: function (val) {
                    return val.toFixed(0);
                }
            }
        },
        dataLabels: {
            enabled: true,
            offsetY: -20,
            style: { fontSize: '14px', colors: ['#000'] }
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

