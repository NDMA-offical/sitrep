{{-- Date Filter Form --}}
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
    @endphp
<div class="mx-5">
    @php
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
        }
    @endphp
    
        <table class="table table-bordered">
            <thead class="table-secondary text-center">
                <tr>
                    <th>Description</th>
                    @foreach($provinces as $province)
                        <th>{{ $province }}</th>
                    @endforeach
                    <th>Total</th>
                </tr>
            </thead>
            <tbody>
                {{-- Row: No of Relief Camps --}}
                <tr>
                    <td>No of Relief Camps</td>
                    @foreach($provinces as $province)
                        <td class="text-center">{{ $totals[$province]['relief_camps'] }}</td>
                    @endforeach
                    <td class="text-center fw-bold">{{ $grandTotals['relief_camps'] }}</td>
                </tr>

                {{-- Row: No of Person in Relief Camp --}}
                <tr>
                    <td>No of Person in Relief Camp</td>
                    @foreach($provinces as $province)
                        <td class="text-center">{{ $totals[$province]['relief_population'] }}</td>
                    @endforeach
                    <td class="text-center fw-bold">{{ $grandTotals['relief_population'] }}</td>
                </tr>

                {{-- Row: No of Medical Camps --}}
                <tr>
                    <td>No of Medical Camp</td>
                    @foreach($provinces as $province)
                        <td class="text-center">{{ $totals[$province]['medical_camps'] }}</td>
                    @endforeach
                    <td class="text-center fw-bold">{{ $grandTotals['medical_camps'] }}</td>
                </tr>

                {{-- Row: No of Persons Treated --}}
                <tr>
                    <td>No of Persons Treated</td>
                    @foreach($provinces as $province)
                        <td class="text-center">{{ $totals[$province]['medical_patients'] }}</td>
                    @endforeach
                    <td class="text-center fw-bold">{{ $grandTotals['medical_patients'] }}</td>
                </tr>
            </tbody>
        </table>
    
    @if($sitrep[0]->relief_camps_remarks)
        <p class="text-dark"><strong>{{$sitrep[0]->relief_camps_remarks}}</strong></p>
    @else
        <p class="text-dark mx-3"><strong>NTR</strong></p>
    @endif
</div>