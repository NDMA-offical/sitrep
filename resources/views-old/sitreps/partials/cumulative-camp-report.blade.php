@php
    use Carbon\Carbon;

    $groupedReliefCamps = [];
    $groupedMedicalCamps = [];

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
                    if (!isset($groupedReliefCamps[$province])) {
                        $groupedReliefCamps[$province] = ['no_of_camps' => 0, 'population' => 0];
                    }
                    $groupedReliefCamps[$province]['no_of_camps'] += $e['no_of_camps'] ?? 0;
                    $groupedReliefCamps[$province]['population'] += $e['population'] ?? 0;
                }
            }
        }

        if (is_array($medicalCampData)) {
            foreach ($medicalCampData as $districtId => $entry) {
                $district = \App\Models\District::find($districtId);
                $province = $district && $district->province ? $district->province->name : $provinceName;

                $entries = isset($entry[0]) ? $entry : [$entry];
                foreach ($entries as $e) {
                    if (!isset($groupedMedicalCamps[$province])) {
                        $groupedMedicalCamps[$province] = ['no_of_camps' => 0, 'patients' => 0];
                    }
                    $groupedMedicalCamps[$province]['no_of_camps'] += $e['no_of_camps'] ?? 0;
                    $groupedMedicalCamps[$province]['patients'] += $e['patient'] ?? 0;
                }
            }
        }

    }

    // Combine all provinces
    $provinces = array_unique(array_merge(
        array_keys($groupedReliefCamps),
        array_keys($groupedMedicalCamps)
    ));

    // Totals setup
    $totals = [];
    $grandTotals = [
        'relief_camps' => 0,
        'relief_population' => 0,
        'medical_camps' => 0,
        'medical_patients' => 0,
    ];

    foreach ($provinces as $province) {
        $relief = $groupedReliefCamps[$province] ?? ['no_of_camps' => 0, 'population' => 0];
        $medical = $groupedMedicalCamps[$province] ?? ['no_of_camps' => 0, 'patients' => 0];

        $totals[$province] = [
            'relief_camps' => $relief['no_of_camps'],
            'relief_population' => $relief['population'],
            'medical_camps' => $medical['no_of_camps'],
            'medical_patients' => $medical['patients'],
        ];

        $grandTotals['relief_camps'] += $relief['no_of_camps'];
        $grandTotals['relief_population'] += $relief['population'];
        $grandTotals['medical_camps'] += $medical['no_of_camps'];
        $grandTotals['medical_patients'] += $medical['patients'];
    }

    // Heading Dates
    $startDate = $allSitrep->min('date') ? Carbon::parse($allSitrep->min('date'))->format('j F Y') : 'N/A';
    $endDate = $allSitrep->max('date') ? Carbon::parse($allSitrep->max('date'))->format('j F Y') : 'N/A';
@endphp

<div class="mx-5">
    @if(count($totals) > 0)
    <h5 class="mb-3 sub-heading-custom">
            Cumulative State of Relief Camps - (From {{ $startDate }} to {{ $endDate }})
    </h5>

    <table class="table table-bordered">
        <thead class="table-secondary text-center">
            <tr>
                <th>Province</th>
                <th>No. of Relief Camps</th>
                <th>No. of Person in Relief Camp</th>
                <th>No. of Persons Treated</th>
                <th>No. of Persons Treated</th>
                <!-- <th>Total</th> -->
            </tr>
        </thead>
        <tbody>
            @php
                $grandTotal = [
                    'relief_camps' => 0,
                    'relief_population' => 0,
                    'medical_camps' => 0,
                    'medical_patients' => 0
                ]
            @endphp
            @foreach($provinces as $province)
                <tr>
                    <td><strong>{{$province}}</strong></td>
                    <td class="text-center">{{ $totals[$province]['relief_camps'] }}</td>
                    <td class="text-center">{{ $totals[$province]['relief_population'] }}</td>
                    <td class="text-center">{{ $totals[$province]['medical_camps'] }}</td>
                    <td class="text-center">{{ $totals[$province]['medical_patients'] }}</td>
                    <!-- <td class="text-center"><strong>{{ $totals[$province]['relief_camps'] + $totals[$province]['relief_population'] + $totals[$province]['medical_camps'] + $totals[$province]['medical_patients'] }}</strong></td> -->
                </tr>
                @php
                    $grandTotal['relief_camps'] += $totals[$province]['relief_camps'];
                    $grandTotal['relief_population'] += $totals[$province]['relief_population'];
                    $grandTotal['medical_camps'] += $totals[$province]['medical_camps'];
                    $grandTotal['medical_patients'] += $totals[$province]['medical_patients'];
                @endphp
            @endforeach
            <tr class="grand-total">
                <td><strong>Grand Total</strong></td>
                <td class="text-center"><strong>{{$grandTotal['relief_camps']}}</strong></td>
                <td class="text-center"><strong>{{$grandTotal['relief_population']}}</strong></td>
                <td class="text-center"><strong>{{$grandTotal['medical_camps']}}</strong></td>
                <td class="text-center"><strong>{{$grandTotal['medical_patients']}}</strong></td>
                <!-- <td class="text-center"><strong>{{$grandTotal['relief_camps'] + $grandTotal['relief_population'] + $grandTotal['medical_camps'] + $grandTotal['medical_patients']}}</strong></td> -->
            </tr>  
        </tbody>
    </table>
    @endif
</div>
