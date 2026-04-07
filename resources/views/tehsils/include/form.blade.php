<div class="row mb-2">
    <div class="col-md-6">
        <div class="form-group">
            <label for="name">{{ __('Name') }}</label>
            <input type="text" name="name" id="name" class="form-control @error('name') is-invalid @enderror" value="{{ isset($tehsil) ? $tehsil->name : old('name') }}" placeholder="{{ __('Name') }}" required />
            @error('name')
                <span class="text-danger">
                    {{ $message }}
                </span>
            @enderror
        </div>
    </div>
    <div class="col-md-6">
        <div class="form-group">
            <label for="district-id">{{ __('District') }}</label>
            <select class="form-select @error('district_id') is-invalid @enderror" name="district_id" id="district-id" class="form-control" required>
                <option value="" selected disabled>-- {{ __('Select district') }} --</option>
                
                        @foreach ($districts as $district)
                            <option value="{{ $district?->id }}" {{ isset($tehsil) && $tehsil?->district_id == $district?->id ? 'selected' : (old('district_id') == $district?->id ? 'selected' : '') }}>
                                {{ $district?->name }}
                            </option>
                        @endforeach
            </select>
            @error('district_id')
                <span class="text-danger">
                    {{ $message }}
                </span>
            @enderror
        </div>
    </div>
</div>