@extends('layout.guru')

@section('title', 'Riwayat Absensi')

@section('content')
    <div class="ea-page-header">
        <div>
            <h2 class="ea-page-title">Riwayat Absensi Murid</h2>
            <p class="ea-page-subtitle mb-0">Telusuri catatan kehadiran siswa berdasarkan tanggal</p>
        </div>
    </div>

    @include('partials.alerts')

    <div class="card mb-4">
        <div class="card-body">
            <form action="{{ url()->current() }}" method="GET" class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label for="tanggal" class="form-label">Filter Berdasarkan Tanggal</label>
                    <input type="date" class="form-control" id="tanggal" name="tanggal" value="{{ request('tanggal') }}">
                </div>
                <div class="col-md-auto d-flex gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-filter me-1" aria-hidden="true"></i> Filter
                    </button>
                    <a href="{{ url()->current() }}" class="btn btn-outline-secondary">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h3 class="h6 mb-0 fw-bold">Daftar Riwayat</h3>
            <span class="badge bg-secondary-subtle text-secondary-emphasis ea-tabular-num">{{ $absensi->total() }} record</span>
        </div>
        <div class="card-body p-0">
            @if ($absensi->count() > 0)
                <div class="list-group list-group-flush">
                    @foreach ($absensi as $absen)
                        <div class="list-group-item d-flex justify-content-between align-items-center px-3 py-3">
                            <div>
                                <div class="fw-bold text-dark">{{ $absen->murid->nama ?? 'Nama Murid' }}</div>
                                <div class="small text-muted">
                                    {{ $absen->murid->kelas->nama_kelas ?? 'Kelas' }} •
                                    <span class="ea-tabular">{{ $absen->tanggal_formatted }}</span>
                                </div>
                            </div>
                            <span class="badge {{ $absen->badge_color_class }}">
                                {{ $absen->status }}
                            </span>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="ea-empty-state">
                    <div class="ea-empty-state-icon"><i class="fas fa-history" aria-hidden="true"></i></div>
                    <div class="fw-semibold text-dark mb-1">Tidak ada riwayat absensi</div>
                    <p class="small mb-0">Belum ada catatan absensi untuk tanggal yang dipilih.</p>
                </div>
            @endif
        </div>
        @if ($absensi->hasPages())
            <div class="card-footer d-flex justify-content-center">
                {{ $absensi->appends(request()->query())->links() }}
            </div>
        @endif
    </div>
@endsection
