<div class="row mb-2">
    <div class="col-md-6">
        <div class="form-group">
            <label for="name">{{ __('Name') }}</label>
            <input type="text" name="name" id="name" class="form-control @error('name') is-invalid @enderror" value="{{ isset($floodReliefActivity) ? $floodReliefActivity->name : old('name') }}" placeholder="{{ __('Name') }}" required />
            @error('name')
                <span class="text-danger">
                    {{ $message }}
                </span>
            @enderror
        </div>
    </div>
    <div class="col-md-6">
        <div class="form-group">
            <label for="relief_category_id">
                {{ __('Category') }}
                <a href="{{ route('relief-categories.create') }}" style="text-decoration: none; margin-left: 5px;">
                    <i class="bi bi-plus-circle-dotted"></i>
                </a>
            </label>

            <select class="form-select @error('relief_category_id') is-invalid @enderror" name="relief_category_id" id="relief_category_id" required>
                <option value="" selected disabled>-- Select Category --</option>
                @foreach ($ReliefCategory as $category)
                    <option value="{{ $category->id }}" 
                        @if(isset($floodReliefActivity) && $floodReliefActivity->relief_category_id && $floodReliefActivity->relief_category_id == $category->id) selected @endif>
                        {{ $category->name }}
                    </option>
                @endforeach
            </select>
            @error('relief_category_id')
                <span class="text-danger">{{ $message }}</span>
            @enderror
        </div>
    </div>
</div>