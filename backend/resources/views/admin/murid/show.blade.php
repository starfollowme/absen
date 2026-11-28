@extends('layout.admin')
@section('title', 'Detail Murid')

@section('content')
    <div class="container-fluid">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h3 class="mb-0">Detail Murid</h3>
            <div class="btn-group">
                <a href="{{ route('admin.murid.edit', $murid) }}" class="btn btn-warning">
                    <i class="fas fa-edit me-1"></i> Edit
                </a>
                <a href="{{ route('admin.murid.index') }}" class="btn btn-secondary">
                    <i class="fas fa-arrow-left me-1"></i> Kembali
                </a>
            </div>
        </div>

        <div class="row">
            <div class="col-md-4">
                {{-- Profile Card --}}
                <div class="card">
                    <div class="card-body text-center">
                        @if($murid->gambar)
                            <img src="{{ Storage::url($murid->gambar) }}" 
                                 alt="{{ $murid->nama }}" 
                                 class="rounded-circle mb-3" 
                                 style="width: 150px; height: 150px; object-fit: cover;">
                        @else
                            <div class="bg-secondary rounded-circle d-flex align-items-center justify-content-center mx-auto mb-3" 
                                 style="width: 150px; height: 150px;">
                                <i class="fas fa-user text-white fa-4x"></i>
                            </div>
                        @endif
                        
                        <h4 class="mb-2">{{ $murid->nama }}</h4>
                        <p class="text-muted mb-1">NIS: <code>{{ $murid->nis }}</code></p>
                        <span class="badge bg-info fs-6">{{ $murid->kelas?->nama_kelas ?? 'Tidak ada kelas' }}</span>
                    </div>
                </div>
            </div>

            <div class="col-md-8">
                {{-- Detail Information --}}
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Informasi Detail</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-sm-6">
                                <strong>NIS:</strong>
                            </div>
                            <div class="col-sm-6">
                                <code>{{ $murid->nis }}</code>
                            </div>
                        </div>
                        <hr>
                        
                        <div class="row">
                            <div class="col-sm-6">
                                <strong>Nama Lengkap:</strong>
                            </div>
                            <div class="col-sm-6">
                                {{ $murid->nama }}
                            </div>
                        </div>
                        <hr>
                        
                        <div class="row">
                            <div class="col-sm-6">
                                <strong>Kelas:</strong>
                            </div>
                            <div class="col-sm-6">
                                <span class="badge bg-info">{{ $murid->kelas?->nama_kelas ?? 'Tidak ada kelas' }}</span>
                            </div>
                        </div>
                        <hr>
                        
                        <div class="row">
                            <div class="col-sm-6">
                                <strong>Didaftarkan:</strong>
                            </div>
                            <div class="col-sm-6">
                                {{ $murid->created_at->setTimezone('Asia/Jakarta')->format('d F Y, H:i') }} WIB
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Recent Attendance --}}
                <div class="card mt-3">
                    <div class="card-header">
                        <h5 class="mb-0">Riwayat Absensi Terbaru</h5>
                    </div>
                    <div class="card-body">
                        @if($murid->absensi && $murid->absensi->count() > 0)
                            <div class="table-responsive">
                                <table class="table table-sm">
                                    <thead>
                                        <tr>
                                            <th>Tanggal</th>
                                            <th>Status</th>
                                            <th>Waktu Absen</th>
                                            <th>Keterangan</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($murid->absensi as $absen)
                                            @php
                                                $waktuAbsen = \App\Models\Absensi::formatWibTime($absen->waktu_absen ?: $absen->jam_datang, 'H:i');
                                            @endphp
                                            <tr>
                                                <td>{{ \Carbon\Carbon::parse($absen->tanggal, 'Asia/Jakarta')->format('d M Y') }}</td>
                                                <td>
                                                    @php
                                                        $badgeClass = match($absen->status) {
                                                            'Hadir' => 'success',
                                                            'Sakit' => 'warning',
                                                            'Izin' => 'info',
                                                            'Alpha' => 'danger',
                                                            'Terlambat' => 'secondary',
                                                            default => 'dark'
                                                        };
                                                    @endphp
                                                    <span class="badge bg-{{ $badgeClass }}">{{ $absen->status }}</span>
                                                </td>
                                                <td>{{ $waktuAbsen ? $waktuAbsen . ' WIB' : '-' }}</td>
                                                <td>{{ $absen->keterangan ?: '-' }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <div class="text-center py-4">
                                <i class="fas fa-calendar-times fa-3x text-muted mb-3"></i>
                                <p class="text-muted">Belum ada riwayat absensi</p>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection