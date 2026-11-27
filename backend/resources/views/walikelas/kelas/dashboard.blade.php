@extends('layout.walikelas')
@section('title', 'Dashboard Kelas')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="mb-1">Dashboard Kelas {{ $kelas->nama_kelas }}</h3>
            <p class="text-muted mb-0">Kelola data kelas dan pantau absensi murid</p>
        </div>
        <div class="text-end">
            <small class="text-muted">{{ $today->format('l, d F Y') }}</small>
        </div>
    </div>

    {{-- Statistics Cards --}}
    <div class="row mb-4">
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="card h-100 border-primary">
                <div class="card-body text-center">
                    <div class="text-primary mb-2">
                        <i class="fas fa-users fa-2x"></i>
                    </div>
                    <h4 class="text-primary mb-1">{{ $totalMurid }}</h4>
                    <p class="text-muted mb-0 small">Total Murid</p>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="card h-100 border-success">
                <div class="card-body text-center">
                    <div class="text-success mb-2">
                        <i class="fas fa-user-check fa-2x"></i>
                    </div>
                    <h4 class="text-success mb-1">{{ $hadirHariIni }}</h4>
                    <p class="text-muted mb-0 small">Hadir Hari Ini</p>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="card h-100 border-danger">
                <div class="card-body text-center">
                    <div class="text-danger mb-2">
                        <i class="fas fa-user-times fa-2x"></i>
                    </div>
                    <h4 class="text-danger mb-1">{{ $tidakHadirHariIni }}</h4>
                    <p class="text-muted mb-0 small">Tidak Hadir</p>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="card h-100 border-warning">
                <div class="card-body text-center">
                    <div class="text-warning mb-2">
                        <i class="fas fa-user-clock fa-2x"></i>
                    </div>
                    <h4 class="text-warning mb-1">{{ $belumAbsen }}</h4>
                    <p class="text-muted mb-0 small">Belum Absen</p>
                </div>
            </div>
        </div>
    </div>

    {{-- Quick Actions --}}
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Aksi Cepat</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-3 mb-2">
                            <a href="{{ route('walikelas.kelas.students') }}" class="btn btn-primary w-100">
                                <i class="fas fa-users me-1"></i> Lihat Daftar Murid
                            </a>
                        </div>
                        <div class="col-md-3 mb-2">
                            <a href="{{ route('walikelas.kelas.attendance-reports') }}" class="btn btn-info w-100">
                                <i class="fas fa-chart-bar me-1"></i> Laporan Absensi
                            </a>
                        </div>
                        <div class="col-md-3 mb-2">
                            <a href="{{ route('walikelas.kelas.info') }}" class="btn btn-success w-100">
                                <i class="fas fa-info-circle me-1"></i> Info Kelas
                            </a>
                        </div>
                        <div class="col-md-3 mb-2">
                            <a href="{{ route('walikelas.kelas.export-attendance') }}?tanggal_mulai={{ $today->format('Y-m-d') }}&tanggal_akhir={{ $today->format('Y-m-d') }}" class="btn btn-success w-100">
                                <i class="fas fa-file-excel me-1"></i> Export Hari Ini
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Weekly Attendance Summary --}}
    <div class="row">
        <div class="col-lg-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Ringkasan Absensi Minggu Ini</h5>
                </div>
                <div class="card-body">
                    @if($weeklyAttendance->isNotEmpty())
                        <div class="row">
                            @foreach(['Hadir' => 'success', 'Terlambat' => 'warning', 'Sakit' => 'info', 'Izin' => 'secondary', 'Alpha' => 'danger'] as $status => $color)
                                <div class="col-6 mb-3">
                                    <div class="d-flex align-items-center">
                                        <div class="badge bg-{{ $color }} me-2" style="width: 12px; height: 12px;"></div>
                                        <span class="small">{{ $status }}: <strong>{{ $weeklyAttendance->get($status, 0) }}</strong></span>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="text-muted mb-0">Belum ada data absensi minggu ini.</p>
                    @endif
                </div>
            </div>
        </div>
        
        <div class="col-lg-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Informasi Kelas</h5>
                </div>
                <div class="card-body">
                    <table class="table table-borderless mb-0">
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
                            <td class="fw-bold">Total Murid:</td>
                            <td><span class="badge bg-primary">{{ $totalMurid }} murid</span></td>
                        </tr>
                        <tr>
                            <td class="fw-bold">Wali Kelas:</td>
                            <td>{{ Auth::user()->name }}</td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
.card {
    box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
    border: 1px solid rgba(0, 0, 0, 0.125);
}

.card:hover {
    box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
    transition: box-shadow 0.15s ease-in-out;
}

.border-primary { border-color: #0d6efd !important; }
.border-success { border-color: #198754 !important; }
.border-danger { border-color: #dc3545 !important; }
.border-warning { border-color: #ffc107 !important; }
</style>
@endpush