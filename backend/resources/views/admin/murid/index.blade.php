@extends('layout.admin')
@section('title', 'Manajemen Murid')

@section('content')
    <div class="container-fluid px-0">
        <div class="ea-page-header">
            <div>
                <h2 class="ea-page-title">Manajemen Murid</h2>
                <p class="ea-page-subtitle ea-tabular-num">
                    Total: <strong>{{ $totalMurid }}</strong> murid • Dengan Foto: <strong>{{ $muridWithPhoto }}</strong> • Tanpa Foto: <strong>{{ $muridWithoutPhoto }}</strong>
                </p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('admin.murid.export', request()->query()) }}" class="btn btn-outline-success">
                    <i class="fas fa-download me-1" aria-hidden="true"></i> Export
                </a>
                <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#importExcelModal">
                    <i class="fas fa-file-excel me-1" aria-hidden="true"></i> Import Excel
                </button>
                <a href="{{ route('admin.murid.create') }}" class="btn btn-primary">
                    <i class="fas fa-user-plus me-1" aria-hidden="true"></i> Tambah Murid
                </a>
            </div>
        </div>

        @include('partials.alerts')

        {{-- Filter & Pencarian --}}
        <div class="card mb-4">
            <div class="card-header">
                <span class="d-flex align-items-center gap-2">
                    <i class="fas fa-filter text-primary" aria-hidden="true"></i>
                    <span>Filter &amp; Pencarian</span>
                </span>
            </div>
            <div class="card-body">
                <form method="GET" action="{{ route('admin.murid.index') }}" class="row g-3">
                    <div class="col-md-3">
                        <label for="kelas_id" class="form-label">Kelas</label>
                        <select name="kelas_id" id="kelas_id" class="form-select form-select-sm">
                            <option value="">Semua Kelas</option>
                            @foreach ($kelasList as $kelas)
                                <option value="{{ $kelas->id }}" {{ request('kelas_id') == $kelas->id ? 'selected' : '' }}>
                                    {{ $kelas->nama_kelas }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label for="jurusan" class="form-label">Jurusan</label>
                        <select name="jurusan" id="jurusan" class="form-select form-select-sm">
                            <option value="">Semua Jurusan</option>
                            @foreach ($jurusanList as $jurusan)
                                <option value="{{ $jurusan }}" {{ request('jurusan') == $jurusan ? 'selected' : '' }}>
                                    {{ $jurusan }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label for="tingkat" class="form-label">Tingkat</label>
                        <select name="tingkat" id="tingkat" class="form-select form-select-sm">
                            <option value="">Semua Tingkat</option>
                            @foreach ($tingkatList as $tingkat)
                                <option value="{{ $tingkat }}" {{ request('tingkat') == $tingkat ? 'selected' : '' }}>
                                    {{ $tingkat }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label for="jenis_kelamin" class="form-label">Jenis Kelamin</label>
                        <select name="jenis_kelamin" id="jenis_kelamin" class="form-select form-select-sm">
                            <option value="">Semua</option>
                            <option value="Laki-laki" {{ request('jenis_kelamin') == 'Laki-laki' ? 'selected' : '' }}>Laki-laki</option>
                            <option value="Perempuan" {{ request('jenis_kelamin') == 'Perempuan' ? 'selected' : '' }}>Perempuan</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label for="has_photo" class="form-label">Foto</label>
                        <select name="has_photo" id="has_photo" class="form-select form-select-sm">
                            <option value="">Semua</option>
                            <option value="1" {{ request('has_photo') === '1' ? 'selected' : '' }}>Dengan Foto</option>
                            <option value="0" {{ request('has_photo') === '0' ? 'selected' : '' }}>Tanpa Foto</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label for="status" class="form-label">Status</label>
                        <select name="status" id="status" class="form-select form-select-sm">
                            <option value="">Semua Status</option>
                            <option value="aktif" {{ request('status') === 'aktif' ? 'selected' : '' }}>Aktif</option>
                            <option value="nonaktif" {{ request('status') === 'nonaktif' ? 'selected' : '' }}>Nonaktif</option>
                            <option value="lulus" {{ request('status') === 'lulus' ? 'selected' : '' }}>Lulus</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label for="per_page" class="form-label">Per Halaman</label>
                        <select name="per_page" id="per_page" class="form-select form-select-sm">
                            <option value="10" {{ request('per_page') == '10' ? 'selected' : '' }}>10</option>
                            <option value="15" {{ request('per_page') == '15' ? 'selected' : '' }}>15</option>
                            <option value="20" {{ request('per_page', '20') == '20' ? 'selected' : '' }}>20</option>
                            <option value="25" {{ request('per_page') == '25' ? 'selected' : '' }}>25</option>
                            <option value="50" {{ request('per_page') == '50' ? 'selected' : '' }}>50</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label for="search" class="form-label">Pencarian</label>
                        <input type="text" name="search" id="search" placeholder="Cari nama, NIS, atau kelas..." value="{{ request('search') }}" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-3">
                        <label for="date_from" class="form-label">Tanggal Daftar Dari</label>
                        <input type="date" name="date_from" id="date_from" value="{{ request('date_from') }}" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-3">
                        <label for="date_to" class="form-label">Sampai</label>
                        <input type="date" name="date_to" id="date_to" value="{{ request('date_to') }}" class="form-control form-control-sm">
                    </div>
                    <div class="col-12 d-flex flex-wrap align-items-center gap-2">
                        <button type="submit" class="btn btn-primary btn-sm">
                            <i class="fas fa-search me-1" aria-hidden="true"></i> Terapkan Filter
                        </button>
                        @if (request()->hasAny(['kelas_id', 'jurusan', 'tingkat', 'jenis_kelamin', 'has_photo', 'status', 'search', 'date_from', 'date_to']))
                            <a href="{{ route('admin.murid.index') }}" class="btn btn-outline-secondary btn-sm">
                                <i class="fas fa-times me-1" aria-hidden="true"></i> Reset
                            </a>
                        @endif
                        <a href="{{ route('admin.murid.index', ['has_photo' => '0'] + request()->except(['has_photo'])) }}"
                           class="btn btn-outline-warning btn-sm {{ request('has_photo') === '0' ? 'active' : '' }}">
                            <i class="fas fa-image me-1" aria-hidden="true"></i> Tanpa Foto ({{ $muridWithoutPhoto }})
                        </a>
                        <a href="{{ route('admin.murid.index', ['date_from' => now('Asia/Jakarta')->subDays(7)->format('Y-m-d')] + request()->except(['date_from', 'date_to'])) }}"
                           class="btn btn-outline-info btn-sm">
                            <i class="fas fa-calendar me-1" aria-hidden="true"></i> Minggu Ini
                        </a>
                    </div>
                </form>
            </div>
        </div>

        {{-- Tabel Data Murid --}}
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="h6 mb-0 fw-bold ea-tabular-num">Data Murid ({{ $murid->total() }} dari {{ $totalMurid }})</h3>
                <div class="btn-group" role="group">
                    <button type="button" class="btn btn-outline-secondary btn-sm dropdown-toggle" data-bs-toggle="dropdown">
                        <i class="fas fa-sort me-1" aria-hidden="true"></i>
                        Urutkan:
                        @switch(request('sort_by', 'nama'))
                            @case('nis') NIS @break
                            @case('kelas') Kelas @break
                            @case('created_at') Tanggal Daftar @break
                            @default Nama
                        @endswitch
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item {{ request('sort_by', 'nama') === 'nama' ? 'active' : '' }}" href="{{ route('admin.murid.index', ['sort_by' => 'nama', 'sort_order' => request('sort_order', 'asc')] + request()->except(['sort_by'])) }}"><i class="fas fa-user me-2" aria-hidden="true"></i> Nama</a></li>
                        <li><a class="dropdown-item {{ request('sort_by') === 'nis' ? 'active' : '' }}" href="{{ route('admin.murid.index', ['sort_by' => 'nis', 'sort_order' => request('sort_order', 'asc')] + request()->except(['sort_by'])) }}"><i class="fas fa-id-card me-2" aria-hidden="true"></i> NIS</a></li>
                        <li><a class="dropdown-item {{ request('sort_by') === 'kelas' ? 'active' : '' }}" href="{{ route('admin.murid.index', ['sort_by' => 'kelas', 'sort_order' => request('sort_order', 'asc')] + request()->except(['sort_by'])) }}"><i class="fas fa-school me-2" aria-hidden="true"></i> Kelas</a></li>
                        <li><a class="dropdown-item {{ request('sort_by') === 'created_at' ? 'active' : '' }}" href="{{ route('admin.murid.index', ['sort_by' => 'created_at', 'sort_order' => request('sort_order', 'asc')] + request()->except(['sort_by'])) }}"><i class="fas fa-calendar me-2" aria-hidden="true"></i> Tanggal Daftar</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item {{ request('sort_order', 'asc') === 'asc' ? 'active' : '' }}" href="{{ route('admin.murid.index', ['sort_order' => 'asc'] + request()->except(['sort_order'])) }}"><i class="fas fa-sort-alpha-down me-2" aria-hidden="true"></i> A–Z / Terkecil</a></li>
                        <li><a class="dropdown-item {{ request('sort_order') === 'desc' ? 'active' : '' }}" href="{{ route('admin.murid.index', ['sort_order' => 'desc'] + request()->except(['sort_order'])) }}"><i class="fas fa-sort-alpha-up me-2" aria-hidden="true"></i> Z–A / Terbesar</a></li>
                    </ul>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th style="width: 54px;">No</th>
                                <th style="width: 64px;">Foto</th>
                                <th>NIS</th>
                                <th>Nama</th>
                                <th>JK</th>
                                <th>Kelas</th>
                                <th>Jurusan</th>
                                <th>Status</th>
                                <th>Tgl Daftar</th>
                                <th class="text-center" style="width: 140px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($murid as $m)
                                <tr>
                                    <td class="text-center">{{ ($murid->currentPage() - 1) * $murid->perPage() + $loop->iteration }}</td>
                                    <td class="text-center">
                                        @if($m->gambar)
                                            <img src="{{ Storage::url($m->gambar) }}" alt="{{ $m->nama }}" class="rounded-circle object-fit-cover border" width="40" height="40" data-bs-toggle="tooltip" title="{{ $m->nama }}">
                                        @else
                                            <div class="bg-secondary-subtle text-secondary rounded-circle d-inline-flex align-items-center justify-content-center" style="width: 40px; height: 40px;" data-bs-toggle="tooltip" title="Belum ada foto">
                                                <i class="fas fa-user" aria-hidden="true"></i>
                                            </div>
                                        @endif
                                    </td>
                                    <td><code>{{ $m->nis }}</code></td>
                                    <td class="fw-semibold">{{ $m->nama }}</td>
                                    <td>
                                        @if($m->jenis_kelamin)
                                            @php $isLaki = $m->jenis_kelamin === 'Laki-laki'; @endphp
                                            <span class="badge {{ $isLaki ? 'bg-primary-subtle text-primary-emphasis' : 'bg-danger-subtle text-danger-emphasis' }}">
                                                {{ $isLaki ? 'L' : 'P' }}
                                            </span>
                                            <small class="text-muted d-block">{{ $m->jenis_kelamin }}</small>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td>
                                        <span class="badge bg-info-subtle text-info-emphasis">{{ $m->kelas?->nama_kelas ?? 'Tidak ada kelas' }}</span>
                                        @if($m->kelas?->tingkat)
                                            <small class="text-muted d-block">Tingkat {{ $m->kelas->tingkat }}</small>
                                        @endif
                                    </td>
                                    <td>
                                        <span class="badge bg-success-subtle text-success-emphasis">{{ $m->kelas?->jurusan ?? '-' }}</span>
                                    </td>
                                    <td>
                                        @php
                                            $mStatus = $m->status ?? 'aktif';
                                            $mStatusBadge = match($mStatus) {
                                                'aktif' => 'bg-success-subtle text-success-emphasis',
                                                'lulus' => 'bg-secondary-subtle text-secondary-emphasis',
                                                default => 'bg-warning-subtle text-warning-emphasis',
                                            };
                                        @endphp
                                        <span class="badge {{ $mStatusBadge }}">{{ ucfirst($mStatus) }}</span>
                                    </td>
                                    <td class="text-muted ea-tabular">
                                        @if($m->created_at)
                                            @php $createdWib = $m->created_at->copy()->setTimezone('Asia/Jakarta'); @endphp
                                            <small>{{ $createdWib->format('d/m/Y') }}</small>
                                            <br>
                                            <small>{{ $createdWib->format('H:i') }} WIB</small>
                                        @else
                                            <small>-</small>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        <div class="d-inline-flex gap-1">
                                            <a href="{{ route('admin.murid.show', $m) }}" class="btn btn-sm btn-outline-info" data-bs-toggle="tooltip" title="Lihat Detail" aria-label="Detail {{ $m->nama }}">
                                                <i class="fas fa-eye" aria-hidden="true"></i>
                                            </a>
                                            <a href="{{ route('admin.murid.edit', $m) }}" class="btn btn-sm btn-outline-warning" data-bs-toggle="tooltip" title="Edit" aria-label="Edit {{ $m->nama }}">
                                                <i class="fas fa-edit" aria-hidden="true"></i>
                                            </a>
                                            <form action="{{ route('admin.murid.destroy', $m) }}" method="POST" class="d-inline" data-confirm="Apakah Anda yakin ingin menghapus murid {{ $m->nama }} ({{ $m->nis }})? Data yang terhapus tidak dapat dikembalikan." data-confirm-title="Hapus Murid?">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger" data-bs-toggle="tooltip" title="Hapus" aria-label="Hapus {{ $m->nama }}">
                                                    <i class="fas fa-trash" aria-hidden="true"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="10">
                                        <div class="ea-empty-state">
                                            <div class="ea-empty-state-icon">
                                                <i class="fas fa-users" aria-hidden="true"></i>
                                            </div>
                                            <div class="fw-semibold text-dark mb-1">Belum ada data murid</div>
                                            <p class="small mb-2">Tambahkan data murid atau sesuaikan filter pencarian.</p>
                                            @if(request()->hasAny(['search', 'kelas_id', 'jurusan', 'tingkat']))
                                                <a href="{{ route('admin.murid.index') }}" class="btn btn-sm btn-outline-primary">
                                                    <i class="fas fa-times me-1" aria-hidden="true"></i> Reset Filter
                                                </a>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            @if ($murid->hasPages())
                <div class="card-footer d-flex justify-content-center">
                    {{ $murid->links() }}
                </div>
            @endif
        </div>
    </div>

    {{-- Modal Import Excel --}}
    <div class="modal fade" id="importExcelModal" tabindex="-1" aria-labelledby="importExcelModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold" id="importExcelModalLabel">Import Data Murid</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <ul class="nav nav-tabs" id="importTab" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active" id="format-tab" data-bs-toggle="tab" data-bs-target="#format-pane" type="button" role="tab" aria-controls="format-pane" aria-selected="true">
                                <i class="fas fa-info-circle me-1" aria-hidden="true"></i> Contoh &amp; Panduan
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="import-tab" data-bs-toggle="tab" data-bs-target="#import-pane" type="button" role="tab" aria-controls="import-pane" aria-selected="false">
                                <i class="fas fa-upload me-1" aria-hidden="true"></i> Form Import
                            </button>
                        </li>
                    </ul>
                    <div class="tab-content pt-3" id="importTabContent">
                        <div class="tab-pane fade show active" id="format-pane" role="tabpanel" aria-labelledby="format-tab" tabindex="0">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                                <div class="d-flex gap-2">
                                    <a href="{{ route('admin.murid.download-template') }}" class="btn btn-outline-primary btn-sm">
                                        <i class="fas fa-download me-1" aria-hidden="true"></i> Download Template
                                    </a>
                                    <a href="{{ route('admin.kelas.import.form') }}" class="btn btn-outline-secondary btn-sm">
                                        <i class="fas fa-school me-1" aria-hidden="true"></i> Kelola/Import Kelas
                                    </a>
                                </div>
                                <small class="text-muted">Didukung: .xlsx, .xls, .csv • Maks 4 MB</small>
                            </div>
                            <div class="row g-3">
                                <div class="col-md-7">
                                    <p class="fw-semibold small mb-2">Contoh Format Tabel:</p>
                                    <div class="table-responsive border rounded">
                                        <table class="table table-sm mb-0">
                                            <thead>
                                                <tr><th>nis</th><th>nama</th><th>kelas</th><th>jenis_kelamin</th></tr>
                                            </thead>
                                            <tbody>
                                                <tr><td>2306518551</td><td>Budi Santoso</td><td>12 RPL 1</td><td>Laki-laki</td></tr>
                                                <tr><td>2306518552</td><td>Ani Wijaya</td><td>12 TKJ 1</td><td>Perempuan</td></tr>
                                                <tr><td>2306518553</td><td>Candra Putra</td><td>10 MPLB 1</td><td>Laki-laki</td></tr>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                                <div class="col-md-5">
                                    <div class="alert alert-info mb-2">
                                        <h6 class="alert-heading fw-bold small mb-2">Syarat Kolom</h6>
                                        <ul class="mb-0 small ps-3">
                                            <li><strong>nis</strong>: wajib, 7–20 digit</li>
                                            <li><strong>nama</strong>: wajib</li>
                                            <li><strong>kelas</strong> / <strong>kelas_id</strong>: wajib</li>
                                            <li><strong>jenis_kelamin</strong>: opsional</li>
                                        </ul>
                                    </div>
                                    <div class="alert alert-warning mb-0">
                                        <h6 class="alert-heading fw-bold small mb-2">Tips</h6>
                                        <ul class="mb-0 small ps-3">
                                            <li>Pastikan nama kelas sudah terdaftar.</li>
                                            <li>Kolom <code>kelas_id</code> diprioritaskan jika ada.</li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                            <div class="mt-3">
                                <details>
                                    <summary class="mb-2 fw-semibold small">Daftar kelas tersedia (tahun ajaran aktif)</summary>
                                    <div class="d-flex flex-wrap gap-2">
                                        @foreach($kelasList->pluck('nama_kelas') as $nm)
                                            <span class="badge bg-light text-dark border">{{ $nm }}</span>
                                        @endforeach
                                    </div>
                                </details>
                            </div>
                        </div>
                        <div class="tab-pane fade" id="import-pane" role="tabpanel" aria-labelledby="import-tab" tabindex="0">
                            <form action="{{ route('admin.murid.import-excel') }}" method="POST" enctype="multipart/form-data" id="importForm">
                                @csrf
                                <div class="mb-3">
                                    <label for="excel_file" class="form-label">Pilih File Excel</label>
                                    <input type="file" class="form-control" id="excel_file" name="excel_file" accept=".xlsx,.xls,.csv" required>
                                </div>
                                <div class="mb-3">
                                    <label for="duplicate_action" class="form-label">Jika NIS sudah ada:</label>
                                    <select class="form-select" id="duplicate_action" name="duplicate_action">
                                        <option value="error">Tampilkan error (default)</option>
                                        <option value="skip">Lewati data duplikat</option>
                                        <option value="update">Perbarui data yang ada</option>
                                    </select>
                                    <div class="form-text">Pilih aksi yang diambil saat NIS duplikat terdeteksi.</div>
                                </div>
                                <div class="d-flex justify-content-end gap-2">
                                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                                    <button type="submit" class="btn btn-success" id="btnImport">
                                        <span class="spinner-border spinner-border-sm me-2 d-none" id="spinnerImport" role="status" aria-hidden="true"></span>
                                        <i class="fas fa-upload me-1" aria-hidden="true"></i> Import
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(function (el) {
            new bootstrap.Tooltip(el);
        });

        document.querySelectorAll('#kelas_id, #jurusan, #tingkat, #jenis_kelamin, #has_photo, #status, #per_page').forEach(function(select) {
            select.addEventListener('change', function() {
                this.form.submit();
            });
        });

        const searchInput = document.getElementById('search');
        if (searchInput) {
            searchInput.addEventListener('keydown', function(e) {
                if (e.key === 'Enter') {
                    this.form.submit();
                }
            });
        }

        const importForm = document.getElementById('importForm');
        if (importForm) {
            importForm.addEventListener('submit', function() {
                const btn = document.getElementById('btnImport');
                const spn = document.getElementById('spinnerImport');
                if (btn && spn) {
                    spn.classList.remove('d-none');
                    btn.setAttribute('disabled', 'disabled');
                    const icon = btn.querySelector('i');
                    if (icon) icon.classList.add('d-none');
                }
            });
        }
    });
</script>
@endpush
