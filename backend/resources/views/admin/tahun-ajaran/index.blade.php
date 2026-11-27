@extends('layout.admin')

@section('title', 'Manajemen Tahun Ajaran')

@section('content')
<div class="container-fluid px-0">
    <div class="ea-page-header">
        <div>
            <h2 class="ea-page-title">Manajemen Tahun Ajaran</h2>
            <p class="ea-page-subtitle">
                Kelola periode akademik aktif, hibernasi, dan migrasi wali kelas
            </p>
        </div>
        <a href="{{ route('admin.tahun-ajaran.create') }}" class="btn btn-primary">
            <i class="fas fa-plus me-2" aria-hidden="true"></i>Tambah Tahun Ajaran
        </a>
    </div>

    @include('partials.alerts')

    <div class="card mb-4">
        <div class="card-body">
            <form action="{{ route('admin.tahun-ajaran.index') }}" method="GET" class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label for="status" class="form-label">Filter Status</label>
                    <select id="status" name="status" class="form-select" onchange="this.form.submit()">
                        <option value="">Semua Status</option>
                        <option value="active" {{ request('status') == 'active' ? 'selected' : '' }}>Aktif</option>
                        <option value="inactive" {{ request('status') == 'inactive' ? 'selected' : '' }}>Tidak Aktif</option>
                    </select>
                </div>
                <div class="col-md-auto d-flex gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-filter me-1" aria-hidden="true"></i> Filter
                    </button>
                    @if(request('status'))
                        <a href="{{ route('admin.tahun-ajaran.index') }}" class="btn btn-outline-secondary">Reset</a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h3 class="h6 mb-0 fw-bold">Daftar Tahun Ajaran</h3>
            @if($activeTahunAjaran)
                <span class="badge bg-success-subtle text-success-emphasis">
                    Aktif: {{ $activeTahunAjaran->nama_tahun }}
                </span>
            @endif
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th style="width: 60px;">No</th>
                            <th>Tahun Ajaran</th>
                            <th>Deskripsi</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($tahunAjaranList as $index => $tahunAjaran)
                        <tr>
                            <td>{{ $tahunAjaranList->firstItem() + $index }}</td>
                            <td class="fw-semibold">{{ $tahunAjaran->nama_tahun }}</td>
                            <td class="text-muted">{{ $tahunAjaran->deskripsi ?: '-' }}</td>
                            <td>
                                @if($tahunAjaran->is_active)
                                    <span class="badge bg-success-subtle text-success-emphasis">Aktif</span>
                                @else
                                    <span class="badge bg-secondary-subtle text-secondary-emphasis">Tidak Aktif</span>
                                @endif

                                @if($tahunAjaran->is_hibernated)
                                    <span class="badge bg-warning-subtle text-warning-emphasis ms-1">Hibernasi</span>
                                @endif
                            </td>
                            <td>
                                <div class="d-flex flex-wrap gap-1">
                                    <a href="{{ route('admin.tahun-ajaran.show', $tahunAjaran->id) }}" class="btn btn-outline-info btn-sm" aria-label="Detail {{ $tahunAjaran->nama_tahun }}">
                                        <i class="fas fa-eye" aria-hidden="true"></i> Detail
                                    </a>
                                    <a href="{{ route('admin.tahun-ajaran.edit', $tahunAjaran->id) }}" class="btn btn-outline-warning btn-sm" aria-label="Edit {{ $tahunAjaran->nama_tahun }}">
                                        <i class="fas fa-edit" aria-hidden="true"></i> Edit
                                    </a>

                                    @if(!$tahunAjaran->is_active)
                                    <form action="{{ route('admin.tahun-ajaran.activate', $tahunAjaran->id) }}" method="POST" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-success btn-sm" onclick="return confirm('Yakin ingin mengaktifkan tahun ajaran ini?')">
                                            <i class="fas fa-check me-1" aria-hidden="true"></i> Aktifkan
                                        </button>
                                    </form>
                                    @endif

                                    @if($tahunAjaran->is_active && !$tahunAjaran->is_hibernated)
                                    <form action="{{ route('admin.tahun-ajaran.hibernate', $tahunAjaran->id) }}" method="POST" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-outline-secondary btn-sm" onclick="return confirm('Yakin ingin menghibernasi tahun ajaran ini?')">
                                            <i class="fas fa-snowflake me-1" aria-hidden="true"></i> Hibernasi
                                        </button>
                                    </form>
                                    @endif

                                    @if($tahunAjaran->is_active)
                                    <a href="{{ route('admin.tahun-ajaran.migrate-teachers', $tahunAjaran->id) }}" class="btn btn-primary btn-sm">
                                        <i class="fas fa-exchange-alt me-1" aria-hidden="true"></i> Migrasi Guru
                                    </a>
                                    @endif

                                    @if(!$tahunAjaran->is_active)
                                    <form action="{{ route('admin.tahun-ajaran.destroy', $tahunAjaran->id) }}" method="POST" class="d-inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-outline-danger btn-sm" onclick="return confirm('Yakin ingin menghapus tahun ajaran ini?')" aria-label="Hapus {{ $tahunAjaran->nama_tahun }}">
                                            <i class="fas fa-trash" aria-hidden="true"></i>
                                        </button>
                                    </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5">
                                <div class="ea-empty-state">
                                    <div class="ea-empty-state-icon">
                                        <i class="fas fa-calendar-alt" aria-hidden="true"></i>
                                    </div>
                                    <div class="fw-semibold text-dark mb-1">Belum ada data tahun ajaran</div>
                                    <p class="small mb-0">Tambahkan tahun ajaran baru untuk mulai mengelola kelas dan absensi.</p>
                                </div>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if ($tahunAjaranList->hasPages())
            <div class="card-footer d-flex justify-content-center">
                {{ $tahunAjaranList->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
