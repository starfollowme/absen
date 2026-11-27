@extends('layout.admin')

@section('title', 'Tambah Tahun Ajaran')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Tambah Tahun Ajaran Baru</h3>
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

                    <form action="{{ route('admin.tahun-ajaran.store') }}" method="POST">
                        @csrf
                        <div class="form-group">
                            <label for="tahun_mulai">Tahun Mulai <span class="text-danger">*</span></label>
                            <input type="number" name="tahun_mulai" id="tahun_mulai" class="form-control @error('tahun_mulai') is-invalid @enderror" value="{{ old('tahun_mulai') }}" required min="2000" max="2100">
                            @error('tahun_mulai')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="form-group">
                            <label for="tahun_selesai">Tahun Selesai <span class="text-danger">*</span></label>
                            <input type="number" name="tahun_selesai" id="tahun_selesai" class="form-control @error('tahun_selesai') is-invalid @enderror" value="{{ old('tahun_selesai') }}" required min="2000" max="2100">
                            @error('tahun_selesai')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <small class="form-text text-muted">Tahun selesai harus lebih besar dari tahun mulai</small>
                        </div>

                        <div class="form-group">
                            <label for="deskripsi">Deskripsi</label>
                            <textarea name="deskripsi" id="deskripsi" class="form-control @error('deskripsi') is-invalid @enderror" rows="3">{{ old('deskripsi') }}</textarea>
                            @error('deskripsi')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="form-group">
                            <div class="custom-control custom-checkbox">
                                <input type="checkbox" class="custom-control-input" id="auto_activate" name="auto_activate" value="1" {{ old('auto_activate') ? 'checked' : '' }}>
                                <label class="custom-control-label" for="auto_activate">Aktifkan tahun ajaran ini setelah dibuat</label>
                            </div>
                        </div>

                        <div class="migration-options" style="display: none;">
                            <div class="alert alert-info">
                                <h5><i class="icon fas fa-info"></i> Migrasi Data</h5>
                                <p>Jika Anda mengaktifkan tahun ajaran baru, Anda dapat memilih untuk memigrasikan data dari tahun ajaran sebelumnya.</p>
                            </div>

                            <div class="form-group">
                                <div class="custom-control custom-checkbox">
                                    <input type="checkbox" class="custom-control-input" id="migrate_classes" name="migrate_classes" value="1" {{ old('migrate_classes') ? 'checked' : '' }}>
                                    <label class="custom-control-label" for="migrate_classes">Migrasikan data kelas</label>
                                </div>
                            </div>

                            <div class="form-group">
                                <div class="custom-control custom-checkbox">
                                    <input type="checkbox" class="custom-control-input" id="migrate_students" name="migrate_students" value="1" {{ old('migrate_students') ? 'checked' : '' }}>
                                    <label class="custom-control-label" for="migrate_students">Migrasikan data murid</label>
                                </div>
                            </div>
                        </div>

                        <div class="form-group">
                            <button type="submit" class="btn btn-primary">Simpan</button>
                            <a href="{{ route('admin.tahun-ajaran.index') }}" class="btn btn-default">Batal</a>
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
    $(document).ready(function() {
        // Toggle migration options based on auto_activate checkbox
        $('#auto_activate').change(function() {
            if($(this).is(':checked')) {
                $('.migration-options').slideDown();
            } else {
                $('.migration-options').slideUp();
            }
        });

        // Trigger on page load if checkbox is checked
        if($('#auto_activate').is(':checked')) {
            $('.migration-options').show();
        }
    });
</script>
@endpush
