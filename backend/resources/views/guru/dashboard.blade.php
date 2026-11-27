{{-- PERBAIKAN: Menggunakan layouts.guru --}}
@extends('layout.guru')

@section('title', 'Dashboard Guru')

@push('styles')
<style>
    .profile-card {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        border-radius: 1rem;
        padding: 1.5rem;
        display: flex;
        align-items: center;
        gap: 1rem;
        box-shadow: 0 8px 25px rgba(0,0,0,0.1);
    }
    .profile-pic {
        width: 60px;
        height: 60px;
        border-radius: 50%;
        background-color: rgba(255,255,255,0.3);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.8rem;
    }
    .menu-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 1rem;
    }
    .menu-card {
        background-color: #fff;
        border-radius: 1rem;
        padding: 1.5rem;
        text-align: center;
        text-decoration: none;
        color: #333;
        box-shadow: 0 4px 15px rgba(0,0,0,0.05);
        transition: all 0.3s ease;
        border: none;
        width: 100%;
    }
    .menu-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 8px 25px rgba(0,0,0,0.1);
        color: #667eea;
    }
    .menu-card i {
        font-size: 2.5rem;
        margin-bottom: 0.75rem;
        color: #667eea;
    }
</style>
@endpush

@section('content')
    <div class="mb-4 d-flex justify-content-between align-items-center">
        <div>
            <h4 class="fw-bold mb-1">Selamat Datang!</h4>
            <p class="text-muted mb-0">{{ $today->isoFormat('dddd, D MMMM Y') }} • <span id="liveClock">{{ $today->format('H:i:s') }}</span> WIB</p>
        </div>
        <div class="text-end">
            @if($kelas)
                <span class="badge bg-secondary">{{ $kelas->nama_kelas }}</span>
            @endif
        </div>
    </div>

    <div class="profile-card mb-4">
        <div class="profile-pic">
            <i class="fas fa-user"></i>
        </div>
        <div>
            <h5 class="mb-0 fw-bold">{{ $user->nama }}</h5>
            <p class="mb-0 small">NIP: {{ $user->nip ?? 'NIP tidak tersedia' }}</p>
        </div>
    </div>

    @if($kelas)
        <!-- Attendance Summary Card -->
        <div class="card mb-4">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0"><i class="fas fa-chart-bar me-2"></i>Ringkasan Absensi Hari Ini</h5>
                <small>{{ $kelas->nama_kelas }} - {{ $today->format('d/m/Y') }}</small>
            </div>
            <div class="card-body">
                <div class="row text-center">
                    <div class="col-3">
                        <div class="text-primary">
                            <i class="fas fa-users fa-2x mb-2"></i>
                            <h4>{{ $totalStudents }}</h4>
                            <small class="text-muted">Total Siswa</small>
                        </div>
                    </div>
                    <div class="col-3">
                        <div class="text-success">
                            <i class="fas fa-user-check fa-2x mb-2"></i>
                            <h4>{{ $presentStudents }}</h4>
                            <small class="text-muted">Hadir</small>
                        </div>
                    </div>
                    <div class="col-3">
                        <div class="text-warning">
                            <i class="fas fa-clock fa-2x mb-2"></i>
                            <h4>{{ $lateStudents ?? 0 }}</h4>
                            <small class="text-muted">Terlambat</small>
                        </div>
                    </div>
                    <div class="col-3">
                        <div class="text-info">
                            <i class="fas fa-percentage fa-2x mb-2"></i>
                            <h4>{{ $attendancePercentage }}%</h4>
                            <small class="text-muted">Kehadiran</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Today's Attendance List -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-list me-2"></i>Daftar Absensi Hari Ini</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead class="table-dark">
                            <tr>
                                <th>No</th>
                                <th>Nama</th>
                                <th>NIS</th>
                                <th>Status</th>
                                <th>Waktu</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($attendanceData as $index => $student)
                                <tr>
                                    <td>{{ $index + 1 }}</td>
                                    <td>{{ $student['nama'] }}</td>
                                    <td>{{ $student['nis'] }}</td>
                                    <td>
                                        @php
                                            $statusClass = match($student['status']) {
                                                'Hadir' => 'success',
                                                'Terlambat' => 'warning',
                                                'Sakit' => 'info',
                                                'Izin' => 'secondary',
                                                'Alpha' => 'danger',
                                                default => 'light'
                                            };
                                        @endphp
                                        <span class="badge bg-{{ $statusClass }}">{{ $student['status'] }}</span>
                                    </td>
                                    <td>
                                        @if($student['waktu'])
                                            <small class="text-muted">{{ $student['waktu'] }} WIB</small>
                                        @else
                                            <small class="text-muted">-</small>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @else
        <!-- No Class Assigned Message -->
        <div class="card mb-4">
            <div class="card-body text-center py-5">
                <i class="fas fa-chalkboard-teacher fa-4x text-muted mb-3"></i>
                <h5 class="text-muted">Belum Ada Kelas yang Ditugaskan</h5>
                <p class="text-muted">Anda belum ditugaskan sebagai wali kelas atau guru mapel. Silakan hubungi administrator untuk penugasan kelas.</p>
            </div>
        </div>
    @endif

    <h5 class="fw-bold mb-3">Menu Utama</h5>
    <div class="menu-grid">
       
        <a href="{{ route('guru.attendance.index') }}" class="menu-card">
            <i class="fas fa-clipboard-check"></i>
            <span class="fw-semibold">Input Absen</span>
        </a>

        <a href="{{ route('guru.riwayat.index') }}" class="menu-card">
            <i class="fas fa-history"></i>
            <span class="fw-semibold">Riwayat Absen</span>
        </a>

        {{-- Tombol Logout --}}
        <form action="{{ route('logout') }}" method="POST">
            @csrf
            <button type="submit" class="menu-card">
                <i class="fas fa-sign-out-alt" style="color: #dc3545;"></i>
                <span class="fw-semibold">Logout</span>
            </button>
        </form>
    </div>
@endsection

@push('scripts')
<script>
    // Live clock (WIB)
    (function() {
        const el = document.getElementById('liveClock');
        function pad(n){ return n<10? '0'+n : n }
        function tick(){
            const now = new Date();
            // Convert to WIB (UTC+7) without relying on locale
            const utc = now.getTime() + (now.getTimezoneOffset() * 60000);
            const wib = new Date(utc + (7 * 3600000));
            const h = pad(wib.getHours());
            const m = pad(wib.getMinutes());
            const s = pad(wib.getSeconds());
            if (el) el.textContent = `${h}:${m}:${s}`;
        }
        setInterval(tick, 1000);
        tick();
    })();
</script>
@endpush