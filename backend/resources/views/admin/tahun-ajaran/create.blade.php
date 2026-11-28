@extends('layout.admin')

@section('title', 'Tambah Tahun Ajaran')

@section('content')
<div class="container-fluid px-0">
    <div class="ea-page-header">
        <div>
            <h2 class="ea-page-title">Tambah Tahun Ajaran</h2>
            <p class="ea-page-subtitle">Buat periode akademik baru untuk sistem absensi</p>
        </div>
        <a href="{{ route('admin.tahun-ajaran.index') }}" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left me-1" aria-hidden="true"></i> Kembali
        </a>
    </div>

    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">
                    <h3 class="h6 mb-0 fw-bold">Form Tahun Ajaran Baru</h3>
                </div>
                <div class="card-body">
                    @include('partials.alerts')

                    <form action="{{ route('admin.tahun-ajaran.store') }}" method="POST">
                        @csrf
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label for="tahun_mulai" class="form-label">Tahun Mulai <span class="text-danger">*</span></label>
                                <input type="number" name="tahun_mulai" id="tahun_mulai" class="form-control ea-tabular @error('tahun_mulai') is-invalid @enderror" value="{{ old('tahun_mulai') }}" required min="2000" max="2100">
                                @error('tahun_mulai')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6">
                                <label for="tahun_selesai" class="form-label">Tahun Selesai <span class="text-danger">*</span></label>
                                <input type="number" name="tahun_selesai" id="tahun_selesai" class="form-control ea-tabular @error('tahun_selesai') is-invalid @enderror" value="{{ old('tahun_selesai') }}" required min="2000" max="2100">
                                @error('tahun_selesai')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <div class="form-text">Tahun selesai harus lebih besar dari tahun mulai.</div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="deskripsi" class="form-label">Deskripsi</label>
                            <textarea name="deskripsi" id="deskripsi" class="form-control @error('deskripsi') is-invalid @enderror" rows="3" placeholder="Catatan opsional periode ajaran">{{ old('deskripsi') }}</textarea>
                            @error('deskripsi')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <div class="form-check">
                                <input type="checkbox" class="form-check-input" id="auto_activate" name="auto_activate" value="1" {{ old('auto_activate') ? 'checked' : '' }}>
                                <label class="form-check-label fw-medium" for="auto_activate">Aktifkan tahun ajaran ini setelah dibuat</label>
                            </div>
                        </div>

                        <div id="migrationOptions" class="border rounded-3 p-3 bg-light mb-4" style="display: none;">
                            <div class="d-flex align-items-start gap-2 mb-3 text-info-emphasis">
                                <i class="fas fa-info-circle mt-1" aria-hidden="true"></i>
                                <div>
                                    <div class="fw-semibold small">Opsi Migrasi Data</div>
                                    <div class="small text-muted">Pilih data dari tahun ajaran sebelumnya yang ingin disalin ke periode baru.</div>
                                </div>
                            </div>

                            <div class="form-check mb-2">
                                <input type="hidden" name="migrate_classes" value="0">
                                <input type="checkbox" class="form-check-input" id="migrate_classes" name="migrate_classes" value="1" {{ old('migrate_classes', true) ? 'checked' : '' }}>
                                <label class="form-check-label" for="migrate_classes">Salin struktur rombel (Tingkat 10, 11, 12) dari periode sebelumnya</label>
                            </div>

                            <div class="form-check">
                                <input type="hidden" name="migrate_students" value="0">
                                <input type="checkbox" class="form-check-input" id="migrate_students" name="migrate_students" value="1" {{ old('migrate_students', true) ? 'checked' : '' }}>
                                <label class="form-check-label" for="migrate_students">Naikkan tingkat murid (10 → 11 → 12) &amp; luluskan kelas 12</label>
                            </div>
                        </div>

                        <div class="d-flex justify-content-end gap-2">
                            <a href="{{ route('admin.tahun-ajaran.index') }}" class="btn btn-outline-secondary">Batal</a>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save me-1" aria-hidden="true"></i> Simpan
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const autoActivate = document.getElementById('auto_activate');
    const migrationOptions = document.getElementById('migrationOptions');

    function syncMigrationVisibility() {
        if (!autoActivate || !migrationOptions) return;
        migrationOptions.style.display = autoActivate.checked ? 'block' : 'none';
    }

    if (autoActivate) {
        autoActivate.addEventListener('change', syncMigrationVisibility);
        syncMigrationVisibility();
    }
});
</script>
@endpush
