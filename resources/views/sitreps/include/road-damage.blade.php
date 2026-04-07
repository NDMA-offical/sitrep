<form action="{{ route('sitreps.update', $sitrepId->id) }}" method="POST">
    @csrf
    @method('PUT')
    <div class="col-md-12">
        <div class="card border">
            <div class="card-header text-white">
                <h5>Roads Damaged</h5>
            </div>
            <div class="card-body card-body-form">
                <table class="table table-bordered">
                    <thead class="table-dark">
                        <tr>
                            <th rowspan="2">Province / Region</th>
                            <th rowspan="2">District</th>
                            <th colspan="{{ $roads->count() }}" class="text-center">Roads Damaged</th>
                            <th rowspan="2">Remarks</th>
                            <th rowspan="2">Action</th>
                        </tr>
                        <tr>
                            @foreach ($roads as $road)
                                <th>{{ $road->name }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody id="roads-table-body">
                         @php
                            $colors = ['#a8c8e5', '#ecbcbc', '#baeeca', '#c7d8f0', '#b6f0ef', '#f7ecec', '#dff3b7', '#ebceff'];
                        @endphp
                        @foreach($sitrepData as $index => $sitrepR)
                            @php
                                $roadsData = json_decode($sitrepR->roads, true) ?? [];
                                $districtIds = array_keys($roadsData);
                                if (empty($districtIds)) {
                                    $districtIds = [null];
                                    $roadsData[null] = ['remarks'=>''];
                                }
                                $rowCount = count($districtIds);
                                $color = $colors[$index % count($colors)];
                            @endphp

                            <tbody id="roads-province-{{ $sitrepR->province->id }}" style="background-color: {{ $color }};">
                            @foreach($districtIds as $index => $districtId)
                                @php
                                    $i = $roadsData[$districtId];
                                    $remarks = $i['remarks'] ?? '';
                                @endphp
                                <tr>
                                    @if($index === 0)
                                        <td rowspan="{{ $rowCount }}">
                                            <strong style="color:#000">{{ $sitrepR->province->name }}</strong>
                                            <input type="hidden" name="roads[{{ $sitrepR->province->id }}][province_id]" value="{{ $sitrepR->province->id }}">
                                            <input type="hidden" name="roads[{{ $sitrepR->province->id }}][id]" value="{{ $sitrepR->id }}">
                                        </td>
                                    @endif
                                    <td>
                                        <select name="roads[{{ $sitrepR->province->id }}][districts][]" class="form-control select2">
                                            <option value="" disabled {{ $districtId === null ? 'selected' : '' }}>Select District</option>
                                            @foreach($districts->where('province_id', $sitrepR->province->id) as $district)
                                                <option value="{{ $district->id }}" {{ $district->id == $districtId ? 'selected' : '' }}>
                                                    {{ $district->name }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </td>
                                    @foreach ($roads as $road)
                                        @php
                                            $roadValue = $roadsData[$districtId][$road->id] ?? '';
                                            $isKm = preg_match('/\(?.*kms\)?/i', $road->name) > 0;
                                        @endphp
                                        <td>
                                            <input 
                                                type="{{ $isKm ? 'number' : 'text' }}"
                                                name="roads[{{ $sitrepR->province->id }}][roads][{{ $road->id }}][]"
                                                {{ $isKm ? 'step=0.01' : '' }}
                                                class="form-control"
                                                value="{{ old("roads.{$sitrepR->province->id}.roads.{$road->id}.{$index}", $roadValue) }}">
                                        </td>
                                    @endforeach

                                    <td><input type="text" class="form-control" name="roads[{{ $sitrepR->province->id }}][remarks][]" value="{{ $remarks }}" /></td>
                                    <td>
                                        @if($index === $rowCount - 1)
                                            <button type="button" class="btn btn-success btn-sm" onclick="addRoadRow({{ $sitrepR->province->id }})">+</button>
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
                    <label for="road_remarks" class="col-md-1 col-form-label">Remarks</label>
                    <div class="col-md-11">
                        <textarea name="road_remarks" id="road-remarks" class="form-control" rows="4" placeholder="Enter remarks here...">{{ old('road_remarks', $sitrepId->road_remarks ?? '') }}</textarea>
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
        .create(document.querySelector('#road-remarks'), {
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
    const roads = @json($roads->map(fn($r) => ['id' => $r->id, 'name' => $r->name]));
    // const districts = @json($districts);
    function addRoadRow(provinceId) {
    const tableBody = document.getElementById(`roads-province-${provinceId}`);
    const newRow = document.createElement('tr');

    const districtOptions = districts
        .filter(d => d.province_id === provinceId)
        .map(d => `<option value="${d.id}">${d.name}</option>`)
        .join('');

    // Dynamic road columns
    let roadInputs = '';
    roads.forEach(road => {
        const isKm = road.name.toLowerCase().includes('km');
        roadInputs += `
            <td>
                <input 
                    type="${isKm ? 'number' : 'text'}"
                    name="roads[${provinceId}][roads][${road.id}][]"
                    ${isKm ? 'step=0.01' : ''}
                    class="form-control"
                    value=""/>
            </td>
        `;
    });

    newRow.innerHTML = `
        <td></td>
        <td>
            <select name="roads[${provinceId}][districts][]" class="form-control select2">
                <option value="" disabled selected>Select District</option>
                ${districtOptions}
            </select>
        </td>
        ${roadInputs}
        <td><input type="text" class="form-control" name="roads[${provinceId}][remarks][]" /></td>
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
