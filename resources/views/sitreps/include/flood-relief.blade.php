<form action="{{ route('sitreps.update', $sitrepId->id) }}" method="POST">
    @csrf
    @method('PUT')
    <div class="col-md-12">
        <div class="card border">
            <div class="card-header text-white">
                <h5>Flood Relief Activities</h5>
            </div>
            <div class="card-body card-body-form table-responsive">
                <table class="table table-bordered">
                    <thead class="table-dark">
                        <tr>
                            <th rowspan="2">Province / Region</th>
                            <th rowspan="2">District</th>
                            <th colspan="{{ $floodReliefActivities->count() }}" class="text-center">Flood Relief Activities</th>
                            <th rowspan="2">Remarks</th>
                            <th rowspan="2">Action</th>
                        </tr>
                        <tr>
                            @foreach ($floodReliefActivities as $activity)
                                <th>{{ $activity->name }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody id="flood-table-body">
                         @php
                            $colors = ['#a8c8e5', '#ecbcbc', '#baeeca', '#c7d8f0', '#b6f0ef', '#f7ecec', '#dff3b7', '#ebceff'];
                        @endphp
                        @foreach($sitrepData as $index => $sitrepF)
                            @php
                                $floodsData = json_decode($sitrepF->flood_reliefs, true) ?? [];
                                $districtIds = array_keys($floodsData);
                                if (empty($districtIds)) {
                                    $districtIds = [null];
                                    $floodsData[null] = ['remarks'=>''];
                                }
                                $rowCount = count($districtIds);
                                $color = $colors[$index % count($colors)];
                            @endphp

                            <tbody id="flood-province-{{ $sitrepF->province->id }}" style="background-color: {{ $color }};">
                            @foreach($districtIds as $index => $districtId)
                                @php
                                    $i = $floodsData[$districtId];
                                    $remarks = $i['remarks'] ?? '';
                                @endphp
                                <tr>
                                    @if($index === 0)
                                        <td rowspan="{{ $rowCount }}">
                                            <strong style="color:#000">{{ $sitrepF->province->name }}</strong>
                                            <input type="hidden" name="flood_relief[{{ $sitrepF->province->id }}][province_id]" value="{{ $sitrepF->province->id }}">
                                            <input type="hidden" name="flood_relief[{{ $sitrepF->province->id }}][id]" value="{{ $sitrepF->id }}">
                                        </td>
                                    @endif
                                    <td>
                                        <select name="flood_relief[{{ $sitrepF->province->id }}][districts][]" class="form-control select2">
                                            <option value="" disabled {{ $districtId === null ? 'selected' : '' }}>Select District</option>
                                            @foreach($districts->where('province_id', $sitrepF->province->id) as $district)
                                                <option value="{{ $district->id }}" {{ $district->id == $districtId ? 'selected' : '' }}>
                                                    {{ $district->name }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </td>
                                    @foreach ($floodReliefActivities as $activity)
                                        @php
                                            $activityValue = $floodsData[$districtId][$activity->id] ?? '';
                                        @endphp
                                        <td>
                                            <input 
                                                type="number"
                                                name="flood_relief[{{ $sitrepF->province->id }}][flood_relief][{{ $activity->id }}][]"
                                                step="0.5"
                                                class="form-control"
                                                value="{{ old("flood_relief.{$sitrepF->province->id}.flood_relief.{$activity->id}.{$index}", $activityValue) }}">
                                        </td>
                                    @endforeach

                                    <td><input type="text" class="form-control" name="flood_relief[{{ $sitrepF->province->id }}][remarks][]" value="{{ $remarks }}" /></td>
                                    <td>
                                        @if($index === $rowCount - 1)
                                            <button type="button" class="btn btn-success btn-sm" onclick="addFloodRow({{ $sitrepF->province->id }})">+</button>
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
                    <label for="flood_relief_remarks" class="col-md-1 col-form-label">Remarks</label>
                    <div class="col-md-11">
                        <textarea name="flood_relief_remarks" id="flood-relief-remarks" class="form-control" rows="4" placeholder="Enter remarks here...">{{ old('flood_relief_remarks', $sitrepId->flood_relief_remarks ?? '') }}</textarea>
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
        .create(document.querySelector('#flood-relief-remarks'), {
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
    const activity = @json($floodReliefActivities->map(fn($r) => ['id' => $r->id, 'name' => $r->name]));
    // const districts = @json($districts);
    function addFloodRow(provinceId) {
    const tableBody = document.getElementById(`flood-province-${provinceId}`);
    const newRow = document.createElement('tr');

    const districtOptions = districts
        .filter(d => d.province_id === provinceId)
        .map(d => `<option value="${d.id}">${d.name}</option>`)
        .join('');

    // Dynamic Flood columns
    let floodInputs = '';
    activity.forEach(flood => {
        floodInputs += `
            <td>
                <input 
                    type="number"
                    name="flood_relief[${provinceId}][flood_relief][${flood.id}][]"
                    min="0"
                    step="0.5"
                    class="form-control"
                    value=""/>
            </td>
        `;
    });

    newRow.innerHTML = `
        <td></td>
        <td>
            <select name="flood_relief[${provinceId}][districts][]" class="form-control select2">
                <option value="" disabled selected>Select District</option>
                ${districtOptions}
            </select>
        </td>
        ${floodInputs}
        <td><input type="text" class="form-control" name="flood_relief[${provinceId}][remarks][]" /></td>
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
