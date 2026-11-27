@extends('layout.admin')

@section('title', 'Edit Tahun Ajaran')

@section('content')
<div class="container-fluid px-0">
    <div class="ea-page-header">
        <div>
            <h2 class="ea-page-title">Edit Tahun Ajaran</h2>
            <p class="ea-page-subtitle">Perbarui informasi periode {{ $tahunAjaran->nama_tahun }}</p>
        </div>
        <a href="{{ route('admin.tahun-ajaran.index') }}" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left me-1" aria-hidden="true"></i> Kembali
        </a>
    </div>

    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">
                    <h3 class="h6 mb-0 fw-bold">Form Edit Tahun Ajaran</h3>
                </div>
                <div class="card-body">
                    @include('partials.alerts')

                    <form action="{{ route('admin.tahun-ajaran.update', $tahunAjaran->id) }}" method="POST">
                        @csrf
                        @method('PUT')
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label for="tahun_mulai" class="form-label">Tahun Mulai <span class="text-danger">*</span></label>
                                <input type="number" name="tahun_mulai" id="tahun_mulai" class="form-control ea-tabular @error('tahun_mulai') is-invalid @enderror" value="{{ old('tahun_mulai', $tahunAjaran->tahun_mulai) }}" required min="2000" max="2100" {{ $tahunAjaran->is_active ? 'readonly' : '' }}>
                                @error('tahun_mulai')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                @if($tahunAjaran->is_active)
                                    <div class="form-text">Tahun mulai dikunci untuk tahun ajaran yang sedang aktif.</div>
                                @endif
                            </div>

                            <div class="col-md-6">
                                <label for="tahun_selesai" class="form-label">Tahun Selesai <span class="text-danger">*</span></label>
                                <input type="number" name="tahun_selesai" id="tahun_selesai" class="form-control ea-tabular @error('tahun_selesai') is-invalid @enderror" value="{{ old('tahun_selesai', $tahunAjaran->tahun_selesai) }}" required min="2000" max="2100" {{ $tahunAjaran->is_active ? 'readonly' : '' }}>
                                @error('tahun_selesai')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                @if($tahunAjaran->is_active)
                                    <div class="form-text">Tahun selesai dikunci untuk tahun ajaran yang sedang aktif.</div>
                                @endif
                            </div>
                        </div>

                        <div class="mb-4">
                            <label for="deskripsi" class="form-label">Deskripsi</label>
                            <textarea name="deskripsi" id="deskripsi" class="form-control @error('deskripsi') is-invalid @enderror" rows="3">{{ old('deskripsi', $tahunAjaran->deskripsi) }}</textarea>
                            @error('deskripsi')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="d-flex justify-content-end gap-2">
                            <a href="{{ route('admin.tahun-ajaran.index') }}" class="btn btn-outline-secondary">Batal</a>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save me-1" aria-hidden="true"></i> Simpan Perubahan
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
