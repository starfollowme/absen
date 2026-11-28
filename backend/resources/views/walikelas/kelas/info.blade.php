@extends('layout.walikelas')
@section('title', 'Informasi Kelas')

@section('content')
@php
    $wkUser = Auth::guard('guru')->user() ?? Auth::user();
    $wkName = $wkUser?->nama ?? $wkUser?->name ?? 'Wali Kelas';
    $wkNip = $wkUser?->nip ?? '-';
@endphp

<div class="container-fluid px-0">
    <div class="ea-page-header">
        <div>
            <h2 class="ea-page-title">Informasi Kelas {{ $kelas->nama_kelas }}</h2>
            <p class="ea-page-subtitle mb-0">Detail lengkap kelas dan ringkasan statistik bulan ini</p>
        </div>
        <a href="{{ route('walikelas.kelas.dashboard') }}" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left me-1" aria-hidden="true"></i> Kembali
        </a>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header">
                    <h3 class="h6 mb-0 fw-bold">Detail Kelas</h3>
                </div>
                <div class="card-body p-0">
                    <table class="table mb-0">
                        <tr>
                            <th class="text-muted" style="width: 40%;">Nama Kelas</th>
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
                            <th class="text-muted">Total Murid</th>
                            <td><span class="badge bg-primary-subtle text-primary-emphasis ea-tabular-num">{{ $totalMurid }} murid</span></td>
                        </tr>
                        <tr>
                            <th class="text-muted">Wali Kelas</th>
                            <td class="fw-medium">{{ $wkName }}</td>
                        </tr>
                        <tr>
                            <th class="text-muted">NIP</th>
                            <td><code>{{ $wkNip }}</code></td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header">
                    <h3 class="h6 mb-0 fw-bold">Statistik Bulan Ini</h3>
                </div>
                <div class="card-body">
                    @if($monthlyStats->isNotEmpty())
                        <div class="row g-2 mb-3">
                            @foreach(['Hadir' => 'success', 'Terlambat' => 'warning', 'Sakit' => 'info', 'Izin' => 'primary', 'Alpha' => 'danger'] as $status => $color)
                                <div class="col-6">
                                    <div class="border rounded-3 p-2 px-3 d-flex justify-content-between align-items-center bg-light">
                                        <span class="small fw-medium">{{ $status }}</span>
                                        <span class="badge bg-{{ $color }}-subtle text-{{ $color }}-emphasis ea-tabular-num">
                                            {{ $monthlyStats->get($status, 0) }}
                                        </span>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        @php
                            $totalAttendance = $monthlyStats->sum();
                            $hadirPercentage = $totalAttendance > 0 ? round(($monthlyStats->get('Hadir', 0) / $totalAttendance) * 100, 1) : 0;
                        @endphp

                        <div class="pt-3 border-top">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="small fw-semibold text-muted">Tingkat Kehadiran Tepat Waktu</span>
                                <span class="fw-bold text-primary ea-tabular-num">{{ $hadirPercentage }}%</span>
                            </div>
                            <div class="progress" style="height: 8px;" role="progressbar" aria-valuenow="{{ $hadirPercentage }}" aria-valuemin="0" aria-valuemax="100">
                                <div class="progress-bar bg-primary" style="width: {{ $hadirPercentage }}%"></div>
                            </div>
                        </div>
                    @else
                        <div class="ea-empty-state py-4">
                            <p class="small mb-0">Belum ada data absensi bulan ini.</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-header">
            <h3 class="h6 mb-0 fw-bold">Absensi Terbaru (7 Hari Terakhir)</h3>
        </div>
        <div class="card-body p-0">
            @if($recentAttendance->isNotEmpty())
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>Nama Murid</th>
                                <th>Status</th>
                                <th>Waktu</th>
                                <th>Keterangan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($recentAttendance as $attendance)
                                <tr>
                                    <td class="ea-tabular">{{ \Carbon\Carbon::parse($attendance->tanggal, 'Asia/Jakarta')->format('d/m/Y') }}</td>
                                    <td class="fw-semibold">{{ $attendance->murid->nama }}</td>
                                    <td>
                                        @php
                                            $badgeClass = match($attendance->status) {
                                                'Hadir' => 'bg-success-subtle text-success-emphasis',
                                                'Terlambat' => 'bg-warning-subtle text-warning-emphasis',
                                                'Sakit' => 'bg-info-subtle text-info-emphasis',
                                                'Izin' => 'bg-primary-subtle text-primary-emphasis',
                                                'Alpha' => 'bg-danger-subtle text-danger-emphasis',
                                                default => 'bg-secondary-subtle text-secondary-emphasis',
                                            };
                                        @endphp
                                        <span class="badge {{ $badgeClass }}">{{ $attendance->status }}</span>
                                    </td>
                                    <td class="ea-tabular text-muted">
                                        {{ \App\Models\Absensi::formatWibTime($attendance->waktu_absen ?: $attendance->jam_datang, 'H:i') ?? '-' }}
                                    </td>
                                    <td class="text-muted">
                                        {{ $attendance->keterangan ? Str::limit($attendance->keterangan, 40) : '-' }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="ea-empty-state py-4">
                    <p class="small mb-0">Belum ada data absensi dalam 7 hari terakhir.</p>
                </div>
            @endif
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h3 class="h6 mb-0 fw-bold">Aksi Cepat</h3>
        </div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-4">
                    <a href="{{ route('walikelas.kelas.students') }}" class="btn btn-primary w-100">
                        <i class="fas fa-users me-1" aria-hidden="true"></i> Lihat Daftar Murid
                    </a>
                </div>
                <div class="col-md-4">
                    <a href="{{ route('walikelas.kelas.attendance-reports') }}" class="btn btn-outline-info w-100">
                        <i class="fas fa-chart-bar me-1" aria-hidden="true"></i> Laporan Absensi
                    </a>
                </div>
                <div class="col-md-4">
                    <a href="{{ route('walikelas.kelas.export-attendance') }}?tanggal_mulai={{ \Carbon\Carbon::now('Asia/Jakarta')->startOfMonth()->format('Y-m-d') }}&tanggal_akhir={{ \Carbon\Carbon::now('Asia/Jakarta')->endOfMonth()->format('Y-m-d') }}" class="btn btn-success w-100">
                        <i class="fas fa-file-excel me-1" aria-hidden="true"></i> Export Bulan Ini
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
