<?php
    $groupedReliefCamps = [];
    $groupedMedicalCamps = [];
     // Get all provinces
    $allProvinces = \App\Models\Province::all();

    foreach ($allProvinces as $province) {
        $provinceName = $province->name;
        $sitrepData = $sitrep->firstWhere('province_id', $province->id);
        $reliefCampData = json_decode($sitrepData->relief_camps, true);
        $medicalCampData = json_decode($sitrepData->medical_camps, true);
        if (!is_array($reliefCampData)) {
            $groupedReliefCamps = [];
        }
        if (is_array($reliefCampData) & count($reliefCampData) > 0) {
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
        }else{
            $groupedReliefCamps[$provinceName][] = [
                'district' => '-',
                'no_of_camps' => '-',
                'population' => '-',
                'remarks' => '-'
            ];
        }
        if (!is_array($medicalCampData)) {
            $groupedMedicalCamps = [];
        }
        if (is_array($medicalCampData)  & count($medicalCampData) > 0) {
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
        }else{
            $groupedMedicalCamps[$provinceName][] = [
                'district' => '-',
                
                'no_of_camps' => '-',
                'patient' => '-',
                'remarks' => '-'
            ];
        }
    }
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


// Stak Bar chart for flood activity 
$activitySeriesData = [];
$provinceNames = array_keys($groupedLastFlood);
foreach ($floodReliefActivities as $activity) {
    $activityId = $activity->id;
    $activityName = $activity->name;
    $dataPerProvince = [];

    foreach ($provinceNames as $province) {
        $provinceTotal = 0;

        if (!empty($groupedLastFlood[$province])) {
            foreach ($groupedLastFlood[$province] as $entry) {
                if (!empty($entry['data'])) {
                    $provinceTotal += (int) ($entry['data'][$activityId] ?? 0);
                }
            }
        }

        $dataPerProvince[] = $provinceTotal;
    }

    $activitySeriesData[] = [
        'name' => $activityName,
        'data' => $dataPerProvince
    ];
}


$activityCCategories = $floodReliefActivities->pluck('name')->toArray(); // activity names

    $provinceNames = array_keys($groupedCFlood); // province names

    $activityCSeriesData = [];

    foreach ($floodReliefActivities as $activity) {
        $activityId = $activity->id;
        $activityName = $activity->name;
        $dataPerProvince = [];

        foreach ($provinceNames as $province) {
            $value = $groupedCFlood[$province][$activityId] ?? 0;
            $dataPerProvince[] = $value;

            // Optional: update total if needed
            $grandTotals[$activityId] = ($grandTotals[$activityId] ?? 0) + $value;
        }

        $activityCSeriesData[] = [
            'name' => $activityName,
            'data' => $dataPerProvince
        ];
    }

    $grandTotalCFloodItems = 0;
    foreach ($activityCSeriesData as $activitySeries) {
        $grandTotalCFloodItems += array_sum($activitySeries['data']);
    }


?>


<script>
   document.addEventListener('DOMContentLoaded', function () {
        const grandLastTotal = @json($grandLastTotal);
        $('#last-relief-item').text(grandLastTotal )
        const grandTotal = @json($grandCumTotal);
        $('#cum-relief-item').text(grandTotal )

        const options = {
            series: {!! json_encode($activitySeriesData) !!}, // ✅ now activities as series
            chart: {
                type: 'bar',
                height: 700,
                stacked: true,
                stackType: '100%'
            },
            plotOptions: {
                bar: {
                    horizontal: true,
                    dataLabels: {
                        total: {
                            enabled: false,
                            offsetX: 0,
                            style: {
                                fontSize: '13px',
                                fontWeight: 900
                            }
                        }
                    }
                },
            },
            stroke: {
                width: 1,
                colors: ['#fff']
            },
            title: {
                text: 'Province-wise Details',
                align: 'center',
                style: {
                    fontSize: '18px',
                    fontWeight: 'bold'
                }
            },
            xaxis: {
                categories: {!! json_encode($provinceNames) !!}, // ✅ now provinces on x-axis
                labels: {
                    style: {
                        fontSize: '14px',
                        fontWeight: 'bold',
                        fontFamily: 'Arial, sans-serif',
                        colors: '#000'
                    }
                }
            },
            yaxis: {
                title: {
                    text: undefined
                }
            },
            tooltip: {
                y: {
                    formatter: function (val) {
                        return val;
                    }
                }
            },
            fill: {
                opacity: 1
            },
            legend: {
                position: 'bottom',
                horizontalAlign: 'left',
                offsetX: 40,
                fontSize: '14px'
            },
            colors: [
                '#4BC0C0',
                '#fbff2bc7',
                '#FF6384',
                '#36A2EB',
                '#9966FF',
                '#00C49F',
                '#F7786B',
                '#F3BA2F',
                '#8DD1E1'
            ]
        };

        const floodActivityChart = new ApexCharts(document.querySelector("#floodActivityChart"), options);
        floodActivityChart.render();

        // Flood Activity  in Provinces
        const floodActivityCBarOptions = {
            series: {!! json_encode($activityCSeriesData) !!}, // ✅ activities as series
            chart: {
                type: 'bar',
                height: 700,
                stacked: true,
                stackType: '100%'
            },
            plotOptions: {
                bar: {
                    horizontal: true,
                    dataLabels: {
                        total: {
                            enabled: false,
                            offsetX: 0,
                            style: {
                                fontSize: '13px',
                                fontWeight: 900
                            }
                        }
                    }
                },
            },
            stroke: {
                width: 1,
                colors: ['#fff']
            },
            title: {
                text: 'Cumulative Province-wise Details',
                align: 'center',
                style: {
                    fontSize: '18px',
                    fontWeight: 'bold',
                    color: '#000'
                }
            },
            xaxis: {
                categories: {!! json_encode($provinceNames) !!}, // ✅ provinces as categories
                labels: {
                    style: {
                        fontSize: '14px',
                        fontWeight: 'bold',
                        fontFamily: 'Arial, sans-serif',
                        colors: '#000'
                    }
                }
            },
            yaxis: {
                title: {
                    text: undefined
                }
            },
            tooltip: {
                y: {
                    formatter: function (val) {
                        return val;
                    }
                }
            },
            fill: {
                opacity: 1
            },
            legend: {
                position: 'bottom',
                horizontalAlign: 'left',
                offsetX: 40,
                fontSize: '14px'
            },
            colors: [
                '#4BC0C0',
                '#fbff2bc7',
                '#FF6384',
                '#36A2EB',
                '#9966FF',
                '#00C49F',
                '#F7786B',
                '#F3BA2F',
                '#8DD1E1'
            ]
        };

        const floodActivityCChart = new ApexCharts(document.querySelector("#floodActivityCChart"), floodActivityCBarOptions);
        floodActivityCChart.render();


   })
</script>