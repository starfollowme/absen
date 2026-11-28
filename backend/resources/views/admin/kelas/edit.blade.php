@extends('layout.admin')
@section('title', 'Edit Kelas - ' . $kelas->nama_kelas)

@section('content')
    <div class="container-fluid px-0">
        <div class="ea-page-header">
            <div>
                <h2 class="ea-page-title">Edit Kelas: {{ $kelas->nama_kelas }}</h2>
                <p class="ea-page-subtitle">Perbarui informasi rombel dan penugasan wali kelas</p>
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
                        <h3 class="h6 mb-0 fw-bold">Form Edit Kelas</h3>
                    </div>
                    <div class="card-body">
                        <form action="{{ route('admin.kelas.update', $kelas) }}" method="POST">
                            @csrf
                            @method('PUT')
                            
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">Nama Kelas</label>
                                    <input type="text" name="nama_kelas" class="form-control @error('nama_kelas') is-invalid @enderror" 
                                           value="{{ old('nama_kelas', $kelas->nama_kelas) }}" required>
                                    @error('nama_kelas')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                
                                <div class="col-md-6">
                                    <label class="form-label">Tingkat</label>
                                    <select name="tingkat" class="form-select @error('tingkat') is-invalid @enderror" required>
                                        <option value="">Pilih Tingkat</option>
                                        <option value="10" {{ old('tingkat', $kelas->tingkat) == '10' ? 'selected' : '' }}>10</option>
                                        <option value="11" {{ old('tingkat', $kelas->tingkat) == '11' ? 'selected' : '' }}>11</option>
                                        <option value="12" {{ old('tingkat', $kelas->tingkat) == '12' ? 'selected' : '' }}>12</option>
                                    </select>
                                    @error('tingkat')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                
                                <div class="col-md-6">
                                    <label class="form-label">Jurusan</label>
                                    <input type="text" name="jurusan" class="form-control @error('jurusan') is-invalid @enderror" 
                                           value="{{ old('jurusan', $kelas->jurusan) }}">
                                    @error('jurusan')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                
                                <div class="col-md-6">
                                    <label class="form-label">Wali Kelas</label>
                                    <select name="wali_kelas_id" class="form-select @error('wali_kelas_id') is-invalid @enderror">
                                        <option value="">Pilih Wali Kelas</option>
                                        @foreach($availableTeachers as $teacher)
                                            <option value="{{ $teacher->id }}" {{ old('wali_kelas_id', $currentWaliKelas ? $currentWaliKelas->id : null) == $teacher->id ? 'selected' : '' }}>
                                                {{ $teacher->nama }} ({{ $teacher->nip }})
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('wali_kelas_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                
                                <div class="col-md-12">
                                    <div class="alert alert-info">
                                        <i class="fas fa-info-circle me-1"></i>
                                        Tahun Ajaran: <strong>{{ $kelas->tahunAjaran ? $kelas->tahunAjaran->nama_tahun : '-' }}</strong>
                                    </div>
                                </div>
                            </div>
                            
                            <hr>
                            
                            <div class="d-flex justify-content-end gap-2">
                                <a href="{{ route('admin.kelas.index') }}" class="btn btn-secondary">
                                    <i class="fas fa-arrow-left me-1"></i> Kembali
                                </a>
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save me-1"></i> Update
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
