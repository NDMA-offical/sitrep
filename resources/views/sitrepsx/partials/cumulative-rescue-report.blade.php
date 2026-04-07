@php
    use Carbon\Carbon;

    $groupedRescueOperation = [];

    foreach ($allSitrep as $sitrepData) {
        $provinceName = $sitrepData->province->name;
        $rescueCampData = json_decode($sitrepData->rescue_operation, true);

        if (is_array($rescueCampData)) {
            foreach ($rescueCampData as $districtId => $entry) {
                $district = \App\Models\District::find($districtId);
                $province = $district && $district->province ? $district->province->name : $provinceName;
                $districtName = $district ? $district->name : 'Unknown District';

                $entries = isset($entry[0]) ? $entry : [$entry];

                foreach ($entries as $e) {
                    if (!isset($groupedRescueOperation[$province])) {
                        $groupedRescueOperation[$province] = [
                            'no_of_operation' => 0,
                            'no_of_people_rescue' => 0
                        ];
                    }

                    $groupedRescueOperation[$province]['no_of_operation'] += $e['no_of_operation'] ?? 0;
                    $groupedRescueOperation[$province]['no_of_people_rescue'] += $e['no_of_people_rescue'] ?? 0;
                }
            }
        }
    }

    $provinces = array_keys($groupedRescueOperation ?? []);

    $grandRescueOps = 0;
    $grandRescued = 0;

    foreach ($provinces as $province) {
        $grandRescueOps += $groupedRescueOperation[$province]['no_of_operation'];
        $grandRescued += $groupedRescueOperation[$province]['no_of_people_rescue'];
    }

    // Dates
    $startDate = $allSitrep->min('date') ? Carbon::parse($allSitrep->min('date'))->format('j F Y') : 'N/A';
    $endDate = $allSitrep->max('date') ? Carbon::parse($allSitrep->max('date'))->format('j F Y') : 'N/A';
@endphp

<div class="mx-5">
    @if(count($groupedRescueOperation) > 0)
        <h6 class="mb-3">
            <span class="text-decoration-underline">
                Cumulative State of Rescue Operations -(From {{ $startDate }} to {{ $endDate }})
            </span>
        </h6>
        <table class="table table-bordered mt-3">
            <thead class="table-secondary text-center">
                <tr>
                    <th>Description</th>
                    @foreach ($provinces as $province)
                        <th>{{ $province }}</th>
                    @endforeach
                    <th>Total</th>
                </tr>
            </thead>
            <tbody>
                {{-- Row: No of Rescue Operations --}}
                <tr>
                    <td>No of Rescue Operations</td>
                    @foreach ($provinces as $province)
                        <td class="text-center">{{ $groupedRescueOperation[$province]['no_of_operation'] }}</td>
                    @endforeach
                    <td class="text-center fw-bold">{{ $grandRescueOps }}</td>
                </tr>

                {{-- Row: No of Persons Rescued --}}
                <tr>
                    <td>No of Persons Rescued</td>
                    @foreach ($provinces as $province)
                        <td class="text-center">{{ $groupedRescueOperation[$province]['no_of_people_rescue'] }}</td>
                    @endforeach
                    <td class="text-center fw-bold">{{ $grandRescued }}</td>
                </tr>
            </tbody>
        </table>
    @endif
</div>
