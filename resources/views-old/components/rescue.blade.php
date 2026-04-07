@php
    $groupedRescueOperation = [];
     $provinceStats = [];
    //Latest Strip Record 
    // Get all provinces
    $allProvinces = \App\Models\Province::all();
    foreach ($allProvinces as $province) {
        $provinceName = $province->name;
        // Find sitrep data for this province
        $sitrepData = $sitrep->firstWhere('province_id', $province->id);
        $rescueCampData = $sitrepData ? json_decode($sitrepData->rescue_operation, true) : [];
        if (!is_array($rescueCampData)) {
            $rescueCampData = [];
        }
        if (is_array($rescueCampData) & count($rescueCampData) > 0) {
            foreach ($rescueCampData as $districtId => $entry) {
                $district = \App\Models\District::find($districtId);
                $districtName = $district ? $district->name : 'Unknown District';

                // Handle multiple entries per district
                $no_of_operation = $no_of_people_rescue = 0;
                $remarks = [];

                $entries = isset($entry[0]) ? $entry : [$entry];
                foreach ($entries as $e) {
                    $no_of_operation += $e['no_of_operation'] ?? 0;
                    $no_of_people_rescue += $e['no_of_people_rescue'] ?? 0;
                    if (!empty($e['remarks'])) $remarks[] = $e['remarks'];
                }

                $groupedRescueOperation[$provinceName][] = [
                    'district' => $districtName,
                    'no_of_operation' => $no_of_operation,
                    'no_of_people_rescue' => $no_of_people_rescue,
                    'remarks' => count($remarks) ? implode(', ', array_unique($remarks)) : '-',
                ];
            }
        }else{
            $groupedRescueOperation[$provinceName][] = [
                'district' => '-',
                'no_of_operation' => 0,
                'no_of_people_rescue' => 0,
                'remarks' => '-',
            ];
        }

    }
    // Collect all provinces from both datasets
        $provinces = array_unique(array_merge(
            array_keys($groupedRescueOperation ?? [])
        ));

        // Initialize totals
        $totals = [];
        $grandTotals = [
            'no_of_operation' => 0,
            'no_of_people_rescue' => 0,
            'total' => 0
        ];

        foreach ($provinces as $province) {
            $relief = collect($groupedRescueOperation[$province] ?? []);

            $totals[$province] = [
                'no_of_operation' => $relief->sum('no_of_operation'),
                'no_of_people_rescue' => $relief->sum('no_of_people_rescue')
            ];

            $grandTotals['no_of_operation'] += $totals[$province]['no_of_operation'];
            $grandTotals['no_of_people_rescue'] += $totals[$province]['no_of_people_rescue'];
            $grandTotals['total'] += $totals[$province]['no_of_operation'];
        }

    use Carbon\Carbon;

    //Cumulative Report
    $groupedCRescueOperation = [];

    foreach ($allSitrep as $sitrepData) {
        $provinceName = $sitrepData->province->name;
        $rescueCCampData = json_decode($sitrepData->rescue_operation, true);
       
        if (is_array($rescueCCampData)) {
            foreach ($rescueCCampData as $districtId => $entry) {
                $district = \App\Models\District::find($districtId);
                $province = $district && $district->province ? $district->province->name : $provinceName;

                $entries = isset($entry[0]) ? $entry : [$entry];
                foreach ($entries as $e) {
                    if (!isset($groupedCRescueOperation[$province])) {
                        $groupedCRescueOperation[$province] = ['no_of_operation' => 0, 'no_of_people_rescue' => 0];
                    }
                    $groupedCRescueOperation[$province]['no_of_operation'] += $e['no_of_operation'] ?? 0;
                    $groupedCRescueOperation[$province]['no_of_people_rescue'] += $e['no_of_people_rescue'] ?? 0;
                }
            }
        }

    }

    // Combine all provinces
    $provincesC = array_unique(array_merge(
        array_keys($groupedCRescueOperation)
    ));

    // Totals setup
    $totalsC = [];
    $grandCTotals = [
        'no_of_operation' => 0,
        'no_of_people_rescue' => 0,
        'total' => 0
    ];

    foreach ($provincesC as $province) {
        $relief = $groupedCRescueOperation[$province] ?? ['no_of_operation' => 0, 'no_of_people_rescue' => 0];
        
        $totalsC[$province] = [
            'no_of_operation' => $relief['no_of_operation'],
            'no_of_people_rescue' => $relief['no_of_people_rescue'],
        ];

        $grandCTotals['no_of_operation'] += $relief['no_of_operation'];
        $grandCTotals['no_of_people_rescue'] += $relief['no_of_people_rescue'];
        $grandCTotals['total'] += $relief['no_of_operation'];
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
                                    <img class="head_img" src="{{ asset('/mazer/static/images/icons/r1.png') }}" alt="">
                                </div>
                                <div class="loss-content">
                                    <h3 class="loss-title">Resuce Operations - Last 24 Hours</h3>
                                    <div class="loss-date">{{Carbon::parse($lastSitrep->date)->format('j F Y')}}</div>
                                    <div class="loss-details5">
                                                                              <span>Rescue Operation: <strong id="last-relief-item">{{$grandTotals['total']}}</strong></span>

                                    </div>
                                </div>
                            </div>

                            
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-12">
                                        <div id="rescueCampChart" class="mb-2"></div>
                                        <table class="table table-bordered">
                                            <thead class="table-secondary text-center">
                                                <tr>
                                                    <th class="vl">Province</th>
                                                    <th>No. of Rescue Operation</th>
                                                    <th>No. of Person Rescued</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach($provinces as $province)
                                                    @php
                                                       $provinceClass = strtolower(str_replace([' ', '&'], ['-', ''], $province));
                                                    @endphp

                                                    <tr class="total province-{{ $provinceClass }}">
                                                        <td>{{ $province }}</td>
                                                        <td class="text-center">{{ $totals[$province]['no_of_operation'] }}</td>
                                                        <td class="text-center">{{ $totals[$province]['no_of_people_rescue'] }}</td>
                                                    </tr>
                                                @endforeach
                                                <tr class="fw-bold table-light">
                                                    <td class="text-end">Total</td>
                                                    <td class="text-center">{{ $grandTotals['no_of_operation'] }}</td>
                                                    <td class="text-center">{{ $grandTotals['no_of_people_rescue'] }}</td>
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
                                    <img class="head_img" src="{{ asset('/mazer/static/images/icons/r2.png') }}" alt="">
                                </div>
                                <div class="loss-content">
                                    <h3 class="loss-title">Resuce Operations - Commulative</h3>
                                    <div class="loss-date">{{Carbon::parse($allSitrep->min('date'))->format('j F Y')}} to {{Carbon::parse($allSitrep->max('date'))->format('j F Y')}}</div>
                                    <div class="loss-details6">
                                                                                <span>Resuce Operations: <strong id="cum-relief-item">{{$grandCTotals['total']}}</strong></span>

                                    </div>
                                </div>
                            </div>

                            
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-12">
                                        <div id="rescueCampCumChart" class="mb-2"></div>
                                            <table class="table table-bordered">
                                                <thead class="table-secondary text-center">
                                                    <tr>
                                                        <th class="vl">Province</th>
                                                        <th>No. of Rescue Operation</th>
                                                        <th>No. of Person Rescued</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @foreach($provincesC as $province)
                                                       @php
                                                       $provinceClass = strtolower(str_replace([' ', '&'], ['-', ''], $province));
                                                    @endphp

                                                    <tr class="total province-{{ $provinceClass }}">
                                                            <td>{{ $province }}</td>
                                                            <td class="text-center">{{ $totalsC[$province]['no_of_operation'] }}</td>
                                                            <td class="text-center">{{ $totalsC[$province]['no_of_people_rescue'] }}</td>
                                                        </tr>
                                                    @endforeach
                                                    <tr class="fw-bold table-light">
                                                        <td class="text-end">Total</td>
                                                        <td class="text-center">{{ $grandCTotals['no_of_operation'] }}</td>
                                                        <td class="text-center">{{ $grandCTotals['no_of_people_rescue'] }}</td>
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
    var chart24h = new ApexCharts(document.querySelector("#rescueCampChart"), {
        chart: {
            type: 'bar',
            height: 350,
            toolbar: {
                show: false // disable the toolbar (removes export options)
            }
        },
        series: [
            {
                name: "No. of Operation",
                data: @json(array_values(array_map(fn($p) => $totals[$p]['no_of_operation'], $provinces)))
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
                borderRadius: 0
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
    var chartCumulative = new ApexCharts(document.querySelector("#rescueCampCumChart"), {
        chart: {
            type: 'bar',
            height: 350,
            toolbar: {
                show: false // disable the toolbar (removes export options)
            }
        },
        series: [
            {
                name: "No. of Operation",
                data: @json(array_values(array_map(fn($p) => $totalsC[$p]['no_of_operation'], $provincesC)))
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
                borderRadius: 0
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

