<div class="row mb-2">
    <div class="col-md-6">
        <div class="form-group">
            <label for="name">{{ __('Name') }}</label>
            <input type="text" name="name" id="name" class="form-control @error('name') is-invalid @enderror" value="{{ isset($reliefCategory) ? $reliefCategory->name : old('name') }}" placeholder="{{ __('Name') }}" required />
            @error('name')
                <span class="text-danger">
                    {{ $message }}
                </span>
            @enderror
        </div>
    </div>
     <div class="col-md-6">
        <div class="form-group">
            <label for="order">{{ __('Order') }}</label>
            <input type="number" name="order" id="order" class="form-control @error('order') is-invalid @enderror" value="{{ isset($reliefCategory) ? $reliefCategory->order : old('order') }}" placeholder="{{ __('Order') }}" required />
            @error('order')
                <span class="text-danger">
                    {{ $message }}
                </span>
            @enderror
        </div>
    </div>
</div>