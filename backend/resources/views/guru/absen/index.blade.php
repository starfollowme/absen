@extends('layout.guru')

@section('title', 'Absen Hari Ini')

@section('content')
    <div class="ea-page-header">
        <div>
            <h2 class="ea-page-title">Input Absen Hari Ini</h2>
            <p class="ea-page-subtitle mb-0">{{ \Carbon\Carbon::now('Asia/Jakarta')->isoFormat('dddd, D MMMM Y') }}</p>
        </div>
        <a href="{{ route('guru.dashboard') }}" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left me-1" aria-hidden="true"></i> Kembali
        </a>
    </div>

    @include('partials.alerts')

    @if(isset($kelasList) && $kelasList->count() > 1)
        <div class="card mb-3">
            <div class="card-body py-2">
                <form method="GET" action="{{ url()->current() }}" class="row g-2 align-items-center">
                    <div class="col-auto">
                        <label for="kelas_id" class="form-label mb-0 fw-semibold small">Pilih Kelas:</label>
                    </div>
                    <div class="col-sm-6 col-md-4">
                        <select id="kelas_id" name="kelas_id" class="form-select form-select-sm" onchange="this.form.submit()">
                            @foreach($kelasList as $itemKelas)
                                <option value="{{ $itemKelas->id }}" {{ $kelas && $kelas->id === $itemKelas->id ? 'selected' : '' }}>
                                    {{ $itemKelas->nama_kelas }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </form>
            </div>
        </div>
    @endif

    @if($kelas)
        @php
            $storeRoute = request()->routeIs('walikelas.*') ? route('walikelas.attendance.store') : route('guru.attendance.store');
        @endphp
        <div class="card">
            <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <h3 class="h6 mb-0 fw-bold">Kelas: {{ $kelas->nama_kelas }}</h3>
                    <small class="text-muted ea-tabular-num">{{ $murid->count() }} siswa</small>
                </div>
                @if($murid->count() > 0)
                    <button type="button" class="btn btn-outline-success btn-sm" id="markAllPresentBtn">
                        <i class="fas fa-check-double me-1" aria-hidden="true"></i> Tandai Semua Hadir
                    </button>
                @endif
            </div>
            <div class="card-body p-0">
                <form method="POST" action="{{ $storeRoute }}">
                    @csrf
                    <input type="hidden" name="kelas_id" value="{{ $kelas->id }}">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th style="width: 54px;">No</th>
                                    <th>Nama Murid</th>
                                    <th>NIS</th>
                                    <th style="min-width: 190px;">Status Kehadiran</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($murid as $index => $siswa)
                                    @php
                                        $existingToday = ($todayAttendanceMap ?? collect())->get($siswa->id);
                                        $selectedStatus = old('status.' . $siswa->id, $existingToday?->status);
                                        $recordedTime = $existingToday
                                            ? \App\Models\Absensi::formatWibTime($existingToday->waktu_absen ?: $existingToday->jam_datang, 'H:i')
                                            : null;
                                    @endphp
                                    <tr>
                                        <td>{{ $index + 1 }}</td>
                                        <td>
                                            <div class="fw-semibold">{{ $siswa->nama }}</div>
                                            @if($existingToday)
                                                <small class="text-muted">
                                                    Tercatat: <strong>{{ $existingToday->status }}</strong>{{ $recordedTime ? ' (' . $recordedTime . ' WIB)' : '' }}
                                                </small>
                                            @endif
                                        </td>
                                        <td><code>{{ $siswa->nis }}</code></td>
                                        <td>
                                            <select name="status[{{ $siswa->id }}]" class="form-select form-select-sm attendance-status-select" aria-label="Status kehadiran {{ $siswa->nama }}">
                                                <option value="">Pilih Status</option>
                                                <option value="Hadir" {{ $selectedStatus === 'Hadir' ? 'selected' : '' }}>Hadir</option>
                                                <option value="Terlambat" {{ $selectedStatus === 'Terlambat' ? 'selected' : '' }}>Terlambat</option>
                                                <option value="Sakit" {{ $selectedStatus === 'Sakit' ? 'selected' : '' }}>Sakit</option>
                                                <option value="Izin" {{ $selectedStatus === 'Izin' ? 'selected' : '' }}>Izin</option>
                                                <option value="Alpha" {{ $selectedStatus === 'Alpha' ? 'selected' : '' }}>Alpha</option>
                                            </select>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4">
                                            <div class="ea-empty-state">
                                                <div class="ea-empty-state-icon"><i class="fas fa-users" aria-hidden="true"></i></div>
                                                <div class="fw-semibold text-body mb-1">Tidak ada murid di kelas ini</div>
                                            </div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if($murid->count() > 0)
                        <div class="card-footer d-flex justify-content-end gap-2">
                            <button type="submit" class="btn btn-primary" data-loading-text="Menyimpan...">
                                <i class="fas fa-save me-1" aria-hidden="true"></i> Simpan Absensi
                            </button>
                        </div>
                    @endif
                </form>
            </div>
        </div>
    @else
        <div class="alert alert-warning d-flex align-items-center gap-2">
            <i class="fas fa-exclamation-triangle" aria-hidden="true"></i>
            <span>Tidak ada kelas yang ditemukan untuk guru ini.</span>
        </div>
    @endif
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const btn = document.getElementById('markAllPresentBtn');
    if (btn) {
        btn.addEventListener('click', function() {
            document.querySelectorAll('.attendance-status-select').forEach(function(select) {
                select.value = 'Hadir';
            });
        });
    }
});
</script>
@endpush
