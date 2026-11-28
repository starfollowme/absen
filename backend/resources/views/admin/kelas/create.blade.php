@extends('layout.admin')
@section('title', 'Tambah Kelas')

@section('content')
    <div class="container-fluid px-0">
        <div class="ea-page-header">
            <div>
                <h2 class="ea-page-title">Tambah Kelas Baru</h2>
                <p class="ea-page-subtitle">Buat rombongan belajar dan tetapkan wali kelas</p>
            </div>
            <a href="{{ route('admin.kelas.index') }}" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left me-1" aria-hidden="true"></i> Kembali
            </a>
        </div>

        <div class="row justify-content-center">
            <div class="col-lg-8">
                @include('partials.alerts')

                <div class="card">
                    <div class="card-header">
                        <h3 class="h6 mb-0 fw-bold">Form Kelas Baru</h3>
                    </div>
                    <div class="card-body">
                        @if($currentAcademicYear)
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle me-1"></i>
                                Kelas akan dibuat untuk tahun ajaran: <strong>{{ $currentAcademicYear->nama_tahun }}</strong>
                            </div>
                        @else
                            <div class="alert alert-warning">
                                <i class="fas fa-exclamation-triangle me-1"></i>
                                Tidak ada tahun ajaran aktif. Silakan aktifkan tahun ajaran terlebih dahulu.
                            </div>
                        @endif
                        
                        <form action="{{ route('admin.kelas.store') }}" method="POST">
                            @csrf
                            
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">Nama Kelas</label>
                                    <input type="text" name="nama_kelas" class="form-control @error('nama_kelas') is-invalid @enderror" 
                                           value="{{ old('nama_kelas') }}" required placeholder="Contoh: XII RPL 1">
                                    @error('nama_kelas')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                
                                <div class="col-md-6">
                                    <label class="form-label">Tingkat</label>
                                    <select name="tingkat" class="form-select @error('tingkat') is-invalid @enderror" required>
                                        <option value="">Pilih Tingkat</option>
                                        <option value="10" {{ old('tingkat') == '10' ? 'selected' : '' }}>10</option>
                                        <option value="11" {{ old('tingkat') == '11' ? 'selected' : '' }}>11</option>
                                        <option value="12" {{ old('tingkat') == '12' ? 'selected' : '' }}>12</option>
                                    </select>
                                    @error('tingkat')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                
                                <div class="col-md-6">
                                    <label class="form-label">Jurusan</label>
                                    <input type="text" name="jurusan" class="form-control @error('jurusan') is-invalid @enderror" 
                                           value="{{ old('jurusan') }}" placeholder="Contoh: RPL, TKJ, MM">
                                    @error('jurusan')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                
                                <div class="col-md-6">
                                    <label class="form-label">Wali Kelas</label>
                                    <select name="wali_kelas_id" class="form-select @error('wali_kelas_id') is-invalid @enderror">
                                        <option value="">Pilih Wali Kelas</option>
                                        @foreach($availableTeachers as $teacher)
                                            <option value="{{ $teacher->id }}" {{ old('wali_kelas_id') == $teacher->id ? 'selected' : '' }}>
                                                {{ $teacher->nama }} ({{ $teacher->nip }})
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('wali_kelas_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                            </div>
                            
                            <hr>
                            
                            <div class="d-flex justify-content-end gap-2">
                                <a href="{{ route('admin.kelas.index') }}" class="btn btn-secondary">
                                    <i class="fas fa-arrow-left me-1"></i> Kembali
                                </a>
                                <button type="submit" class="btn btn-primary" @if(!$currentAcademicYear) disabled @endif>
                                    <i class="fas fa-save me-1"></i> Simpan
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
