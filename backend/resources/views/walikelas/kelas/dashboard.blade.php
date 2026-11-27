@extends('layout.walikelas')
@section('title', 'Dashboard Kelas')

@section('content')
@php
    $wkUser = Auth::guard('guru')->user() ?? Auth::user();
    $wkName = $wkUser?->nama ?? $wkUser?->name ?? 'Wali Kelas';
@endphp

<div class="container-fluid px-0">
    <div class="ea-page-header">
        <div>
            <h2 class="ea-page-title">Dashboard Kelas {{ $kelas->nama_kelas }}</h2>
            <p class="ea-page-subtitle mb-0">Kelola data murid dan pantau kehadiran kelas secara harian</p>
        </div>
        <div class="d-flex align-items-center gap-2 text-muted small bg-white border rounded-3 px-3 py-2">
            <i class="far fa-calendar-alt text-primary" aria-hidden="true"></i>
            <span>{{ $today->isoFormat('dddd, D MMMM Y') }}</span>
        </div>
    </div>

    {{-- Statistics Cards --}}
    <div class="row g-3 mb-4">
        <div class="col-xl-3 col-sm-6">
            <div class="ea-stat-card d-flex align-items-center gap-3">
                <div class="ea-stat-icon bg-primary-subtle text-primary">
                    <i class="fas fa-users" aria-hidden="true"></i>
                </div>
                <div>
                    <div class="ea-stat-label">Total Murid</div>
                    <div class="ea-stat-value">{{ $totalMurid }}</div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-sm-6">
            <div class="ea-stat-card d-flex align-items-center gap-3">
                <div class="ea-stat-icon bg-success-subtle text-success">
                    <i class="fas fa-user-check" aria-hidden="true"></i>
                </div>
                <div>
                    <div class="ea-stat-label">Hadir Hari Ini</div>
                    <div class="ea-stat-value">{{ $hadirHariIni }}</div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-sm-6">
            <div class="ea-stat-card d-flex align-items-center gap-3">
                <div class="ea-stat-icon bg-danger-subtle text-danger">
                    <i class="fas fa-user-times" aria-hidden="true"></i>
                </div>
                <div>
                    <div class="ea-stat-label">Tidak Hadir</div>
                    <div class="ea-stat-value">{{ $tidakHadirHariIni }}</div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-sm-6">
            <div class="ea-stat-card d-flex align-items-center gap-3">
                <div class="ea-stat-icon bg-warning-subtle text-warning">
                    <i class="fas fa-user-clock" aria-hidden="true"></i>
                </div>
                <div>
                    <div class="ea-stat-label">Belum Absen</div>
                    <div class="ea-stat-value">{{ $belumAbsen }}</div>
                </div>
            </div>
        </div>
    </div>

    {{-- Quick Actions --}}
    <div class="card mb-4">
        <div class="card-header">
            <h3 class="h6 mb-0 fw-bold">Aksi Cepat</h3>
        </div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-lg-3 col-sm-6">
                    <a href="{{ route('walikelas.kelas.students') }}" class="ea-action-tile">
                        <span class="ea-stat-icon bg-primary-subtle text-primary"><i class="fas fa-users" aria-hidden="true"></i></span>
                        <div>
                            <div class="fw-semibold small">Daftar Murid</div>
                            <div class="text-muted" style="font-size: 0.78rem;">Status hari ini</div>
                        </div>
                    </a>
                </div>
                <div class="col-lg-3 col-sm-6">
                    <a href="{{ route('walikelas.kelas.attendance-reports') }}" class="ea-action-tile">
                        <span class="ea-stat-icon bg-info-subtle text-info"><i class="fas fa-chart-bar" aria-hidden="true"></i></span>
                        <div>
                            <div class="fw-semibold small">Laporan Absensi</div>
                            <div class="text-muted" style="font-size: 0.78rem;">Filter &amp; rekap</div>
                        </div>
                    </a>
                </div>
                <div class="col-lg-3 col-sm-6">
                    <a href="{{ route('walikelas.kelas.info') }}" class="ea-action-tile">
                        <span class="ea-stat-icon bg-warning-subtle text-warning"><i class="fas fa-info-circle" aria-hidden="true"></i></span>
                        <div>
                            <div class="fw-semibold small">Info Kelas</div>
                            <div class="text-muted" style="font-size: 0.78rem;">Detail &amp; statistik</div>
                        </div>
                    </a>
                </div>
                <div class="col-lg-3 col-sm-6">
                    <a href="{{ route('walikelas.kelas.export-attendance') }}?tanggal_mulai={{ $today->format('Y-m-d') }}&tanggal_akhir={{ $today->format('Y-m-d') }}" class="ea-action-tile">
                        <span class="ea-stat-icon bg-success-subtle text-success"><i class="fas fa-file-excel" aria-hidden="true"></i></span>
                        <div>
                            <div class="fw-semibold small">Export Hari Ini</div>
                            <div class="text-muted" style="font-size: 0.78rem;">Unduh file Excel</div>
                        </div>
                    </a>
                </div>
            </div>
        </div>
    </div>

    {{-- Weekly Attendance & Class Info --}}
    <div class="row g-3">
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header">
                    <h3 class="h6 mb-0 fw-bold">Ringkasan Absensi Minggu Ini</h3>
                </div>
                <div class="card-body">
                    @if($weeklyAttendance->isNotEmpty())
                        <div class="row g-3">
                            @foreach(['Hadir' => 'success', 'Terlambat' => 'warning', 'Sakit' => 'info', 'Izin' => 'primary', 'Alpha' => 'danger'] as $status => $color)
                                <div class="col-6">
                                    <div class="border rounded-3 p-3 d-flex justify-content-between align-items-center bg-light">
                                        <span class="small fw-medium">{{ $status }}</span>
                                        <span class="badge bg-{{ $color }}-subtle text-{{ $color }}-emphasis ea-tabular-num">
                                            {{ $weeklyAttendance->get($status, 0) }}
                                        </span>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="ea-empty-state py-4">
                            <p class="small mb-0">Belum ada data absensi minggu ini.</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header">
                    <h3 class="h6 mb-0 fw-bold">Informasi Kelas</h3>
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
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
