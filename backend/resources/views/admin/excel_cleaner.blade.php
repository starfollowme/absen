@extends('layout.admin')
@section('title', 'Excel Cleaner Tool')

@section('content')
<div class="container-fluid px-0">
    <div class="ea-page-header">
        <div>
            <h2 class="ea-page-title">Excel Cleaner Tool</h2>
            <p class="ea-page-subtitle">Rapikan format file Excel murid sebelum diimport ke sistem</p>
        </div>
    </div>

    <div class="row justify-content-center">
        <div class="col-lg-8">
            @include('partials.alerts')

            <div class="card">
                <div class="card-header">
                    <h3 class="h6 mb-0 fw-bold">
                        <i class="fas fa-broom text-primary me-2" aria-hidden="true"></i>Bersihkan Data Excel untuk Import
                    </h3>
                </div>
                <div class="card-body">
                    <div class="alert alert-info mb-4">
                        <div class="fw-semibold small mb-1">Proses otomatis yang dilakukan alat ini:</div>
                        <ul class="mb-0 small ps-3">
                            <li>Mengekstrak kolom wajib: <strong>nis</strong>, <strong>nama</strong>, <strong>kelas</strong></li>
                            <li>Menyeragamkan header menjadi huruf kecil (lowercase)</li>
                            <li>Menjaga angka nol di depan (leading zeros) pada nomor NIS</li>
                            <li>Menghapus baris kosong dan kolom yang tidak diperlukan</li>
                        </ul>
                    </div>

                    <form action="{{ route('admin.excel.clean') }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        <div class="mb-3">
                            <label for="excel_file" class="form-label">Pilih File Excel</label>
                            <input type="file" class="form-control" id="excel_file" name="excel_file" accept=".xlsx,.xls,.csv" required>
                            <div class="form-text">Format didukung: .xlsx, .xls, .csv</div>
                        </div>

                        <div class="mb-4">
                            <label for="output_filename" class="form-label">Nama File Output</label>
                            <input type="text" class="form-control" id="output_filename" name="output_filename" value="cleaned_student_data.xlsx">
                            <div class="form-text">File hasil pembersihan akan disimpan dengan nama ini.</div>
                        </div>

                        <button type="submit" class="btn btn-primary" data-loading-text="Membersihkan...">
                            <i class="fas fa-broom me-1" aria-hidden="true"></i> Bersihkan Data Excel
                        </button>
                    </form>
                </div>
            </div>

            @if (isset($cleanedFile))
            <div class="card mt-4 border-success">
                <div class="card-header bg-success-subtle text-success-emphasis">
                    <h3 class="h6 mb-0 fw-bold">
                        <i class="fas fa-check-circle me-2" aria-hidden="true"></i>File Bersih Siap Diunduh
                    </h3>
                </div>
                <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-3">
                    <p class="mb-0 small text-muted">File Excel Anda telah dibersihkan dan siap digunakan untuk proses import murid.</p>
                    <a href="{{ route('admin.excel.download', ['filename' => $cleanedFile]) }}" class="btn btn-success">
                        <i class="fas fa-download me-1" aria-hidden="true"></i> Download File
                    </a>
                </div>
            </div>
            @endif
        </div>
    </div>
</div>
@endsection
