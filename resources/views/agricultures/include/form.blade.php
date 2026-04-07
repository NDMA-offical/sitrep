<div class="row mb-2">
    @isset($agriculture)
        <div class="col-md-6">
            <div class="row">
                <div class="col-md-5 text-center">
                    @if (!$agriculture->image_one)
                        <img src="https://via.placeholder.com/350?text=No+Image+Avaiable" alt="Image One" class="rounded mb-2 mt-2 img-fluid">
                    @else
                        <img src="{{ asset('storage/uploads/image-ones/' . $agriculture->image_one) }}" alt="Image One" class="rounded mb-2 mt-2 img-fluid">
                    @endif
                </div>

                <div class="col-md-7">
                    <div class="form-group ms-3">
                        <label for="image_one">{{ __('Image One') }}</label>
                        <input type="file" name="image_one" class="form-control @error('image_one') is-invalid @enderror" id="image_one" accept="image/*">

                        @error('image_one')
                          <span class="text-danger">
                                {{ $message }}
                           </span>
                        @enderror
                        <div id="image_one-help-block" class="form-text">
                            {{ __('Leave the image one blank if you don`t want to change it.') }}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @else
        <div class="col-md-6">
            <div class="form-group">
                <label for="image_one">{{ __('Image One') }}</label>
                <input type="file" name="image_one" class="form-control @error('image_one') is-invalid @enderror" id="image_one" accept="image/*">

                @error('image_one')
                   <span class="text-danger">
                        {{ $message }}
                    </span>
                @enderror
            </div>
        </div>
    @endisset
   
    @isset($agriculture)
        <div class="col-md-6">
            <div class="row">
                <div class="col-md-5 text-center">
                    @if (!$agriculture->image_two)
                        <img src="https://via.placeholder.com/350?text=No+Image+Avaiable" alt="Image Two" class="rounded mb-2 mt-2 img-fluid">
                    @else
                        <img src="{{ asset('storage/uploads/image-twos/' . $agriculture->image_two) }}" alt="Image Two" class="rounded mb-2 mt-2 img-fluid">
                    @endif
                </div>

                <div class="col-md-7">
                    <div class="form-group ms-3">
                        <label for="image_two">{{ __('Image Two') }}</label>
                        <input type="file" name="image_two" class="form-control @error('image_two') is-invalid @enderror" id="image_two" accept="image/*">

                        @error('image_two')
                          <span class="text-danger">
                                {{ $message }}
                           </span>
                        @enderror
                        <div id="image_two-help-block" class="form-text">
                            {{ __('Leave the image two blank if you don`t want to change it.') }}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @else
        <div class="col-md-6">
            <div class="form-group">
                <label for="image_two">{{ __('Image Two') }}</label>
                <input type="file" name="image_two" class="form-control @error('image_two') is-invalid @enderror" id="image_two" accept="image/*">

                @error('image_two')
                   <span class="text-danger">
                        {{ $message }}
                    </span>
                @enderror
            </div>
        </div>
    @endisset
     <div class="col-md-6">
        <div class="form-group">
            <label for="description-one">{{ __('Description One') }}</label>
            <textarea name="description_one" id="description-one" class="form-control @error('description_one') is-invalid @enderror tinymce-editor" placeholder="{{ __('Description One') }}">{{ isset($agriculture) ? $agriculture->description_one : old('description_one') }}</textarea>
            @error('description_one')
                <span class="text-danger">
                    {{ $message }}
                </span>
            @enderror
        </div>
    </div>
    <div class="col-md-6">
        <div class="form-group">
            <label for="description-two">{{ __('Description Two') }}</label>
            <textarea name="description_two" id="description-two" class="form-control @error('description_two') is-invalid @enderror tinymce-editor" placeholder="{{ __('Description Two') }}">{{ isset($agriculture) ? $agriculture->description_two : old('description_two') }}</textarea>
            @error('description_two')
                <span class="text-danger">
                    {{ $message }}
                </span>
            @enderror
        </div>
    </div>
    <div class="col-md-6">
        <div class="form-group">
            <label for="last-updated-at">{{ __('Last Updated At') }}</label>
            <input type="date" name="last_updated_at" id="last-updated-at" class="form-control @error('last_updated_at') is-invalid @enderror" value="{{ isset($agriculture) && $agriculture?->last_updated_at ? $agriculture?->last_updated_at?->format('Y-m-d') : old('last_updated_at') }}" placeholder="{{ __('Last Updated At') }}" />
            @error('last_updated_at')
                <span class="text-danger">
                    {{ $message }}
                </span>
            @enderror
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/tinymce@6/tinymce.min.js" referrerpolicy="origin"></script>


<script>
    tinymce.init({
        selector: 'textarea.tinymce-editor',
        height: 300,
        menubar: false,
        plugins: [
            'advlist autolink lists link image charmap print preview anchor',
            'searchreplace visualblocks code fullscreen',
            'insertdatetime media table paste code help wordcount'
        ],
        toolbar: 'undo redo | formatselect | ' +
         'bold italic underline | forecolor | ' +
         'alignleft aligncenter alignright alignjustify | ' +
         'bullist numlist outdent indent | table link image',
        content_style: 'body { font-family:Helvetica,Arial,sans-serif; font-size:14px }',
        readonly: false
    });
</script>
