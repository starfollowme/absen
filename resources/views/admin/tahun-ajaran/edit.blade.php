@extends('layout.admin')

@section('title', 'Edit Tahun Ajaran')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Edit Tahun Ajaran</h3>
                    <div class="card-tools">
                        <a href="{{ route('admin.tahun-ajaran.index') }}" class="btn btn-default btn-sm">
                            <i class="fas fa-arrow-left"></i> Kembali
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    @if($errors->any())
                    <div class="alert alert-danger alert-dismissible">
                        <button type="button" class="close" data-dismiss="alert" aria-hidden="true">×</button>
                        <h5><i class="icon fas fa-ban"></i> Error!</h5>
                        <ul>
                            @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                    @endif

                    <form action="{{ route('admin.tahun-ajaran.update', $tahunAjaran->id) }}" method="POST">
                        @csrf
                        @method('PUT')
                        <div class="form-group">
                            <label for="tahun_mulai">Tahun Mulai <span class="text-danger">*</span></label>
                            <input type="number" name="tahun_mulai" id="tahun_mulai" class="form-control @error('tahun_mulai') is-invalid @enderror" value="{{ old('tahun_mulai', $tahunAjaran->tahun_mulai) }}" required min="2000" max="2100" {{ $tahunAjaran->is_active ? 'readonly' : '' }}>
                            @error('tahun_mulai')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            @if($tahunAjaran->is_active)
                            <small class="form-text text-muted">Tahun mulai tidak dapat diubah untuk tahun ajaran yang aktif</small>
                            @endif
                        </div>

                        <div class="form-group">
                            <label for="tahun_selesai">Tahun Selesai <span class="text-danger">*</span></label>
                            <input type="number" name="tahun_selesai" id="tahun_selesai" class="form-control @error('tahun_selesai') is-invalid @enderror" value="{{ old('tahun_selesai', $tahunAjaran->tahun_selesai) }}" required min="2000" max="2100" {{ $tahunAjaran->is_active ? 'readonly' : '' }}>
                            @error('tahun_selesai')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            @if($tahunAjaran->is_active)
                            <small class="form-text text-muted">Tahun selesai tidak dapat diubah untuk tahun ajaran yang aktif</small>
                            @endif
                        </div>

                        <div class="form-group">
                            <label for="deskripsi">Deskripsi</label>
                            <textarea name="deskripsi" id="deskripsi" class="form-control @error('deskripsi') is-invalid @enderror" rows="3">{{ old('deskripsi', $tahunAjaran->deskripsi) }}</textarea>
                            @error('deskripsi')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="form-group">
                            <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                            <a href="{{ route('admin.tahun-ajaran.index') }}" class="btn btn-default">Batal</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
