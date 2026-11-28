@extends('layout.admin')
@section('title', 'Penugasan Guru Mapel')

@section('content')
<div class="container-fluid px-0">
    <div class="ea-page-header">
        <div>
            <h2 class="ea-page-title">Penugasan Guru Mapel</h2>
            <p class="ea-page-subtitle">Tahun Ajaran Aktif: <strong>{{ $activeYear->nama_tahun ?? '-' }}</strong></p>
        </div>
    </div>

    @include('partials.alerts')

    <div class="card mb-4">
        <div class="card-header">
            <h3 class="h6 mb-0 fw-bold">Tambah / Ubah Penugasan</h3>
        </div>
        <div class="card-body">
            <form action="{{ route('admin.assignments.store') }}" method="POST" class="row g-3 align-items-end">
                @csrf
                <div class="col-md-4">
                    <label for="guru_id" class="form-label">Guru</label>
                    <select id="guru_id" name="guru_id" class="form-select" required>
                        <option value="">Pilih Guru</option>
                        @foreach($guruList as $g)
                            <option value="{{ $g->id }}">{{ $g->nama }} ({{ $g->nip }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label for="kelas_id" class="form-label">Kelas</label>
                    <select id="kelas_id" name="kelas_id" class="form-select" required>
                        <option value="">Pilih Kelas</option>
                        @foreach($kelasList as $k)
                            <option value="{{ $k->id }}">{{ $k->nama_kelas }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="mapel" class="form-label">Mapel (opsional)</label>
                    <input id="mapel" type="text" name="mapel" class="form-control" placeholder="cth: Matematika">
                </div>
                <div class="col-md-1">
                    <input type="hidden" name="is_active" value="0">
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" name="is_active" value="1" id="is_active" checked>
                        <label class="form-check-label fw-medium" for="is_active">Aktif</label>
                    </div>
                </div>
                <div class="col-12">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save me-1" aria-hidden="true"></i> Simpan Penugasan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-body py-3">
            <form method="GET" action="{{ route('admin.assignments.index') }}" class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label for="filter_tahun" class="form-label small fw-semibold mb-1">Tahun Ajaran</label>
                    <select id="filter_tahun" name="tahun_ajaran_id" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">Semua Tahun Ajaran</option>
                        @foreach($tahunAjaranList ?? [] as $ta)
                            <option value="{{ $ta->id }}" {{ (string) ($selectedYearId ?? '') === (string) $ta->id ? 'selected' : '' }}>
                                {{ $ta->nama_tahun }}{{ $ta->is_active ? ' (Aktif)' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-5">
                    <label for="search_assignment" class="form-label small fw-semibold mb-1">Cari Guru, Kelas, atau Mapel</label>
                    <input id="search_assignment" type="text" name="search" class="form-control form-control-sm" value="{{ request('search') }}" placeholder="Nama/NIP guru, kelas, mapel...">
                </div>
                <div class="col-md-auto d-flex gap-2">
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="fas fa-filter me-1" aria-hidden="true"></i> Filter
                    </button>
                    @if(request()->filled('search') || request()->has('tahun_ajaran_id'))
                        <a href="{{ route('admin.assignments.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h3 class="h6 mb-0 fw-bold">Daftar Penugasan</h3>
            <span class="badge bg-secondary-subtle text-secondary-emphasis ea-tabular-num">{{ $assignments->count() }} data</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th style="width: 54px;">#</th>
                            <th>Guru</th>
                            <th>Kelas</th>
                            <th>Mapel</th>
                            <th>Tahun Ajaran</th>
                            <th>Status</th>
                            <th style="width: 190px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($assignments as $i => $a)
                            <tr>
                                <td>{{ $i + 1 }}</td>
                                <td>
                                    <div class="fw-semibold">{{ $a->guru?->nama ?? '-' }}</div>
                                    <code class="small">{{ $a->guru?->nip ?? '-' }}</code>
                                </td>
                                <td><span class="badge bg-light text-dark border">{{ $a->kelas?->nama_kelas ?? '-' }}</span></td>
                                <td>
                                    @if(!empty($a->mapel))
                                        {{ $a->mapel }}
                                    @else
                                        <span class="text-muted small">Umum / Semua Mapel</span>
                                    @endif
                                </td>
                                <td class="text-muted small">{{ $a->tahunAjaran?->nama_tahun ?? '-' }}</td>
                                <td>
                                    @if($a->is_active)
                                        <span class="badge bg-success-subtle text-success-emphasis">ON</span>
                                    @else
                                        <span class="badge bg-secondary-subtle text-secondary-emphasis">OFF</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="d-inline-flex gap-1">
                                        <form action="{{ route('admin.assignments.toggle', $a->id) }}" method="POST" class="d-inline">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn btn-sm {{ $a->is_active ? 'btn-outline-warning' : 'btn-outline-success' }}">
                                                <i class="fas fa-toggle-{{ $a->is_active ? 'on' : 'off' }} me-1" aria-hidden="true"></i>
                                                {{ $a->is_active ? 'Matikan' : 'Aktifkan' }}
                                            </button>
                                        </form>
                                        <form action="{{ route('admin.assignments.destroy', $a->id) }}" method="POST" class="d-inline" data-confirm="Hapus penugasan mengajar {{ $a->guru?->nama ?? 'guru' }}?" data-confirm-title="Hapus Penugasan?">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger" aria-label="Hapus penugasan">
                                                <i class="fas fa-trash" aria-hidden="true"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7">
                                    <div class="ea-empty-state">
                                        <div class="ea-empty-state-icon">
                                            <i class="fas fa-tasks" aria-hidden="true"></i>
                                        </div>
                                        <div class="fw-semibold text-dark mb-1">Belum ada penugasan</div>
                                        <p class="small mb-0">Tambahkan penugasan guru mata pelajaran menggunakan form di atas.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
