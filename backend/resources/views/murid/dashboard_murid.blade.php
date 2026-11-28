@extends('layout.murid')

@section('title', 'Dashboard Murid')

@push('styles')
<style>
    .ea-student-card {
        background: linear-gradient(135deg, #0F172A 0%, #1E3A8A 100%);
        color: #FFFFFF;
        border-radius: 16px;
        padding: 24px;
        box-shadow: var(--ea-shadow-md);
    }

    .ea-student-avatar {
        width: 76px;
        height: 76px;
        border-radius: 16px;
        object-fit: cover;
        border: 2px solid rgba(255, 255, 255, 0.25);
        background: rgba(255, 255, 255, 0.14);
        flex-shrink: 0;
    }

    .ea-student-avatar-fallback {
        width: 76px;
        height: 76px;
        border-radius: 16px;
        border: 2px solid rgba(255, 255, 255, 0.25);
        background: rgba(255, 255, 255, 0.14);
        color: #FFFFFF;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.75rem;
        font-weight: 700;
        flex-shrink: 0;
    }
</style>
@endpush

@section('content')
    @php
        $murid = Auth::guard('murid')->user() ?? Auth::user();
        $muridName = $murid?->nama ?? $murid?->name ?? 'Siswa';
        $muridInitials = strtoupper(mb_substr($muridName, 0, 2));

        $statusKey = strtolower($currentStatus ?? 'belum_absen');
        $statusMeta = match($statusKey) {
            'hadir' => ['label' => 'Hadir', 'bg' => 'success', 'icon' => 'check-circle', 'note' => 'Kehadiran Anda hari ini sudah tercatat.'],
            'terlambat' => ['label' => 'Terlambat', 'bg' => 'warning', 'icon' => 'clock', 'note' => 'Anda tercatat hadir terlambat hari ini.'],
            'sakit' => ['label' => 'Sakit', 'bg' => 'info', 'icon' => 'notes-medical', 'note' => 'Status sakit hari ini sudah tercatat.'],
            'izin' => ['label' => 'Izin', 'bg' => 'primary', 'icon' => 'envelope-open-text', 'note' => 'Status izin hari ini sudah tercatat.'],
            'alpha' => ['label' => 'Alpha', 'bg' => 'danger', 'icon' => 'times-circle', 'note' => 'Anda tercatat tidak hadir hari ini.'],
            default => ['label' => 'Belum Absen', 'bg' => 'secondary', 'icon' => 'hourglass-half', 'note' => 'Silakan lakukan absensi atau upload bukti kehadiran melalui aplikasi mobile.'],
        };
    @endphp

    <div class="ea-page-header">
        <div>
            <h2 class="ea-page-title">Selamat Datang, {{ $muridName }}</h2>
            <p class="ea-page-subtitle mb-0">{{ \Carbon\Carbon::now('Asia/Jakarta')->isoFormat('dddd, D MMMM Y') }}</p>
        </div>
        <a href="{{ route('murid.attendance.index') }}" class="btn btn-outline-primary">
            <i class="fas fa-history me-1" aria-hidden="true"></i> Lihat Semua Riwayat
        </a>
    </div>

    {{-- Kartu Identitas Siswa --}}
    <div class="ea-student-card mb-4">
        <div class="row align-items-center g-3">
            <div class="col-md-8">
                <div class="d-flex align-items-center gap-3">
                    @if(!empty($murid?->gambar))
                        <img src="{{ Storage::url($murid->gambar) }}" alt="Foto {{ $muridName }}" class="ea-student-avatar">
                    @else
                        <div class="ea-student-avatar-fallback">{{ $muridInitials }}</div>
                    @endif
                    <div class="min-w-0">
                        <div class="small text-uppercase fw-semibold mb-1" style="color: #93C5FD; letter-spacing: 0.05em;">
                            SMK Negeri 11 Bandung
                        </div>
                        <h3 class="h5 fw-bold mb-1 text-white text-truncate">{{ $muridName }}</h3>
                        <div class="d-flex flex-wrap gap-3 small" style="color: #CBD5E1;">
                            <span class="ea-tabular"><i class="fas fa-id-card me-1" aria-hidden="true"></i>NIS: {{ $murid?->nis ?? '-' }}</span>
                            <span><i class="fas fa-school me-1" aria-hidden="true"></i>{{ $murid?->kelas?->nama_kelas ?? 'Belum ada kelas' }}</span>
                            @if(!empty($murid?->jenis_kelamin))
                                <span><i class="fas fa-user me-1" aria-hidden="true"></i>{{ $murid->jenis_kelamin }}</span>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-4 text-md-end">
                <div class="d-inline-block text-start text-md-end p-3 rounded-3" style="background: rgba(255,255,255,0.1); border: 1px solid rgba(255,255,255,0.16);">
                    <div class="small mb-1" style="color: #CBD5E1;">Status Hari Ini</div>
                    <div class="d-inline-flex align-items-center gap-2 fw-bold fs-5 text-white">
                        <i class="fas fa-{{ $statusMeta['icon'] }}" aria-hidden="true"></i>
                        <span>{{ $statusMeta['label'] }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Banner Status Hari Ini --}}
    <div class="alert alert-{{ $statusMeta['bg'] }} d-flex align-items-center gap-3 mb-4" role="status">
        <i class="fas fa-{{ $statusMeta['icon'] }} fs-5" aria-hidden="true"></i>
        <div>
            <div class="fw-semibold">Status Kehadiran Hari Ini: {{ $statusMeta['label'] }}</div>
            <div class="small">{{ $statusMeta['note'] }}</div>
        </div>
    </div>

    {{-- Ringkasan Kehadiran --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="ea-stat-card d-flex align-items-center gap-3">
                <div class="ea-stat-icon bg-success-subtle text-success">
                    <i class="fas fa-user-check" aria-hidden="true"></i>
                </div>
                <div>
                    <div class="ea-stat-label">Hadir</div>
                    <div class="ea-stat-value">{{ $absensiHadir }}</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="ea-stat-card d-flex align-items-center gap-3">
                <div class="ea-stat-icon bg-primary-subtle text-primary">
                    <i class="fas fa-envelope-open-text" aria-hidden="true"></i>
                </div>
                <div>
                    <div class="ea-stat-label">Izin</div>
                    <div class="ea-stat-value">{{ $absensiIzin }}</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="ea-stat-card d-flex align-items-center gap-3">
                <div class="ea-stat-icon bg-info-subtle text-info">
                    <i class="fas fa-notes-medical" aria-hidden="true"></i>
                </div>
                <div>
                    <div class="ea-stat-label">Sakit</div>
                    <div class="ea-stat-value">{{ $absensiSakit }}</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="ea-stat-card d-flex align-items-center gap-3">
                <div class="ea-stat-icon bg-danger-subtle text-danger">
                    <i class="fas fa-user-times" aria-hidden="true"></i>
                </div>
                <div>
                    <div class="ea-stat-label">Alpha</div>
                    <div class="ea-stat-value">{{ $absensiAlpha }}</div>
                </div>
            </div>
        </div>
    </div>

    {{-- Riwayat Absensi Terbaru --}}
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h3 class="h6 mb-0 fw-bold">Riwayat Absensi Terbaru</h3>
            <span class="badge bg-secondary-subtle text-secondary-emphasis ea-tabular-num">Total {{ $totalAbsensi }} catatan</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Kelas</th>
                            <th>Status</th>
                            <th>Waktu</th>
                            <th>Keterangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentAbsensi as $item)
                            <tr>
                                <td class="ea-tabular">
                                    {{ $item->tanggal ? \Carbon\Carbon::parse($item->tanggal, 'Asia/Jakarta')->isoFormat('ddd, D MMM Y') : \Carbon\Carbon::parse($item->created_at)->setTimezone('Asia/Jakarta')->isoFormat('ddd, D MMM Y') }}
                                </td>
                                <td>{{ $item->kelas?->nama_kelas ?? $murid?->kelas?->nama_kelas ?? '-' }}</td>
                                <td>
                                    @php
                                        $badgeClass = match(strtolower($item->status)) {
                                            'hadir' => 'bg-success-subtle text-success-emphasis',
                                            'terlambat' => 'bg-warning-subtle text-warning-emphasis',
                                            'sakit' => 'bg-info-subtle text-info-emphasis',
                                            'izin' => 'bg-primary-subtle text-primary-emphasis',
                                            default => 'bg-danger-subtle text-danger-emphasis',
                                        };
                                    @endphp
                                    <span class="badge {{ $badgeClass }}">{{ ucfirst($item->status) }}</span>
                                </td>
                                <td class="ea-tabular text-muted">
                                    @php $waktu = \App\Models\Absensi::formatWibTime($item->waktu_absen ?: $item->jam_datang, 'H:i'); @endphp
                                    {{ $waktu ? $waktu . ' WIB' : '-' }}
                                </td>
                                <td class="text-muted">{{ $item->keterangan ?: '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5">
                                    <div class="ea-empty-state">
                                        <div class="ea-empty-state-icon"><i class="fas fa-calendar-check" aria-hidden="true"></i></div>
                                        <div class="fw-semibold text-dark mb-1">Belum ada riwayat absensi</div>
                                        <p class="small mb-0">Catatan kehadiran Anda akan muncul di sini setelah melakukan absen.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
