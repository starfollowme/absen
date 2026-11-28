@extends('layout.walikelas')
@section('title', 'Laporan Absensi')

@section('content')
<div class="container-fluid px-0">
    <div class="ea-page-header">
        <div>
            <h2 class="ea-page-title">Laporan Absensi Kelas {{ $kelas->nama_kelas }}</h2>
            <p class="ea-page-subtitle mb-0">
                Periode: {{ \Carbon\Carbon::parse($tanggalMulai, 'Asia/Jakarta')->format('d M Y') }} – {{ \Carbon\Carbon::parse($tanggalAkhir, 'Asia/Jakarta')->format('d M Y') }}
            </p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('walikelas.kelas.export-attendance') }}{{ request()->getQueryString() ? '?' . request()->getQueryString() : '' }}" class="btn btn-success">
                <i class="fas fa-file-excel me-1" aria-hidden="true"></i> Export Excel
            </a>
            <a href="{{ route('walikelas.kelas.dashboard') }}" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left me-1" aria-hidden="true"></i> Kembali
            </a>
        </div>
    </div>

    {{-- Filter --}}
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('walikelas.kelas.attendance-reports') }}" class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label for="tanggal_mulai" class="form-label">Tanggal Mulai</label>
                    <input id="tanggal_mulai" type="date" name="tanggal_mulai" value="{{ $tanggalMulai }}" class="form-control">
                </div>
                <div class="col-md-3">
                    <label for="tanggal_akhir" class="form-label">Tanggal Akhir</label>
                    <input id="tanggal_akhir" type="date" name="tanggal_akhir" value="{{ $tanggalAkhir }}" class="form-control">
                </div>
                <div class="col-md-3">
                    <label for="status" class="form-label">Status</label>
                    <select id="status" name="status" class="form-select">
                        <option value="">Semua Status</option>
                        <option value="Hadir" {{ request('status') == 'Hadir' ? 'selected' : '' }}>Hadir</option>
                        <option value="Terlambat" {{ request('status') == 'Terlambat' ? 'selected' : '' }}>Terlambat</option>
                        <option value="Sakit" {{ request('status') == 'Sakit' ? 'selected' : '' }}>Sakit</option>
                        <option value="Izin" {{ request('status') == 'Izin' ? 'selected' : '' }}>Izin</option>
                        <option value="Alpha" {{ request('status') == 'Alpha' ? 'selected' : '' }}>Alpha</option>
                    </select>
                </div>
                <div class="col-md-auto">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-filter me-1" aria-hidden="true"></i> Terapkan
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Statistics Row --}}
    <div class="row g-3 mb-4">
        @foreach(['Hadir' => ['success', 'user-check'], 'Terlambat' => ['warning', 'user-clock'], 'Sakit' => ['info', 'user-injured'], 'Izin' => ['primary', 'user-tag'], 'Alpha' => ['danger', 'user-times']] as $status => [$color, $icon])
            <div class="col-6 col-md-4 col-lg">
                <div class="ea-stat-card d-flex align-items-center gap-3">
                    <div class="ea-stat-icon bg-{{ $color }}-subtle text-{{ $color }}">
                        <i class="fas fa-{{ $icon }}" aria-hidden="true"></i>
                    </div>
                    <div>
                        <div class="ea-stat-label">{{ $status }}</div>
                        <div class="ea-stat-value">{{ $stats[$status] ?? 0 }}</div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Attendance Table --}}
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h3 class="h6 mb-0 fw-bold">Data Absensi</h3>
            <span class="badge bg-secondary-subtle text-secondary-emphasis ea-tabular-num">{{ $absensi->total() }} record</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th style="width: 54px;">No</th>
                            <th>Tanggal</th>
                            <th>NIS</th>
                            <th>Nama Murid</th>
                            <th>Status</th>
                            <th>Waktu Absen</th>
                            <th>Keterangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($absensi as $data)
                            <tr>
                                <td>{{ ($absensi->currentPage() - 1) * $absensi->perPage() + $loop->iteration }}</td>
                                <td class="ea-tabular">{{ \Carbon\Carbon::parse($data->tanggal, 'Asia/Jakarta')->format('d/m/Y') }}</td>
                                <td><code>{{ $data->murid->nis }}</code></td>
                                <td class="fw-semibold">{{ $data->murid->nama }}</td>
                                <td>
                                    @php
                                        $badgeClass = match($data->status) {
                                            'Hadir' => 'bg-success-subtle text-success-emphasis',
                                            'Terlambat' => 'bg-warning-subtle text-warning-emphasis',
                                            'Sakit' => 'bg-info-subtle text-info-emphasis',
                                            'Izin' => 'bg-primary-subtle text-primary-emphasis',
                                            'Alpha' => 'bg-danger-subtle text-danger-emphasis',
                                            default => 'bg-secondary-subtle text-secondary-emphasis',
                                        };
                                    @endphp
                                    <span class="badge {{ $badgeClass }}">{{ $data->status }}</span>
                                </td>
                                <td class="ea-tabular text-muted">
                                    {{ \App\Models\Absensi::formatWibTime($data->waktu_absen ?: $data->jam_datang, 'H:i:s') ?? '-' }}
                                </td>
                                <td class="text-muted">
                                    @if($data->keterangan)
                                        <span title="{{ $data->keterangan }}">{{ Str::limit($data->keterangan, 40) }}</span>
                                    @else
                                        -
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7">
                                    <div class="ea-empty-state">
                                        <div class="ea-empty-state-icon"><i class="fas fa-calendar-times" aria-hidden="true"></i></div>
                                        <div class="fw-semibold text-dark mb-1">Tidak ada data absensi</div>
                                        <p class="small mb-0">Belum ada record untuk rentang tanggal atau status yang dipilih.</p>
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
                {{ $absensi->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
