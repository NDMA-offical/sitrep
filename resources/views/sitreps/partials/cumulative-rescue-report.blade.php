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
        <h5 class="mb-3  sub-heading-custom">
                Cumulative State of Rescue Operations - (From {{ $startDate }} to {{ $endDate }})
        </h5>
        <table class="table table-bordered mt-4">
            <thead class="table-secondary text-center">
                <tr>
                    <th>Province</th>
                    <th>No. of Rescue Operation</th>
                    <th>No. of Person Rescued</th>
                    <!-- <th>Total</th> -->
                </tr>
            </thead>
            <tbody>
                @php
                    $grandTotal = [
                        'no_of_operation' => 0,
                        'no_of_people_rescue' => 0
                    ]
                @endphp
                @foreach($provinces as $province)
                    <tr>
                        <td><strong>{{$province}}</strong></td>
                        <td class="text-center">{{ $groupedRescueOperation[$province]['no_of_operation'] }}</td>
                        <td class="text-center">{{ $groupedRescueOperation[$province]['no_of_people_rescue'] }}</td>
                        <!-- <td class="text-center"><strong>{{ $groupedRescueOperation[$province]['no_of_operation'] + $groupedRescueOperation[$province]['no_of_people_rescue'] }}</strong></td> -->
                    </tr>
                    @php
                        $grandTotal['no_of_operation'] += $groupedRescueOperation[$province]['no_of_operation'];
                        $grandTotal['no_of_people_rescue'] += $groupedRescueOperation[$province]['no_of_people_rescue'];
                    @endphp
                @endforeach
                <tr class="grand-total">
                    <td><strong>Grand Total</strong></td>
                    <td class="text-center"><strong>{{$grandTotal['no_of_operation']}}</strong></td>
                    <td class="text-center"><strong>{{$grandTotal['no_of_people_rescue']}}</strong></td>
                    <!-- <td class="text-center"><strong>{{$grandTotal['no_of_operation'] + $grandTotal['no_of_people_rescue'] }}</strong></td> -->
                </tr>
            </tbody>
        </table>
    @endif
</div>
