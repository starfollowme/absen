@extends('layout.admin')
@section('title', 'Dashboard Admin')

@section('content')
    <div class="container-fluid">
        {{-- Welcome Section with Filters --}}
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h3 class="mb-1">Selamat Datang, {{ $user->nama ?? $user->name ?? 'Admin' }}!</h3>
                <p class="text-muted mb-0">Dashboard Admin e-Absen Sebelas</p>
            </div>
            <div class="text-end">
                <small class="text-muted">{{ $today->isoFormat('dddd, D MMMM Y - HH:mm') }} WIB</small>
            </div>
        </div>

        {{-- Enhanced Filter Section --}}
        <div class="card mb-4">
            <div class="card-header">
                <h6 class="mb-0">
                    <i class="fas fa-filter me-2"></i>Filter Dashboard Data
                </h6>
            </div>
            <div class="card-body">
                <form method="GET" action="{{ route('admin.dashboard') }}" class="row g-3 align-items-center">
                    {{-- Filter Tingkat --}}
                    <div class="col-md-3">
                        <label class="form-label">Tingkat:</label>
                        <select name="tingkat" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="">Semua Tingkat</option>
                            @foreach ($tingkatList as $tingkat)
                                <option value="{{ $tingkat }}" {{ request('tingkat') == $tingkat ? 'selected' : '' }}>
                                    Kelas {{ $tingkat }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Filter Jurusan --}}
                    <div class="col-md-3">
                        <label class="form-label">Jurusan:</label>
                        <select name="jurusan" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="">Semua Jurusan</option>
                            @foreach ($jurusanList as $jurusan)
                                <option value="{{ $jurusan }}" {{ request('jurusan') == $jurusan ? 'selected' : '' }}>
                                    {{ $jurusan }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Filter Kelas Spesifik --}}
                    <div class="col-md-4">
                        <label class="form-label">Kelas:</label>
                        <select name="kelas_id" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="">Semua Kelas</option>
                            @foreach ($kelasList as $kelas)
                                <option value="{{ $kelas->id }}" {{ request('kelas_id') == $kelas->id ? 'selected' : '' }}>
                                    {{ $kelas->nama_kelas }} ({{ $kelas->murid->count() }} murid)
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Reset Button --}}
                    <div class="col-md-2">
                        @if (request()->hasAny(['tingkat', 'jurusan', 'kelas_id']))
                            <a href="{{ route('admin.dashboard') }}" class="btn btn-outline-danger btn-sm w-100">
                                <i class="fas fa-times me-1"></i> Reset Filter
                            </a>
                        @else
                            <button type="button" class="btn btn-outline-secondary btn-sm w-100" disabled>
                                <i class="fas fa-info-circle me-1"></i> No Filter
                            </button>
                        @endif
                    </div>
                </form>
                
                {{-- Filter Info --}}
                @if (request()->hasAny(['tingkat', 'jurusan', 'kelas_id']))
                    <div class="alert alert-info mt-3 mb-0">
                        <small>
                            <i class="fas fa-info-circle me-1"></i>
                            <strong>Filter Aktif:</strong>
                            @if(request('tingkat')) Tingkat {{ request('tingkat') }} @endif
                            @if(request('jurusan')) {{ request('jurusan') }} @endif
                            @if(request('kelas_id')) 
                                {{ $kelasList->where('id', request('kelas_id'))->first()?->nama_kelas ?? 'Kelas tidak ditemukan' }}
                            @endif
                            | Menampilkan {{ $kelasStats['total'] }} kelas, {{ $kelasStats['total_murid'] }} murid
                        </small>
                    </div>
                @endif
            </div>
        </div>

        {{-- Statistics Cards (with filter-aware data) --}}
        <div class="row g-3 mb-4">
            {{-- Total Guru --}}
            <div class="col-lg-3 col-md-6">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <div class="flex-shrink-0">
                                <div class="bg-primary bg-opacity-10 p-3 rounded">
                                    <i class="fas fa-chalkboard-teacher text-primary fa-2x"></i>
                                </div>
                            </div>
                            <div class="flex-grow-1 ms-3">
                                <h6 class="text-muted mb-1">Total Guru</h6>
                                <h3 class="mb-0">{{ number_format($totalGuru) }}</h3>
                                <small class="text-success"><i class="fas fa-arrow-up"></i> Aktif</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Total Murid (filtered) --}}
            <div class="col-lg-3 col-md-6">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <div class="flex-shrink-0">
                                <div class="bg-success bg-opacity-10 p-3 rounded">
                                    <i class="fas fa-users text-success fa-2x"></i>
                                </div>
                            </div>
                            <div class="flex-grow-1 ms-3">
                                <h6 class="text-muted mb-1">
                                    @if(request()->hasAny(['tingkat', 'jurusan', 'kelas_id']))
                                        Murid (Filtered)
                                    @else
                                        Total Murid
                                    @endif
                                </h6>
                                <h3 class="mb-0">{{ number_format($kelasStats['total_murid']) }}</h3>
                                <small class="text-info">
                                    <i class="fas fa-info-circle"></i> 
                                    @if(request()->hasAny(['tingkat', 'jurusan', 'kelas_id']))
                                        dari {{ number_format($totalMurid) }} total
                                    @else
                                        Terdaftar
                                    @endif
                                </small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Total Kelas (filtered) --}}
            <div class="col-lg-3 col-md-6">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <div class="flex-shrink-0">
                                <div class="bg-info bg-opacity-10 p-3 rounded">
                                    <i class="fas fa-school text-info fa-2x"></i>
                                </div>
                            </div>
                            <div class="flex-grow-1 ms-3">
                                <h6 class="text-muted mb-1">
                                    @if(request()->hasAny(['tingkat', 'jurusan', 'kelas_id']))
                                        Kelas (Filtered)
                                    @else
                                        Total Kelas
                                    @endif
                                </h6>
                                <h3 class="mb-0">{{ number_format($kelasStats['total']) }}</h3>
                                <small class="text-warning">
                                    <i class="fas fa-exclamation-triangle"></i> 
                                    {{ $kelasStats['tanpa_wali'] }} tanpa wali
                                </small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Persentase Absensi Hari Ini (filtered) --}}
            <div class="col-lg-3 col-md-6">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <div class="flex-shrink-0">
                                <div class="bg-warning bg-opacity-10 p-3 rounded">
                                    <i class="fas fa-chart-pie text-warning fa-2x"></i>
                                </div>
                            </div>
                            <div class="flex-grow-1 ms-3">
                                <h6 class="text-muted mb-1">
                                    @if(request()->hasAny(['tingkat', 'jurusan', 'kelas_id']))
                                        Absensi (Filtered)
                                    @else
                                        Absensi Hari Ini
                                    @endif
                                </h6>
                                <h3 class="mb-0">
                                    @if($kelasStats['total_murid'] > 0)
                                        {{ round((($statusTodayCounts['Hadir'] + $statusTodayCounts['Terlambat']) / $kelasStats['total_murid']) * 100) }}%
                                    @else
                                        0%
                                    @endif
                                </h3>
                                <small class="text-primary"><i class="fas fa-calendar-check"></i> {{ $today->format('d/m/Y') }}</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Chart and Notifications Section --}}
        <div class="row g-3 mb-4">
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white border-0">
                        <h5 class="mb-0">
                            Trend Absensi 7 Hari Terakhir
                            @if(request()->hasAny(['tingkat', 'jurusan', 'kelas_id']))
                                <span class="badge bg-info ms-2">Filtered</span>
                            @endif
                        </h5>
                    </div>
                    <div class="card-body">
                        <canvas id="absensiChart"></canvas>
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white border-0">
                        <h5 class="mb-0">Notifikasi Sistem</h5>
                    </div>
                    <div class="card-body">
                        <div class="list-group list-group-flush">
                            @foreach($notifications as $notif)
                            <div class="list-group-item d-flex align-items-start border-0 px-0">
                                <div class="me-3">
                                    @if($notif['type'] == 'info')
                                        <i class="fas fa-info-circle text-info"></i>
                                    @elseif($notif['type'] == 'warning')
                                        <i class="fas fa-exclamation-triangle text-warning"></i>
                                    @elseif($notif['type'] == 'success')
                                        <i class="fas fa-check-circle text-success"></i>
                                    @endif
                                </div>
                                <div class="flex-grow-1">
                                    <small>{{ $notif['message'] }}</small><br>
                                    <small class="text-muted">{{ $notif['time'] }}</small>
                                </div>
                            </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Additional Charts --}}
        <div class="row g-3 mb-4">
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white border-0">
                        <h5 class="mb-0">
                            Distribusi Status Hari Ini
                            @if(request()->hasAny(['tingkat', 'jurusan', 'kelas_id']))
                                <span class="badge bg-info ms-2">Filtered</span>
                            @endif
                        </h5>
                    </div>
                    <div class="card-body">
                        <canvas id="statusChart" height="260"></canvas>
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white border-0">
                        <h5 class="mb-0">
                            Hadir vs Tidak Hadir (Hari Ini)
                            @if(request()->hasAny(['tingkat', 'jurusan', 'kelas_id']))
                                <span class="badge bg-info ms-2">Filtered</span>
                            @endif
                        </h5>
                    </div>
                    <div class="card-body">
                        <canvas id="perbandinganChart" height="260"></canvas>
                    </div>
                </div>
            </div>
        </div>

        {{-- Quick Actions --}}
        <div class="row g-3 mb-4">
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white border-0">
                        <h5 class="mb-0">Menu Utama</h5>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <a href="{{ route('admin.users.index') }}" class="text-decoration-none">
                                    <div class="d-flex align-items-center p-3 border rounded hover-shadow transition">
                                        <div class="me-3">
                                            <i class="fas fa-users-cog text-primary fa-2x"></i>
                                        </div>
                                        <div>
                                            <h6 class="mb-1">Manajemen User</h6>
                                            <small class="text-muted">Kelola data guru, murid, dan staff</small>
                                        </div>
                                    </div>
                                </a>
                            </div>
                            <div class="col-md-6">
                                <a href="{{ route('admin.laporan.index') }}" class="text-decoration-none">
                                    <div class="d-flex align-items-center p-3 border rounded hover-shadow transition">
                                        <div class="me-3">
                                            <i class="fas fa-chart-bar text-success fa-2x"></i>
                                        </div>
                                        <div>
                                            <h6 class="mb-1">Laporan Absensi</h6>
                                            <small class="text-muted">Lihat dan export laporan absensi</small>
                                        </div>
                                    </div>
                                </a>
                            </div>
                            <div class="col-md-6">
                                <a href="{{ route('admin.guru.index') }}" class="text-decoration-none">
                                    <div class="d-flex align-items-center p-3 border rounded hover-shadow transition">
                                        <div class="me-3">
                                            <i class="fas fa-chalkboard-teacher text-warning fa-2x"></i>
                                        </div>
                                        <div>
                                            <h6 class="mb-1">Manajemen Guru</h6>
                                            <small class="text-muted">Kelola data guru dan staff pengajar</small>
                                        </div>
                                    </div>
                                </a>
                            </div>
                            <div class="col-md-6">
                                <a href="{{ route('admin.kelas.index') }}" class="text-decoration-none">
                                    <div class="d-flex align-items-center p-3 border rounded hover-shadow transition">
                                        <div class="me-3">
                                            <i class="fas fa-school text-info fa-2x"></i>
                                        </div>
                                        <div>
                                            <h6 class="mb-1">Manajemen Kelas</h6>
                                            <small class="text-muted">Kelola data kelas dan wali kelas</small>
                                        </div>
                                    </div>
                                </a>
                            </div>
                            <div class="col-md-6">
                                <a href="{{ route('admin.murid.index') }}" class="text-decoration-none">
                                    <div class="d-flex align-items-center p-3 border rounded hover-shadow transition">
                                        <div class="me-3">
                                            <i class="fas fa-user-graduate text-purple fa-2x"></i>
                                        </div>
                                        <div>
                                            <h6 class="mb-1">Manajemen Murid</h6>
                                            <small class="text-muted">Kelola data murid dan siswa</small>
                                        </div>
                                    </div>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white border-0">
                        <h5 class="mb-0">Info System</h5>
                    </div>
                    <div class="card-body">
                        <div class="list-group list-group-flush">
                            <div class="list-group-item d-flex justify-content-between align-items-center border-0 px-0">
                                <span>Versi Aplikasi</span>
                                <span class="badge bg-primary">v1.0.0</span>
                            </div>
                            <div class="list-group-item d-flex justify-content-between align-items-center border-0 px-0">
                                <span>Framework</span>
                                <span class="badge bg-danger">Laravel</span>
                            </div>
                            <div class="list-group-item d-flex justify-content-between align-items-center border-0 px-0">
                                <span>Database</span>
                                <span class="badge bg-info">MySQL</span>
                            </div>
                            <div class="list-group-item d-flex justify-content-between align-items-center border-0 px-0">
                                <span>Last Update</span>
                                <span class="badge bg-success">{{ $today->format('d/m/Y') }}</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('styles')
<style>
    .hover-shadow {
        transition: all 0.3s ease;
    }
    .hover-shadow:hover {
        box-shadow: 0 4px 8px rgba(0,0,0,0.1) !important;
        transform: translateY(-2px);
    }
    .transition {
        transition: all 0.3s ease;
    }

    /* Subtle card hover enhance */
    .card {
        transition: transform .25s ease, box-shadow .25s ease;
        border-radius: 12px;
    }
    .card:hover {
        transform: translateY(-3px);
        box-shadow: 0 12px 24px rgba(0,0,0,0.08) !important;
    }
    .card-header {
        border-radius: 12px 12px 0 0 !important;
        background: linear-gradient(90deg, rgba(102,126,234,0.08), rgba(118,75,162,0.06));
    }
</style>
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Trend 7 hari
    const ctxTrend = document.getElementById('absensiChart');
    if (ctxTrend) {
        const chartData = @json($chartData);
        new Chart(ctxTrend, {
            type: 'line',
            data: {
                labels: chartData.map(item => item.date),
                datasets: [{
                    label: 'Jumlah Hadir',
                    data: chartData.map(item => item.hadir),
                    borderColor: 'rgb(102, 126, 234)',
                    backgroundColor: 'rgba(102, 126, 234, 0.15)',
                    tension: 0.4,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1
                        }
                    }
                },
                plugins: {
                    legend: {
                        display: true,
                        position: 'top'
                    }
                }
            }
        });
    }

    // Doughnut status hari ini
    const statusCtx = document.getElementById('statusChart');
    if (statusCtx) {
        const statusCounts = @json($statusTodayCounts);
        const labels = Object.keys(statusCounts);
        const values = Object.values(statusCounts);
        new Chart(statusCtx, {
            type: 'doughnut',
            data: {
                labels,
                datasets: [{
                    data: values,
                    backgroundColor: [
                        'rgba(34, 197, 94, 0.6)',
                        'rgba(59, 130, 246, 0.6)',
                        'rgba(56, 189, 248, 0.6)',
                        'rgba(250, 204, 21, 0.6)',
                        'rgba(239, 68, 68, 0.6)'
                    ],
                    borderColor: [
                        'rgba(34, 197, 94, 1)',
                        'rgba(59, 130, 246, 1)',
                        'rgba(56, 189, 248, 1)',
                        'rgba(250, 204, 21, 1)',
                        'rgba(239, 68, 68, 1)'
                    ],
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'bottom' }
                }
            }
        });
    }

    // Bar chart Hadir vs Tidak Hadir (with filter awareness)
    const perbandinganCtx = document.getElementById('perbandinganChart');
    if (perbandinganCtx) {
        const hadir = {{ ($statusTodayCounts['Hadir'] ?? 0) + ($statusTodayCounts['Terlambat'] ?? 0) }};
        const totalFiltered = {{ $kelasStats['total_murid'] }};
        const tidakHadir = Math.max(totalFiltered - hadir, 0);
        new Chart(perbandinganCtx, {
            type: 'bar',
            data: {
                labels: ['Hadir', 'Tidak Hadir'],
                datasets: [{
                    label: 'Jumlah Siswa',
                    data: [hadir, tidakHadir],
                    backgroundColor: [
                        'rgba(34, 197, 94, 0.7)',
                        'rgba(239, 68, 68, 0.7)'
                    ],
                    borderRadius: 8,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { stepSize: 1 }
                    }
                }
            }
        });
    }
});
</script>
@endpush
