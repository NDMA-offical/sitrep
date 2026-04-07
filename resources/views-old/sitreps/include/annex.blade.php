@php
    $annexes = [
        'SITREP PDMA-Punjab',
        'SITREP PDMA-KP',
        'SITREP PDMA-Sindh',
        'SITREP PDMA-Balochistan',
        'SITREP GBDMA',
        'SITREP SDMA',
        'SITREP ICT',
        'Dams and Reservoirs Level Annex A',
        'Flood Alert / River Flows Annex B',
        'Flood / Base Flow Data Obtained from India Annex C',
        'Rainfall Annex D',
        'FFD Discharge Report Annex E',
        'Next 24x hrs Weather Situation Annex F'
    ];
@endphp

<div class="row">
    @foreach ($annexes as $index => $annex)
        @php $existingPath = $uploadedAnnexes[$annex] ?? null; @endphp
        <div class="col-md-4 mb-4">
            <label class="form-label">{{ $annex }}</label>
            <div class="input-group">
                <input type="file" accept="application/pdf" class="d-none file-input" id="file-input-{{ $index }}" data-index="{{ $index }}" data-label="{{ $annex }}">
                <button type="button" class="btn btn-sm btn-outline-primary upload-btn" data-index="{{ $index }}">Upload</button>

                @if ($existingPath)
                    <a href="{{ asset('storage/' . $existingPath) }}" target="_blank" class="m-2" title="View File">
                        <i class="bi bi-eye-fill"></i>
                    </a>
                @endif
            </div>

            {{-- Progress bar --}}
            <div class="progress mt-2 d-none" style="height: 10px;" id="progress-wrapper-{{ $index }}">
                <div class="progress-bar" id="progress-bar-{{ $index }}" role="progressbar" style="width: 0%"></div>
            </div>

            {{-- Upload status --}}
            <div class="upload-status small mt-1 text-muted" id="status-{{ $index }}"></div>
        </div>
    @endforeach
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
    const sitrepId = {{ $sitrepId->id }};

    $(document).ready(function () {
        $('.upload-btn').click(function () {
            const index = $(this).data('index');
            $(`#file-input-${index}`).click();
        });

        $('.file-input').change(function () {
            const index = $(this).data('index');
            const file = this.files[0];
            const label = $(this).data('label');

            const progressWrapper = $(`#progress-wrapper-${index}`);
            const progressBar = $(`#progress-bar-${index}`);
            const status = $(`#status-${index}`);

            if (!file) return;
            if (file.type !== 'application/pdf') {
                status.html('<span class="text-danger">Only PDF files allowed.</span>');
                return;
            }
            if (file.size > 5 * 1024 * 1024) {
                status.html('<span class="text-danger">File exceeds 5MB limit.</span>');
                return;
            }

            progressWrapper.removeClass('d-none');
            progressBar.css('width', '0%').removeClass('bg-success bg-danger');
            status.html('Uploading...');

            const formData = new FormData();
            formData.append('file', file);
            formData.append('label', label);
            formData.append('sitrep_id', sitrepId);
            formData.append('_token', '{{ csrf_token() }}');

            $.ajax({
                xhr: function () {
                    const xhr = new window.XMLHttpRequest();
                    xhr.upload.addEventListener('progress', function (e) {
                        if (e.lengthComputable) {
                            const percent = (e.loaded / e.total) * 100;
                            progressBar.css('width', percent + '%');
                        }
                    }, false);
                    return xhr;
                },
                url: '{{ route("sitreps.uploadAnnex") }}',
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: function (data) {
                    if (data.success) {
                        progressBar.addClass('bg-success');
                        status.html('<span class="text-success">Uploaded successfully</span>');

                        const btnGroup = $(`#file-input-${index}`).closest('.input-group');
                        if (!btnGroup.find('a').length) {
                            const viewLink = `<a href="${data.path}" target="_blank" class="m-2" title="View File"><i class="bi bi-eye-fill"></i></a>`;
                            btnGroup.append(viewLink);
                        }
                    } else {
                        progressBar.addClass('bg-danger');
                        status.html('<span class="text-danger">' + (data.message || 'Upload failed') + '</span>');
                    }
                },
                error: function (xhr) {
                    progressBar.addClass('bg-danger');
                    const err = xhr.responseJSON?.message || 'Upload failed';
                    status.html('<span class="text-danger">' + err + '</span>');
                }
            });
        });
    });
</script>
