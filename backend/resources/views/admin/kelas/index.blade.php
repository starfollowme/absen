@extends('layout.admin')
@section('title', 'Manajemen Kelas')

@section('content')
    <div class="container-fluid px-0">
        <div class="ea-page-header">
            <div>
                <h2 class="ea-page-title">Manajemen Kelas</h2>
                <p class="ea-page-subtitle">Kelola rombongan belajar, tingkat, jurusan, dan wali kelas</p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('admin.kelas.export') }}{{ request()->getQueryString() ? '?' . request()->getQueryString() : '' }}" class="btn btn-outline-success">
                    <i class="fas fa-file-excel me-1" aria-hidden="true"></i> Export Excel
                </a>
                <a href="{{ route('admin.kelas.import.form') }}" class="btn btn-success">
                    <i class="fas fa-file-import me-1" aria-hidden="true"></i> Import Excel
                </a>
                <a href="{{ route('admin.kelas.create') }}" class="btn btn-primary">
                    <i class="fas fa-plus me-1" aria-hidden="true"></i> Tambah Kelas
                </a>
            </div>
        </div>

        @include('partials.alerts')

        {{-- Mini KPI Strip --}}
        <div class="row g-3 mb-4">
            <div class="col-md-3 col-sm-6">
                <div class="ea-stat-card d-flex align-items-center gap-3">
                    <div class="ea-stat-icon bg-primary-subtle text-primary">
                        <i class="fas fa-school" aria-hidden="true"></i>
                    </div>
                    <div>
                        <div class="ea-stat-label">Total Kelas</div>
                        <div class="ea-stat-value">{{ $kelas->total() }}</div>
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-sm-6">
                <div class="ea-stat-card d-flex align-items-center gap-3">
                    <div class="ea-stat-icon bg-success-subtle text-success">
                        <i class="fas fa-layer-group" aria-hidden="true"></i>
                    </div>
                    <div>
                        <div class="ea-stat-label">Tingkat</div>
                        <div class="ea-stat-value">{{ $tingkatList->count() }}</div>
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-sm-6">
                <div class="ea-stat-card d-flex align-items-center gap-3">
                    <div class="ea-stat-icon bg-info-subtle text-info">
                        <i class="fas fa-user-graduate" aria-hidden="true"></i>
                    </div>
                    <div>
                        <div class="ea-stat-label">Murid (Halaman Ini)</div>
                        <div class="ea-stat-value">{{ $kelas->sum(fn($k) => $k->murid->count()) }}</div>
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-sm-6">
                @php
                    $tanpaWaliCount = $kelas->filter(fn($k) => !$k->getCurrentWaliKelas())->count();
                @endphp
                <div class="ea-stat-card d-flex align-items-center gap-3">
                    <div class="ea-stat-icon bg-warning-subtle text-warning">
                        <i class="fas fa-user-tie" aria-hidden="true"></i>
                    </div>
                    <div>
                        <div class="ea-stat-label">Tanpa Wali Kelas</div>
                        <div class="ea-stat-value">{{ $tanpaWaliCount }}</div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Filter Card --}}
        <div class="card mb-4">
            <div class="card-body">
                <form method="GET" action="{{ route('admin.kelas.index') }}" class="row g-3 align-items-end">
                    <div class="col-md-3">
                        <label for="tingkat" class="form-label">Tingkat</label>
                        <select id="tingkat" name="tingkat" onchange="this.form.submit()" class="form-select">
                            <option value="">Semua Tingkat</option>
                            @foreach ($tingkatList as $tingkat)
                                <option value="{{ $tingkat }}" {{ request('tingkat') == $tingkat ? 'selected' : '' }}>
                                    Kelas {{ $tingkat }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label for="jurusan" class="form-label">Jurusan</label>
                        <select id="jurusan" name="jurusan" onchange="this.form.submit()" class="form-select">
                            <option value="">Semua Jurusan</option>
                            @php
                                $jurusanList = $kelas->pluck('jurusan')->filter()->unique()->sort();
                            @endphp
                            @foreach ($jurusanList as $jurusan)
                                <option value="{{ $jurusan }}" {{ request('jurusan') == $jurusan ? 'selected' : '' }}>
                                    {{ $jurusan }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label for="search" class="form-label">Cari Kelas</label>
                        <div class="input-group">
                            <input id="search" type="text" name="search" placeholder="Nama kelas..." value="{{ request('search') }}" class="form-control">
                            <button type="submit" class="btn btn-primary" aria-label="Cari kelas">
                                <i class="fas fa-search" aria-hidden="true"></i>
                            </button>
                        </div>
                    </div>

                    @if (request()->hasAny(['tingkat', 'jurusan', 'search']))
                        <div class="col-md-2">
                            <a href="{{ route('admin.kelas.index') }}" class="btn btn-outline-danger w-100">
                                <i class="fas fa-times me-1" aria-hidden="true"></i> Reset
                            </a>
                        </div>
                    @endif
                </form>
            </div>
        </div>

        {{-- Table Kelas --}}
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="h6 mb-0 fw-bold">Daftar Kelas</h3>
                <span class="badge bg-secondary-subtle text-secondary-emphasis ea-tabular-num">{{ $kelas->total() }} kelas</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th style="width: 60px;">No</th>
                                <th>Nama Kelas</th>
                                <th>Tingkat</th>
                                <th>Jurusan</th>
                                <th>Wali Kelas</th>
                                <th>Jumlah Murid</th>
                                <th>Tahun Ajaran</th>
                                <th class="text-center" style="width: 140px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($kelas as $k)
                                <tr>
                                    <td>{{ ($kelas->currentPage() - 1) * $kelas->perPage() + $loop->iteration }}</td>
                                    <td class="fw-semibold">{{ $k->nama_kelas }}</td>
                                    <td>{{ $k->tingkat ?? '-' }}</td>
                                    <td>
                                        @if($k->jurusan)
                                            <span class="badge bg-light text-dark border">{{ $k->jurusan }}</span>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td>
                                        @php $currentWaliKelas = $k->getCurrentWaliKelas(); @endphp
                                        @if($currentWaliKelas)
                                            {{ $currentWaliKelas->nama ?? $currentWaliKelas->name }}
                                        @else
                                            <span class="text-muted small">Belum ditentukan</span>
                                        @endif
                                    </td>
                                    <td>
                                        <span class="badge bg-primary-subtle text-primary-emphasis ea-tabular-num">
                                            {{ $k->murid->count() }} murid
                                        </span>
                                    </td>
                                    <td class="text-muted">{{ $k->tahunAjaran?->nama_tahun ?? '-' }}</td>
                                    <td class="text-center">
                                        <div class="d-inline-flex gap-1">
                                            <a href="{{ route('admin.kelas.show', $k) }}" class="btn btn-sm btn-outline-info" title="Lihat Detail" aria-label="Detail {{ $k->nama_kelas }}">
                                                <i class="fas fa-eye" aria-hidden="true"></i>
                                            </a>
                                            <a href="{{ route('admin.kelas.edit', $k) }}" class="btn btn-sm btn-outline-warning" title="Edit" aria-label="Edit {{ $k->nama_kelas }}">
                                                <i class="fas fa-edit" aria-hidden="true"></i>
                                            </a>
                                            <form action="{{ route('admin.kelas.destroy', $k) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus kelas {{ $k->nama_kelas }}?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus" aria-label="Hapus {{ $k->nama_kelas }}">
                                                    <i class="fas fa-trash" aria-hidden="true"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8">
                                        <div class="ea-empty-state">
                                            <div class="ea-empty-state-icon">
                                                <i class="fas fa-school" aria-hidden="true"></i>
                                            </div>
                                            <div class="fw-semibold text-dark mb-1">Belum ada data kelas</div>
                                            <p class="small mb-0">Tambahkan kelas baru atau gunakan fitur import Excel.</p>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            @if ($kelas->hasPages())
                <div class="card-footer d-flex justify-content-center">
                    {{ $kelas->links() }}
                </div>
            @endif
        </div>
    </div>
@endsection
