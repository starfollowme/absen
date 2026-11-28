@extends('layout.admin')

@section('title', 'Migrasi Guru Wali Kelas')

@section('content')
<div class="container-fluid px-0">
    <div class="ea-page-header">
        <div>
            <h2 class="ea-page-title">Migrasi Guru Wali Kelas</h2>
            <p class="ea-page-subtitle">
                Salin penugasan wali kelas dari <strong>{{ $previousYear->nama_tahun }}</strong> ke <strong>{{ $tahunAjaran->nama_tahun }}</strong>
            </p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('admin.tahun-ajaran.show', $tahunAjaran->id) }}" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left me-1" aria-hidden="true"></i> Kembali ke Detail
            </a>
            <a href="{{ route('admin.tahun-ajaran.index') }}" class="btn btn-outline-secondary">
                Daftar Tahun Ajaran
            </a>
        </div>
    </div>

    @include('partials.alerts')

    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="ea-stat-card d-flex align-items-center gap-3">
                <div class="ea-stat-icon bg-secondary-subtle text-secondary">
                    <i class="fas fa-history" aria-hidden="true"></i>
                </div>
                <div>
                    <div class="ea-stat-label">Tahun Ajaran Sumber</div>
                    <div class="fw-bold fs-5">{{ $previousYear->nama_tahun }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="ea-stat-card d-flex align-items-center gap-3">
                <div class="ea-stat-icon bg-primary-subtle text-primary">
                    <i class="fas fa-calendar-check" aria-hidden="true"></i>
                </div>
                <div>
                    <div class="ea-stat-label">Tahun Ajaran Target</div>
                    <div class="fw-bold fs-5">{{ $tahunAjaran->nama_tahun }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="ea-stat-card d-flex align-items-center gap-3">
                <div class="ea-stat-icon bg-info-subtle text-info">
                    <i class="fas fa-chalkboard-teacher" aria-hidden="true"></i>
                </div>
                <div>
                    <div class="ea-stat-label">Wali Kelas Sumber / Kelas Target</div>
                    <div class="fw-bold fs-5 ea-tabular-num">{{ $previousAssignments->count() }} guru / {{ $targetClasses->count() }} kelas</div>
                </div>
            </div>
        </div>
    </div>

    @if($targetClasses->isEmpty())
        <div class="alert alert-warning" role="alert">
            <i class="fas fa-exclamation-triangle me-2" aria-hidden="true"></i>
            Belum ada kelas terdaftar pada tahun ajaran target <strong>{{ $tahunAjaran->nama_tahun }}</strong>. Buat atau migrasikan kelas terlebih dahulu sebelum memigrasikan guru.
        </div>
    @endif

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h3 class="h6 mb-0 fw-bold">Pemetaan Wali Kelas ke Kelas Tahun {{ $tahunAjaran->nama_tahun }}</h3>
            <span class="small text-muted">Maksimal {{ \App\Models\WaliKelasAssignment::MAX_CLASSES_PER_TEACHER }} kelas aktif per guru</span>
        </div>

        @if($previousAssignments->isEmpty())
            <div class="card-body">
                <div class="ea-empty-state">
                    <div class="ea-empty-state-icon">
                        <i class="fas fa-user-tie" aria-hidden="true"></i>
                    </div>
                    <div class="fw-semibold text-dark mb-1">Tidak ada data wali kelas dari {{ $previousYear->nama_tahun }}</div>
                    <p class="small mb-0">Tidak ditemukan penugasan wali kelas aktif pada tahun ajaran sebelumnya untuk dimigrasikan.</p>
                </div>
            </div>
        @else
            <form action="{{ route('admin.tahun-ajaran.process-migrate-teachers', $tahunAjaran->id) }}" method="POST">
                @csrf
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th style="width: 24%;">Guru Wali Kelas</th>
                                    <th style="width: 22%;">Kelas di {{ $previousYear->nama_tahun }}</th>
                                    <th>Pilih Kelas Target di {{ $tahunAjaran->nama_tahun }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($previousAssignments as $guruId => $assignments)
                                    @php
                                        $guru = $assignments->first()->guru;
                                        $suggestedTargetIds = $assignments
                                            ->pluck('kelas_id')
                                            ->map(fn ($oldKelasId) => $suggestedClassMap[$oldKelasId] ?? null)
                                            ->filter()
                                            ->unique()
                                            ->values()
                                            ->all();
                                        $selectedTargetIds = old("teacher_assignments.{$loop->index}.class_ids", $suggestedTargetIds);
                                        $selectedTargetIds = is_array($selectedTargetIds) ? array_map('intval', $selectedTargetIds) : [];
                                    @endphp
                                    <tr>
                                        <td>
                                            <input type="hidden" name="teacher_assignments[{{ $loop->index }}][guru_id]" value="{{ $guru->id }}">
                                            <div class="fw-semibold">{{ $guru->nama }}</div>
                                            <code class="small">{{ $guru->nip }}</code>
                                        </td>
                                        <td>
                                            <div class="d-flex flex-wrap gap-1">
                                                @foreach($assignments as $prevAssignment)
                                                    <span class="badge bg-light text-dark border">
                                                        {{ $prevAssignment->kelas?->nama_kelas ?? '-' }}
                                                    </span>
                                                @endforeach
                                            </div>
                                        </td>
                                        <td>
                                            @if($targetClasses->isEmpty())
                                                <span class="text-muted small">Tidak ada kelas target tersedia.</span>
                                            @else
                                                <div class="d-flex flex-wrap gap-3">
                                                    @foreach($targetClasses as $targetKelas)
                                                        @php
                                                            $isChecked = in_array((int) $targetKelas->id, $selectedTargetIds, true);
                                                            $checkboxId = "teacher_{$guru->id}_kelas_{$targetKelas->id}";
                                                        @endphp
                                                        <div class="form-check">
                                                            <input class="form-check-input"
                                                                   type="checkbox"
                                                                   id="{{ $checkboxId }}"
                                                                   name="teacher_assignments[{{ $loop->parent->index }}][class_ids][]"
                                                                   value="{{ $targetKelas->id }}"
                                                                   @checked($isChecked)>
                                                            <label class="form-check-label" for="{{ $checkboxId }}">
                                                                {{ $targetKelas->nama_kelas }}
                                                                <span class="text-muted small">({{ $targetKelas->tingkat }})</span>
                                                            </label>
                                                        </div>
                                                    @endforeach
                                                </div>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="card-footer d-flex justify-content-end gap-2">
                    <a href="{{ route('admin.tahun-ajaran.show', $tahunAjaran->id) }}" class="btn btn-outline-secondary">Batal</a>
                    <button type="submit" class="btn btn-primary" {{ $targetClasses->isEmpty() ? 'disabled' : '' }}>
                        <i class="fas fa-exchange-alt me-1" aria-hidden="true"></i> Proses Migrasi Guru
                    </button>
                </div>
            </form>
        @endif
    </div>
</div>
@endsection
