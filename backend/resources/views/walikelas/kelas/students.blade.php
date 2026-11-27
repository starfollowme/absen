@extends('layout.walikelas')
@section('title', 'Daftar Murid')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="mb-1">Daftar Murid Kelas {{ $kelas->nama_kelas }}</h3>
            <p class="text-muted mb-0">Total: {{ $students->total() }} murid</p>
        </div>
        <a href="{{ route('walikelas.kelas.dashboard') }}" class="btn btn-secondary">
            <i class="fas fa-arrow-left me-1"></i> Kembali
        </a>
    </div>

    {{-- Search Form --}}
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('walikelas.kelas.students') }}" class="row g-3 align-items-center">
                <div class="col-auto">
                    <label class="form-label">Cari Murid:</label>
                    <div class="input-group">
                        <input type="text" name="search" placeholder="Nama atau NIS..." value="{{ request('search') }}"
                            class="form-control">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-search"></i>
                        </button>
                    </div>
                </div>
                
                @if (request()->has('search'))
                    <div class="col-auto">
                        <label class="form-label">&nbsp;</label>
                        <div>
                            <a href="{{ route('walikelas.kelas.students') }}" class="btn btn-outline-danger">
                                <i class="fas fa-times me-1"></i> Reset
                            </a>
                        </div>
                    </div>
                @endif
            </form>
        </div>
    </div>

    {{-- Students Table --}}
    <div class="card">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-striped mb-0">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>NIS</th>
                            <th>Nama Murid</th>
                            <th>Status Hari Ini</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($students as $murid)
                            @php
                                $todayAttendance = $murid->absensi()
                                    ->whereDate('tanggal', \Carbon\Carbon::today())
                                    ->first();
                            @endphp
                            <tr>
                                <td>{{ ($students->currentPage() - 1) * $students->perPage() + $loop->iteration }}</td>
                                <td><strong>{{ $murid->nis }}</strong></td>
                                <td>{{ $murid->nama }}</td>
                                <td>
                                    @if($todayAttendance)
                                        @php
                                            $statusColors = [
                                                'Hadir' => 'success',
                                                'Terlambat' => 'warning',
                                                'Sakit' => 'info',
                                                'Izin' => 'secondary',
                                                'Alpha' => 'danger'
                                            ];
                                            $color = $statusColors[$todayAttendance->status] ?? 'secondary';
                                        @endphp
                                        <span class="badge bg-{{ $color }}">{{ $todayAttendance->status }}</span>
                                        @if($todayAttendance->waktu_absen)
                                            <small class="text-muted d-block">{{ \Carbon\Carbon::parse($todayAttendance->waktu_absen)->format('H:i') }}</small>
                                        @endif
                                    @else
                                        <span class="badge bg-secondary">Belum Absen</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <a href="{{ route('walikelas.kelas.attendance-reports') }}?search={{ $murid->nama }}" 
                                           class="btn btn-info" title="Lihat Riwayat Absensi">
                                            <i class="fas fa-history"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center py-4">
                                    @if(request('search'))
                                        Tidak ada murid yang ditemukan dengan kata kunci "{{ request('search') }}"
                                    @else
                                        Belum ada murid di kelas ini
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        
        @if ($students->hasPages())
            <div class="card-footer">
                {{ $students->links() }}
            </div>
        @endif
    </div>

    {{-- Class Statistics --}}
    <div class="row mt-4">
        <div class="col-lg-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Statistik Kelas Hari Ini</h5>
                </div>
                <div class="card-body">
                    @php
                        $todayStats = [
                            'total' => $students->total(),
                            'hadir' => 0,
                            'terlambat' => 0,
                            'sakit' => 0,
                            'izin' => 0,
                            'alpha' => 0,
                            'belum_absen' => 0
                        ];
                        
                        foreach($students as $murid) {
                            $attendance = $murid->absensi()
                                ->whereDate('tanggal', \Carbon\Carbon::today())
                                ->first();
                            
                            if ($attendance) {
                                switch($attendance->status) {
                                    case 'Hadir': $todayStats['hadir']++; break;
                                    case 'Terlambat': $todayStats['terlambat']++; break;
                                    case 'Sakit': $todayStats['sakit']++; break;
                                    case 'Izin': $todayStats['izin']++; break;
                                    case 'Alpha': $todayStats['alpha']++; break;
                                }
                            } else {
                                $todayStats['belum_absen']++;
                            }
                        }
                    @endphp
                    
                    <div class="row text-center">
                        <div class="col-md-2">
                            <h5 class="text-success">{{ $todayStats['hadir'] }}</h5>
                            <small class="text-muted">Hadir</small>
                        </div>
                        <div class="col-md-2">
                            <h5 class="text-warning">{{ $todayStats['terlambat'] }}</h5>
                            <small class="text-muted">Terlambat</small>
                        </div>
                        <div class="col-md-2">
                            <h5 class="text-info">{{ $todayStats['sakit'] }}</h5>
                            <small class="text-muted">Sakit</small>
                        </div>
                        <div class="col-md-2">
                            <h5 class="text-secondary">{{ $todayStats['izin'] }}</h5>
                            <small class="text-muted">Izin</small>
                        </div>
                        <div class="col-md-2">
                            <h5 class="text-danger">{{ $todayStats['alpha'] }}</h5>
                            <small class="text-muted">Alpha</small>
                        </div>
                        <div class="col-md-2">
                            <h5 class="text-muted">{{ $todayStats['belum_absen'] }}</h5>
                            <small class="text-muted">Belum Absen</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection