<div class="row mb-2">
    @isset($inundation)
        <div class="col-md-6">
            <div class="form-group">
                <label for="json_file">{{ __('Json File') }}</label>
                @if (!$inundation->json_file)
                    <p class="mt-2">
                        <span class="text-muted">No JSON file available</span>
                    </p>
                @else
                    <p class="mt-2">
                        <a href="{{ asset('storage/uploads/json-files/' . $inundation->json_file) }}" 
                        target="_blank" 
                        class="btn btn-sm btn-outline-primary">
                            View JSON File
                        </a>
                    </p>
                @endif
                <input type="file" name="json_file" accept=".geojson" class="form-control @error('json_file') is-invalid @enderror" id="json_file">

                @error('json_file')
                    <span class="text-danger">
                        {{ $message }}
                    </span>
                @enderror
                <div id="json_file-help-block" class="form-text">
                    {{ __('Leave the json file blank if you don`t want to change it.') }}
                </div>
            </div>
        </div>
    @else
        <div class="col-md-6">
            <div class="form-group">
                <label for="json_file">{{ __('Json File') }}</label>
                <input type="file" name="json_file" accept=".geojson"  class="form-control @error('json_file') is-invalid @enderror" id="json_file" required>

                @error('json_file')
                   <span class="text-danger">
                        {{ $message }}
                    </span>
                @enderror
            </div>
        </div>
    @endisset
    <div class="col-md-6">
        <div class="form-group">
            <label for="date">{{ __('Date') }}</label>
            <input type="date" name="date" id="date" class="form-control @error('date') is-invalid @enderror" value="{{ isset($inundation) && $inundation?->date ? $inundation?->date?->format('Y-m-d') : old('date') }}" placeholder="{{ __('Date') }}" required />
            @error('date')
                <span class="text-danger">
                    {{ $message }}
                </span>
            @enderror
        </div>
    </div>
    <!-- Image One -->
    @isset($inundation)
        <div class="col-md-6">
            <div class="row">
                <div class="col-md-5 text-center">
                    @if (!$inundation->image_one)
                        <img src="https://via.placeholder.com/350?text=No+Image+Avaiable" alt="Image One" class="rounded mb-2 mt-2 img-fluid">
                    @else
                        <img src="{{ asset('storage/uploads/image-ones/' . $inundation->image_one) }}" alt="Image One" class="rounded mb-2 mt-2 img-fluid">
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
    <!-- Image Two -->
    @isset($inundation)
        <div class="col-md-6">
            <div class="row">
                <div class="col-md-5 text-center">
                    @if (!$inundation->image_two)
                        <img src="https://via.placeholder.com/350?text=No+Image+Avaiable" alt="Image Two" class="rounded mb-2 mt-2 img-fluid">
                    @else
                        <img src="{{ asset('storage/uploads/image-twos/' . $inundation->image_two) }}" alt="Image Two" class="rounded mb-2 mt-2 img-fluid">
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
    <!-- Description One -->
    <div class="col-md-6">
        <div class="form-group">
            <label for="description-one">{{ __('Description One') }}</label>
            <textarea name="description_one" id="description-one" class="form-control @error('description_one') is-invalid @enderror tinymce-editor" placeholder="{{ __('Description One') }}">{{ isset($inundation) ? $inundation->description_one : old('description_one') }}</textarea>
            @error('description_one')
                <span class="text-danger">
                    {{ $message }}
                </span>
            @enderror
        </div>
    </div>
    <!-- Description Two -->
    <div class="col-md-6">
        <div class="form-group">
            <label for="description-two">{{ __('Description Two') }}</label>
            <textarea name="description_two" id="description-two" class="form-control @error('description_two') is-invalid @enderror tinymce-editor" placeholder="{{ __('Description Two') }}">{{ isset($inundation) ? $inundation->description_two : old('description_two') }}</textarea>
            @error('description_two')
                <span class="text-danger">
                    {{ $message }}
                </span>
            @enderror
        </div>
    </div>
    <!-- Image Three -->
    @isset($inundation)
        <div class="col-md-6">
            <div class="row">
                <div class="col-md-5 text-center">
                    @if (!$inundation->image_three)
                        <img src="https://via.placeholder.com/350?text=No+Image+Avaiable" alt="Image Three" class="rounded mb-2 mt-2 img-fluid">
                    @else
                        <img src="{{ asset('storage/uploads/image-three/' . $inundation->image_three) }}" alt="Image Three" class="rounded mb-2 mt-2 img-fluid">
                    @endif
                </div>

                <div class="col-md-7">
                    <div class="form-group ms-3">
                        <label for="image_three">{{ __('Image Three') }}</label>
                        <input type="file" name="image_three" class="form-control @error('image_three') is-invalid @enderror" id="image_three" accept="image/*">

                        @error('image_three')
                          <span class="text-danger">
                                {{ $message }}
                           </span>
                        @enderror
                        <div id="image_three-help-block" class="form-text">
                            {{ __('Leave the image Three blank if you don`t want to change it.') }}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @else
        <div class="col-md-6">
            <div class="form-group">
                <label for="image_three">{{ __('Image Three') }}</label>
                <input type="file" name="image_three" class="form-control @error('image_three') is-invalid @enderror" id="image_three" accept="image/*">

                @error('image_three')
                   <span class="text-danger">
                        {{ $message }}
                    </span>
                @enderror
            </div>
        </div>
    @endisset
    <!-- Image Four -->
    @isset($inundation)
        <div class="col-md-6">
            <div class="row">
                <div class="col-md-5 text-center">
                    @if (!$inundation->image_four)
                        <img src="https://via.placeholder.com/350?text=No+Image+Avaiable" alt="Image Two" class="rounded mb-2 mt-2 img-fluid">
                    @else
                        <img src="{{ asset('storage/uploads/image-four/' . $inundation->image_four) }}" alt="Image Two" class="rounded mb-2 mt-2 img-fluid">
                    @endif
                </div>

                <div class="col-md-7">
                    <div class="form-group ms-3">
                        <label for="image_four">{{ __('Image Four') }}</label>
                        <input type="file" name="image_four" class="form-control @error('image_four') is-invalid @enderror" id="image_four" accept="image/*">

                        @error('image_four')
                          <span class="text-danger">
                                {{ $message }}
                           </span>
                        @enderror
                        <div id="image_four-help-block" class="form-text">
                            {{ __('Leave the image two blank if you don`t want to change it.') }}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @else
        <div class="col-md-6">
            <div class="form-group">
                <label for="image_four">{{ __('Image Four') }}</label>
                <input type="file" name="image_four" class="form-control @error('image_four') is-invalid @enderror" id="image_four" accept="image/*">

                @error('image_four')
                   <span class="text-danger">
                        {{ $message }}
                    </span>
                @enderror
            </div>
        </div>
    @endisset
    <!-- Description Three -->
    <div class="col-md-6">
        <div class="form-group">
            <label for="description-three">{{ __('Description Three') }}</label>
            <textarea name="description_three" id="description-three" class="form-control @error('description_three') is-invalid @enderror tinymce-editor" placeholder="{{ __('Description Three') }}">{{ isset($inundation) ? $inundation->description_three : old('description_three') }}</textarea>
            @error('description_three')
                <span class="text-danger">
                    {{ $message }}
                </span>
            @enderror
        </div>
    </div>
    <!-- Description Four -->
    <div class="col-md-6">
        <div class="form-group">
            <label for="description-four">{{ __('Description Four') }}</label>
            <textarea name="description_four" id="description-four" class="form-control @error('description_four') is-invalid @enderror tinymce-editor" placeholder="{{ __('Description Four') }}">{{ isset($inundation) ? $inundation->description_four : old('description_four') }}</textarea>
            @error('description_four')
                <span class="text-danger">
                    {{ $message }}
                </span>
            @enderror
        </div>
    </div>
</div>
<!-- <script src="https://cdn.jsdelivr.net/npm/tinymce@6/tinymce.min.js" referrerpolicy="origin"></script>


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
</script> -->