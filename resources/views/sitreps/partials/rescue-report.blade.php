{{-- Date Filter Form --}}
@php
    $groupedRescueOperation = [];

    foreach ($sitrep as $sitrepData) {
        $provinceName = $sitrepData->province->name;
        $rescueCampData = json_decode($sitrepData->rescue_operation, true);

        if (is_array($rescueCampData)) {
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
        }

    }
@endphp
<div class="mx-5">
    @php
        $provinces = array_keys($groupedRescueOperation ?? []);

        $rescueTotals = [];
        $grandRescueOps = 0;
        $grandRescued = 0;

        foreach ($provinces as $province) {
            $operations = collect($groupedRescueOperation[$province] ?? []);

            $rescueTotals[$province] = [
                'operations' => $operations->sum('no_of_operation'),
                'rescued' => $operations->sum('no_of_people_rescue'),
            ];

            $grandRescueOps += $rescueTotals[$province]['operations'];
            $grandRescued += $rescueTotals[$province]['rescued'];
        }
    @endphp
    @if(count($provinces))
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
                        'operations' => 0,
                        'rescued' => 0
                    ]
                @endphp
                @foreach($provinces as $province)
                    <tr>
                        <td><strong>{{$province}}</strong></td>
                        <td class="text-center">{{ $rescueTotals[$province]['operations'] }}</td>
                        <td class="text-center">{{ $rescueTotals[$province]['rescued'] }}</td>
                        <!-- <td class="text-center"><strong>{{ $rescueTotals[$province]['operations'] + $rescueTotals[$province]['rescued'] }}</strong></td> -->
                    </tr>
                    @php
                        $grandTotal['operations'] += $rescueTotals[$province]['operations'];
                        $grandTotal['rescued'] += $rescueTotals[$province]['rescued'];
                    @endphp
                @endforeach
                <tr class="grand-total">
                    <td><strong>Grand Total</strong></td>
                    <td class="text-center"><strong>{{$grandTotal['operations']}}</strong></td>
                    <td class="text-center"><strong>{{$grandTotal['rescued']}}</strong></td>
                    <!-- <td class="text-center"><strong>{{$grandTotal['operations'] + $grandTotal['rescued'] }}</strong></td> -->
                </tr>
            </tbody>
        </table>
    @endif
    @if((isset($sitrep[0]->rescue_operation_remarks) && $sitrep[0]->rescue_operation_remarks) || count($provinces) > 0)
        <p class="text-dark"><strong>{!! $sitrep[0]->rescue_operation_remarks !!}</strong></p>
    @else
        <p class="text-dark mx-3"><strong>NTR</strong></p>
    @endif
</div>