<form action="{{ route('sitreps.update', $sitrepId->id) }}" method="POST">
    @csrf
    @method('PUT')

    <div class="col-md-12">
        <div class="card border">
            <div class="card-header text-white">
                <h5>Federal Relief Efforts</h5>
            </div>

            <div class="card-body card-body-form table-responsive">
                <table class="table table-bordered">
                    <thead class="table-dark">
                        <tr>
                            <th rowspan="2">Province / Region</th>
                            <th rowspan="2">District</th>
                            <th colspan="{{ $floodReliefActivities->count() }}" class="text-center">
                                Federal Relief Efforts
                            </th>
                            <th rowspan="2">Remarks</th>
                            <th rowspan="2">Action</th>
                        </tr>
                        <tr>
                            @foreach ($floodReliefActivities as $activity)
                                <th>{{ $activity->name }}</th>
                            @endforeach
                        </tr>
                    </thead>

                    <tbody id="federal-table-body">
                        @php
                            $colors = ['#a8c8e5', '#ecbcbc', '#baeeca', '#c7d8f0', '#b6f0ef', '#f7ecec', '#dff3b7', '#ebceff'];
                        @endphp

                        @foreach($provinces as $pIndex => $province)
                            @php
                                $relief = $federalReliefs->firstWhere('province_id', $province->id);

                                // Decode JSON field
                                $floodsData = $relief->flood_reliefs ?? [];
                                $districtIds = array_keys($floodsData ?? []);

                                if (empty($districtIds)) {
                                    $districtIds = [null];
                                    $floodsData[null] = ['remarks' => ''];
                                }

                                $rowCount = count($districtIds);
                                $color = $colors[$pIndex % count($colors)];
                            @endphp

                            <tbody id="federal-province-{{ $province->id }}" style="background-color: {{ $color }};">
                            @foreach($districtIds as $rowIndex => $districtId)
                                @php
                                    $rowData = $floodsData[$districtId] ?? [];
                                    $remarks = $rowData['remarks'] ?? '';
                                @endphp
                                <tr>
                                    @if($rowIndex === 0)
                                        <td rowspan="{{ $rowCount }}">
                                            <strong style="color:#000">{{ $province->name }}</strong>
                                            <input type="hidden" name="federal_relief[{{ $province->id }}][province_id]" value="{{ $province->id }}">
                                            <input type="hidden" name="federal_relief[{{ $province->id }}][id]" value="{{ $relief->id ?? '' }}">
                                        </td>
                                    @endif

                                    <td>
                                        <select name="federal_relief[{{ $province->id }}][districts][]" class="form-control select2">
                                            <option value="" disabled {{ $districtId === null ? 'selected' : '' }}>Select District</option>
                                            @foreach($districts->where('province_id', $province->id) as $district)
                                                <option value="{{ $district->id }}" {{ $district->id == $districtId ? 'selected' : '' }}>
                                                    {{ $district->name }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </td>

                                    @foreach ($floodReliefActivities as $activity)
                                        @php
                                            $activityValue = $rowData[$activity->id] ?? '';
                                        @endphp
                                        <td>
                                            <input 
                                                type="number"
                                                name="federal_relief[{{ $province->id }}][flood_relief][{{ $activity->id }}][]"
                                                class="form-control"
                                                step="0.5"
                                                value="{{ old("federal_relief.{$province->id}.flood_relief.{$activity->id}.{$rowIndex}", $activityValue) }}">
                                        </td>
                                    @endforeach

                                    <td>
                                        <input type="text" class="form-control" 
                                            name="federal_relief[{{ $province->id }}][remarks][]"
                                            value="{{ $remarks }}" />
                                    </td>
                                    <td>
                                        @if($rowIndex === $rowCount - 1)
                                            <button type="button" class="btn btn-success btn-sm" onclick="addFRow({{ $province->id }})">+</button>
                                        @else
                                            <button type="button" class="btn btn-danger btn-sm" onclick="removeRow(this)">−</button>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                            </tbody>
                        @endforeach
                    </tbody>
                </table>

                {{-- Global Remarks --}}
                <div class="form-group mb-3 p-2 row">
                    <label for="federal_relief_remarks" class="col-md-1 col-form-label">Remarks</label>
                    <div class="col-md-11">
                        <textarea name="federal_relief_remarks" id="federal-relief-remark" class="form-control" rows="4" placeholder="Enter remarks here...">{{ old('federal_relief_remarks', $sitrepId->federal_relief_remarks ?? '') }}</textarea>
                    </div>
                </div>

                <div class="m-3">
                    <button type="submit" class="btn btn-primary">Save</button>
                </div>
            </div>
        </div>
    </div>
</form>

{{-- JS --}}
<script>
    const activit = @json($floodReliefActivities->map(fn($r) => ['id' => $r->id, 'name' => $r->name]));
    const district = @json($districts);

    function addFRow(provinceId) {
        const tableBody = document.getElementById(`federal-province-${provinceId}`);
        const newRow = document.createElement('tr');

        const districtOptions = district
            .filter(d => d.province_id === provinceId)
            .map(d => `<option value="${d.id}">${d.name}</option>`)
            .join('');

        let floodInputs = '';
        activit.forEach(flood => {
            floodInputs += `
                <td>
                    <input 
                        type="number"
                        name="federal_relief[${provinceId}][flood_relief][${flood.id}][]"
                        step="0.5"
                        class="form-control"
                        value=""/>
                </td>
            `;
        });

        newRow.innerHTML = `
            <td></td>
            <td>
                <select name="federal_relief[${provinceId}][districts][]" class="form-control select2">
                    <option value="" disabled selected>Select District</option>
                    ${districtOptions}
                </select>
            </td>
            ${floodInputs}
            <td><input type="text" class="form-control" name="federal_relief[${provinceId}][remarks][]" /></td>
            <td>
                <button type="button" class="btn btn-danger btn-sm" onclick="removeRow(this)">−</button>
            </td>
        `;

        tableBody.appendChild(newRow);

        // re-init select2
        $(newRow).find('.select2').select2({ width: '100%' });
    }

    function removeRow(btn) {
        btn.closest('tr').remove();
    }
</script>
