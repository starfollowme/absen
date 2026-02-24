@extends('layout.admin')
@section('title', 'Import Murid')

@section('content')
    <div class="container-fluid">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
                <h3 class="mb-0">Import Murid dari Excel</h3>
                <small class="text-muted">Mendukung banyak sheet (X, XI, XII) dan header fleksibel</small>
            </div>
            <div>
                <a href="{{ route('admin.murid.index') }}" class="btn btn-outline-secondary">
                    <i class="fas fa-arrow-left me-1"></i> Kembali
                </a>
            </div>
        </div>

        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif
        @if (session('error'))
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                {{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        @if (session('import_errors'))
            <div class="alert alert-warning alert-dismissible fade show" role="alert">
                <strong>Beberapa data gagal diimport:</strong>
                <ul class="mb-0">
                    @foreach (session('import_errors') as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        <div class="card">
            <div class="card-header">
                <h6 class="mb-0"><i class="fas fa-file-excel me-1"></i> Form Import</h6>
            </div>
            <div class="card-body">
                <form action="{{ route('admin.murid.import-excel') }}" method="POST" enctype="multipart/form-data" class="row g-3">
                    @csrf
                    <div class="col-md-6">
                        <label for="file" class="form-label">File Excel</label>
                        <input type="file" class="form-control @error('excel_file') is-invalid @enderror" id="file" name="excel_file" accept=".xlsx,.xls,.csv" required>
                        @error('excel_file')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <div class="form-text">Maksimal 8MB. Format: .xlsx, .xls, .csv</div>
                    </div>
                    <div class="col-md-4">
                        <label for="duplicate_action" class="form-label">Jika NIS sudah ada</label>
                        <select class="form-select" id="duplicate_action" name="duplicate_action">
                            <option value="error" {{ old('duplicate_action','error')==='error' ? 'selected' : '' }}>Tampilkan error (default)</option>
                            <option value="skip" {{ old('duplicate_action')==='skip' ? 'selected' : '' }}>Lewati data duplikat</option>
                            <option value="update" {{ old('duplicate_action')==='update' ? 'selected' : '' }}>Perbarui data yang ada</option>
                        </select>
                        <div class="form-text">Pilih aksi ketika NIS di file sudah ada di database.</div>
                    </div>
                    <div class="col-12">
                        <button type="submit" class="btn btn-success">
                            <i class="fas fa-upload me-1"></i> Import
                        </button>
                        <a href="{{ route('admin.murid.download-template') }}" class="btn btn-outline-primary ms-2">
                            <i class="fas fa-download me-1"></i> Download Template Murid
                        </a>
                    </div>
                </form>
            </div>
            <div class="card-footer">
                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="alert alert-info mb-0">
                            <h6 class="alert-heading">Header Fleksibel</h6>
                            <ul class="mb-0">
                                <li>NIS: nis, no induk, no_induk</li>
                                <li>Nama: nama, nama lengkap, nama_lengkap</li>
                                <li>Kelas: kelas, rombel, nama kelas, nama_kelas</li>
                                <li>Opsional: kelas_id (prioritas), jurusan, tingkat/grade</li>
                            </ul>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="alert alert-warning mb-0">
                            <h6 class="alert-heading">Normalisasi Kelas</h6>
                            <ul class="mb-0">
                                <li>Angka awal 10/11/12 → X/XI/XII</li>
                                <li>Alias jurusan dua arah: PM↔BR, MPLB↔MLOG, AKL↔AK, TJKT↔TKJ</li>
                                <li>Pencocokan toleran spasi (contoh: XIIRPL2)</li>
                                <li>Jika menyertakan <code>kelas_id</code>, sistem akan mengutamakan itu dibanding nama kelas</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
