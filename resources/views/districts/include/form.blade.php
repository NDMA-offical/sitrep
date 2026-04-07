<div class="row mb-2">
    <div class="col-md-6">
        <div class="form-group">
            <label for="province-id">{{ __('Province') }}</label>
            <select class="form-select @error('province_id') is-invalid @enderror" name="province_id" id="province-id" class="form-control" required>
                <option value="" selected disabled>-- {{ __('Select province') }} --</option>
                
                        @foreach ($provinces as $province)
                            <option value="{{ $province?->id }}" {{ isset($district) && $district?->province_id == $province?->id ? 'selected' : (old('province_id') == $province?->id ? 'selected' : '') }}>
                                {{ $province?->name }}
                            </option>
                        @endforeach
            </select>
            @error('province_id')
                <span class="text-danger">
                    {{ $message }}
                </span>
            @enderror
        </div>
    </div>
    <div class="col-md-6">
        <div class="form-group">
            <label for="name">{{ __('Name') }}</label>
            <input type="text" name="name" id="name" class="form-control @error('name') is-invalid @enderror" value="{{ isset($district) ? $district->name : old('name') }}" placeholder="{{ __('Name') }}" required />
            @error('name')
                <span class="text-danger">
                    {{ $message }}
                </span>
            @enderror
        </div>
    </div>
    <!-- <div class="col-md-6">
        <div class="form-group">
            <label for="latitude">{{ __('Latitude') }}</label>
            <input type="number" name="latitude" id="latitude" class="form-control @error('latitude') is-invalid @enderror" value="{{ isset($district) ? $district->latitude : old('latitude') }}" placeholder="{{ __('Latitude') }}" step="0.000001" min="-90" max="90" required />
            @error('latitude')
                <span class="text-danger">
                    {{ $message }}
                </span>
            @enderror
        </div>
    </div> -->
    <!-- <div class="col-md-6">
        <div class="form-group">
            <label for="longitude">{{ __('Longitude') }}</label>
            <input type="number" name="longitude" id="longitude" class="form-control @error('longitude') is-invalid @enderror" value="{{ isset($district) ? $district->longitude : old('longitude') }}" placeholder="{{ __('Longitude') }}"  step="0.000001" min="-180" max="180" required />
            @error('longitude')
                <span class="text-danger">
                    {{ $message }}
                </span>
            @enderror
        </div>
    </div> -->
</div>