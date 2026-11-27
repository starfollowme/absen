@extends('layout.walikelas')
@section('title', 'Informasi Kelas')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="mb-1">Informasi Kelas {{ $kelas->nama_kelas }}</h3>
            <p class="text-muted mb-0">Detail lengkap tentang kelas dan statistik absensi</p>
        </div>
        <a href="{{ route('walikelas.kelas.dashboard') }}" class="btn btn-secondary">
            <i class="fas fa-arrow-left me-1"></i> Kembali
        </a>
    </div>

    <div class="row">
        {{-- Class Information --}}
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header">
                    <h5 class="mb-0">Detail Kelas</h5>
                </div>
                <div class="card-body">
                    <table class="table table-borderless">
                        <tr>
                            <td class="fw-bold" style="width: 40%;">Nama Kelas:</td>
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
                        <tr>
                            <td class="fw-bold">NIP:</td>
                            <td>{{ Auth::user()->nip ?? '-' }}</td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>

        {{-- Monthly Statistics --}}
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header">
                    <h5 class="mb-0">Statistik Bulan Ini</h5>
                </div>
                <div class="card-body">
                    @if($monthlyStats->isNotEmpty())
                        <div class="row">
                            @foreach(['Hadir' => 'success', 'Terlambat' => 'warning', 'Sakit' => 'info', 'Izin' => 'secondary', 'Alpha' => 'danger'] as $status => $color)
                                <div class="col-6 mb-3">
                                    <div class="text-center">
                                        <h4 class="text-{{ $color }} mb-1">{{ $monthlyStats->get($status, 0) }}</h4>
                                        <small class="text-muted">{{ $status }}</small>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                        
                        {{-- Calculate percentage --}}
                        @php
                            $totalAttendance = $monthlyStats->sum();
                            $hadirPercentage = $totalAttendance > 0 ? round(($monthlyStats->get('Hadir', 0) / $totalAttendance) * 100, 1) : 0;
                        @endphp
                        
                        <div class="mt-3 pt-3 border-top">
                            <div class="text-center">
                                <h5 class="text-primary mb-1">{{ $hadirPercentage }}%</h5>
                                <small class="text-muted">Tingkat Kehadiran</small>
                            </div>
                        </div>
                    @else
                        <p class="text-muted text-center mb-0">Belum ada data absensi bulan ini.</p>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Recent Attendance --}}
    <div class="row mt-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Absensi Terbaru (7 Hari Terakhir)</h5>
                </div>
                <div class="card-body">
                    @if($recentAttendance->isNotEmpty())
                        <div class="table-responsive">
                            <table class="table table-striped">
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
                                            <td>{{ \Carbon\Carbon::parse($attendance->tanggal)->format('d/m/Y') }}</td>
                                            <td>{{ $attendance->murid->nama }}</td>
                                            <td>
                                                @php
                                                    $statusColors = [
                                                        'Hadir' => 'success',
                                                        'Terlambat' => 'warning',
                                                        'Sakit' => 'info',
                                                        'Izin' => 'secondary',
                                                        'Alpha' => 'danger'
                                                    ];
                                                    $color = $statusColors[$attendance->status] ?? 'secondary';
                                                @endphp
                                                <span class="badge bg-{{ $color }}">{{ $attendance->status }}</span>
                                            </td>
                                            <td>
                                                @if($attendance->waktu_absen)
                                                    {{ \Carbon\Carbon::parse($attendance->waktu_absen)->format('H:i') }}
                                                @else
                                                    <span class="text-muted">-</span>
                                                @endif
                                            </td>
                                            <td>
                                                @if($attendance->keterangan)
                                                    <span title="{{ $attendance->keterangan }}">
                                                        {{ Str::limit($attendance->keterangan, 30) }}
                                                    </span>
                                                @else
                                                    <span class="text-muted">-</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <p class="text-muted text-center mb-0">Belum ada data absensi dalam 7 hari terakhir.</p>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Quick Actions --}}
    <div class="row mt-4">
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
                            <a href="{{ route('walikelas.kelas.export-attendance') }}?tanggal_mulai={{ \Carbon\Carbon::now()->startOfMonth()->format('Y-m-d') }}&tanggal_akhir={{ \Carbon\Carbon::now()->endOfMonth()->format('Y-m-d') }}" class="btn btn-success w-100">
                                <i class="fas fa-file-excel me-1"></i> Export Bulan Ini
                            </a>
                        </div>
                        <div class="col-md-3 mb-2">
                            <a href="{{ route('walikelas.dashboard') }}" class="btn btn-outline-secondary w-100">
                                <i class="fas fa-tachometer-alt me-1"></i> Dashboard Utama
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection