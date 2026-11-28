@extends('layout.murid')

@section('title', 'Riwayat Absensi Saya')

@section('content')
    <div class="ea-page-header">
        <div>
            <h2 class="ea-page-title">Riwayat Absensi Saya</h2>
            <p class="ea-page-subtitle mb-0">Pantau rekap dan detail catatan kehadiran Anda</p>
        </div>
        <a href="{{ route('murid.dashboard') }}" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left me-1" aria-hidden="true"></i> Kembali
        </a>
    </div>

    {{-- Ringkasan Statistik --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-4 col-lg">
            <div class="ea-stat-card d-flex align-items-center gap-3">
                <div class="ea-stat-icon bg-primary-subtle text-primary"><i class="fas fa-list" aria-hidden="true"></i></div>
                <div>
                    <div class="ea-stat-label">Total</div>
                    <div class="ea-stat-value">{{ $statistics['total'] ?? 0 }}</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-lg">
            <div class="ea-stat-card d-flex align-items-center gap-3">
                <div class="ea-stat-icon bg-success-subtle text-success"><i class="fas fa-user-check" aria-hidden="true"></i></div>
                <div>
                    <div class="ea-stat-label">Hadir</div>
                    <div class="ea-stat-value">{{ $statistics['hadir'] ?? 0 }}</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-lg">
            <div class="ea-stat-card d-flex align-items-center gap-3">
                <div class="ea-stat-icon bg-warning-subtle text-warning"><i class="fas fa-clock" aria-hidden="true"></i></div>
                <div>
                    <div class="ea-stat-label">Terlambat</div>
                    <div class="ea-stat-value">{{ $statistics['terlambat'] ?? 0 }}</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-lg">
            <div class="ea-stat-card d-flex align-items-center gap-3">
                <div class="ea-stat-icon bg-info-subtle text-info"><i class="fas fa-notes-medical" aria-hidden="true"></i></div>
                <div>
                    <div class="ea-stat-label">Sakit</div>
                    <div class="ea-stat-value">{{ $statistics['sakit'] ?? 0 }}</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-lg">
            <div class="ea-stat-card d-flex align-items-center gap-3">
                <div class="ea-stat-icon bg-primary-subtle text-primary"><i class="fas fa-envelope-open-text" aria-hidden="true"></i></div>
                <div>
                    <div class="ea-stat-label">Izin</div>
                    <div class="ea-stat-value">{{ $statistics['izin'] ?? 0 }}</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-lg">
            <div class="ea-stat-card d-flex align-items-center gap-3">
                <div class="ea-stat-icon bg-danger-subtle text-danger"><i class="fas fa-user-times" aria-hidden="true"></i></div>
                <div>
                    <div class="ea-stat-label">Alpha</div>
                    <div class="ea-stat-value">{{ $statistics['alpha'] ?? 0 }}</div>
                </div>
            </div>
        </div>
    </div>

    {{-- Filter --}}
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('murid.attendance.index') }}" class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label for="start_date" class="form-label">Dari Tanggal</label>
                    <input id="start_date" type="date" name="start_date" value="{{ request('start_date') }}" class="form-control">
                </div>
                <div class="col-md-3">
                    <label for="end_date" class="form-label">Sampai Tanggal</label>
                    <input id="end_date" type="date" name="end_date" value="{{ request('end_date') }}" class="form-control">
                </div>
                <div class="col-md-3">
                    <label for="status" class="form-label">Status</label>
                    <select id="status" name="status" class="form-select">
                        <option value="all">Semua Status</option>
                        <option value="hadir" {{ request('status') == 'hadir' ? 'selected' : '' }}>Hadir</option>
                        <option value="terlambat" {{ request('status') == 'terlambat' ? 'selected' : '' }}>Terlambat</option>
                        <option value="sakit" {{ request('status') == 'sakit' ? 'selected' : '' }}>Sakit</option>
                        <option value="izin" {{ request('status') == 'izin' ? 'selected' : '' }}>Izin</option>
                        <option value="alpha" {{ request('status') == 'alpha' ? 'selected' : '' }}>Alpha</option>
                    </select>
                </div>
                <div class="col-md-auto d-flex gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-filter me-1" aria-hidden="true"></i> Filter
                    </button>
                    @if(request()->hasAny(['start_date', 'end_date', 'status']))
                        <a href="{{ route('murid.attendance.index') }}" class="btn btn-outline-secondary">Reset</a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    {{-- Tabel Riwayat --}}
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h3 class="h6 mb-0 fw-bold">Daftar Catatan Kehadiran</h3>
            <span class="badge bg-secondary-subtle text-secondary-emphasis ea-tabular-num">{{ $attendanceHistory->total() }} record</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th style="width: 54px;">No</th>
                            <th>Tanggal</th>
                            <th>Kelas</th>
                            <th>Status</th>
                            <th>Waktu</th>
                            <th>Keterangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($attendanceHistory as $item)
                            <tr>
                                <td>{{ ($attendanceHistory->currentPage() - 1) * $attendanceHistory->perPage() + $loop->iteration }}</td>
                                <td class="ea-tabular">
                                    {{ $item->tanggal ? \Carbon\Carbon::parse($item->tanggal, 'Asia/Jakarta')->isoFormat('ddd, D MMM Y') : \Carbon\Carbon::parse($item->created_at)->setTimezone('Asia/Jakarta')->isoFormat('ddd, D MMM Y') }}
                                </td>
                                <td>{{ $item->kelas?->nama_kelas ?? '-' }}</td>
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
                                <td colspan="6">
                                    <div class="ea-empty-state">
                                        <div class="ea-empty-state-icon"><i class="fas fa-history" aria-hidden="true"></i></div>
                                        <div class="fw-semibold text-dark mb-1">Tidak ada data absensi</div>
                                        <p class="small mb-0">Belum ada riwayat absensi yang sesuai dengan filter.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if($attendanceHistory->hasPages())
            <div class="card-footer d-flex justify-content-center">
                {{ $attendanceHistory->appends(request()->query())->links() }}
            </div>
        @endif
    </div>
@endsection
