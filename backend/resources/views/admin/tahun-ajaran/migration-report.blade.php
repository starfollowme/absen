@extends('layout.admin')

@section('title', 'Laporan Migrasi Tahun Ajaran')

@section('content')
<div class="container-fluid px-0">
    <div class="ea-page-header">
        <div>
            <h2 class="ea-page-title">Laporan Migrasi Tahun Ajaran</h2>
            <p class="ea-page-subtitle">
                Ringkasan transisi data dari <strong>{{ $report['from_year'] }}</strong> ke <strong>{{ $report['to_year'] }}</strong>
            </p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('admin.tahun-ajaran.show', $tahunAjaran->id) }}" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left me-1" aria-hidden="true"></i> Detail Tahun Ajaran
            </a>
            <a href="{{ route('admin.tahun-ajaran.index') }}" class="btn btn-outline-secondary">
                Daftar Tahun Ajaran
            </a>
        </div>
    </div>

    @include('partials.alerts')

    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="ea-stat-card">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <div class="ea-stat-icon bg-primary-subtle text-primary">
                        <i class="fas fa-user-tie" aria-hidden="true"></i>
                    </div>
                    <div>
                        <div class="ea-stat-label">Penugasan Wali Kelas</div>
                        <div class="ea-stat-value">{{ $report['teachers']['active_in_new_year'] ?? 0 }}</div>
                    </div>
                </div>
                <div class="small text-muted d-flex justify-content-between border-top pt-2">
                    <span>Dihibernasi ({{ $report['from_year'] }})</span>
                    <span class="fw-semibold ea-tabular-num">{{ $report['teachers']['hibernated'] ?? 0 }}</span>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="ea-stat-card">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <div class="ea-stat-icon bg-info-subtle text-info">
                        <i class="fas fa-school" aria-hidden="true"></i>
                    </div>
                    <div>
                        <div class="ea-stat-label">Kelas Aktif ({{ $report['to_year'] }})</div>
                        <div class="ea-stat-value">{{ $report['classes']['active_in_new_year'] ?? 0 }}</div>
                    </div>
                </div>
                <div class="small text-muted d-flex justify-content-between border-top pt-2">
                    <span>Dihibernasi ({{ $report['from_year'] }})</span>
                    <span class="fw-semibold ea-tabular-num">{{ $report['classes']['hibernated'] ?? 0 }}</span>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="ea-stat-card">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <div class="ea-stat-icon bg-success-subtle text-success">
                        <i class="fas fa-user-graduate" aria-hidden="true"></i>
                    </div>
                    <div>
                        <div class="ea-stat-label">Murid Aktif ({{ $report['to_year'] }})</div>
                        <div class="ea-stat-value">{{ $report['students']['active_in_new_year'] ?? 0 }}</div>
                    </div>
                </div>
                <div class="small text-muted d-flex justify-content-between border-top pt-2">
                    <span>Dihibernasi ({{ $report['from_year'] }})</span>
                    <span class="fw-semibold ea-tabular-num">{{ $report['students']['hibernated'] ?? 0 }}</span>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h3 class="h6 mb-0 fw-bold">Perbandingan Data Antar Periode</h3>
            <span class="badge bg-primary-subtle text-primary-emphasis">{{ $report['from_year'] }} &rarr; {{ $report['to_year'] }}</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Kategori Data</th>
                            <th>Dihibernasi di {{ $report['from_year'] }}</th>
                            <th>Aktif di {{ $report['to_year'] }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td class="fw-semibold">Wali Kelas</td>
                            <td class="ea-tabular-num">{{ $report['teachers']['hibernated'] ?? 0 }}</td>
                            <td class="ea-tabular-num fw-semibold text-success">{{ $report['teachers']['active_in_new_year'] ?? 0 }}</td>
                        </tr>
                        <tr>
                            <td class="fw-semibold">Kelas</td>
                            <td class="ea-tabular-num">{{ $report['classes']['hibernated'] ?? 0 }}</td>
                            <td class="ea-tabular-num fw-semibold text-success">{{ $report['classes']['active_in_new_year'] ?? 0 }}</td>
                        </tr>
                        <tr>
                            <td class="fw-semibold">Murid</td>
                            <td class="ea-tabular-num">{{ $report['students']['hibernated'] ?? 0 }}</td>
                            <td class="ea-tabular-num fw-semibold text-success">{{ $report['students']['active_in_new_year'] ?? 0 }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
