@extends('layout.admin')

@section('title', 'Detail Tahun Ajaran')

@section('content')
<div class="container-fluid px-0">
    <div class="ea-page-header">
        <div>
            <h2 class="ea-page-title">Detail Tahun Ajaran {{ $tahunAjaran->nama_tahun }}</h2>
            <p class="ea-page-subtitle">Informasi status dan ringkasan statistik akademik</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('admin.tahun-ajaran.edit', $tahunAjaran->id) }}" class="btn btn-warning">
                <i class="fas fa-edit me-1" aria-hidden="true"></i> Edit
            </a>
            <a href="{{ route('admin.tahun-ajaran.index') }}" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left me-1" aria-hidden="true"></i> Kembali
            </a>
        </div>
    </div>

    @include('partials.alerts')

    <div class="row g-3 mb-4">
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header">
                    <h3 class="h6 mb-0 fw-bold">Informasi Periode</h3>
                </div>
                <div class="card-body p-0">
                    <table class="table mb-0">
                        <tr>
                            <th class="text-muted" style="width: 38%;">Nama Tahun Ajaran</th>
                            <td class="fw-semibold">{{ $tahunAjaran->nama_tahun }}</td>
                        </tr>
                        <tr>
                            <th class="text-muted">Tahun Mulai</th>
                            <td class="ea-tabular">{{ $tahunAjaran->tahun_mulai }}</td>
                        </tr>
                        <tr>
                            <th class="text-muted">Tahun Selesai</th>
                            <td class="ea-tabular">{{ $tahunAjaran->tahun_selesai }}</td>
                        </tr>
                        <tr>
                            <th class="text-muted">Deskripsi</th>
                            <td>{{ $tahunAjaran->deskripsi ?: '-' }}</td>
                        </tr>
                        <tr>
                            <th class="text-muted">Status</th>
                            <td>
                                @if($tahunAjaran->is_active)
                                    <span class="badge bg-success-subtle text-success-emphasis">Aktif</span>
                                @else
                                    <span class="badge bg-secondary-subtle text-secondary-emphasis">{{ $tahunAjaran->status }}</span>
                                @endif
                            </td>
                        </tr>
                        <tr>
                            <th class="text-muted">Tanggal Dibuat</th>
                            <td class="ea-tabular">{{ $tahunAjaran->created_at?->copy()->setTimezone('Asia/Jakarta')->format('d/m/Y H:i') ?? '-' }}</td>
                        </tr>
                        <tr>
                            <th class="text-muted">Terakhir Diperbarui</th>
                            <td class="ea-tabular">{{ $tahunAjaran->updated_at?->copy()->setTimezone('Asia/Jakarta')->format('d/m/Y H:i') ?? '-' }}</td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header">
                    <h3 class="h6 mb-0 fw-bold">Statistik Tahun Ajaran</h3>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-sm-6">
                            <div class="ea-stat-card d-flex align-items-center gap-3">
                                <div class="ea-stat-icon bg-info-subtle text-info">
                                    <i class="fas fa-school" aria-hidden="true"></i>
                                </div>
                                <div>
                                    <div class="ea-stat-label">Jumlah Kelas</div>
                                    <div class="ea-stat-value">{{ $statistics['total_kelas'] ?? 0 }}</div>
                                    <div class="small text-muted ea-tabular-num">{{ $statistics['total_kelas_aktif'] ?? 0 }} aktif</div>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="ea-stat-card d-flex align-items-center gap-3">
                                <div class="ea-stat-icon bg-success-subtle text-success">
                                    <i class="fas fa-user-graduate" aria-hidden="true"></i>
                                </div>
                                <div>
                                    <div class="ea-stat-label">Murid Aktif</div>
                                    <div class="ea-stat-value">{{ $statistics['total_murid_aktif'] ?? 0 }}</div>
                                    <div class="small text-muted ea-tabular-num">dari {{ $statistics['total_murid'] ?? 0 }} total murid</div>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="ea-stat-card d-flex align-items-center gap-3">
                                <div class="ea-stat-icon bg-warning-subtle text-warning">
                                    <i class="fas fa-chalkboard-teacher" aria-hidden="true"></i>
                                </div>
                                <div>
                                    <div class="ea-stat-label">Jumlah Guru</div>
                                    <div class="ea-stat-value">{{ $statistics['total_guru'] ?? 0 }}</div>
                                    <div class="small text-muted ea-tabular-num">{{ $statistics['total_absensi'] ?? 0 }} catatan absensi</div>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="ea-stat-card d-flex align-items-center gap-3">
                                <div class="ea-stat-icon bg-primary-subtle text-primary">
                                    <i class="fas fa-user-tie" aria-hidden="true"></i>
                                </div>
                                <div>
                                    <div class="ea-stat-label">Wali Kelas Aktif</div>
                                    <div class="ea-stat-value">{{ $statistics['total_guru_aktif'] ?? 0 }}</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="mt-4 pt-3 border-top d-flex flex-wrap gap-2">
                        @if(!$tahunAjaran->is_active)
                        <form action="{{ route('admin.tahun-ajaran.activate', $tahunAjaran->id) }}" method="POST" class="d-inline">
                            @csrf
                            <button type="submit" class="btn btn-success" onclick="return confirm('Yakin ingin mengaktifkan tahun ajaran ini?')">
                                <i class="fas fa-check me-1" aria-hidden="true"></i> Aktifkan
                            </button>
                        </form>
                        @endif

                        @if($tahunAjaran->is_active && !$tahunAjaran->is_hibernated)
                        <form action="{{ route('admin.tahun-ajaran.hibernate', $tahunAjaran->id) }}" method="POST" class="d-inline">
                            @csrf
                            <button type="submit" class="btn btn-outline-secondary" onclick="return confirm('Yakin ingin menghibernasi tahun ajaran ini?')">
                                <i class="fas fa-snowflake me-1" aria-hidden="true"></i> Hibernasi
                            </button>
                        </form>
                        @endif

                        @if($tahunAjaran->is_active)
                        <a href="{{ route('admin.tahun-ajaran.migrate-teachers', $tahunAjaran->id) }}" class="btn btn-primary">
                            <i class="fas fa-exchange-alt me-1" aria-hidden="true"></i> Migrasi Guru
                        </a>
                        @endif

                        @if($previousYear)
                        <a href="{{ route('admin.tahun-ajaran.migration-report', $tahunAjaran->id) }}" class="btn btn-outline-info">
                            <i class="fas fa-file-alt me-1" aria-hidden="true"></i> Laporan Migrasi
                        </a>
                        @endif

                        @if(!$tahunAjaran->is_active)
                        <form action="{{ route('admin.tahun-ajaran.destroy', $tahunAjaran->id) }}" method="POST" class="d-inline">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-outline-danger" onclick="return confirm('Yakin ingin menghapus tahun ajaran ini?')">
                                <i class="fas fa-trash me-1" aria-hidden="true"></i> Hapus
                            </button>
                        </form>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h3 class="h6 mb-0 fw-bold">Daftar Kelas</h3>
                    <span class="badge bg-secondary-subtle text-secondary-emphasis ea-tabular-num">{{ $tahunAjaran->kelas->count() }} kelas</span>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Kelas</th>
                                    <th>Tingkat / Jurusan</th>
                                    <th>Wali Kelas Aktif</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($tahunAjaran->kelas as $kelas)
                                    @php
                                        $activeWali = $kelas->activeWaliKelasAssignment->first()?->guru;
                                    @endphp
                                    <tr>
                                        <td class="fw-semibold">{{ $kelas->nama_kelas }}</td>
                                        <td class="text-muted">{{ $kelas->tingkat }}{{ $kelas->jurusan ? ' · ' . $kelas->jurusan : '' }}</td>
                                        <td>{{ $activeWali?->nama ?? '-' }}</td>
                                        <td>
                                            @if($kelas->is_hibernated)
                                                <span class="badge bg-warning-subtle text-warning-emphasis">Hibernasi</span>
                                            @else
                                                <span class="badge bg-success-subtle text-success-emphasis">Aktif</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-center text-muted py-4">Belum ada data kelas pada tahun ajaran ini.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h3 class="h6 mb-0 fw-bold">Penugasan Wali Kelas</h3>
                    <span class="badge bg-secondary-subtle text-secondary-emphasis ea-tabular-num">{{ $tahunAjaran->waliKelasAssignments->count() }} penugasan</span>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Guru</th>
                                    <th>Kelas</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($tahunAjaran->waliKelasAssignments as $assignment)
                                    <tr>
                                        <td>
                                            <div class="fw-semibold">{{ $assignment->guru?->nama ?? '-' }}</div>
                                            @if($assignment->guru?->nip)
                                                <code class="small">{{ $assignment->guru->nip }}</code>
                                            @endif
                                        </td>
                                        <td>{{ $assignment->kelas?->nama_kelas ?? '-' }}</td>
                                        <td>
                                            @if($assignment->is_hibernated)
                                                <span class="badge bg-warning-subtle text-warning-emphasis">Hibernasi</span>
                                            @elseif($assignment->is_active)
                                                <span class="badge bg-success-subtle text-success-emphasis">Aktif</span>
                                            @else
                                                <span class="badge bg-secondary-subtle text-secondary-emphasis">Tidak Aktif</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="3" class="text-center text-muted py-4">Belum ada penugasan wali kelas pada tahun ajaran ini.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
