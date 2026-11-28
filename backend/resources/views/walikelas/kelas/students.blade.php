@extends('layout.walikelas')
@section('title', 'Daftar Murid')

@section('content')
<div class="container-fluid px-0">
    <div class="ea-page-header">
        <div>
            <h2 class="ea-page-title">Daftar Murid Kelas {{ $kelas->nama_kelas }}</h2>
            <p class="ea-page-subtitle ea-tabular-num mb-0">Total: <strong>{{ $students->total() }}</strong> murid</p>
        </div>
        <a href="{{ route('walikelas.kelas.dashboard') }}" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left me-1" aria-hidden="true"></i> Kembali
        </a>
    </div>

    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('walikelas.kelas.students') }}" class="row g-3 align-items-end">
                <div class="col-md-5">
                    <label for="search" class="form-label">Cari Murid</label>
                    <div class="input-group">
                        <input id="search" type="text" name="search" placeholder="Nama atau NIS..." value="{{ request('search') }}" class="form-control">
                        <button type="submit" class="btn btn-primary" aria-label="Cari murid">
                            <i class="fas fa-search" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>
                @if (request()->has('search'))
                    <div class="col-md-auto">
                        <a href="{{ route('walikelas.kelas.students') }}" class="btn btn-outline-danger">
                            <i class="fas fa-times me-1" aria-hidden="true"></i> Reset
                        </a>
                    </div>
                @endif
            </form>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th style="width: 54px;">No</th>
                            <th>NIS</th>
                            <th>Nama Murid</th>
                            <th>Status Hari Ini</th>
                            <th class="text-center" style="width: 90px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php
                            $todayWibDate = $todayDate ?? \Carbon\Carbon::today('Asia/Jakarta')->toDateString();
                            $todayStats = ['hadir' => 0, 'terlambat' => 0, 'sakit' => 0, 'izin' => 0, 'alpha' => 0, 'belum_absen' => 0];
                            $todayAttendanceByMurid = [];

                            foreach ($students as $student) {
                                $attendance = $student->relationLoaded('absensi')
                                    ? $student->absensi->first(function ($record) use ($todayWibDate) {
                                        $recordDate = $record->tanggal instanceof \Carbon\CarbonInterface
                                            ? $record->tanggal->toDateString()
                                            : substr((string) $record->tanggal, 0, 10);

                                        return $recordDate === $todayWibDate;
                                    })
                                    : $student->absensi()->whereDate('tanggal', $todayWibDate)->first();

                                $todayAttendanceByMurid[$student->id] = $attendance;

                                if ($attendance) {
                                    match($attendance->status) {
                                        'Hadir' => $todayStats['hadir']++,
                                        'Terlambat' => $todayStats['terlambat']++,
                                        'Sakit' => $todayStats['sakit']++,
                                        'Izin' => $todayStats['izin']++,
                                        'Alpha' => $todayStats['alpha']++,
                                        default => null,
                                    };
                                } else {
                                    $todayStats['belum_absen']++;
                                }
                            }
                        @endphp
                        @forelse($students as $murid)
                            @php
                                $todayAttendance = $todayAttendanceByMurid[$murid->id] ?? null;
                            @endphp
                            <tr>
                                <td>{{ ($students->currentPage() - 1) * $students->perPage() + $loop->iteration }}</td>
                                <td><code>{{ $murid->nis }}</code></td>
                                <td class="fw-semibold">{{ $murid->nama }}</td>
                                <td>
                                    @if($todayAttendance)
                                        @php
                                            $statusClass = match($todayAttendance->status) {
                                                'Hadir' => 'bg-success-subtle text-success-emphasis',
                                                'Terlambat' => 'bg-warning-subtle text-warning-emphasis',
                                                'Sakit' => 'bg-info-subtle text-info-emphasis',
                                                'Izin' => 'bg-primary-subtle text-primary-emphasis',
                                                'Alpha' => 'bg-danger-subtle text-danger-emphasis',
                                                default => 'bg-secondary-subtle text-secondary-emphasis',
                                            };
                                            $waktu = \App\Models\Absensi::formatWibTime($todayAttendance->waktu_absen ?: $todayAttendance->jam_datang, 'H:i');
                                        @endphp
                                        <span class="badge {{ $statusClass }}">{{ $todayAttendance->status }}</span>
                                        @if($waktu)
                                            <small class="text-muted ms-1 ea-tabular">{{ $waktu }}</small>
                                        @endif
                                    @else
                                        <span class="badge bg-secondary-subtle text-secondary-emphasis">Belum Absen</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    <a href="{{ route('walikelas.kelas.attendance-reports') }}?search={{ $murid->nama }}"
                                       class="btn btn-sm btn-outline-info" title="Lihat Riwayat Absensi" aria-label="Riwayat {{ $murid->nama }}">
                                        <i class="fas fa-history" aria-hidden="true"></i>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5">
                                    <div class="ea-empty-state">
                                        <div class="ea-empty-state-icon"><i class="fas fa-users" aria-hidden="true"></i></div>
                                        <div class="fw-semibold text-dark mb-1">Tidak ada data murid</div>
                                        <p class="small mb-0">
                                            {{ request('search') ? 'Tidak ada murid ditemukan dengan kata kunci "' . request('search') . '".' : 'Belum ada murid di kelas ini.' }}
                                        </p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if ($students->hasPages())
            <div class="card-footer d-flex justify-content-center">
                {{ $students->links() }}
            </div>
        @endif
    </div>

    <div class="card">
        <div class="card-header">
            <h3 class="h6 mb-0 fw-bold">Ringkasan Halaman Ini (Hari Ini)</h3>
        </div>
        <div class="card-body">
            <div class="row g-3 text-center">
                <div class="col-4 col-md-2">
                    <div class="p-2 border rounded-3 bg-success-subtle text-success-emphasis">
                        <div class="fw-bold fs-5 ea-tabular-num">{{ $todayStats['hadir'] }}</div>
                        <div class="small">Hadir</div>
                    </div>
                </div>
                <div class="col-4 col-md-2">
                    <div class="p-2 border rounded-3 bg-warning-subtle text-warning-emphasis">
                        <div class="fw-bold fs-5 ea-tabular-num">{{ $todayStats['terlambat'] }}</div>
                        <div class="small">Terlambat</div>
                    </div>
                </div>
                <div class="col-4 col-md-2">
                    <div class="p-2 border rounded-3 bg-info-subtle text-info-emphasis">
                        <div class="fw-bold fs-5 ea-tabular-num">{{ $todayStats['sakit'] }}</div>
                        <div class="small">Sakit</div>
                    </div>
                </div>
                <div class="col-4 col-md-2">
                    <div class="p-2 border rounded-3 bg-primary-subtle text-primary-emphasis">
                        <div class="fw-bold fs-5 ea-tabular-num">{{ $todayStats['izin'] }}</div>
                        <div class="small">Izin</div>
                    </div>
                </div>
                <div class="col-4 col-md-2">
                    <div class="p-2 border rounded-3 bg-danger-subtle text-danger-emphasis">
                        <div class="fw-bold fs-5 ea-tabular-num">{{ $todayStats['alpha'] }}</div>
                        <div class="small">Alpha</div>
                    </div>
                </div>
                <div class="col-4 col-md-2">
                    <div class="p-2 border rounded-3 bg-secondary-subtle text-secondary-emphasis">
                        <div class="fw-bold fs-5 ea-tabular-num">{{ $todayStats['belum_absen'] }}</div>
                        <div class="small">Belum Absen</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
