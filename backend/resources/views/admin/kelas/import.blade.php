@extends('layout.admin')
@section('title', 'Import Kelas Excel')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h3 class="mb-0">Import Kelas dari Excel</h3>
        <a href="{{ route('admin.kelas.index') }}" class="btn btn-secondary">
            <i class="fas fa-arrow-left me-1"></i> Kembali
        </a>
    </div>

    {{-- Flash Messages --}}
    @if (session('success'))
        <div class="alert alert-success">
            {{ session('success') }}
        </div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger">
            {{ session('error') }}
        </div>
    @endif

    @if (session('import_errors'))
        <div class="alert alert-warning">
            <h6>Beberapa baris gagal diimport:</h6>
            <ul class="mb-0">
                @foreach (session('import_errors') as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="row">
        {{-- Quick Populate Section --}}
        <div class="col-lg-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="fas fa-magic me-2"></i>Populasi Otomatis Kelas
                    </h5>
                </div>
                <div class="card-body">
                    <p class="text-muted mb-3">
                        Gunakan fitur ini untuk langsung menambahkan semua kelas yang sudah didefinisikan
                        @if(isset($currentAcademicYear) && $currentAcademicYear)
                            untuk tahun ajaran aktif <strong>{{ $currentAcademicYear->nama_tahun }}</strong>:
                        @else
                            <span class="text-danger fw-semibold">(Belum ada tahun ajaran aktif)</span>:
                        @endif
                    </p>
                    
                    <div class="row mb-3">
                        <div class="col-md-4">
                            <strong>Kelas 10:</strong>
                            <ul class="list-unstyled small">
                                <li>• 10 TJKT</li>
                                <li>• 10 PPLG 1</li>
                                <li>• 10 AKL 1</li>
                                <li>• 10 MPLB 1</li>
                                <li>• 10 DKV 1</li>
                                <li>• 10 PM 1</li>
                            </ul>
                        </div>
                        <div class="col-md-4">
                            <strong>Kelas 11:</strong>
                            <ul class="list-unstyled small">
                                <li>• 11 TKJ</li>
                                <li>• 11 RPL 1</li>
                                <li>• 11 AK 1</li>
                                <li>• 11 MP 1</li>
                                <li>• 11 MLOG</li>
                                <li>• 11 DKV 1</li>
                                <li>• 11 BR 1</li>
                            </ul>
                        </div>
                        <div class="col-md-4">
                            <strong>Kelas 12:</strong>
                            <ul class="list-unstyled small">
                                <li>• 12 TKJ</li>
                                <li>• 12 RPL 1</li>
                                <li>• 12 AK 1</li>
                                <li>• 12 MP 1</li>
                                <li>• 12 MLOG</li>
                                <li>• 12 DKV 1</li>
                                <li>• 12 BR 1 &amp; 12 BR 2</li>
                            </ul>
                        </div>
                    </div>

                    <form action="{{ route('admin.kelas.populate') }}" method="POST" 
                          onsubmit="return confirm('Apakah Anda yakin ingin menambahkan semua kelas ini?')">
                        @csrf
                        <button type="submit" class="btn btn-success">
                            <i class="fas fa-plus-circle me-1"></i> Populasi Semua Kelas
                        </button>
                    </form>
                </div>
            </div>
        </div>

        {{-- Excel Import Section --}}
        <div class="col-lg-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="fas fa-file-excel me-2"></i>Import dari Excel
                    </h5>
                </div>
                <div class="card-body">
                    <p class="text-muted mb-3">
                        Upload file Excel dengan format yang benar untuk mengimport data kelas.
                    </p>

                    {{-- Download Template --}}
                    <div class="mb-3">
                        <a href="{{ route('admin.kelas.template') }}" class="btn btn-outline-primary">
                            <i class="fas fa-download me-1"></i> Download Template Excel
                        </a>
                    </div>

                    {{-- Upload Form --}}
                    <form action="{{ route('admin.kelas.import') }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        <div class="mb-3">
                            <label for="file" class="form-label">Pilih File Excel</label>
                            <input type="file" 
                                   class="form-control @error('file') is-invalid @enderror" 
                                   id="file" 
                                   name="file" 
                                   accept=".xlsx,.xls,.csv" 
                                   required>
                            @error('file')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <div class="form-text">
                                Format yang didukung: Excel (.xlsx, .xls) dan CSV (.csv). Maksimal 8MB.
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-upload me-1"></i> Import Excel
                        </button>
                    </form>
                </div>
            </div>

            {{-- Format Information --}}
            <div class="card mt-4">
                <div class="card-header">
                    <h6 class="mb-0">
                        <i class="fas fa-info-circle me-2"></i>Format Excel
                    </h6>
                </div>
                <div class="card-body">
                    <p class="small text-muted mb-2">File Excel harus memiliki kolom berikut (baris pertama sebagai header):</p>
                    <div class="table-responsive">
                        <table class="table table-sm table-bordered">
                            <thead class="table-light">
                                <tr>
                                    <th>Kolom A</th>
                                    <th>Kolom B</th>
                                    <th>Kolom C</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td>Nama Kelas</td>
                                    <td>Jurusan</td>
                                    <td>Tingkat</td>
                                </tr>
                                <tr class="table-light">
                                    <td><small>10 TJKT</small></td>
                                    <td><small>TJKT</small></td>
                                    <td><small>10</small></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection