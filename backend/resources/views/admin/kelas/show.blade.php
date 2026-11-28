@extends('layout.admin')
@section('title', 'Detail Kelas - ' . $kelas->nama_kelas)

@section('content')
    <div class="container-fluid px-0">
        <div class="ea-page-header">
            <div>
                <h2 class="ea-page-title">{{ $kelas->nama_kelas }}</h2>
                <p class="ea-page-subtitle">Detail kelas, wali kelas, dan daftar murid</p>
            </div>
            <div class="d-flex gap-2">
                <a href="{{ route('admin.murid.create', ['kelas_id' => $kelas->id]) }}" class="btn btn-success">
                    <i class="fas fa-user-plus me-1" aria-hidden="true"></i> Tambah Murid
                </a>
                <a href="{{ route('admin.kelas.index') }}" class="btn btn-outline-secondary">
                    <i class="fas fa-arrow-left me-1" aria-hidden="true"></i> Kembali
                </a>
            </div>
        </div>

        @include('partials.alerts')

        {{-- Class Information Card --}}
        <div class="row g-4 mb-4">
            <div class="col-lg-8">
                <div class="card h-100">
                    <div class="card-header">
                        <h3 class="h6 mb-0 fw-bold">Informasi Kelas</h3>
                    </div>
                    <div class="card-body p-0">
                        <div class="row g-0">
                            <div class="col-md-6">
                                <table class="table mb-0">
                                    <tr>
                                        <th class="text-muted">Nama Kelas</th>
                                        <td class="fw-semibold">{{ $kelas->nama_kelas }}</td>
                                    </tr>
                                    <tr>
                                        <th class="text-muted">Tingkat</th>
                                        <td>{{ $kelas->tingkat ?? '-' }}</td>
                                    </tr>
                                    <tr>
                                        <th class="text-muted">Jurusan</th>
                                        <td>{{ $kelas->jurusan ?? '-' }}</td>
                                    </tr>
                                    <tr>
                                        <th class="text-muted">Tahun Ajaran</th>
                                        <td>{{ $kelas->tahunAjaran ? $kelas->tahunAjaran->nama_tahun : '-' }}</td>
                                    </tr>
                                </table>
                            </div>
                            <div class="col-md-6">
                                <table class="table mb-0">
                                    <tr>
                                        <th class="text-muted">Wali Kelas</th>
                                        <td>
                                            @php
                                                $currentWaliKelas = $kelas->getCurrentWaliKelas($kelas->tahun_ajaran_id);
                                            @endphp
                                            @if($currentWaliKelas)
                                                <span class="fw-semibold">{{ $currentWaliKelas->nama ?? $currentWaliKelas->name }}</span>
                                            @else
                                                <span class="text-muted">Belum ditentukan</span>
                                            @endif
                                        </td>
                                    </tr>
                                    <tr>
                                        <th class="text-muted">Total Murid</th>
                                        <td><span class="badge bg-primary-subtle text-primary-emphasis ea-tabular-num">{{ $totalMurid }} murid</span></td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="card h-100">
                    <div class="card-header">
                        <h3 class="h6 mb-0 fw-bold">Aksi</h3>
                    </div>
                    <div class="card-body">
                        <div class="d-grid gap-2">
                            <a href="{{ route('admin.kelas.edit', $kelas) }}" class="btn btn-warning">
                                <i class="fas fa-edit me-1" aria-hidden="true"></i> Edit Kelas
                            </a>
                            <a href="{{ route('admin.laporan.index', ['kelas_id' => $kelas->id]) }}" class="btn btn-outline-info">
                                <i class="fas fa-chart-bar me-1" aria-hidden="true"></i> Lihat Laporan Absensi
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Students List --}}
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="h6 mb-0 fw-bold">Daftar Murid</h3>
                <div>
                    <form method="GET" class="d-flex">
                        <input type="text" name="search" placeholder="Cari murid..."
                               value="{{ request('search') }}" class="form-control form-control-sm me-2">
                        <button type="submit" class="btn btn-sm btn-outline-secondary" aria-label="Cari murid">
                            <i class="fas fa-search" aria-hidden="true"></i>
                        </button>
                    </form>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th style="width: 54px;">No</th>
                                <th>NIS</th>
                                <th>Nama</th>
                                <th>Status</th>
                                <th>Foto</th>
                                <th class="text-center" style="width: 140px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($murid as $m)
                                @php
                                    $mStatus = $m->status ?? 'aktif';
                                    $mBadge = match($mStatus) {
                                        'aktif' => 'bg-success-subtle text-success-emphasis',
                                        'lulus' => 'bg-secondary-subtle text-secondary-emphasis',
                                        default => 'bg-warning-subtle text-warning-emphasis',
                                    };
                                @endphp
                                <tr>
                                    <td>{{ ($murid->currentPage() - 1) * $murid->perPage() + $loop->iteration }}</td>
                                    <td><code>{{ $m->nis }}</code></td>
                                    <td class="fw-semibold">{{ $m->nama }}</td>
                                    <td><span class="badge {{ $mBadge }}">{{ ucfirst($mStatus) }}</span></td>
                                    <td>
                                        @if($m->gambar)
                                            <img src="{{ Storage::url($m->gambar) }}"
                                                 alt="{{ $m->nama }}"
                                                 class="rounded-circle object-fit-cover border"
                                                 width="40" height="40">
                                        @else
                                            <div class="bg-secondary-subtle text-secondary rounded-circle d-inline-flex align-items-center justify-content-center"
                                                 style="width: 40px; height: 40px;">
                                                <i class="fas fa-user" aria-hidden="true"></i>
                                            </div>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        <div class="d-inline-flex gap-1">
                                            <a href="{{ route('admin.murid.show', $m) }}" class="btn btn-sm btn-outline-info" title="Lihat Detail" aria-label="Detail {{ $m->nama }}">
                                                <i class="fas fa-eye" aria-hidden="true"></i>
                                            </a>
                                            <a href="{{ route('admin.murid.edit', $m) }}" class="btn btn-sm btn-outline-warning" title="Edit" aria-label="Edit {{ $m->nama }}">
                                                <i class="fas fa-edit" aria-hidden="true"></i>
                                            </a>
                                            <form action="{{ route('admin.murid.destroy', $m) }}" method="POST"
                                                class="d-inline" data-confirm="Hapus murid {{ $m->nama }} ({{ $m->nis }})?" data-confirm-title="Hapus Murid?">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus" aria-label="Hapus {{ $m->nama }}">
                                                    <i class="fas fa-trash" aria-hidden="true"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6">
                                        <div class="ea-empty-state">
                                            <div class="ea-empty-state-icon"><i class="fas fa-users" aria-hidden="true"></i></div>
                                            <div class="fw-semibold text-dark mb-1">Belum ada murid di kelas ini</div>
                                            <p class="small mb-3">Tambahkan murid baru langsung ke kelas {{ $kelas->nama_kelas }}.</p>
                                            <a href="{{ route('admin.murid.create', ['kelas_id' => $kelas->id]) }}" class="btn btn-primary btn-sm">
                                                <i class="fas fa-plus me-1" aria-hidden="true"></i> Tambah Murid Pertama
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            @if ($murid->hasPages())
                <div class="card-footer d-flex justify-content-center">
                    {{ $murid->links() }}
                </div>
            @endif
        </div>
    </div>
@endsection