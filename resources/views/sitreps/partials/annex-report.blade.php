<div class="mx-5">
    <div class="row">

        @forelse ($uploadedAnnexes as $annex)
            <div class="col-md-3 col-lg-3 mb-3">
                <a href="{{ asset('storage/' . $annex->file_path) }}" target="_blank" title="View PDF">
                    <div class="card shadow-sm border-primary h-100">
                        <div class="card-body d-flex align-items-center justify-content-between">
                            <div>
                                <h6 class="mb-2 fw-bold text-primary" style="font-size: 0.95rem;">
                                    {{ $annex->label }}
                                </h6>
                                <small class="text-muted">
                                    Uploaded: {{ \Carbon\Carbon::parse($annex->created_at)->format('d M Y') }}
                                </small>
                            </div>
                        </div>
                    </div>
                </a>
            </div>
        @empty
            <div class="col-12">
                <div class="alert alert-info">
                    No annexes have been uploaded yet.
                </div>
            </div>
        @endforelse
    </div>
</div>