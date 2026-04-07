@php
    $groupedReliefCamps = [];
    $groupedMedicalCamps = [];
    
    foreach ($sitrep as $sitrepData) {
        $provinceName = $sitrepData->province->name;
        $reliefCampData = json_decode($sitrepData->relief_camps, true);
        $medicalCampData = json_decode($sitrepData->medical_camps, true);
    
        if (is_array($reliefCampData)) {
            foreach ($reliefCampData as $districtId => $entry) {
                $district = \App\Models\District::find($districtId);
                $districtName = $district ? $district->name : 'Unknown District';

                // Handle multiple entries per district
                $no_of_camps = $population = 0;
                $causes = [];
                $remarks = [];

                $entries = isset($entry[0]) ? $entry : [$entry];
                foreach ($entries as $e) {
                    $no_of_camps += $e['no_of_camps'] ?? 0;
                    $population += $e['population'] ?? 0;
                    if (!empty($e['remarks'])) $remarks[] = $e['remarks'];
                }

                $groupedReliefCamps[$provinceName][] = [
                    'district' => $districtName,
                    'no_of_camps' => $no_of_camps,
                    'population' => $population,
                    'remarks' => count($remarks) ? implode(', ', array_unique($remarks)) : '-',
                ];
            }
        }
        if (is_array($medicalCampData)) {
            foreach ($medicalCampData as $districtId => $entry) {
                $district = \App\Models\District::find($districtId);
                $districtName = $district ? $district->name : 'Unknown District';

                // Handle multiple entries per district
                $no_of_camps = $patient = 0;
                $remarks = [];

                $entries = isset($entry[0]) ? $entry : [$entry];
                foreach ($entries as $e) {
                    $no_of_camps += $e['no_of_camps'] ?? 0;
                    $patient += $e['patient'] ?? 0;
                    if (!empty($e['remarks'])) $remarks[] = $e['remarks'];
                }

                $groupedMedicalCamps[$provinceName][] = [
                    'district' => $districtName,
                    'no_of_camps' => $no_of_camps,
                    'patient' => $patient,
                    'remarks' => count($remarks) ? implode(', ', array_unique($remarks)) : '-',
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
            $grandTotals['total'] += $grandTotals['relief_camps'] + $grandTotals['relief_population'] + $grandTotals['medical_camps'] + $grandTotals['medical_patients'];
        }

    use Carbon\Carbon;

    //Cumulative Report
    $groupedCReliefCamps = [];
    $groupedCMedicalCamps = [];

    foreach ($allSitrep as $sitrepData) {
        $provinceName = $sitrepData->province->name;
        $reliefCampData = json_decode($sitrepData->relief_camps, true);
        $medicalCampData = json_decode($sitrepData->medical_camps, true);

        if (is_array($reliefCampData)) {
            foreach ($reliefCampData as $districtId => $entry) {
                $district = \App\Models\District::find($districtId);
                $province = $district && $district->province ? $district->province->name : $provinceName;

                $entries = isset($entry[0]) ? $entry : [$entry];
                foreach ($entries as $e) {
                    if (!isset($groupedCReliefCamps[$province])) {
                        $groupedCReliefCamps[$province] = ['no_of_camps' => 0, 'population' => 0];
                    }
                    $groupedCReliefCamps[$province]['no_of_camps'] += $e['no_of_camps'] ?? 0;
                    $groupedCReliefCamps[$province]['population'] += $e['population'] ?? 0;
                }
            }
        }

        if (is_array($medicalCampData)) {
            foreach ($medicalCampData as $districtId => $entry) {
                $district = \App\Models\District::find($districtId);
                $province = $district && $district->province ? $district->province->name : $provinceName;

                $entries = isset($entry[0]) ? $entry : [$entry];
                foreach ($entries as $e) {
                    if (!isset($groupedCMedicalCamps[$province])) {
                        $groupedCMedicalCamps[$province] = ['no_of_camps' => 0, 'patients' => 0];
                    }
                    $groupedCMedicalCamps[$province]['no_of_camps'] += $e['no_of_camps'] ?? 0;
                    $groupedCMedicalCamps[$province]['patients'] += $e['patient'] ?? 0;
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
        $grandCTotals['total'] += $grandCTotals['relief_camps'] + $grandCTotals['relief_population'] + $grandCTotals['medical_camps'] + $grandCTotals['medical_patients'];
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
                    <div class="col-md-6">
                        <div class="card p-3 bg-white ">
                            <div class="loss-summary col-md-12">
                                <div class="loss-icon">
                                    <img class="head_img" src="{{ asset('/mazer/static/images/icons/m1.png') }}" alt="">
                                </div>
                                <div class="loss-content">
                                    <h3 class="loss-title">Relief & Medical Camps Established<br>Last 24 Hours</h3>
                                    <div class="loss-date">{{Carbon::parse($lastSitrep->date)->format('j F Y')}}</div>
                                    <div class="loss-details">
                                        <span>Relief & Medical Camps: <strong id="last-relief-item">{{$grandTotals['total']}}</strong></span>
                                    </div>
                                </div>
                            </div>

                          
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-12">
                                        <div id="campChart" class="mb-2"></div>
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
                                                @foreach($provinces as $province)
                                                    @php
                                                       $provinceClass = strtolower(str_replace([' ', '&'], ['-', ''], $province));
                                                    @endphp

                                                    <tr class="total province-{{ $provinceClass }}">
                                                        <td>{{ $province }}</td>
                                                        <td class="text-center">{{ $totals[$province]['relief_camps'] }}</td>
                                                        <td class="text-center">{{ $totals[$province]['relief_population'] }}</td>
                                                        <td class="text-center">{{ $totals[$province]['medical_camps'] }}</td>
                                                        <td class="text-center">{{ $totals[$province]['medical_patients'] }}</td>
                                                    </tr>
                                                @endforeach
                                                <tr class="fw-bold table-light">
                                                    <td class="text-end">Total</td>
                                                    <td class="text-center">{{ $grandTotals['relief_camps'] }}</td>
                                                    <td class="text-center">{{ $grandTotals['relief_population'] }}</td>
                                                    <td class="text-center">{{ $grandTotals['medical_camps'] }}</td>
                                                    <td class="text-center">{{ $grandTotals['medical_patients'] }}</td>
                                                </tr>
                                            </tbody>
                                        </table>                                        
                                    </div>
                                    
                                </div>
                            </div>

                        </div>
                    </div>

                    <!-- Injuries -->
                    <div class="col-md-6 right-section">
                        <div class="card p-3 bg-white ">

                        <div class="loss-summary2 col-md-12">
                                <div class="loss-icon">
                                    <img class="head_img" src="{{ asset('/mazer/static/images/icons/m2.png') }}" alt="">
                                </div>
                                <div class="loss-content">
                                    <h3 class="loss-title">Relief & Medical Camps Established<br>Commulative</h3>
                                    <div class="loss-date">{{Carbon::parse($allSitrep->min('date'))->format('j F Y')}} to {{Carbon::parse($allSitrep->max('date'))->format('j F Y')}}</div>
                                    <div class="loss-details2">
                                        <span>Relief & Medical Camps: <strong id="cum-relief-item">{{$grandCTotals['total']}}</strong></span>

                                    </div>
                                </div>
                            </div>
                            
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-12">
                                        <div id="campCumChart" class="mb-2"></div>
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
                                                    @foreach($provincesC as $province)
                                                        @php
                                                       $provinceClass = strtolower(str_replace([' ', '&'], ['-', ''], $province));
                                                    @endphp

                                                    <tr class="total province-{{ $provinceClass }}">
                                                            <td>{{ $province }}</td>
                                                            <td class="text-center">{{ $totalsC[$province]['relief_camps'] }}</td>
                                                            <td class="text-center">{{ $totalsC[$province]['relief_population'] }}</td>
                                                            <td class="text-center">{{ $totalsC[$province]['medical_camps'] }}</td>
                                                            <td class="text-center">{{ $totalsC[$province]['medical_patients'] }}</td>
                                                        </tr>
                                                    @endforeach
                                                    <tr class="fw-bold table-light">
                                                        <td class="text-end">Total</td>
                                                        <td class="text-center">{{ $grandCTotals['relief_camps'] }}</td>
                                                        <td class="text-center">{{ $grandCTotals['relief_population'] }}</td>
                                                        <td class="text-center">{{ $grandCTotals['medical_camps'] }}</td>
                                                        <td class="text-center">{{ $grandCTotals['medical_patients'] }}</td>
                                                    </tr>
                                                </tbody>
                                            </table>

                                        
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
                rotate: -45
            }
        },
        plotOptions: {
            bar: {
                horizontal: false,
                columnWidth: '45%',
                borderRadius: 5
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
            enabled: true
        },
        title: {
            text: "Province-wise Detail",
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
                rotate: -45
            }
        },
        plotOptions: {
            bar: {
                horizontal: false,
                columnWidth: '45%',
                borderRadius: 5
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
            enabled: true
        },
        title: {
            text: "Commulative Province-wise Detail",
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

