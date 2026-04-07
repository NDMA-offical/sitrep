<form action="{{ route('sitreps.update', $sitrepId->id) }}" method="POST">
    @csrf
    @method('PUT')
    <div class="col-md-12">
        <div class="card border">
            <div class="card-header text-white">
                <h5>Bridge Damaged</h5>
            </div>
            <div class="card-body card-body-form">
                <table class="table table-bordered">
                    <thead class="table-dark">
                        <tr>
                            <th rowspan="2">Province / Region</th>
                            <th rowspan="2">District</th>
                            <th colspan="{{ $bridges->count() }}" class="text-center">Bridge Damaged</th>
                            <th rowspan="2">Remarks</th>
                            <th rowspan="2">Action</th>
                        </tr>
                        <tr>
                            @foreach ($bridges as $bridge)
                                <th>{{ $bridge->name }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody id="bridge-table-body">
                         @php
                            $colors = ['#a8c8e5', '#ecbcbc', '#baeeca', '#c7d8f0', '#b6f0ef', '#f7ecec', '#dff3b7', '#ebceff'];
                        @endphp
                        @foreach($sitrepData as $index => $sitrepB)
                            @php
                                $bridgesData = json_decode($sitrepB->bridges, true) ?? [];
                                $districtIds = array_keys($bridgesData);
                                if (empty($districtIds)) {
                                    $districtIds = [null];
                                    $bridgesData[null] = ['remarks'=>''];
                                }
                                $rowCount = count($districtIds);
                                $color = $colors[$index % count($colors)];
                            @endphp

                            <tbody id="bridges-province-{{ $sitrepB->province->id }}" style="background-color: {{ $color }};">
                            @foreach($districtIds as $index => $districtId)
                                @php
                                    $i = $bridgesData[$districtId];
                                    $remarks = $i['remarks'] ?? '';
                                @endphp
                                <tr>
                                    @if($index === 0)
                                        <td rowspan="{{ $rowCount }}">
                                            <strong style="color:#000">{{ $sitrepB->province->name }}</strong>
                                            <input type="hidden" name="bridges[{{ $sitrepB->province->id }}][province_id]" value="{{ $sitrepB->province->id }}">
                                            <input type="hidden" name="bridges[{{ $sitrepB->province->id }}][id]" value="{{ $sitrepB->id }}">
                                        </td>
                                    @endif
                                    <td>
                                        <select name="bridges[{{ $sitrepB->province->id }}][districts][]" class="form-control select2">
                                            <option value="" disabled {{ $districtId === null ? 'selected' : '' }}>Select District</option>
                                            @foreach($districts->where('province_id', $sitrepB->province->id) as $district)
                                                <option value="{{ $district->id }}" {{ $district->id == $districtId ? 'selected' : '' }}>
                                                    {{ $district->name }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </td>
                                    @foreach ($bridges as $bridge)
                                        @php
                                            $bridgeValue = $bridgesData[$districtId][$bridge->id] ?? '';
                                        @endphp
                                        <td>
                                            <input 
                                                type="text"
                                                name="bridges[{{ $sitrepB->province->id }}][bridges][{{ $bridge->id }}][]"
                                                class="form-control"
                                                value="{{ old("bridges.{$sitrepB->province->id}.bridges.{$bridge->id}.{$index}", $bridgeValue) }}">
                                        </td>
                                    @endforeach

                                    <td><input type="text" class="form-control" name="bridges[{{ $sitrepB->province->id }}][remarks][]" value="{{ $remarks }}" /></td>
                                    <td>
                                        @if($index === $rowCount - 1)
                                            <button type="button" class="btn btn-success btn-sm" onclick="addBridgeRow({{ $sitrepB->province->id }})">+</button>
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
                <div class="form-group mb-3 p-2 row">
                    <label for="bridge_remarks" class="col-md-1 col-form-label">Remarks</label>
                    <div class="col-md-11">
                        <textarea name="bridge_remarks" id="bridge-remarks" class="form-control" rows="4" placeholder="Enter remarks here...">{{ old('bridge_remarks', $sitrepId->bridge_remarks ?? '') }}</textarea>
                    </div>
                </div>
                <div class="m-3">
                    <button type="submit" class="btn btn-primary">Save</button>
                </div>
            </div>
        </div>
    </div>
</form>
<script src="https://cdn.ckeditor.com/ckeditor5/41.1.0/classic/ckeditor.js"></script>
<script>
    ClassicEditor
        .create(document.querySelector('#bridge-remarks'), {
            toolbar: [
                'undo', 'redo', 
                '|', 
                'bold', 'italic', 'underline', 
                '|', 
                'bulletedList', 'numberedList', 
                '|', 
                'alignment', 
                '|', 
                'removeFormat'
            ]
        })
        .catch(error => {
            console.error(error);
        });
</script>
<script>
    const bridges = @json($bridges->map(fn($r) => ['id' => $r->id, 'name' => $r->name]));
    // const districts = @json($districts);
    function addBridgeRow(provinceId) {
    const tableBody = document.getElementById(`bridges-province-${provinceId}`);
    const newRow = document.createElement('tr');

    const districtOptions = districts
        .filter(d => d.province_id === provinceId)
        .map(d => `<option value="${d.id}">${d.name}</option>`)
        .join('');

    // Dynamic bridges columns
    let bridgeInputs = '';
    bridges.forEach(bridge => {
        const isKm = bridge.name.toLowerCase().includes('km');
        bridgeInputs += `
            <td>
                <input 
                    type="text"
                    name="bridges[${provinceId}][bridges][${bridge.id}][]"
                    class="form-control"
                    value=""/>
            </td>
        `;
    });

    newRow.innerHTML = `
        <td></td>
        <td>
            <select name="bridges[${provinceId}][districts][]" class="form-control select2">
                <option value="" disabled selected>Select District</option>
                ${districtOptions}
            </select>
        </td>
        ${bridgeInputs}
        <td><input type="text" class="form-control" name="bridges[${provinceId}][remarks][]" /></td>
        <td>
            <button type="button" class="btn btn-danger btn-sm" onclick="removeRow(this)">−</button>
        </td>
    `;

    tableBody.appendChild(newRow);
    $(newRow).find('.select2').select2({
        placeholder: "Select District",
        width: '100%'
    });
}

</script>
