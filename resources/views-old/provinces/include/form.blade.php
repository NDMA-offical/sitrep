<div class="row mb-2">
    <div class="col-md-6">
        <div class="form-group">
            <label for="name">{{ __('Name') }}</label>
            <input type="text" name="name" id="name"
                class="form-control @error('name') is-invalid @enderror"
                value="{{ isset($province) ? $province->name : old('name') }}"
                placeholder="{{ __('Name') }}" required />
            @error('name')
                <span class="text-danger">{{ $message }}</span>
            @enderror
        </div>
    </div>
<!-- 
    <div class="col-md-6">
        <div class="form-group">
            <label for="latitude">{{ __('Latitude') }}</label>
            <input type="number" name="latitude" id="latitude"
                class="form-control @error('latitude') is-invalid @enderror"
                value="{{ isset($province) ? $province->latitude : old('latitude') }}"
                placeholder="{{ __('Latitude') }}" step="0.000001" min="-90" max="90" required />
            @error('latitude')
                <span class="text-danger">{{ $message }}</span>
            @enderror
        </div>
    </div> -->

    <!-- <div class="col-md-6">
        <div class="form-group">
            <label for="longitude">{{ __('Longitude') }}</label>
            <input type="number" name="longitude" id="longitude"
                class="form-control @error('longitude') is-invalid @enderror"
                value="{{ isset($province) ? $province->longitude : old('longitude') }}"
                placeholder="{{ __('Longitude') }}" step="0.000001" min="-180" max="180" required />
            @error('longitude')
                <span class="text-danger">{{ $message }}</span>
            @enderror
        </div>
    </div> -->
</div>
