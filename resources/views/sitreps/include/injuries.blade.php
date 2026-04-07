<form action="{{ route('sitreps.update', $sitrepId->id) }}" method="POST" enctype="multipart/form-data">
    @csrf
    @method('PUT')
    <div class="col-md-12">
        <div class="card border">
            <div class="card-header text-white">
                <h5>Injuries</h5>
            </div>
            <div class="card-body card-body-form">
                <table class="table table-bordered">
                    <thead class="table-dark text-center">
                        <tr>
                            <th>Province</th>
                            <th>District(s)</th>
                            <th>Male</th>
                            <th>Female</th>
                            <th>Children</th>
                            <th>Total</th>
                            <!-- <th>Cause Of Injury</th> -->
                            <th>Remarks</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody id="injury-table-body">
                         @php
                            $colors = ['#a8c8e5', '#ecbcbc', '#baeeca', '#c7d8f0', '#b6f0ef', '#f7ecec', '#dff3b7', '#ebceff'];
                        @endphp
                        @foreach($sitrepData as $index => $sitrepI)
                            @php
                                $injuriesData = json_decode($sitrepI->injuries, true);
                                if (!is_array($injuriesData) || empty($injuriesData)) {
                                    $injuriesData = [[
                                        'district_id' => null,
                                        'male' => 0,
                                        'female' => 0,
                                        'children' => 0,
                                        'cause_of_injury' => '',
                                        'remarks' => '',
                                    ]];
                                }

                                $rowCount = count($injuriesData);
                                $color = $colors[$index % count($colors)];
                            @endphp

                            <tbody id="injury-province-{{ $sitrepI->province->id }}" style="background-color: {{ $color }};">
                                @foreach($injuriesData as $injuryIndex => $injury)
                                    @php
                                        $districtId = $injury['district_id'] ?? null;
                                        $male = $injury['male'] ?? 0;
                                        $female = $injury['female'] ?? 0;
                                        $children = $injury['children'] ?? 0;
                                        $cause = $injury['cause_of_injury'] ?? '';
                                        $remarks = $injury['remarks'] ?? '';
                                    @endphp

                                    <tr>
                                        @if($injuryIndex === 0)
                                            <td rowspan="{{ $rowCount }}">
                                                <strong style="color:#000">{{ $sitrepI->province->name }}</strong>
                                                <input type="hidden" name="injure[{{ $sitrepI->province->id }}][province_id]" value="{{ $sitrepI->province->id }}">
                                                <input type="hidden" name="injure[{{ $sitrepI->province->id }}][id]" value="{{ $sitrepI->id }}">
                                            </td>
                                        @endif

                                        <td>
                                            <select name="injure[{{ $sitrepI->province->id }}][districts][]" class="form-control select2">
                                                <option value="" disabled {{ $districtId === null ? 'selected' : '' }}>Select District</option>
                                                @foreach($districts->where('province_id', $sitrepI->province->id) as $district)
                                                    <option value="{{ $district->id }}" {{ $district->id == $districtId ? 'selected' : '' }}>
                                                        {{ $district->name }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </td>

                                        <td><input type="number" class="form-control male" name="injure[{{ $sitrepI->province->id }}][male][]" value="{{ $male }}" /></td>
                                        <td><input type="number" class="form-control female" name="injure[{{ $sitrepI->province->id }}][female][]" value="{{ $female }}" /></td>
                                        <td><input type="number" class="form-control children" name="injure[{{ $sitrepI->province->id }}][children][]" value="{{ $children }}" /></td>
                                        <td><input type="number" class="form-control total" value="{{ $male + $female + $children }}" readonly /></td>

                                        <td style="display:none">
                                            <select class="form-control" name="injure[{{ $sitrepI->province->id }}][cause_of_injury][]">
                                                <option value="" disabled {{ empty($cause) ? 'selected' : '' }}>Select Cause</option>
                                                @foreach($causes->sortBy('sort_order') as $c)
                                                    <option value="{{ $c->id }}" {{ (string) $cause === (string) $c->id ? 'selected' : '' }}>
                                                        {{ $c->title }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </td>

                                        <td><input type="text" class="form-control" name="injure[{{ $sitrepI->province->id }}][remarks][]" value="{{ $remarks }}" /></td>

                                        <td>
                                            @if($injuryIndex === $rowCount - 1)
                                                <button type="button" class="btn btn-success btn-sm" onclick="addInjuryRow({{ $sitrepI->province->id }})">+</button>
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
                <div class="row p-3">

                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="current-injuri-image">{{ __('Current Image') }}</label>
                            <input type="file" 
                                name="current_injuri_image" 
                                id="current-injuri-image" 
                                accept="image/*" 
                                class="form-control @error('current_injuri_image') is-invalid @enderror" />
                                
                            @if(!empty($sitrepId->current_injuri_image))
                                <div class="mt-2">
                                    <img src="{{ asset('storage/' . $sitrepId->current_injuri_image) }}" 
                                        alt="Current Image" 
                                        class="img-thumbnail" 
                                        style="max-height: 150px;">
                                </div>
                            @endif
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="cumulative-injuri-image">{{ __('Cumulative Image') }}</label>
                            <input type="file" 
                                name="cumulative_injuri_image" 
                                id="cumulative-injuri-image" 
                                accept="image/*" 
                                class="form-control @error('cumulative_injuri_image') is-invalid @enderror" />

                            {{-- Show existing cumulative image if available --}}
                            @if(!empty($sitrepId->cumulative_injuri_image))
                                <div class="mt-2">
                                    <img src="{{ asset('storage/' . $sitrepId->cumulative_injuri_image) }}" 
                                        alt="Cumulative Image" 
                                        class="img-thumbnail" 
                                        style="max-height: 150px;">
                                </div>
                            @endif
                        </div>
                    </div>

                    <div class="col-md-12">
                        <div class="form-group">
                            <label for="injuri_remarks">Remarks</label>
                            <textarea name="injuri_remarks" id="injuri-remarks" class="form-control" rows="4" placeholder="Enter remarks here...">{{ old('injuri_remarks', $sitrepId->injuri_remarks ?? '') }}</textarea>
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
<script src="https://cdn.ckeditor.com/ckeditor5/41.1.0/classic/ckeditor.js"></script>
<script>
    ClassicEditor
        .create(document.querySelector('#injuri-remarks'), {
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
    function addInjuryRow(provinceId) {
        const tableBody = document.getElementById(`injury-province-${provinceId}`);
        const newRow = document.createElement('tr');

        const districtOptions = districts
            .filter(d => d.province_id === provinceId)
            .map(d => `<option value="${d.id}">${d.name}</option>`)
            .join('');
        // const causesOptions = causes.map(d => `<option value="${d.id}">${d.title}</option>`);
        newRow.innerHTML = `
            <td></td>
            <td>
                <select name="injure[${provinceId}][districts][]" class="form-control select2">
                    <option value="" disabled selected>Select District</option>
                    ${districtOptions}
                </select>
            </td>
            <td><input type="number" class="form-control male" name="injure[${provinceId}][male][]" value="0" /></td>
            <td><input type="number" class="form-control female" name="injure[${provinceId}][female][]" value="0" /></td>
            <td><input type="number" class="form-control children" name="injure[${provinceId}][children][]" value="0" /></td>
            <td><input type="number" class="form-control total" value="0" readonly /></td>
            
            <td><input type="text" class="form-control" name="injure[${provinceId}][remarks][]" /></td>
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
</script>
