<form action="{{ route('sitreps.update', $sitrepId->id) }}" method="POST">
    @csrf
    @method('PUT')
    <div class="col-md-12">
        <div class="card border">
            <div class="card-header text-white">
                <h5>Houses Damage and Livestock Perished</h5>
            </div>
            <div class="card-body card-body-form">
                <table class="table table-bordered">
                    <thead class="table-dark">
                        <tr>
                            <th rowspan="2">Province / Region</th>
                            <th rowspan="2">District</th>
                            <th colspan="3" class="text-center">House Damage</th>
                            <th rowspan="2">Livestock</th>
                            <th rowspan="2">Remarks</th>
                            <th rowspan="2">Action</th>
                        </tr>
                        <tr>
                            <th>Partial</th>
                            <th>Full</th>
                            <th>Total</th>
                        </tr>
                    </thead>
                    <tbody id="house-table-body">
                         @php
                            $colors = ['#a8c8e5', '#ecbcbc', '#baeeca', '#c7d8f0', '#b6f0ef', '#f7ecec', '#dff3b7', '#ebceff'];
                        @endphp
                        @foreach($sitrepData as $index => $sitrepI)
                            @php
                                $houseData = json_decode($sitrepI->houses_livestocks, true) ?? [];
                                $districtIds = array_keys($houseData);
                                if (empty($districtIds)) {
                                    $districtIds = [null];
                                    $houseData[null] = ['partial'=>0,'full'=>0,'livestock_perished'=>0,'remarks'=>''];
                                }
                                $rowCount = count($districtIds);
                                $color = $colors[$index % count($colors)];
                            @endphp

                            <tbody id="houses-damage-province-{{ $sitrepI->province->id }}" style="background-color: {{ $color }};">
                            @foreach($districtIds as $index => $districtId)
                                @php
                                    $i = $houseData[$districtId];
                                    $partial = $i['partial'] ?? 0;
                                    $full = $i['full'] ?? 0;
                                    $livestock_perished = $i['livestock_perished'] ?? 0;
                                    $remarks = $i['remarks'] ?? '';
                                @endphp
                                <tr>
                                    @if($index === 0)
                                        <td rowspan="{{ $rowCount }}">
                                            <strong style="color:#000">{{ $sitrepI->province->name }}</strong>
                                            <input type="hidden" name="houses_damage[{{ $sitrepI->province->id }}][province_id]" value="{{ $sitrepI->province->id }}">
                                            <input type="hidden" name="houses_damage[{{ $sitrepI->province->id }}][id]" value="{{ $sitrepI->id }}">
                                        </td>
                                    @endif
                                    <td>
                                        <select name="houses_damage[{{ $sitrepI->province->id }}][districts][]" class="form-control select2">
                                            <option value="" disabled {{ $districtId === null ? 'selected' : '' }}>Select District</option>
                                            @foreach($districts->where('province_id', $sitrepI->province->id) as $district)
                                                <option value="{{ $district->id }}" {{ $district->id == $districtId ? 'selected' : '' }}>
                                                    {{ $district->name }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td><input type="number" class="form-control houses-damage-input partial" name="houses_damage[{{ $sitrepI->province->id }}][partial][]" value="{{ $partial }}" /></td>
                                    <td><input type="number" class="form-control houses-damage-input full" name="houses_damage[{{ $sitrepI->province->id }}][full][]" value="{{ $full }}" /></td>
                                    <td><input type="number" class="form-control total-houses-damage" value="{{ $partial + $full }}" readonly /></td>
                                    <td><input type="number" class="form-control livestock_perished" name="houses_damage[{{ $sitrepI->province->id }}][livestock_perished][]" value="{{ $livestock_perished }}" /></td>
                                    <td><input type="text" class="form-control" name="houses_damage[{{ $sitrepI->province->id }}][remarks][]" value="{{ $remarks }}" /></td>
                                    <td>
                                        @if($index === $rowCount - 1)
                                            <button type="button" class="btn btn-success btn-sm" onclick="addHouseRow({{ $sitrepI->province->id }})">+</button>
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
                    <label for="houses_livestock_remarks" class="col-md-1 col-form-label">Remarks</label>
                    <div class="col-md-11">
                        <textarea name="houses_livestock_remarks" id="house-remarks" class="form-control" rows="4" placeholder="Enter remarks here...">{{ old('houses_livestock_remarks', $sitrepId->houses_livestock_remarks ?? '') }}</textarea>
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
        .create(document.querySelector('#house-remarks'), {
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
    function addHouseRow(provinceId) {
        const tableBody = document.getElementById(`houses-damage-province-${provinceId}`);
        const newRow = document.createElement('tr');

        const districtOptions = districts
            .filter(d => d.province_id === provinceId)
            .map(d => `<option value="${d.id}">${d.name}</option>`)
            .join('');

        newRow.innerHTML = `
            <td></td>
            <td>
                <select name="houses_damage[${provinceId}][districts][]" class="form-control select2">
                    <option value="" disabled selected>Select District</option>
                    ${districtOptions}
                </select>
            </td>
            <td><input type="number" class="form-control houses-damage-input partial" name="houses_damage[${provinceId}][partial][]" value="0" /></td>
            <td><input type="number" class="form-control houses-damage-input full" name="houses_damage[${provinceId}][full][]" value="0" /></td>
            <td><input type="number" class="form-control total-houses-damage" value="0" readonly /></td>
            <td><input type="number" class="form-control livestock_perished" name="houses_damage[${provinceId}][livestock_perished][]" value="0" /></td>
            <td><input type="text" class="form-control" name="houses_damage[${provinceId}][remarks][]" /></td>
            <td>
                <button type="button" class="btn btn-danger btn-sm" onclick="removeRow(this)">−</button>
            </td>
        `;

        tableBody.appendChild(newRow);
        $(newRow).find('.select2').select2({
            placeholder: "Select District",
            width: '100%'
        });
        // Auto update total
        $(newRow).find('.partial, .full').on('input', function () {
            const row = $(this).closest('tr');
            const partial = parseInt(row.find('.partial').val()) || 0;
            const full = parseInt(row.find('.full').val()) || 0;
            row.find('.total-houses-damage').val(partial + full);
        });
    }
</script>
