@extends('layout.admin')

@section('title', 'Manajemen Tahun Ajaran')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Daftar Tahun Ajaran</h3>
                    <div class="card-tools">
                        <a href="{{ route('admin.tahun-ajaran.create') }}" class="btn btn-primary btn-sm">
                            <i class="fas fa-plus"></i> Tambah Tahun Ajaran
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    @if(session('success'))
                    <div class="alert alert-success alert-dismissible">
                        <button type="button" class="close" data-dismiss="alert" aria-hidden="true">×</button>
                        <h5><i class="icon fas fa-check"></i> Sukses!</h5>
                        {{ session('success') }}
                    </div>
                    @endif

                    @if(session('error'))
                    <div class="alert alert-danger alert-dismissible">
                        <button type="button" class="close" data-dismiss="alert" aria-hidden="true">×</button>
                        <h5><i class="icon fas fa-ban"></i> Error!</h5>
                        {{ session('error') }}
                    </div>
                    @endif

                    <div class="mb-3">
                        <form action="{{ route('admin.tahun-ajaran.index') }}" method="GET" class="form-inline">
                            <div class="form-group mr-2">
                                <select name="status" class="form-control">
                                    <option value="">Semua Status</option>
                                    <option value="active" {{ request('status') == 'active' ? 'selected' : '' }}>Aktif</option>
                                    <option value="inactive" {{ request('status') == 'inactive' ? 'selected' : '' }}>Tidak Aktif</option>
                                </select>
                            </div>
                            <button type="submit" class="btn btn-primary">Filter</button>
                        </form>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-bordered table-hover">
                            <thead>
                                <tr>
                                    <th width="5%">No</th>
                                    <th>Tahun Ajaran</th>
                                    <th>Deskripsi</th>
                                    <th>Status</th>
                                    <th width="25%">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($tahunAjaranList as $index => $tahunAjaran)
                                <tr>
                                    <td>{{ $tahunAjaranList->firstItem() + $index }}</td>
                                    <td>{{ $tahunAjaran->nama_tahun }}</td>
                                    <td>{{ $tahunAjaran->deskripsi ?: '-' }}</td>
                                    <td>
                                        @if($tahunAjaran->is_active)
                                        <span class="badge badge-success">Aktif</span>
                                        @else
                                        <span class="badge badge-secondary">Tidak Aktif</span>
                                        @endif

                                        @if($tahunAjaran->is_hibernated)
                                        <span class="badge badge-warning">Hibernasi</span>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="btn-group">
                                            <a href="{{ route('admin.tahun-ajaran.show', $tahunAjaran->id) }}" class="btn btn-info btn-sm">
                                                <i class="fas fa-eye"></i> Detail
                                            </a>

                                            <a href="{{ route('admin.tahun-ajaran.edit', $tahunAjaran->id) }}" class="btn btn-warning btn-sm">
                                                <i class="fas fa-edit"></i> Edit
                                            </a>

                                            @if(!$tahunAjaran->is_active)
                                            <form action="{{ route('admin.tahun-ajaran.activate', $tahunAjaran->id) }}" method="POST" style="display: inline;">
                                                @csrf
                                                <button type="submit" class="btn btn-success btn-sm" onclick="return confirm('Yakin ingin mengaktifkan tahun ajaran ini?')">
                                                    <i class="fas fa-check"></i> Aktifkan
                                                </button>
                                            </form>
                                            @endif

                                            @if($tahunAjaran->is_active && !$tahunAjaran->is_hibernated)
                                            <form action="{{ route('admin.tahun-ajaran.hibernate', $tahunAjaran->id) }}" method="POST" style="display: inline;">
                                                @csrf
                                                <button type="submit" class="btn btn-secondary btn-sm" onclick="return confirm('Yakin ingin menghibernasi tahun ajaran ini?')">
                                                    <i class="fas fa-snowflake"></i> Hibernasi
                                                </button>
                                            </form>
                                            @endif

                                            @if(!$tahunAjaran->is_active)
                                            <form action="{{ route('admin.tahun-ajaran.destroy', $tahunAjaran->id) }}" method="POST" style="display: inline;">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Yakin ingin menghapus tahun ajaran ini?')">
                                                    <i class="fas fa-trash"></i> Hapus
                                                </button>
                                            </form>
                                            @endif

                                            @if($tahunAjaran->is_active)
                                            <a href="{{ route('admin.tahun-ajaran.migrate-teachers', $tahunAjaran->id) }}" class="btn btn-primary btn-sm">
                                                <i class="fas fa-exchange-alt"></i> Migrasi Guru
                                            </a>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="5" class="text-center">Tidak ada data tahun ajaran</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-3">
                        {{ $tahunAjaranList->links() }}
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
