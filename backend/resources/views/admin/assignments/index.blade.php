@extends('layout.admin')
@section('title', 'Penugasan Guru Mapel')

@section('content')
<div class="container-fluid">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <div>
      <h3 class="mb-0">Penugasan Guru Mapel</h3>
      <small class="text-muted">Tahun Ajaran Aktif: {{ $activeYear->nama_tahun ?? '-' }}</small>
    </div>
  </div>

  @if (session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
  @endif
  @if (session('error'))
    <div class="alert alert-danger">{{ session('error') }}</div>
  @endif

  <div class="card mb-4">
    <div class="card-header"><strong>Tambah / Ubah Penugasan</strong></div>
    <div class="card-body">
      <form action="{{ route('admin.assignments.store') }}" method="POST" class="row g-3">
        @csrf
        <div class="col-md-4">
          <label class="form-label">Guru</label>
          <select name="guru_id" class="form-select" required>
            <option value="">Pilih Guru</option>
            @foreach($guruList as $g)
              <option value="{{ $g->id }}">{{ $g->nama }} ({{ $g->nip }})</option>
            @endforeach
          </select>
        </div>
        <div class="col-md-4">
          <label class="form-label">Kelas</label>
          <select name="kelas_id" class="form-select" required>
            <option value="">Pilih Kelas</option>
            @foreach($kelasList as $k)
              <option value="{{ $k->id }}">{{ $k->nama_kelas }}</option>
            @endforeach
          </select>
        </div>
        <div class="col-md-3">
          <label class="form-label">Mapel (opsional)</label>
          <input type="text" name="mapel" class="form-control" placeholder="cth: Matematika">
        </div>
        <div class="col-md-1 d-flex align-items-end">
          <div class="form-check">
            <input class="form-check-input" type="checkbox" name="is_active" value="1" id="is_active" checked>
            <label class="form-check-label" for="is_active">ON</label>
          </div>
        </div>
        <div class="col-12">
          <button class="btn btn-primary"><i class="fas fa-save me-1"></i> Simpan</button>
        </div>
      </form>
    </div>
  </div>

  <div class="card">
    <div class="card-header"><strong>Daftar Penugasan</strong></div>
    <div class="card-body p-0">
      <div class="table-responsive">
        <table class="table table-striped mb-0">
          <thead class="table-light">
            <tr>
              <th>#</th>
              <th>Guru</th>
              <th>Kelas</th>
              <th>Mapel</th>
              <th>Status</th>
              <th width="160">Aksi</th>
            </tr>
          </thead>
          <tbody>
            @forelse($assignments as $i => $a)
              <tr>
                <td>{{ $i+1 }}</td>
                <td>{{ $a->guru?->nama }}<div class="text-muted small">{{ $a->guru?->nip }}</div></td>
                <td>{{ $a->kelas?->nama_kelas }}</td>
                <td>{{ $a->mapel ?? '-' }}</td>
                <td>
                  @if($a->is_active)
                    <span class="badge bg-success">ON</span>
                  @else
                    <span class="badge bg-secondary">OFF</span>
                  @endif
                </td>
                <td>
                  <form action="{{ route('admin.assignments.toggle', $a->id) }}" method="POST" class="d-inline">
                    @csrf
                    @method('PATCH')
                    <button class="btn btn-sm {{ $a->is_active? 'btn-warning':'btn-success' }}">
                      <i class="fas fa-toggle-{{ $a->is_active? 'on':'off' }} me-1"></i>
                      {{ $a->is_active? 'Matikan':'Aktifkan' }}
                    </button>
                  </form>
                  <form action="{{ route('admin.assignments.destroy', $a->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus penugasan ini?')">
                    @csrf
                    @method('DELETE')
                    <button class="btn btn-sm btn-danger"><i class="fas fa-trash me-1"></i> Hapus</button>
                  </form>
                </td>
              </tr>
            @empty
              <tr><td colspan="6" class="text-center py-4 text-muted">Belum ada penugasan</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
@endsection

