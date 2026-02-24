{{-- Menggunakan layout dari layouts/admin.blade.php --}}
@extends('layout.admin')

@section('title', 'Import Guru')

@section('content')
<div class="card animate-on-load">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h4 class="mb-0">Import Data Guru</h4>
        <a href="{{ route('admin.guru.index') }}" class="btn btn-secondary">
            <i class="fas fa-arrow-left me-2"></i>Kembali
        </a>
    </div>
    <div class="card-body">
        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        @if (session('warning'))
            <div class="alert alert-warning alert-dismissible fade show" role="alert">
                {{ session('warning') }}
                @if (session('import_details'))
                    <button type="button" class="btn btn-sm btn-outline-dark mt-2" data-bs-toggle="collapse" data-bs-target="#import-details">
                        Lihat Detail
                    </button>
                    <div class="collapse mt-2" id="import-details">
                        <ul class="mb-0">
                            @foreach (session('import_details') as $detail)
                                <li>{{ $detail }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        @if (session('error'))
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                {{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        <!-- Informasi Import -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="alert alert-info" role="alert">
                    <h5 class="alert-heading"><i class="fas fa-info-circle me-2"></i>Informasi Import</h5>
                    <p class="mb-2">Sebelum melakukan import, pastikan file Excel Anda memiliki format yang benar:</p>
                    <ul class="mb-3">
                        <li><strong>Format file:</strong> Excel (.xlsx atau .xls)</li>
                        <li><strong>Ukuran maksimal:</strong> 5MB</li>
                        <li><strong>Kolom wajib:</strong> Nama, Email, NIP, Role</li>
                        <li><strong>Role yang valid:</strong> "guru" atau "walikelas"</li>
                        <li><strong>Password default:</strong> "password123" (jika kosong)</li>
                    </ul>
                    <div class="d-flex gap-2">
                        <a href="{{ route('admin.guru.download-template') }}" class="btn btn-outline-primary btn-sm">
                            <i class="fas fa-download me-2"></i>Download Template
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Form Import -->
        <form action="{{ route('admin.guru.import') }}" method="POST" enctype="multipart/form-data" id="import-form">
            @csrf
            
            <div class="row">
                <div class="col-md-8">
                    <div class="mb-3">
                        <label for="file" class="form-label">File Excel <span class="text-danger">*</span></label>
                        <input type="file" class="form-control @error('file') is-invalid @enderror" 
                               id="file" name="file" accept=".xlsx,.xls" required>
                        @error('file')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <div class="form-text">
                            Pilih file Excel dengan format .xlsx atau .xls (maksimal 5MB)
                        </div>
                    </div>

                    @if($currentAcademicYear)
                    <div class="mb-3">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="auto_assign" name="auto_assign" value="1">
                            <label class="form-check-label" for="auto_assign">
                                Otomatis assign wali kelas ke kelas yang disebutkan
                            </label>
                        </div>
                        <div class="form-text">
                            Jika dicentang, sistem akan otomatis menugaskan wali kelas ke kelas yang disebutkan di kolom "Kelas" 
                            untuk tahun ajaran <strong>{{ $currentAcademicYear->nama_tahun }}</strong>
                        </div>
                    </div>
                    @endif

                    <div class="mb-3">
                        <button type="submit" class="btn btn-primary" id="import-btn">
                            <i class="fas fa-upload me-2"></i>Import Data
                        </button>
                        <button type="button" class="btn btn-primary d-none" id="loading-btn" disabled>
                            <span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>
                            Memproses...
                        </button>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="card bg-light">
                        <div class="card-body">
                            <h6 class="card-title">Format Kolom Excel</h6>
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>No</th>
                                        <th>Kolom</th>
                                        <th>Wajib</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td>1</td>
                                        <td>Nama</td>
                                        <td><i class="fas fa-check text-success"></i></td>
                                    </tr>
                                    <tr>
                                        <td>2</td>
                                        <td>Email</td>
                                        <td><i class="fas fa-check text-success"></i></td>
                                    </tr>
                                    <tr>
                                        <td>3</td>
                                        <td>NIP</td>
                                        <td><i class="fas fa-check text-success"></i></td>
                                    </tr>
                                    <tr>
                                        <td>4</td>
                                        <td>Password</td>
                                        <td><i class="fas fa-times text-muted"></i></td>
                                    </tr>
                                    <tr>
                                        <td>5</td>
                                        <td>Role</td>
                                        <td><i class="fas fa-check text-success"></i></td>
                                    </tr>
                                    <tr>
                                        <td>6</td>
                                        <td>No_Telp</td>
                                        <td><i class="fas fa-times text-muted"></i></td>
                                    </tr>
                                    <tr>
                                        <td>7</td>
                                        <td>Alamat</td>
                                        <td><i class="fas fa-times text-muted"></i></td>
                                    </tr>
                                    <tr>
                                        <td>8</td>
                                        <td>Kelas</td>
                                        <td><i class="fas fa-times text-muted"></i></td>
                                    </tr>
                                </tbody>
                            </table>
                            <small class="text-muted">
                                * Kolom "Kelas" hanya digunakan jika "Auto assign" dicentang dan role adalah "walikelas"
                            </small>
                        </div>
                    </div>
                </div>
            </div>
        </form>

        <!-- Preview File -->
        <div class="row mt-4 d-none" id="file-preview">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h6 class="mb-0">Preview File</h6>
                    </div>
                    <div class="card-body">
                        <div id="file-info">
                            <!-- File info akan ditampilkan di sini -->
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const fileInput = document.getElementById('file');
    const importBtn = document.getElementById('import-btn');
    const loadingBtn = document.getElementById('loading-btn');
    const importForm = document.getElementById('import-form');
    const filePreview = document.getElementById('file-preview');
    const fileInfo = document.getElementById('file-info');

    // File input change event
    fileInput.addEventListener('change', function() {
        const file = this.files[0];
        if (file) {
            showFileInfo(file);
        } else {
            hideFileInfo();
        }
    });

    // Form submit event
    importForm.addEventListener('submit', function(e) {
        const file = fileInput.files[0];
        
        if (!file) {
            e.preventDefault();
            Swal.fire({
                icon: 'error',
                title: 'File Belum Dipilih',
                text: 'Silakan pilih file Excel terlebih dahulu'
            });
            return;
        }

        // Validate file size (5MB = 5 * 1024 * 1024 bytes)
        if (file.size > 5 * 1024 * 1024) {
            e.preventDefault();
            Swal.fire({
                icon: 'error',
                title: 'File Terlalu Besar',
                text: 'Ukuran file maksimal 5MB'
            });
            return;
        }

        // Validate file extension
        const allowedExtensions = ['xlsx', 'xls'];
        const fileExtension = file.name.split('.').pop().toLowerCase();
        if (!allowedExtensions.includes(fileExtension)) {
            e.preventDefault();
            Swal.fire({
                icon: 'error',
                title: 'Format File Tidak Valid',
                text: 'Hanya file .xlsx dan .xls yang diizinkan'
            });
            return;
        }

        // Show loading state
        importBtn.classList.add('d-none');
        loadingBtn.classList.remove('d-none');
        
        // Show confirmation
        e.preventDefault();
        Swal.fire({
            title: 'Konfirmasi Import',
            text: 'Apakah Anda yakin ingin mengimport data guru dari file ini?',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Ya, Import!',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                // Submit form
                importForm.submit();
            } else {
                // Reset button state
                importBtn.classList.remove('d-none');
                loadingBtn.classList.add('d-none');
            }
        });
    });

    function showFileInfo(file) {
        const fileSize = (file.size / 1024 / 1024).toFixed(2); // Convert to MB
        const fileType = file.type || 'Unknown';
        
        fileInfo.innerHTML = `
            <div class="d-flex align-items-center">
                <i class="fas fa-file-excel text-success me-3" style="font-size: 2rem;"></i>
                <div>
                    <h6 class="mb-1">${file.name}</h6>
                    <small class="text-muted">
                        Ukuran: ${fileSize} MB | Tipe: ${fileType}
                    </small>
                </div>
            </div>
        `;
        
        filePreview.classList.remove('d-none');
    }

    function hideFileInfo() {
        filePreview.classList.add('d-none');
    }
});
</script>
@endpush
