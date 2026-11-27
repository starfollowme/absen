@extends('layout.guru')

@section('title', 'Riwayat Absensi')

@section('content')
    <h4 class="fw-bold mb-3">Riwayat Absensi Murid</h4>

    {{-- Form untuk Filter Tanggal --}}
    <div class="card mb-4">
        <div class="card-body">
            <form action="{{ url()->current() }}" method="GET">
                <div class="row g-3 align-items-end">
                    <div class="col-md-4">
                        <label for="tanggal" class="form-label">Filter Berdasarkan Tanggal</label>
                        {{-- Input tanggal akan mengambil nilai dari URL parameter 'tanggal' --}}
                        <input type="date" class="form-control" id="tanggal" name="tanggal" value="{{ request('tanggal') }}">
                    </div>
                    <div class="col-md-auto">
                        <button type="submit" class="btn btn-primary">Filter</button>
                        <a href="{{ url()->current() }}" class="btn btn-secondary">Reset</a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    {{-- Daftar Riwayat Absensi --}}
    <div class="list-group">
        @forelse ($absensi as $absen)
            <div class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                <div>
                    {{-- Nama murid dan kelas tetap sama --}}
                    <h6 class="mb-1 fw-bold">{{ $absen->murid->nama ?? 'Nama Murid' }}</h6>
                    <small>{{ $absen->murid->kelas->nama_kelas ?? 'Kelas' }}</small>

                    {{-- Memanggil tanggal yang sudah diformat dari Model --}}
                    <small class="d-block text-muted">{{ $absen->tanggal_formatted }}</small>
                </div>

                {{-- Memanggil class warna badge dari Model --}}
                <span class="badge rounded-pill {{ $absen->badge_color_class }}">
                    {{ $absen->status }}
                </span>
            </div>
        @empty
            <div class="alert alert-info text-center">
                Tidak ada riwayat absensi untuk tanggal yang dipilih atau belum ada data.
            </div>
        @endforelse
    </div>

    {{-- Pagination --}}
    @if ($absensi->hasPages())
        <div class="mt-4 d-flex justify-content-center">
            {{-- Menambahkan ->appends() agar filter tetap aktif saat pindah halaman --}}
            {{ $absensi->appends(request()->query())->links() }}
        </div>
    @endif
@endsection
