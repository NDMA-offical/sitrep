<form action="{{ route('sitreps.update', $sitrepId->id) }}" method="POST">
    @csrf
    @method('PUT')
    <div class="col-md-12">
        <div class="card border">
            <div class="card-header text-white">
                <h5>Crop Damage</h5>
            </div>
            <div class="card-body card-body-form">
                <table class="table table-bordered">
                    <thead class="table-dark text-center">
                        <tr>
                            <th>Province</th>
                            <th>District(s)</th>
                            <th>Land Affected (In Acre)</th>
                            <th>Remarks</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody id="area-table-body">
                         @php
                            $colors = ['#a8c8e5', '#ecbcbc', '#baeeca', '#c7d8f0', '#b6f0ef', '#f7ecec', '#dff3b7', '#ebceff'];
                        @endphp
                        @foreach($sitrepData as $index => $sitrepR)
                            @php
                                $areaData = json_decode($sitrepR->area, true) ?? [];
                                $districtIds = array_keys($areaData);
                                if (empty($districtIds)) {
                                    $districtIds = [null];
                                    $areaData[null] = ['area'=>0,'remarks'=>''];
                                }
                                $rowCount = count($districtIds);
                                $color = $colors[$index % count($colors)];
                            @endphp

                            <tbody id="area-province-{{ $sitrepR->province->id }}" style="background-color: {{ $color }};">
                            @foreach($districtIds as $index => $districtId)
                                @php
                                    $i = $areaData[$districtId];
                                    $area = $i['area'] ?? 0;
                                    $remarks = $i['remarks'] ?? '';
                                @endphp
                                <tr>
                                    @if($index === 0)
                                        <td rowspan="{{ $rowCount }}">
                                            <strong style="color:#000">{{ $sitrepR->province->name }}</strong>
                                            <input type="hidden" name="area[{{ $sitrepR->province->id }}][province_id]" value="{{ $sitrepR->province->id }}">
                                            <input type="hidden" name="area[{{ $sitrepR->province->id }}][id]" value="{{ $sitrepR->id }}">
                                        </td>
                                    @endif
                                    <td>
                                        <select name="area[{{ $sitrepR->province->id }}][districts][]" class="form-control select2">
                                            <option value="" disabled {{ $districtId === null ? 'selected' : '' }}>Select District</option>
                                            @foreach($districts->where('province_id', $sitrepR->province->id) as $district)
                                                <option value="{{ $district->id }}" {{ $district->id == $districtId ? 'selected' : '' }}>
                                                    {{ $district->name }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td><input type="number" class="form-control area" name="area[{{ $sitrepR->province->id }}][area][]" value="{{ $area }}" /></td>
                                    <td><input type="text" class="form-control" name="area[{{ $sitrepR->province->id }}][remarks][]" value="{{ $remarks }}" /></td>
                                    <td>
                                        @if($index === $rowCount - 1)
                                            <button type="button" class="btn btn-success btn-sm" onclick="addareaRow({{ $sitrepR->province->id }})">+</button>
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
                    <label for="area_remarks" class="col-md-1 col-form-label">Remarks</label>
                    <div class="col-md-11">
                        <textarea name="area_remarks" id="area-remarks" class="form-control" rows="4" placeholder="Enter remarks here...">{{ old('area_remarks', $sitrepId->area_remarks ?? '') }}</textarea>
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
        .create(document.querySelector('#area-remarks'), {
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
    function addareaRow(provinceId) {
        const tableBody = document.getElementById(`area-province-${provinceId}`);
        const newRow = document.createElement('tr');

        const districtOptions = districts
            .filter(d => d.province_id === provinceId)
            .map(d => `<option value="${d.id}">${d.name}</option>`)
            .join('');

        newRow.innerHTML = `
            <td></td>
            <td>
                <select name="area[${provinceId}][districts][]" class="form-control select2">
                    <option value="" disabled selected>Select District</option>
                    ${districtOptions}
                </select>
            </td>
            <td><input type="number" class="form-control area" name="area[${provinceId}][area][]" value="0" /></td>
            <td><input type="text" class="form-control" name="area[${provinceId}][remarks][]" /></td>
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
