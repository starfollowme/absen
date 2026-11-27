@extends('layout.admin')
@section('title', 'Detail Kelas - ' . $kelas->nama_kelas)

@section('content')
    <div class="container-fluid">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
                <h3 class="mb-1">{{ $kelas->nama_kelas }}</h3>
                <p class="text-muted mb-0">Detail kelas dan daftar murid</p>
            </div>
            <div class="d-flex gap-2">
                <a href="{{ route('admin.murid.create', ['kelas_id' => $kelas->id]) }}" class="btn btn-success">
                    <i class="fas fa-user-plus me-1"></i> Tambah Murid
                </a>
                <a href="{{ route('admin.kelas.index') }}" class="btn btn-secondary">
                    <i class="fas fa-arrow-left me-1"></i> Kembali
                </a>
            </div>
        </div>

        {{-- Class Information Card --}}
        <div class="row mb-4">
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Informasi Kelas</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <table class="table table-borderless">
                                    <tr>
                                        <td class="fw-bold">Nama Kelas:</td>
                                        <td>{{ $kelas->nama_kelas }}</td>
                                    </tr>
                                    <tr>
                                        <td class="fw-bold">Tingkat:</td>
                                        <td>{{ $kelas->tingkat ?? '-' }}</td>
                                    </tr>
                                    <tr>
                                        <td class="fw-bold">Jurusan:</td>
                                        <td>{{ $kelas->jurusan ?? '-' }}</td>
                                    </tr>
                                    <tr>
                                        <td class="fw-bold">Tahun Ajaran:</td>
                                        <td>{{ $kelas->tahunAjaran ? $kelas->tahunAjaran->nama_tahun : '-' }}</td>
                                    </tr>
                                </table>
                            </div>
                            <div class="col-md-6">
                                <table class="table table-borderless">
                                    <tr>
                                        <td class="fw-bold">Wali Kelas:</td>
                                        <td>
                                            @php
                                                $currentWaliKelas = $kelas->getCurrentWaliKelas();
                                            @endphp
                                            @if($currentWaliKelas)
                                                {{ $currentWaliKelas->nama ?? $currentWaliKelas->name }}
                                            @else
                                                <span class="text-muted">Belum ditentukan</span>
                                            @endif
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="fw-bold">Total Murid:</td>
                                        <td><span class="badge bg-primary">{{ $totalMurid }} murid</span></td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Aksi</h5>
                    </div>
                    <div class="card-body">
                        <div class="d-grid gap-2">
                            <a href="{{ route('admin.kelas.edit', $kelas) }}" class="btn btn-warning">
                                <i class="fas fa-edit me-1"></i> Edit Kelas
                            </a>
                            <a href="{{ route('admin.laporan.index', ['kelas_id' => $kelas->id]) }}" class="btn btn-info">
                                <i class="fas fa-chart-bar me-1"></i> Lihat Laporan Absensi
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Students List --}}
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Daftar Murid</h5>
                <div>
                    <form method="GET" class="d-flex">
                        <input type="text" name="search" placeholder="Cari murid..." 
                               value="{{ request('search') }}" class="form-control form-control-sm me-2">
                        <button type="submit" class="btn btn-sm btn-outline-secondary">
                            <i class="fas fa-search"></i>
                        </button>
                    </form>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-striped mb-0">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>NIS</th>
                                <th>Nama</th>
                                <th>Foto</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($murid as $m)
                                <tr>
                                    <td>{{ ($murid->currentPage() - 1) * $murid->perPage() + $loop->iteration }}</td>
                                    <td><code>{{ $m->nis }}</code></td>
                                    <td>
                                        <strong>{{ $m->nama }}</strong>
                                    </td>
                                    <td>
                                        @if($m->gambar)
                                            <img src="{{ Storage::url($m->gambar) }}" 
                                                 alt="{{ $m->nama }}" 
                                                 class="rounded-circle" 
                                                 width="40" height="40">
                                        @else
                                            <div class="bg-secondary rounded-circle d-flex align-items-center justify-content-center" 
                                                 style="width: 40px; height: 40px;">
                                                <i class="fas fa-user text-white"></i>
                                            </div>
                                        @endif
                                    </td>
                                    <td>
                                        <a href="{{ route('admin.murid.show', $m) }}" class="btn btn-sm btn-info" title="Lihat Detail">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <a href="{{ route('admin.murid.edit', $m) }}" class="btn btn-sm btn-warning" title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <form action="{{ route('admin.murid.destroy', $m) }}" method="POST"
                                            class="d-inline" onsubmit="return confirm('Hapus murid ini?')">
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
                                    <td colspan="5" class="text-center py-4">
                                        <div class="text-muted">
                                            <i class="fas fa-users fa-3x mb-3"></i>
                                            <p>Belum ada murid di kelas ini</p>
                                            <a href="{{ route('admin.murid.create', ['kelas_id' => $kelas->id]) }}" class="btn btn-primary">
                                                <i class="fas fa-plus me-1"></i> Tambah Murid Pertama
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
                <div class="card-footer">
                    {{ $murid->links() }}
                </div>
            @endif
        </div>
    </div>
@endsection