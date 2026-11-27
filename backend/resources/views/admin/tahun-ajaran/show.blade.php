@extends('layout.admin')

@section('title', 'Detail Tahun Ajaran')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Detail Tahun Ajaran</h3>
                    <div class="card-tools">
                        <a href="{{ route('admin.tahun-ajaran.index') }}" class="btn btn-default btn-sm">
                            <i class="fas fa-arrow-left"></i> Kembali
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <table class="table table-bordered">
                                <tr>
                                    <th width="30%">Nama Tahun Ajaran</th>
                                    <td>{{ $tahunAjaran->nama_tahun }}</td>
                                </tr>
                                <tr>
                                    <th>Tahun Mulai</th>
                                    <td>{{ $tahunAjaran->tahun_mulai }}</td>
                                </tr>
                                <tr>
                                    <th>Tahun Selesai</th>
                                    <td>{{ $tahunAjaran->tahun_selesai }}</td>
                                </tr>
                                <tr>
                                    <th>Deskripsi</th>
                                    <td>{{ $tahunAjaran->deskripsi ?: '-' }}</td>
                                </tr>
                                <tr>
                                    <th>Status</th>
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
                                </tr>
                                <tr>
                                    <th>Tanggal Dibuat</th>
                                    <td>{{ $tahunAjaran->created_at->format('d/m/Y H:i') }}</td>
                                </tr>
                                <tr>
                                    <th>Terakhir Diperbarui</th>
                                    <td>{{ $tahunAjaran->updated_at->format('d/m/Y H:i') }}</td>
                                </tr>
                            </table>
                        </div>
                        <div class="col-md-6">
                            <div class="card card-primary card-outline">
                                <div class="card-header">
                                    <h3 class="card-title">Statistik</h3>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="info-box">
                                                <span class="info-box-icon bg-info"><i class="fas fa-school"></i></span>
                                                <div class="info-box-content">
                                                    <span class="info-box-text">Jumlah Kelas</span>
                                                    <span class="info-box-number">{{ $statistics['total_kelas'] ?? 0 }}</span>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="info-box">
                                                <span class="info-box-icon bg-success"><i class="fas fa-user-graduate"></i></span>
                                                <div class="info-box-content">
                                                    <span class="info-box-text">Jumlah Murid</span>
                                                    <span class="info-box-number">{{ $statistics['total_murid'] ?? 0 }}</span>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="info-box">
                                                <span class="info-box-icon bg-warning"><i class="fas fa-chalkboard-teacher"></i></span>
                                                <div class="info-box-content">
                                                    <span class="info-box-text">Jumlah Guru</span>
                                                    <span class="info-box-number">{{ $statistics['total_guru'] ?? 0 }}</span>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="info-box">
                                                <span class="info-box-icon bg-danger"><i class="fas fa-user-tie"></i></span>
                                                <div class="info-box-content">
                                                    <span class="info-box-text">Jumlah Wali Kelas</span>
                                                    <span class="info-box-number">{{ $statistics['total_guru_aktif'] ?? 0 }}</span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="mt-4">
                        <h5>Aksi</h5>
                        <div class="btn-group">
                            <a href="{{ route('admin.tahun-ajaran.edit', $tahunAjaran->id) }}" class="btn btn-warning">
                                <i class="fas fa-edit"></i> Edit
                            </a>

                            @if(!$tahunAjaran->is_active)
                            <form action="{{ route('admin.tahun-ajaran.activate', $tahunAjaran->id) }}" method="POST" style="display: inline;">
                                @csrf
                                <button type="submit" class="btn btn-success" onclick="return confirm('Yakin ingin mengaktifkan tahun ajaran ini?')">
                                    <i class="fas fa-check"></i> Aktifkan
                                </button>
                            </form>
                            @endif

                            @if($tahunAjaran->is_active && !$tahunAjaran->is_hibernated)
                            <form action="{{ route('admin.tahun-ajaran.hibernate', $tahunAjaran->id) }}" method="POST" style="display: inline;">
                                @csrf
                                <button type="submit" class="btn btn-secondary" onclick="return confirm('Yakin ingin menghibernasi tahun ajaran ini?')">
                                    <i class="fas fa-snowflake"></i> Hibernasi
                                </button>
                            </form>
                            @endif

                            @if(!$tahunAjaran->is_active)
                            <form action="{{ route('admin.tahun-ajaran.destroy', $tahunAjaran->id) }}" method="POST" style="display: inline;">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-danger" onclick="return confirm('Yakin ingin menghapus tahun ajaran ini?')">
                                    <i class="fas fa-trash"></i> Hapus
                                </button>
                            </form>
                            @endif

                            @if($tahunAjaran->is_active)
                            <a href="{{ route('admin.tahun-ajaran.migrate-teachers', $tahunAjaran->id) }}" class="btn btn-primary">
                                <i class="fas fa-exchange-alt"></i> Migrasi Guru
                            </a>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
