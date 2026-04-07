<form action="{{ route('sitreps.update', $sitrepId->id) }}" method="POST"  enctype="multipart/form-data">
    @csrf
    @method('PUT')
    <div class="col-md-12">
        <div class="card border">
            <div class="card-header text-white">
                <h5>Deaths</h5>
            </div>
            <div class="card-body card-body-form">
                <table class="table table-bordered">
                    <thead class="table-primary text-center">
                        <tr>
                            <th>Province</th>
                            <th>District(s)</th>
                            <th>Male</th>
                            <th>Female</th>
                            <th>Children</th>
                            <th>Total</th>
                            <th>Cause Of Death</th>
                            <th>Remarks</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody id="deaths-table-body">
                        @php
                            $colors = ['#a8c8e5', '#ecbcbc', '#baeeca', '#c7d8f0', '#b6f0ef', '#f7ecec', '#dff3b7', '#ebceff'];
                        @endphp

                        @foreach($sitrepData as $index => $sitrepD)
                            @php
                                $deathsData = json_decode($sitrepD->deaths, true);
                                // If deathsData is not an array, force default one empty row
                                if (!is_array($deathsData) || empty($deathsData)) {
                                    $deathsData = [
                                        [
                                            'district_id' => null,
                                            'male' => 0,
                                            'female' => 0,
                                            'children' => 0,
                                            'cause_of_death' => '',
                                            'remarks' => '',
                                        ]
                                    ];
                                }

                                $rowCount = count($deathsData);
                                $color = $colors[$index % count($colors)];
                            @endphp

                            <tbody id="province-{{ $sitrepD->province->id }}" style="background-color: {{ $color }};">
                                @foreach($deathsData as $i => $d)
                                    @php
                                        $districtId = $d['district_id'] ?? null;
                                        $male = $d['male'] ?? 0;
                                        $female = $d['female'] ?? 0;
                                        $children = $d['children'] ?? 0;
                                        $cause = $d['cause_of_death'] ?? '';
                                        $remarks = $d['remarks'] ?? '';
                                    @endphp

                                    <tr>
                                        @if($i === 0)
                                            <td rowspan="{{ $rowCount }}">
                                                <strong style="color:#000">{{ $sitrepD->province->name }}</strong>
                                                <input type="hidden"
                                                    name="deaths[{{ $sitrepD->province->id }}][province_id]"
                                                    value="{{ $sitrepD->province->id }}">
                                                <input type="hidden"
                                                    name="deaths[{{ $sitrepD->province->id }}][id]"
                                                    value="{{ $sitrepD->id }}">
                                            </td>
                                        @endif

                                        <td>
                                            <select name="deaths[{{ $sitrepD->province->id }}][districts][]"
                                                    class="form-control select2">
                                                <option value="" disabled {{ $districtId === null ? 'selected' : '' }}>Select District</option>
                                                @foreach($districts->where('province_id', $sitrepD->province->id) as $district)
                                                    <option value="{{ $district->id }}"
                                                        {{ $district->id == $districtId ? 'selected' : '' }}>
                                                        {{ $district->name }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </td>

                                        <td><input type="number" class="form-control male"
                                                name="deaths[{{ $sitrepD->province->id }}][male][]"
                                                value="{{ $male }}" /></td>
                                        <td><input type="number" class="form-control female"
                                                name="deaths[{{ $sitrepD->province->id }}][female][]"
                                                value="{{ $female }}" /></td>
                                        <td><input type="number" class="form-control children"
                                                name="deaths[{{ $sitrepD->province->id }}][children][]"
                                                value="{{ $children }}" /></td>
                                        <td><input type="number" class="form-control total"
                                                value="{{ $male + $female + $children }}" readonly /></td>
                                        <td>
                                            <select class="form-control"
                                                    name="deaths[{{ $sitrepD->province->id }}][cause_of_death][]">
                                                <option value="" disabled {{ empty($cause) ? 'selected' : '' }}>Select Cause</option>
                                                @foreach($causes->sortBy('sort_order') as $c)
                                                    <option value="{{ $c->id }}" {{ (string) $cause === (string) $c->id ? 'selected' : '' }}>
                                                        {{ $c->title }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </td>
                                        <td><input type="text" class="form-control"
                                                name="deaths[{{ $sitrepD->province->id }}][remarks][]"
                                                value="{{ $remarks }}" /></td>

                                        <td>
                                            @if($i === $rowCount - 1)
                                                <button type="button" class="btn btn-success btn-sm"
                                                        onclick="addRow({{ $sitrepD->province->id }})">+</button>
                                            @else
                                                <button type="button" class="btn btn-danger btn-sm"
                                                        onclick="removeRow(this)">−</button>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        @endforeach
                    </tbody>

                </table>
                <div class="row p-3">

                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="current-death-image">{{ __('Current Image') }}</label>
                            <input type="file" 
                                name="current_death_image" 
                                id="current-death-image" 
                                accept="image/*" 
                                class="form-control @error('current_death_image') is-invalid @enderror" />
                                
                            @if(!empty($sitrepId->current_death_image))
                                <div class="mt-2">
                                    <img src="{{ asset('storage/' . $sitrepId->current_death_image) }}" 
                                        alt="Current Image" 
                                        class="img-thumbnail" 
                                        style="max-height: 150px;">
                                </div>
                            @endif
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="cumulative-death-image">{{ __('Cumulative Image') }}</label>
                            <input type="file" 
                                name="cumulative_death_image" 
                                id="cumulative-death-image" 
                                accept="image/*" 
                                class="form-control @error('cumulative_death_image') is-invalid @enderror" />

                            {{-- Show existing cumulative image if available --}}
                            @if(!empty($sitrepId->cumulative_death_image))
                                <div class="mt-2">
                                    <img src="{{ asset('storage/' . $sitrepId->cumulative_death_image) }}" 
                                        alt="Cumulative Image" 
                                        class="img-thumbnail" 
                                        style="max-height: 150px;">
                                </div>
                            @endif
                        </div>
                    </div>

                    <div class="col-md-12">
                        <div class="form-group">
                            <label for="death_remarks">Remarks</label>
                            <textarea name="death_remarks" id="death-remarks" class="form-control" rows="6" placeholder="Enter remarks here...">{{ old('death_remarks', $sitrepId->death_remarks ?? '') }}</textarea>
                        </div>
                    </div>
                </div>
                <div class="m-3">
                    <button type="submit" class="btn btn-primary">Save</button>
                </div>
            </div>
        </div>
    </div>
</form>

<!-- Select2 CSS & JS -->
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script src="https://cdn.ckeditor.com/ckeditor5/41.1.0/classic/ckeditor.js"></script>
<script>
    ClassicEditor
        .create(document.querySelector('#death-remarks'), {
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
    $(document).ready(function () {
        // Initialize Select2 on existing selects
        // $('.select2').select2({
        //     placeholder: "Select District",
        //     width: '100%'
        // });
        
    });
    const districts = @json($districts);
    const causes = @json($causes);

    function addRow(provinceId) {
        const tableBody = document.getElementById(`province-${provinceId}`);
        const newRow = document.createElement('tr');

        const districtOptions = districts
            .filter(d => d.province_id === provinceId)
            .map(d => `<option value="${d.id}">${d.name}</option>`);
        const causesOptions = causes.map(d => `<option value="${d.id}">${d.title}</option>`);
        newRow.innerHTML = `
            <td></td>
            <td>
                <select name="deaths[${provinceId}][districts][]" class="form-control select2">
                    <option value="" disabled selected>Select District</option>
                    ${districtOptions}
                </select>
            </td>
            <td><input type="number" class="form-control male" name="deaths[${provinceId}][male][]" value="0" /></td>
            <td><input type="number" class="form-control female" name="deaths[${provinceId}][female][]" value="0" /></td>
            <td><input type="number" class="form-control children" name="deaths[${provinceId}][children][]" value="0" /></td>
            <td><input type="number" class="form-control total" value="0" readonly /></td>
            <td>
                <select name="deaths[${provinceId}][cause_of_death][]" class="form-control select2">
                    <option value="" disabled selected>Select Cause</option>
                    ${causesOptions}
                </select>
            </td>
            <td><input type="text" class="form-control" name="deaths[${provinceId}][remarks][]" /></td>
            <td>
                <button type="button" class="btn btn-danger btn-sm" onclick="removeRow(this)">−</button>
            </td>
        `;

        tableBody.appendChild(newRow);
        $(newRow).find('.select2').select2({
            placeholder: "Select Option",
            width: '100%'
        });
    }

    // function removeRow(btn) {
    //     const row = btn.closest('tr');
    //     row.remove();
      
    // }
     function removeRow(btn) {
        const row = btn.closest('tr');
        const tbody = row.parentNode;

        const provinceCell = row.querySelector('td[rowspan]');
        const hasProvinceCell = !!provinceCell;

        row.remove();

        if (hasProvinceCell) {
            const remainingRows = tbody.querySelectorAll('tr');
            if (remainingRows.length > 0) {
                // Move the province cell to the next row
                const firstRemainingRow = remainingRows[0];
                firstRemainingRow.insertAdjacentElement('afterbegin', provinceCell);

                // Update the rowspan
                provinceCell.rowSpan = remainingRows.length;
            }
        } else {
            // Adjust rowspan on remaining province cell
            const provinceCell = tbody.querySelector('td[rowspan]');
            if (provinceCell) {
                const rowCount = tbody.querySelectorAll('tr').length;
                provinceCell.rowSpan = rowCount;
            }
        }
    }


    // Auto-calc total per row
    document.addEventListener('input', function(e) {
        if (e.target.closest('tr')) {
            const row = e.target.closest('tr');
            const male = +row.querySelector('.male')?.value || 0;
            const female = +row.querySelector('.female')?.value || 0;
            const children = +row.querySelector('.children')?.value || 0;
            const totalInput = row.querySelector('.total');
            if (totalInput) totalInput.value = male + female + children;
        }
    });
</script>
