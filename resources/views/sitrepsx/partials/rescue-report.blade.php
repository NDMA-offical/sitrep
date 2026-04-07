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
    
        <table class="table table-bordered mt-4">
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
                    <td>No of Rescue Operation</td>
                    @foreach ($provinces as $province)
                        <td class="text-center">{{ $rescueTotals[$province]['operations'] }}</td>
                    @endforeach
                    <td class="text-center fw-bold">{{ $grandRescueOps }}</td>
                </tr>

                {{-- Row: No of Person Rescued --}}
                <tr>
                    <td>No of Person Rescued</td>
                    @foreach ($provinces as $province)
                        <td class="text-center">{{ $rescueTotals[$province]['rescued'] }}</td>
                    @endforeach
                    <td class="text-center fw-bold">{{ $grandRescued }}</td>
                </tr>
            </tbody>
        </table>
    @if($sitrep[0]->rescue_operation_remarks)
        <p class="text-dark"><strong>{{$sitrep[0]->rescue_operation_remarks}}</strong></p>
    @else
        <p class="text-dark mx-3"><strong>NTR</strong></p>
    @endif
</div>