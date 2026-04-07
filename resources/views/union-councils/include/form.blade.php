<div class="row mb-2">
    <div class="col-md-6">
        <div class="form-group">
            <label for="name">{{ __('Name') }}</label>
            <input type="text" name="name" id="name" class="form-control @error('name') is-invalid @enderror" value="{{ isset($unionCouncil) ? $unionCouncil->name : old('name') }}" placeholder="{{ __('Name') }}" required />
            @error('name')
                <span class="text-danger">
                    {{ $message }}
                </span>
            @enderror
        </div>
    </div>
    <div class="col-md-6">
        <div class="form-group">
            <label for="tehsil-id">{{ __('Tehsil') }}</label>
            <select class="form-select @error('tehsil_id') is-invalid @enderror" name="tehsil_id" id="tehsil-id" class="form-control" required>
                <option value="" selected disabled>-- {{ __('Select Tehsil') }} --</option>
                
                        @foreach ($tehsils as $tehsil)
                            <option value="{{ $tehsil?->id }}" {{ isset($unionCouncil) && $unionCouncil?->tehsil_id == $tehsil?->id ? 'selected' : (old('tehsil_id') == $tehsil?->id ? 'selected' : '') }}>
                                {{ $tehsil?->name }}
                            </option>
                        @endforeach
            </select>
            @error('tehsil_id')
                <span class="text-danger">
                    {{ $message }}
                </span>
            @enderror
        </div>
    </div>
</div>
