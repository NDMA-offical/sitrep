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
    <h6 class="mb-3">
        <span class="text-decoration-underline">
            Cumulative State of Relief Camps -(From {{ $startDate }} to {{ $endDate }})
        </span>
    </h6>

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
            <tr>
                <td>No of Relief Camps</td>
                @foreach($provinces as $province)
                    <td class="text-center">{{ $totals[$province]['relief_camps'] }}</td>
                @endforeach
                <td class="text-center fw-bold">{{ $grandTotals['relief_camps'] }}</td>
            </tr>

            <tr>
                <td>No of Person in Relief Camp</td>
                @foreach($provinces as $province)
                    <td class="text-center">{{ $totals[$province]['relief_population'] }}</td>
                @endforeach
                <td class="text-center fw-bold">{{ $grandTotals['relief_population'] }}</td>
            </tr>

            <tr>
                <td>No of Medical Camps</td>
                @foreach($provinces as $province)
                    <td class="text-center">{{ $totals[$province]['medical_camps'] }}</td>
                @endforeach
                <td class="text-center fw-bold">{{ $grandTotals['medical_camps'] }}</td>
            </tr>

            <tr>
                <td>No of Persons Treated</td>
                @foreach($provinces as $province)
                    <td class="text-center">{{ $totals[$province]['medical_patients'] }}</td>
                @endforeach
                <td class="text-center fw-bold">{{ $grandTotals['medical_patients'] }}</td>
            </tr>
        </tbody>
    </table>
    @endif
</div>
