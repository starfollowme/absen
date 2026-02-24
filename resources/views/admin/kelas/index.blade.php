@extends('layout.admin')
@section('title', 'Manajemen Kelas')

@section('content')
    <div class="container-fluid">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h3 class="mb-0">Manajemen Kelas</h3>
            <div class="d-flex gap-2">
                <a href="{{ route('admin.kelas.import.form') }}" class="btn btn-success">
                    <i class="fas fa-file-import me-1"></i> Import Excel
                </a>
                <a href="{{ route('admin.kelas.create') }}" class="btn btn-primary">
                    <i class="fas fa-plus me-1"></i> Tambah Kelas
                </a>
            </div>
        </div>

        {{-- Flash Message --}}
        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="alert alert-danger">{{ session('error') }}</div>
        @endif

        {{-- Filter Form --}}
        <div class="card mb-4">
            <div class="card-body">
                <form method="GET" action="{{ route('admin.kelas.index') }}" class="row g-3 align-items-center">
                    {{-- Filter Tingkat --}}
                    <div class="col-auto">
                        <label class="form-label">Tingkat:</label>
                        <select name="tingkat" onchange="this.form.submit()" class="form-select">
                            <option value="">Semua Tingkat</option>
                            @foreach ($tingkatList as $tingkat)
                                <option value="{{ $tingkat }}" {{ request('tingkat') == $tingkat ? 'selected' : '' }}>
                                    Kelas {{ $tingkat }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Filter Jurusan --}}
                    <div class="col-auto">
                        <label class="form-label">Jurusan:</label>
                        <select name="jurusan" onchange="this.form.submit()" class="form-select">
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

                    {{-- Search --}}
                    <div class="col-auto">
                        <label class="form-label">Cari:</label>
                        <div class="input-group">
                            <input type="text" name="search" placeholder="Nama kelas..." value="{{ request('search') }}"
                                class="form-control">
                            <button type="submit" class="btn btn-secondary">
                                <i class="fas fa-search"></i>
                            </button>
                        </div>
                    </div>

                    {{-- Reset --}}
                    @if (request()->hasAny(['tingkat', 'jurusan', 'search']))
                        <div class="col-auto">
                            <label class="form-label">&nbsp;</label>
                            <div>
                                <a href="{{ route('admin.kelas.index') }}" class="btn btn-outline-danger">
                                    <i class="fas fa-times me-1"></i> Reset Filter
                                </a>
                            </div>
                        </div>
                    @endif

                    {{-- Export --}}
                    <div class="col-auto ms-auto">
                        <label class="form-label">&nbsp;</label>
                        <div>
                            <a href="{{ route('admin.kelas.export') }}{{ request()->getQueryString() ? '?' . request()->getQueryString() : '' }}" class="btn btn-outline-success">
                                <i class="fas fa-file-excel me-1"></i> Export Excel
                            </a>
                        </div>
                    </div>
                </form>

                {{-- Stats --}}
                <div class="row mt-3 pt-3 border-top">
                    <div class="col-md-3">
                        <div class="text-center">
                            <h5 class="text-primary mb-0">{{ $kelas->total() }}</h5>
                            <small class="text-muted">Total Kelas</small>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="text-center">
                            <h5 class="text-success mb-0">{{ $tingkatList->count() }}</h5>
                            <small class="text-muted">Tingkat</small>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="text-center">
                            <h5 class="text-info mb-0">{{ $kelas->sum(function($k) { return $k->murid->count(); }) }}</h5>
                            <small class="text-muted">Total Murid</small>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="text-center">
                            <h5 class="text-warning mb-0">{{ $kelas->filter(function($k) { 
                                $currentWaliKelas = $k->getCurrentWaliKelas();
                                return !$currentWaliKelas;
                            })->count() }}</h5>
                            <small class="text-muted">Tanpa Wali Kelas</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Table Kelas --}}
        <div class="card">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-striped mb-0">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Nama Kelas</th>
<th>Tingkat</th>
                                <th>Jurusan</th>
                                <th>Wali Kelas</th>
                                <th>Jumlah Murid</th>
                                <th>Tahun Ajaran</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($kelas as $k)
                                <tr>
                                    <td>{{ ($kelas->currentPage() - 1) * $kelas->perPage() + $loop->iteration }}</td>
                                    <td>
                                        <strong>{{ $k->nama_kelas }}</strong>
                                    </td>
                                    <td>{{ $k->tingkat ?? '-' }}</td>
                                    <td>{{ $k->jurusan ?? '-' }}</td>
                                    <td>
                                        @php
                                            $currentWaliKelas = $k->getCurrentWaliKelas();
                                        @endphp
                                        @if($currentWaliKelas)
                                            {{ $currentWaliKelas->nama ?? $currentWaliKelas->name }}
                                        @else
                                            <span class="text-muted">Belum ditentukan</span>
                                        @endif
                                    </td>
                                    <td>
                                        <span class="badge bg-primary">{{ $k->murid->count() }} murid</span>
                                    </td>
                                    <td>
                                        @if($k->tahunAjaran)
                                            {{ $k->tahunAjaran->nama_tahun }}
                                        @else
                                            -
                                        @endif
                                    </td>
                                    <td>
                                        <a href="{{ route('admin.kelas.show', $k) }}" class="btn btn-sm btn-info" title="Lihat Detail">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <a href="{{ route('admin.kelas.edit', $k) }}" class="btn btn-sm btn-warning" title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <form action="{{ route('admin.kelas.destroy', $k) }}" method="POST"
                                            class="d-inline" onsubmit="return confirm('Hapus kelas ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-danger" title="Hapus">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="text-center py-4">Belum ada data kelas</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            @if ($kelas->hasPages())
                <div class="card-footer">
                    {{ $kelas->links() }}
                </div>
            @endif
        </div>
    </div>
@endsection
