@extends('layout.admin')
@section('title', 'Dashboard Admin')

@section('content')
    <div class="container-fluid px-0">
        <div class="ea-page-header">
            <div>
                <h2 class="ea-page-title">Selamat Datang, {{ $user->nama ?? $user->name ?? 'Admin' }}</h2>
                <p class="ea-page-subtitle">Ringkasan kehadiran dan data master e-Absen Sebelas</p>
            </div>
            <div class="d-flex align-items-center gap-2 text-muted small ea-surface-pill">
                <i class="far fa-clock text-primary" aria-hidden="true"></i>
                <span class="ea-tabular-num">{{ $today->isoFormat('dddd, D MMMM Y • HH:mm') }} WIB</span>
            </div>
        </div>

        {{-- Filter Dashboard --}}
        <div class="card mb-4">
            <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <span class="d-flex align-items-center gap-2">
                    <i class="fas fa-filter text-primary" aria-hidden="true"></i>
                    <span>Filter Data Dashboard</span>
                </span>
                @if (request()->hasAny(['tingkat', 'jurusan', 'kelas_id']))
                    <span class="badge bg-primary-subtle text-primary-emphasis">
                        Filter Aktif: {{ $kelasStats['total'] }} kelas • {{ $kelasStats['total_murid'] }} murid
                    </span>
                @endif
            </div>
            <div class="card-body">
                <form method="GET" action="{{ route('admin.dashboard') }}" class="row g-3 align-items-end">
                    <div class="col-md-3">
                        <label for="filter_tingkat" class="form-label">Tingkat</label>
                        <select id="filter_tingkat" name="tingkat" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="">Semua Tingkat</option>
                            @foreach ($tingkatList as $tingkat)
                                <option value="{{ $tingkat }}" {{ request('tingkat') == $tingkat ? 'selected' : '' }}>
                                    Kelas {{ $tingkat }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label for="filter_jurusan" class="form-label">Jurusan</label>
                        <select id="filter_jurusan" name="jurusan" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="">Semua Jurusan</option>
                            @foreach ($jurusanList as $jurusan)
                                <option value="{{ $jurusan }}" {{ request('jurusan') == $jurusan ? 'selected' : '' }}>
                                    {{ $jurusan }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label for="filter_kelas" class="form-label">Kelas</label>
                        <select id="filter_kelas" name="kelas_id" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="">Semua Kelas</option>
                            @foreach ($kelasList as $kelas)
                                <option value="{{ $kelas->id }}" {{ request('kelas_id') == $kelas->id ? 'selected' : '' }}>
                                    {{ $kelas->nama_kelas }} ({{ $kelas->murid->count() }} murid)
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-2">
                        @if (request()->hasAny(['tingkat', 'jurusan', 'kelas_id']))
                            <a href="{{ route('admin.dashboard') }}" class="btn btn-outline-danger btn-sm w-100">
                                <i class="fas fa-times me-1" aria-hidden="true"></i> Reset
                            </a>
                        @else
                            <button type="button" class="btn btn-outline-secondary btn-sm w-100" disabled>
                                <i class="fas fa-check me-1" aria-hidden="true"></i> Semua Data
                            </button>
                        @endif
                    </div>
                </form>
            </div>
        </div>

        {{-- KPI Cards --}}
        <div class="row g-3 mb-4">
            <div class="col-xl-3 col-sm-6">
                <div class="ea-stat-card d-flex align-items-center gap-3">
                    <div class="ea-stat-icon bg-primary-subtle text-primary">
                        <i class="fas fa-chalkboard-teacher" aria-hidden="true"></i>
                    </div>
                    <div class="min-w-0">
                        <div class="ea-stat-label">Total Guru</div>
                        <div class="ea-stat-value">{{ number_format($totalGuru) }}</div>
                        <div class="small text-success fw-medium mt-1">
                            <i class="fas fa-circle me-1" style="font-size: 0.5rem;" aria-hidden="true"></i>Pengajar aktif
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-xl-3 col-sm-6">
                <div class="ea-stat-card d-flex align-items-center gap-3">
                    <div class="ea-stat-icon bg-success-subtle text-success">
                        <i class="fas fa-user-graduate" aria-hidden="true"></i>
                    </div>
                    <div class="min-w-0">
                        <div class="ea-stat-label">
                            {{ request()->hasAny(['tingkat', 'jurusan', 'kelas_id']) ? 'Murid (Filtered)' : 'Total Murid' }}
                        </div>
                        <div class="ea-stat-value">{{ number_format($kelasStats['total_murid']) }}</div>
                        <div class="small text-muted mt-1">
                            @if(request()->hasAny(['tingkat', 'jurusan', 'kelas_id']))
                                dari {{ number_format($totalMurid) }} terdaftar
                            @else
                                Siswa terdaftar
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-xl-3 col-sm-6">
                <div class="ea-stat-card d-flex align-items-center gap-3">
                    <div class="ea-stat-icon bg-info-subtle text-info">
                        <i class="fas fa-school" aria-hidden="true"></i>
                    </div>
                    <div class="min-w-0">
                        <div class="ea-stat-label">
                            {{ request()->hasAny(['tingkat', 'jurusan', 'kelas_id']) ? 'Kelas (Filtered)' : 'Total Kelas' }}
                        </div>
                        <div class="ea-stat-value">{{ number_format($kelasStats['total']) }}</div>
                        <div class="small {{ $kelasStats['tanpa_wali'] > 0 ? 'text-warning' : 'text-muted' }} mt-1">
                            <i class="fas fa-user-tie me-1" aria-hidden="true"></i>{{ $kelasStats['tanpa_wali'] }} tanpa wali
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-xl-3 col-sm-6">
                @php
                    $hadirRate = $kelasStats['total_murid'] > 0
                        ? round((($statusTodayCounts['Hadir'] + $statusTodayCounts['Terlambat']) / $kelasStats['total_murid']) * 100)
                        : 0;
                @endphp
                <div class="ea-stat-card d-flex align-items-center gap-3">
                    <div class="ea-stat-icon bg-warning-subtle text-warning">
                        <i class="fas fa-calendar-check" aria-hidden="true"></i>
                    </div>
                    <div class="min-w-0">
                        <div class="ea-stat-label">
                            {{ request()->hasAny(['tingkat', 'jurusan', 'kelas_id']) ? 'Absensi (Filtered)' : 'Kehadiran Hari Ini' }}
                        </div>
                        <div class="ea-stat-value">{{ $hadirRate }}%</div>
                        <div class="small text-primary mt-1 ea-tabular-num">
                            {{ $today->format('d/m/Y') }}
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Trend Chart & Notifications --}}
        <div class="row g-3 mb-4">
            <div class="col-lg-8">
                <div class="card h-100">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h3 class="h6 mb-0 fw-bold">Trend Absensi 7 Hari Terakhir</h3>
                        @if(request()->hasAny(['tingkat', 'jurusan', 'kelas_id']))
                            <span class="badge bg-info-subtle text-info-emphasis">Filtered</span>
                        @endif
                    </div>
                    <div class="card-body">
                        <div style="position: relative; height: 280px;">
                            <canvas id="absensiChart" aria-label="Grafik tren absensi 7 hari terakhir" role="img"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card h-100">
                    <div class="card-header">
                        <h3 class="h6 mb-0 fw-bold">Notifikasi Sistem</h3>
                    </div>
                    <div class="card-body">
                        <div class="list-group list-group-flush">
                            @forelse($notifications as $notif)
                                <div class="list-group-item d-flex align-items-start gap-3 px-0 border-light">
                                    <span class="mt-1">
                                        @if($notif['type'] == 'info')
                                            <i class="fas fa-info-circle text-info" aria-hidden="true"></i>
                                        @elseif($notif['type'] == 'warning')
                                            <i class="fas fa-exclamation-triangle text-warning" aria-hidden="true"></i>
                                        @elseif($notif['type'] == 'success')
                                            <i class="fas fa-check-circle text-success" aria-hidden="true"></i>
                                        @endif
                                    </span>
                                    <div class="flex-grow-1">
                                        <div class="small text-body">{{ $notif['message'] }}</div>
                                        <small class="text-muted">{{ $notif['time'] }}</small>
                                    </div>
                                </div>
                            @empty
                                <div class="text-muted small py-3 text-center">Belum ada notifikasi sistem.</div>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Distribution Charts --}}
        <div class="row g-3 mb-4">
            <div class="col-lg-6">
                <div class="card h-100">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h3 class="h6 mb-0 fw-bold">Distribusi Status Hari Ini</h3>
                        @if(request()->hasAny(['tingkat', 'jurusan', 'kelas_id']))
                            <span class="badge bg-info-subtle text-info-emphasis">Filtered</span>
                        @endif
                    </div>
                    <div class="card-body">
                        <div style="position: relative; height: 260px;">
                            <canvas id="statusChart" aria-label="Grafik distribusi status absensi hari ini" role="img"></canvas>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="card h-100">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h3 class="h6 mb-0 fw-bold">Hadir vs Tidak Hadir (Hari Ini)</h3>
                        @if(request()->hasAny(['tingkat', 'jurusan', 'kelas_id']))
                            <span class="badge bg-info-subtle text-info-emphasis">Filtered</span>
                        @endif
                    </div>
                    <div class="card-body">
                        <div style="position: relative; height: 260px;">
                            <canvas id="perbandinganChart" aria-label="Grafik perbandingan hadir dan tidak hadir hari ini" role="img"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Quick Menu & Info System --}}
        <div class="row g-3">
            <div class="col-lg-8">
                <div class="card h-100">
                    <div class="card-header">
                        <h3 class="h6 mb-0 fw-bold">Akses Cepat Menu Utama</h3>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <a href="{{ route('admin.users.index') }}" class="ea-action-tile">
                                    <span class="ea-stat-icon bg-primary-subtle text-primary">
                                        <i class="fas fa-users-cog" aria-hidden="true"></i>
                                    </span>
                                    <div>
                                        <div class="fw-semibold">Manajemen User</div>
                                        <div class="small text-muted">Kelola akun admin dan hak akses</div>
                                    </div>
                                </a>
                            </div>
                            <div class="col-md-6">
                                <a href="{{ route('admin.laporan.index') }}" class="ea-action-tile">
                                    <span class="ea-stat-icon bg-success-subtle text-success">
                                        <i class="fas fa-chart-bar" aria-hidden="true"></i>
                                    </span>
                                    <div>
                                        <div class="fw-semibold">Laporan Absensi</div>
                                        <div class="small text-muted">Rekap harian dan export Excel</div>
                                    </div>
                                </a>
                            </div>
                            <div class="col-md-6">
                                <a href="{{ route('admin.guru.index') }}" class="ea-action-tile">
                                    <span class="ea-stat-icon bg-warning-subtle text-warning">
                                        <i class="fas fa-chalkboard-teacher" aria-hidden="true"></i>
                                    </span>
                                    <div>
                                        <div class="fw-semibold">Manajemen Guru</div>
                                        <div class="small text-muted">Data guru dan wali kelas</div>
                                    </div>
                                </a>
                            </div>
                            <div class="col-md-6">
                                <a href="{{ route('admin.kelas.index') }}" class="ea-action-tile">
                                    <span class="ea-stat-icon bg-info-subtle text-info">
                                        <i class="fas fa-school" aria-hidden="true"></i>
                                    </span>
                                    <div>
                                        <div class="fw-semibold">Manajemen Kelas</div>
                                        <div class="small text-muted">Struktur rombel dan wali kelas</div>
                                    </div>
                                </a>
                            </div>
                            <div class="col-md-6">
                                <a href="{{ route('admin.murid.index') }}" class="ea-action-tile">
                                    <span class="ea-stat-icon bg-primary-subtle text-primary">
                                        <i class="fas fa-user-graduate" aria-hidden="true"></i>
                                    </span>
                                    <div>
                                        <div class="fw-semibold">Manajemen Murid</div>
                                        <div class="small text-muted">Database siswa dan foto profil</div>
                                    </div>
                                </a>
                            </div>
                            <div class="col-md-6">
                                <a href="{{ route('admin.tahun-ajaran.index') }}" class="ea-action-tile">
                                    <span class="ea-stat-icon bg-secondary-subtle text-secondary">
                                        <i class="fas fa-calendar-alt" aria-hidden="true"></i>
                                    </span>
                                    <div>
                                        <div class="fw-semibold">Tahun Ajaran</div>
                                        <div class="small text-muted">Aktivasi dan migrasi periode</div>
                                    </div>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card h-100">
                    <div class="card-header">
                        <h3 class="h6 mb-0 fw-bold">Informasi Sistem</h3>
                    </div>
                    <div class="card-body">
                        <ul class="list-group list-group-flush">
                            <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                                <span class="text-muted small">Versi Aplikasi</span>
                                <span class="badge bg-primary-subtle text-primary-emphasis ea-tabular">v1.0.0</span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                                <span class="text-muted small">Framework</span>
                                <span class="badge bg-danger-subtle text-danger-emphasis">Laravel</span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                                <span class="text-muted small">Database</span>
                                <span class="badge bg-info-subtle text-info-emphasis">MySQL</span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                                <span class="text-muted small">Tanggal Server</span>
                                <span class="badge bg-success-subtle text-success-emphasis ea-tabular">{{ $today->format('d/m/Y') }}</span>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    function getChartPalette() {
        const isDark = document.documentElement.getAttribute('data-bs-theme') === 'dark';
        return {
            text: isDark ? '#CBD5E1' : '#475569',
            grid: isDark ? 'rgba(148, 163, 184, 0.16)' : '#E2E8F0',
            surface: isDark ? '#111C2D' : '#FFFFFF',
            lineArea: isDark ? 'rgba(59, 130, 246, 0.22)' : 'rgba(37, 99, 235, 0.12)',
            lineStroke: isDark ? '#60A5FA' : '#2563EB'
        };
    }

    let palette = getChartPalette();
    Chart.defaults.font.family = "'Plus Jakarta Sans', sans-serif";
    Chart.defaults.color = palette.text;

    let trendChart = null;
    let statusChart = null;
    let perbandinganChart = null;

    const ctxTrend = document.getElementById('absensiChart');
    if (ctxTrend) {
        const chartData = @json($chartData);
        trendChart = new Chart(ctxTrend, {
            type: 'line',
            data: {
                labels: chartData.map(item => item.date),
                datasets: [{
                    label: 'Jumlah Hadir',
                    data: chartData.map(item => item.hadir),
                    borderColor: palette.lineStroke,
                    backgroundColor: palette.lineArea,
                    borderWidth: 2.5,
                    pointBackgroundColor: palette.lineStroke,
                    pointRadius: 4,
                    pointHoverRadius: 6,
                    tension: 0.35,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    x: {
                        grid: { display: false },
                        ticks: { color: palette.text }
                    },
                    y: {
                        beginAtZero: true,
                        ticks: { stepSize: 1, color: palette.text },
                        grid: { color: palette.grid }
                    }
                },
                plugins: {
                    legend: { display: true, position: 'top', labels: { color: palette.text } }
                }
            }
        });
    }

    const statusCtx = document.getElementById('statusChart');
    if (statusCtx) {
        const statusCounts = @json($statusTodayCounts);
        statusChart = new Chart(statusCtx, {
            type: 'doughnut',
            data: {
                labels: Object.keys(statusCounts),
                datasets: [{
                    data: Object.values(statusCounts),
                    backgroundColor: ['#16A34A', '#D97706', '#0284C7', '#64748B', '#DC2626'],
                    borderColor: palette.surface,
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '64%',
                plugins: {
                    legend: { position: 'bottom', labels: { usePointStyle: true, padding: 14, color: palette.text } }
                }
            }
        });
    }

    const perbandinganCtx = document.getElementById('perbandinganChart');
    if (perbandinganCtx) {
        const hadir = {{ ($statusTodayCounts['Hadir'] ?? 0) + ($statusTodayCounts['Terlambat'] ?? 0) }};
        const totalFiltered = {{ $kelasStats['total_murid'] }};
        const tidakHadir = Math.max(totalFiltered - hadir, 0);
        perbandinganChart = new Chart(perbandinganCtx, {
            type: 'bar',
            data: {
                labels: ['Hadir & Terlambat', 'Tidak Hadir / Belum Absen'],
                datasets: [{
                    label: 'Jumlah Siswa',
                    data: [hadir, tidakHadir],
                    backgroundColor: ['#16A34A', '#DC2626'],
                    borderRadius: 8,
                    maxBarThickness: 64
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    x: {
                        grid: { display: false },
                        ticks: { color: palette.text }
                    },
                    y: {
                        beginAtZero: true,
                        ticks: { stepSize: 1, color: palette.text },
                        grid: { color: palette.grid }
                    }
                }
            }
        });
    }

    window.addEventListener('ea-theme-change', function() {
        palette = getChartPalette();
        Chart.defaults.color = palette.text;

        if (trendChart) {
            trendChart.data.datasets[0].borderColor = palette.lineStroke;
            trendChart.data.datasets[0].backgroundColor = palette.lineArea;
            trendChart.data.datasets[0].pointBackgroundColor = palette.lineStroke;
            trendChart.options.scales.x.ticks.color = palette.text;
            trendChart.options.scales.y.ticks.color = palette.text;
            trendChart.options.scales.y.grid.color = palette.grid;
            trendChart.options.plugins.legend.labels.color = palette.text;
            trendChart.update('none');
        }
        if (statusChart) {
            statusChart.data.datasets[0].borderColor = palette.surface;
            statusChart.options.plugins.legend.labels.color = palette.text;
            statusChart.update('none');
        }
        if (perbandinganChart) {
            perbandinganChart.options.scales.x.ticks.color = palette.text;
            perbandinganChart.options.scales.y.ticks.color = palette.text;
            perbandinganChart.options.scales.y.grid.color = palette.grid;
            perbandinganChart.update('none');
        }
    });
});
</script>
@endpush
