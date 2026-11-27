@extends('layout.guru')

@section('title', 'Dashboard Guru')

@push('styles')
<style>
    .ea-hero-banner {
        background: linear-gradient(135deg, #0F172A 0%, #1E3A8A 100%);
        color: #FFFFFF;
        border-radius: 16px;
        padding: 24px;
        box-shadow: var(--ea-shadow-md);
    }

    .ea-hero-avatar {
        width: 58px;
        height: 58px;
        border-radius: 14px;
        background: rgba(255, 255, 255, 0.14);
        border: 1px solid rgba(255, 255, 255, 0.2);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.5rem;
        color: #FFFFFF;
        flex-shrink: 0;
    }
</style>
@endpush

@section('content')
    <div class="ea-page-header">
        <div>
            <h2 class="ea-page-title">Dashboard Guru</h2>
            <p class="ea-page-subtitle mb-0">
                {{ $today->isoFormat('dddd, D MMMM Y') }} • <span id="liveClock" class="ea-tabular">{{ $today->format('H:i:s') }}</span> WIB
            </p>
        </div>
        @if($kelas)
            <span class="badge bg-primary-subtle text-primary-emphasis px-3 py-2 fs-6">
                <i class="fas fa-school me-1" aria-hidden="true"></i> {{ $kelas->nama_kelas }}
            </span>
        @endif
    </div>

    <div class="ea-hero-banner mb-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div class="d-flex align-items-center gap-3">
            <div class="ea-hero-avatar">
                <i class="fas fa-chalkboard-teacher" aria-hidden="true"></i>
            </div>
            <div>
                <div class="small" style="color: #93C5FD;">Selamat Datang</div>
                <h3 class="h5 fw-bold mb-1 text-white">{{ $user->nama ?? $user->name ?? 'Guru' }}</h3>
                <div class="small ea-tabular" style="color: #CBD5E1;">
                    NIP: {{ $user->nip ?? 'Tidak tersedia' }}
                </div>
            </div>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('guru.attendance.index') }}" class="btn btn-light text-primary fw-semibold">
                <i class="fas fa-clipboard-check me-1" aria-hidden="true"></i> Input Absen
            </a>
            @if($user?->is_wali_kelas)
                <a href="{{ route('walikelas.kelas.dashboard') }}" class="btn btn-outline-light">
                    <i class="fas fa-chalkboard me-1" aria-hidden="true"></i> Panel Wali Kelas
                </a>
            @endif
        </div>
    </div>

    @if($kelas)
        {{-- Ringkasan Hari Ini --}}
        <div class="row g-3 mb-4">
            <div class="col-6 col-lg-3">
                <div class="ea-stat-card d-flex align-items-center gap-3">
                    <div class="ea-stat-icon bg-primary-subtle text-primary">
                        <i class="fas fa-users" aria-hidden="true"></i>
                    </div>
                    <div>
                        <div class="ea-stat-label">Total Siswa</div>
                        <div class="ea-stat-value">{{ $totalStudents }}</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="ea-stat-card d-flex align-items-center gap-3">
                    <div class="ea-stat-icon bg-success-subtle text-success">
                        <i class="fas fa-user-check" aria-hidden="true"></i>
                    </div>
                    <div>
                        <div class="ea-stat-label">Hadir</div>
                        <div class="ea-stat-value">{{ $presentStudents }}</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="ea-stat-card d-flex align-items-center gap-3">
                    <div class="ea-stat-icon bg-warning-subtle text-warning">
                        <i class="fas fa-clock" aria-hidden="true"></i>
                    </div>
                    <div>
                        <div class="ea-stat-label">Terlambat</div>
                        <div class="ea-stat-value">{{ $lateStudents ?? 0 }}</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="ea-stat-card d-flex align-items-center gap-3">
                    <div class="ea-stat-icon bg-info-subtle text-info">
                        <i class="fas fa-percentage" aria-hidden="true"></i>
                    </div>
                    <div>
                        <div class="ea-stat-label">Kehadiran</div>
                        <div class="ea-stat-value">{{ $attendancePercentage }}%</div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Daftar Absensi Hari Ini --}}
        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <div>
                    <h3 class="h6 mb-0 fw-bold">Daftar Absensi Hari Ini</h3>
                    <small class="text-muted">{{ $kelas->nama_kelas }} • {{ $today->format('d/m/Y') }}</small>
                </div>
                <a href="{{ route('guru.riwayat.index') }}" class="btn btn-outline-secondary btn-sm">
                    Lihat Riwayat <i class="fas fa-arrow-right ms-1" aria-hidden="true"></i>
                </a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th style="width: 54px;">No</th>
                                <th>Nama</th>
                                <th>NIS</th>
                                <th>Status</th>
                                <th>Waktu</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($attendanceData as $index => $student)
                                <tr>
                                    <td>{{ $index + 1 }}</td>
                                    <td class="fw-semibold">{{ $student['nama'] }}</td>
                                    <td><code>{{ $student['nis'] }}</code></td>
                                    <td>
                                        @php
                                            $statusClass = match($student['status']) {
                                                'Hadir' => 'bg-success-subtle text-success-emphasis',
                                                'Terlambat' => 'bg-warning-subtle text-warning-emphasis',
                                                'Sakit' => 'bg-info-subtle text-info-emphasis',
                                                'Izin' => 'bg-primary-subtle text-primary-emphasis',
                                                'Alpha' => 'bg-danger-subtle text-danger-emphasis',
                                                default => 'bg-secondary-subtle text-secondary-emphasis'
                                            };
                                        @endphp
                                        <span class="badge {{ $statusClass }}">{{ $student['status'] }}</span>
                                    </td>
                                    <td class="ea-tabular text-muted">
                                        {{ $student['waktu'] ? $student['waktu'] . ' WIB' : '-' }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5">
                                        <div class="ea-empty-state">
                                            <div class="ea-empty-state-icon"><i class="fas fa-users" aria-hidden="true"></i></div>
                                            <div class="fw-semibold text-dark mb-1">Belum ada data siswa</div>
                                            <p class="small mb-0">Belum ada siswa aktif pada kelas ini.</p>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @else
        <div class="card mb-4">
            <div class="ea-empty-state">
                <div class="ea-empty-state-icon">
                    <i class="fas fa-chalkboard-teacher" aria-hidden="true"></i>
                </div>
                <h3 class="h6 fw-bold text-dark mb-1">Belum Ada Kelas yang Ditugaskan</h3>
                <p class="small mb-0">Anda belum ditugaskan sebagai wali kelas atau guru mapel. Hubungi administrator untuk penugasan kelas.</p>
            </div>
        </div>
    @endif

    <h3 class="h6 fw-bold mb-3">Aksi Cepat</h3>
    <div class="row g-3">
        <div class="col-md-4 col-sm-6">
            <a href="{{ route('guru.attendance.index') }}" class="ea-action-tile">
                <span class="ea-stat-icon bg-primary-subtle text-primary">
                    <i class="fas fa-clipboard-check" aria-hidden="true"></i>
                </span>
                <div>
                    <div class="fw-semibold">Input Absen</div>
                    <div class="small text-muted">Catat kehadiran siswa hari ini</div>
                </div>
            </a>
        </div>
        <div class="col-md-4 col-sm-6">
            <a href="{{ route('guru.riwayat.index') }}" class="ea-action-tile">
                <span class="ea-stat-icon bg-info-subtle text-info">
                    <i class="fas fa-history" aria-hidden="true"></i>
                </span>
                <div>
                    <div class="fw-semibold">Riwayat Absen</div>
                    <div class="small text-muted">Lihat catatan kehadiran siswa</div>
                </div>
            </a>
        </div>
        <div class="col-md-4 col-sm-12">
            <form action="{{ route('logout') }}" method="POST" class="h-100">
                @csrf
                <button type="submit" class="ea-action-tile w-100 text-start">
                    <span class="ea-stat-icon bg-danger-subtle text-danger">
                        <i class="fas fa-sign-out-alt" aria-hidden="true"></i>
                    </span>
                    <div>
                        <div class="fw-semibold text-danger">Logout</div>
                        <div class="small text-muted">Keluar dari sesi saat ini</div>
                    </div>
                </button>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    (function() {
        const el = document.getElementById('liveClock');
        function pad(n) { return n < 10 ? '0' + n : n; }
        function tick() {
            const now = new Date();
            const utc = now.getTime() + (now.getTimezoneOffset() * 60000);
            const wib = new Date(utc + (7 * 3600000));
            if (el) el.textContent = `${pad(wib.getHours())}:${pad(wib.getMinutes())}:${pad(wib.getSeconds())}`;
        }
        setInterval(tick, 1000);
        tick();
    })();
</script>
@endpush
