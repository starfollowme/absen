@if (session('success'))
    <div class="alert alert-success alert-dismissible fade show alert-auto-dismiss d-flex align-items-start gap-2" role="alert">
        <i class="fas fa-check-circle mt-1" aria-hidden="true"></i>
        <div class="flex-grow-1">
            {{ session('success') }}
            @if (session('import_details'))
                <div class="mt-2">
                    <button type="button" class="btn btn-sm btn-outline-success" data-bs-toggle="collapse" data-bs-target="#import-details-success">
                        Lihat Detail Import
                    </button>
                    <div class="collapse mt-2" id="import-details-success">
                        <ul class="mb-0 small">
                            @foreach (session('import_details') as $detail)
                                <li>{{ $detail }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endif
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup notifikasi"></button>
    </div>
@endif

@if (session('warning'))
    <div class="alert alert-warning alert-dismissible fade show d-flex align-items-start gap-2" role="alert">
        <i class="fas fa-exclamation-triangle mt-1" aria-hidden="true"></i>
        <div class="flex-grow-1">
            {{ session('warning') }}
            @if (session('import_details'))
                <div class="mt-2">
                    <button type="button" class="btn btn-sm btn-outline-dark" data-bs-toggle="collapse" data-bs-target="#import-details-warning">
                        Lihat Detail Import
                    </button>
                    <div class="collapse mt-2" id="import-details-warning">
                        <ul class="mb-0 small">
                            @foreach (session('import_details') as $detail)
                                <li>{{ $detail }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endif
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup notifikasi"></button>
    </div>
@endif

@if (session('info'))
    <div class="alert alert-info alert-dismissible fade show d-flex align-items-start gap-2" role="alert">
        <i class="fas fa-info-circle mt-1" aria-hidden="true"></i>
        <div class="flex-grow-1">{{ session('info') }}</div>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup notifikasi"></button>
    </div>
@endif

@if (session('error'))
    <div class="alert alert-danger alert-dismissible fade show d-flex align-items-start gap-2" role="alert">
        <i class="fas fa-times-circle mt-1" aria-hidden="true"></i>
        <div class="flex-grow-1">{{ session('error') }}</div>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup notifikasi"></button>
    </div>
@endif

@if (session('import_errors'))
    <div class="alert alert-warning alert-dismissible fade show" role="alert">
        <div class="d-flex align-items-center gap-2 fw-semibold mb-1">
            <i class="fas fa-exclamation-triangle" aria-hidden="true"></i>
            <span>Beberapa data gagal diimport:</span>
        </div>
        <ul class="mb-1 small">
            @foreach (session('import_errors') as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup notifikasi"></button>
    </div>
@endif

@if ($errors->any())
    <div class="alert alert-danger alert-dismissible fade show" role="alert" tabindex="-1" id="validation-error-summary">
        <div class="d-flex align-items-center gap-2 fw-semibold mb-1">
            <i class="fas fa-exclamation-circle" aria-hidden="true"></i>
            <span>Terdapat kesalahan pada input:</span>
        </div>
        <ul class="mb-0 small">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup notifikasi"></button>
    </div>
@endif
