@extends('layout.admin')

@section('title', 'Manajemen Guru')

@section('content')
<div class="container-fluid px-0">
    <div class="ea-page-header">
        <div>
            <h2 class="ea-page-title">Manajemen Guru &amp; Staf</h2>
            <p class="ea-page-subtitle">
                @if($currentAcademicYear)
                    Tahun Ajaran: <strong>{{ $currentAcademicYear->nama_tahun }}</strong>
                @else
                    Kelola data akun guru dan penugasan wali kelas
                @endif
            </p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('admin.guru.import.form') }}" class="btn btn-outline-success">
                <i class="fas fa-file-import me-2" aria-hidden="true"></i>Import Excel
            </a>
            <a href="{{ route('admin.guru.create') }}" class="btn btn-primary">
                <i class="fas fa-plus me-2" aria-hidden="true"></i>Tambah Guru
            </a>
        </div>
    </div>

    @include('partials.alerts')

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h3 class="h6 mb-0 fw-bold">Daftar Guru &amp; Wali Kelas</h3>
            <span class="badge bg-secondary-subtle text-secondary-emphasis ea-tabular-num">
                {{ $guru->total() }} guru
            </span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Nama</th>
                            <th>Email</th>
                            <th class="text-center">NIP</th>
                            <th class="text-center">Role</th>
                            @if($currentAcademicYear)
                                <th class="text-center">Kelas Diampu</th>
                            @endif
                            <th class="text-center" style="width: 130px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($guru as $g)
                            <tr>
                                <td class="fw-semibold">{{ $g->nama }}</td>
                                <td class="text-muted">{{ $g->email }}</td>
                                <td class="text-center"><code>{{ $g->nip }}</code></td>
                                <td class="text-center">
                                    <span class="badge {{ $g->is_wali_kelas ? 'bg-primary-subtle text-primary-emphasis' : 'bg-secondary-subtle text-secondary-emphasis' }}">
                                        {{ $g->is_wali_kelas ? 'Wali Kelas' : 'Guru' }}
                                    </span>
                                </td>
                                @if($currentAcademicYear)
                                    <td class="text-center">
                                        @php($assignments = $g->activeWaliKelasAssignments ?? collect())
                                        @if($assignments->count() > 0)
                                            <div class="d-flex flex-wrap justify-content-center gap-1 mb-1">
                                                @foreach($assignments as $assignment)
                                                    <span class="badge bg-info-subtle text-info-emphasis">{{ $assignment->kelas->nama_kelas }}</span>
                                                @endforeach
                                            </div>
                                            <small class="text-muted ea-tabular-num">{{ $assignments->count() }}/{{ \App\Models\WaliKelasAssignment::MAX_CLASSES_PER_TEACHER }} kelas</small>
                                        @else
                                            <span class="text-muted small">Tidak ada kelas</span>
                                        @endif
                                    </td>
                                @endif
                                <td class="text-center">
                                    <div class="d-inline-flex gap-1">
                                        <a href="{{ route('admin.guru.edit', $g->id) }}" class="btn btn-outline-warning btn-sm" data-bs-toggle="tooltip" title="Edit Data" aria-label="Edit {{ $g->nama }}">
                                            <i class="fas fa-pencil-alt" aria-hidden="true"></i>
                                        </a>
                                        <form action="{{ route('admin.guru.destroy', $g->id) }}" method="POST" class="d-inline" id="delete-form-{{ $g->id }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="button" class="btn btn-outline-danger btn-sm" onclick="deleteConfirm('{{ $g->id }}')" data-bs-toggle="tooltip" title="Hapus Data" aria-label="Hapus {{ $g->nama }}">
                                                <i class="fas fa-trash-alt" aria-hidden="true"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $currentAcademicYear ? '6' : '5' }}">
                                    <div class="ea-empty-state">
                                        <div class="ea-empty-state-icon">
                                            <i class="fas fa-chalkboard-teacher" aria-hidden="true"></i>
                                        </div>
                                        <div class="fw-semibold text-dark mb-1">Belum ada data guru</div>
                                        <p class="small mb-3">Tambahkan guru secara manual atau import data dari Excel.</p>
                                        <div class="d-flex gap-2 justify-content-center">
                                            <a href="{{ route('admin.guru.create') }}" class="btn btn-primary btn-sm">Tambah Guru Pertama</a>
                                            <a href="{{ route('admin.guru.import.form') }}" class="btn btn-outline-success btn-sm">Import Excel</a>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if ($guru->hasPages())
            <div class="card-footer d-flex justify-content-center">
                {{ $guru->links() }}
            </div>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(function (el) {
            new bootstrap.Tooltip(el);
        });
    });

    function deleteConfirm(id) {
        Swal.fire({
            title: 'Hapus data guru?',
            text: 'Data yang dihapus tidak dapat dikembalikan.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#DC2626',
            cancelButtonColor: '#64748B',
            confirmButtonText: 'Ya, hapus',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                document.getElementById('delete-form-' + id).submit();
            }
        });
    }
</script>
@endpush
