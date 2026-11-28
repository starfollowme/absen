@extends('layout.admin')

@section('title', 'Laporan Absensi')

@section('content')
    <div class="container-fluid px-0">
        <div class="ea-page-header">
            <div>
                <h2 class="ea-page-title">Laporan Absensi</h2>
                <p class="ea-page-subtitle">Pantau riwayat kehadiran siswa dan ekspor ke format Excel</p>
            </div>
            <a href="{{ route('admin.laporan.export', ['tanggal_mulai' => $tanggalMulai, 'tanggal_akhir' => $tanggalAkhir, 'kelas' => request('kelas'), 'tahun_ajaran_id' => request()->has('tahun_ajaran_id') ? (request('tahun_ajaran_id') ?? '') : $tahunAjaranId]) }}"
               class="btn btn-success">
                <i class="fas fa-file-excel me-2" aria-hidden="true"></i>Export ke Excel
            </a>
        </div>

        <div class="card mb-4">
            <div class="card-header">
                <span class="d-flex align-items-center gap-2">
                    <i class="fas fa-filter text-primary" aria-hidden="true"></i>
                    <span>Filter Laporan</span>
                </span>
            </div>
            <div class="card-body">
                <form method="GET" action="{{ route('admin.laporan.index') }}" class="row g-3 align-items-end">
                    <div class="col-md-2">
                        <label for="tanggal_mulai" class="form-label">Tanggal Mulai</label>
                        <input type="date" class="form-control" id="tanggal_mulai" name="tanggal_mulai" value="{{ $tanggalMulai }}">
                    </div>
                    <div class="col-md-2">
                        <label for="tanggal_akhir" class="form-label">Tanggal Akhir</label>
                        <input type="date" class="form-control" id="tanggal_akhir" name="tanggal_akhir" value="{{ $tanggalAkhir }}">
                    </div>
                    <div class="col-md-3">
                        <label for="tahun_ajaran_id" class="form-label">Tahun Ajaran</label>
                        <select class="form-select" id="tahun_ajaran_id" name="tahun_ajaran_id">
                            <option value="">Semua Tahun Ajaran</option>
                            @foreach ($tahunAjaranList as $ta)
                                <option value="{{ $ta->id }}" {{ (string) $tahunAjaranId === (string) $ta->id ? 'selected' : '' }}>
                                    {{ $ta->nama_tahun }}{{ $ta->is_active ? ' (Aktif)' : '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label for="kelas" class="form-label">Kelas</label>
                        <select class="form-select" id="kelas" name="kelas">
                            <option value="">Semua Kelas</option>
                            @foreach ($kelasList as $kelas)
                                <option value="{{ $kelas->nama_kelas }}" {{ request('kelas') == $kelas->nama_kelas ? 'selected' : '' }}>
                                    {{ $kelas->nama_kelas }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2 d-flex gap-2">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="fas fa-search me-1" aria-hidden="true"></i> Terapkan
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="h6 mb-0 fw-bold">Hasil Laporan Absensi</h3>
                <span class="badge bg-secondary-subtle text-secondary-emphasis ea-tabular-num">
                    {{ $absensi->total() }} data
                </span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>NIS</th>
                                <th>Nama Murid</th>
                                <th>Kelas</th>
                                <th>Status</th>
                                <th>Jam Datang</th>
                                <th>Keterangan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($absensi as $item)
                                @php
                                    $waktu = \App\Models\Absensi::formatWibTime($item->waktu_absen ?: $item->jam_datang, 'H:i');
                                @endphp
                                <tr>
                                    <td class="text-nowrap">
                                        {{ \Carbon\Carbon::parse($item->tanggal, 'Asia/Jakarta')->isoFormat('ddd, D MMM Y') }}
                                    </td>
                                    <td><code>{{ $item->nis }}</code></td>
                                    <td class="fw-semibold">{{ $item->nama_murid }}</td>
                                    <td><span class="badge bg-light text-dark border">{{ $item->nama_kelas }}</span></td>
                                    <td>
                                        @php
                                            $badgeClass = match($item->status) {
                                                'Hadir' => 'bg-success-subtle text-success-emphasis',
                                                'Terlambat' => 'bg-warning-subtle text-warning-emphasis',
                                                'Sakit' => 'bg-info-subtle text-info-emphasis',
                                                'Izin' => 'bg-primary-subtle text-primary-emphasis',
                                                default => 'bg-danger-subtle text-danger-emphasis',
                                            };
                                        @endphp
                                        <span class="badge {{ $badgeClass }}">{{ $item->status }}</span>
                                    </td>
                                    <td class="ea-tabular">
                                        {{ $waktu ? $waktu . ' WIB' : '-' }}
                                    </td>
                                    <td class="text-muted">{{ $item->keterangan ?: '-' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7">
                                        <div class="ea-empty-state">
                                            <div class="ea-empty-state-icon">
                                                <i class="fas fa-calendar-times" aria-hidden="true"></i>
                                            </div>
                                            <div class="fw-semibold text-dark mb-1">Tidak ada data absensi</div>
                                            <p class="small mb-0">Coba ubah rentang tanggal atau pilih kelas yang berbeda.</p>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            @if ($absensi->hasPages())
                <div class="card-footer d-flex justify-content-center">
                    {{ $absensi->appends(request()->query())->links() }}
                </div>
            @endif
        </div>
    </div>
@endsection
