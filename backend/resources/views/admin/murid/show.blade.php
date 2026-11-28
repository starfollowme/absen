@extends('layout.admin')
@section('title', 'Detail Murid')

@section('content')
    <div class="container-fluid px-0">
        <div class="ea-page-header">
            <div>
                <h2 class="ea-page-title">Detail Murid</h2>
                <p class="ea-page-subtitle">Profil siswa, status akademik, dan histori kehadiran</p>
            </div>
            <div class="d-flex gap-2">
                <a href="{{ route('admin.murid.edit', $murid) }}" class="btn btn-warning">
                    <i class="fas fa-edit me-1" aria-hidden="true"></i> Edit
                </a>
                <a href="{{ route('admin.murid.index') }}" class="btn btn-outline-secondary">
                    <i class="fas fa-arrow-left me-1" aria-hidden="true"></i> Kembali
                </a>
            </div>
        </div>

        @include('partials.alerts')

        @php
            $mStatus = $murid->status ?? 'aktif';
            $mStatusBadge = match($mStatus) {
                'aktif' => 'bg-success-subtle text-success-emphasis',
                'lulus' => 'bg-secondary-subtle text-secondary-emphasis',
                default => 'bg-warning-subtle text-warning-emphasis',
            };
        @endphp

        <div class="row g-4">
            <div class="col-md-4">
                {{-- Profile Card --}}
                <div class="card">
                    <div class="card-body text-center">
                        @if($murid->gambar)
                            <img src="{{ Storage::url($murid->gambar) }}"
                                 alt="{{ $murid->nama }}"
                                 class="rounded-circle mb-3 border object-fit-cover"
                                 style="width: 150px; height: 150px;">
                        @else
                            <div class="bg-secondary-subtle text-secondary rounded-circle d-flex align-items-center justify-content-center mx-auto mb-3"
                                 style="width: 150px; height: 150px;">
                                <i class="fas fa-user fa-4x" aria-hidden="true"></i>
                            </div>
                        @endif

                        <h4 class="h5 fw-bold mb-1">{{ $murid->nama }}</h4>
                        <p class="text-muted mb-2">NIS: <code>{{ $murid->nis }}</code></p>
                        <div class="d-flex flex-wrap justify-content-center gap-2">
                            <span class="badge bg-info-subtle text-info-emphasis">{{ $murid->kelas?->nama_kelas ?? 'Tidak ada kelas' }}</span>
                            <span class="badge {{ $mStatusBadge }}">{{ ucfirst($mStatus) }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-8">
                {{-- Detail Information --}}
                <div class="card mb-4">
                    <div class="card-header">
                        <h3 class="h6 mb-0 fw-bold">Informasi Detail</h3>
                    </div>
                    <div class="card-body p-0">
                        <table class="table mb-0">
                            <tr>
                                <th class="text-muted" style="width: 38%;">NIS</th>
                                <td><code>{{ $murid->nis }}</code></td>
                            </tr>
                            <tr>
                                <th class="text-muted">Nama Lengkap</th>
                                <td class="fw-semibold">{{ $murid->nama }}</td>
                            </tr>
                            <tr>
                                <th class="text-muted">Jenis Kelamin</th>
                                <td>{{ $murid->jenis_kelamin ?? '-' }}</td>
                            </tr>
                            <tr>
                                <th class="text-muted">Kelas Saat Ini</th>
                                <td><span class="badge bg-info-subtle text-info-emphasis">{{ $murid->kelas?->nama_kelas ?? 'Tidak ada kelas' }}</span></td>
                            </tr>
                            <tr>
                                <th class="text-muted">Tahun Ajaran</th>
                                <td>{{ $murid->tahunAjaran?->nama_tahun ?? $murid->kelas?->tahunAjaran?->nama_tahun ?? '-' }}</td>
                            </tr>
                            <tr>
                                <th class="text-muted">Status Murid</th>
                                <td><span class="badge {{ $mStatusBadge }}">{{ ucfirst($mStatus) }}</span></td>
                            </tr>
                            <tr>
                                <th class="text-muted">Didaftarkan</th>
                                <td class="ea-tabular">
                                    {{ $murid->created_at ? $murid->created_at->copy()->setTimezone('Asia/Jakarta')->format('d F Y, H:i') . ' WIB' : '-' }}
                                </td>
                            </tr>
                        </table>
                    </div>
                </div>

                {{-- Recent Attendance --}}
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h3 class="h6 mb-0 fw-bold">Riwayat Absensi Terbaru</h3>
                        <span class="badge bg-secondary-subtle text-secondary-emphasis ea-tabular-num">{{ $murid->absensi->count() }} record</span>
                    </div>
                    <div class="card-body p-0">
                        @if($murid->absensi && $murid->absensi->count() > 0)
                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0">
                                    <thead>
                                        <tr>
                                            <th>Tanggal</th>
                                            <th>Kelas Saat Absen</th>
                                            <th>Status</th>
                                            <th>Waktu Absen</th>
                                            <th>Keterangan</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($murid->absensi as $absen)
                                            @php
                                                $waktuAbsen = \App\Models\Absensi::formatWibTime($absen->waktu_absen ?: $absen->jam_datang, 'H:i');
                                                $badgeClass = match($absen->status) {
                                                    'Hadir' => 'bg-success-subtle text-success-emphasis',
                                                    'Terlambat' => 'bg-warning-subtle text-warning-emphasis',
                                                    'Sakit' => 'bg-info-subtle text-info-emphasis',
                                                    'Izin' => 'bg-primary-subtle text-primary-emphasis',
                                                    'Alpha' => 'bg-danger-subtle text-danger-emphasis',
                                                    default => 'bg-secondary-subtle text-secondary-emphasis',
                                                };
                                            @endphp
                                            <tr>
                                                <td class="ea-tabular">{{ \Carbon\Carbon::parse($absen->tanggal, 'Asia/Jakarta')->format('d M Y') }}</td>
                                                <td><span class="badge bg-light text-dark border">{{ $absen->kelas?->nama_kelas ?? $murid->kelas?->nama_kelas ?? '-' }}</span></td>
                                                <td><span class="badge {{ $badgeClass }}">{{ $absen->status }}</span></td>
                                                <td class="ea-tabular">{{ $waktuAbsen ? $waktuAbsen . ' WIB' : '-' }}</td>
                                                <td class="text-muted">{{ $absen->keterangan ?: '-' }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <div class="ea-empty-state">
                                <div class="ea-empty-state-icon"><i class="fas fa-calendar-times" aria-hidden="true"></i></div>
                                <div class="fw-semibold text-dark mb-1">Belum ada riwayat absensi</div>
                                <p class="small mb-0">Catatan kehadiran murid akan tampil di sini.</p>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection