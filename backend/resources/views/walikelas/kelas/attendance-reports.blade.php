@extends('layout.walikelas')
@section('title', 'Laporan Absensi')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="mb-1">Laporan Absensi Kelas {{ $kelas->nama_kelas }}</h3>
            <p class="text-muted mb-0">Periode: {{ \Carbon\Carbon::parse($tanggalMulai)->format('d M Y') }} - {{ \Carbon\Carbon::parse($tanggalAkhir)->format('d M Y') }}</p>
        </div>
        <a href="{{ route('walikelas.kelas.dashboard') }}" class="btn btn-secondary">
            <i class="fas fa-arrow-left me-1"></i> Kembali
        </a>
    </div>

    {{-- Filter Form --}}
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('walikelas.kelas.attendance-reports') }}" class="row g-3 align-items-center">
                <div class="col-auto">
                    <label class="form-label">Tanggal Mulai:</label>
                    <input type="date" name="tanggal_mulai" value="{{ $tanggalMulai }}" class="form-control">
                </div>
                
                <div class="col-auto">
                    <label class="form-label">Tanggal Akhir:</label>
                    <input type="date" name="tanggal_akhir" value="{{ $tanggalAkhir }}" class="form-control">
                </div>

                <div class="col-auto">
                    <label class="form-label">Status:</label>
                    <select name="status" class="form-select">
                        <option value="">Semua Status</option>
                        <option value="Hadir" {{ request('status') == 'Hadir' ? 'selected' : '' }}>Hadir</option>
                        <option value="Terlambat" {{ request('status') == 'Terlambat' ? 'selected' : '' }}>Terlambat</option>
                        <option value="Sakit" {{ request('status') == 'Sakit' ? 'selected' : '' }}>Sakit</option>
                        <option value="Izin" {{ request('status') == 'Izin' ? 'selected' : '' }}>Izin</option>
                        <option value="Alpha" {{ request('status') == 'Alpha' ? 'selected' : '' }}>Alpha</option>
                    </select>
                </div>

                <div class="col-auto">
                    <label class="form-label">&nbsp;</label>
                    <div>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-filter me-1"></i> Filter
                        </button>
                    </div>
                </div>

                <div class="col-auto ms-auto">
                    <label class="form-label">&nbsp;</label>
                    <div>
                        <a href="{{ route('walikelas.kelas.export-attendance') }}{{ request()->getQueryString() ? '?' . request()->getQueryString() : '' }}" class="btn btn-success">
                            <i class="fas fa-file-excel me-1"></i> Export Excel
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    {{-- Statistics Row --}}
    <div class="row mb-4">
        @foreach(['Hadir' => ['success', 'user-check'], 'Terlambat' => ['warning', 'user-clock'], 'Sakit' => ['info', 'user-injured'], 'Izin' => ['secondary', 'user-tag'], 'Alpha' => ['danger', 'user-times']] as $status => [$color, $icon])
            <div class="col-lg col-md-4 col-sm-6 mb-3">
                <div class="card border-{{ $color }}">
                    <div class="card-body text-center">
                        <div class="text-{{ $color }} mb-2">
                            <i class="fas fa-{{ $icon }} fa-2x"></i>
                        </div>
                        <h4 class="text-{{ $color }} mb-1">{{ $stats[$status] ?? 0 }}</h4>
                        <p class="text-muted mb-0 small">{{ $status }}</p>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Attendance Table --}}
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">Data Absensi ({{ $absensi->total() }} record)</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-striped mb-0">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Tanggal</th>
                            <th>NIS</th>
                            <th>Nama Murid</th>
                            <th>Status</th>
                            <th>Waktu Absen</th>
                            <th>Keterangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($absensi as $data)
                            <tr>
                                <td>{{ ($absensi->currentPage() - 1) * $absensi->perPage() + $loop->iteration }}</td>
                                <td>{{ \Carbon\Carbon::parse($data->tanggal)->format('d/m/Y') }}</td>
                                <td><strong>{{ $data->murid->nis }}</strong></td>
                                <td>{{ $data->murid->nama }}</td>
                                <td>
                                    @php
                                        $statusColors = [
                                            'Hadir' => 'success',
                                            'Terlambat' => 'warning',
                                            'Sakit' => 'info',
                                            'Izin' => 'secondary',
                                            'Alpha' => 'danger'
                                        ];
                                        $color = $statusColors[$data->status] ?? 'secondary';
                                    @endphp
                                    <span class="badge bg-{{ $color }}">{{ $data->status }}</span>
                                </td>
                                <td>
                                    @if($data->waktu_absen)
                                        {{ \Carbon\Carbon::parse($data->waktu_absen)->format('H:i:s') }}
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                                <td>
                                    @if($data->keterangan)
                                        <span title="{{ $data->keterangan }}">
                                            {{ Str::limit($data->keterangan, 30) }}
                                        </span>
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-4">
                                    Tidak ada data absensi untuk periode yang dipilih
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        
        @if ($absensi->hasPages())
            <div class="card-footer">
                {{ $absensi->links() }}
            </div>
        @endif
    </div>
</div>
@endsection

@push('styles')
<style>
.border-success { border-color: #198754 !important; }
.border-warning { border-color: #ffc107 !important; }
.border-info { border-color: #0dcaf0 !important; }
.border-secondary { border-color: #6c757d !important; }
.border-danger { border-color: #dc3545 !important; }
</style>
@endpush