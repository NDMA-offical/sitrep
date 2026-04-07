<div class="row mb-2">

    @php
        use Carbon\Carbon;

        $now = now()->setTimezone('UTC')->addHours(5)->format('Y-m-d\TH:i');


        $selectedDate = old('date')
            ?? $now;
    @endphp
    <div class="col-md-6">
        <div class="form-group">
            <label for="date">{{ __('Date/Time') }}</label>
            <input
                type="datetime-local"
                name="date"
                id="date"
                class="form-control @error('date') is-invalid @enderror"
                value="{{ $selectedDate }}"
                max="{{ $now }}"
                required
            />
            @error('date')
                <span class="text-danger">
                    {{ $message }}
                </span>
            @enderror
        </div>
    </div>
</div>

