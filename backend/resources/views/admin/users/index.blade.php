@extends('layout.admin')
@section('title', 'Manajemen User')

@section('content')
    <div class="container-fluid px-0">
        <div class="ea-page-header">
            <div>
                <h2 class="ea-page-title">Manajemen User</h2>
                <p class="ea-page-subtitle">Kelola akun administrator dan peran akses sistem</p>
            </div>
            <a href="{{ route('admin.users.create') }}" class="btn btn-primary">
                <i class="fas fa-user-plus me-1" aria-hidden="true"></i> Tambah User
            </a>
        </div>

        @include('partials.alerts')

        <div class="card mb-4">
            <div class="card-body">
                <form method="GET" action="{{ route('admin.users.index') }}" class="row g-3 align-items-end">
                    <div class="col-md-3">
                        <label for="role" class="form-label">Role</label>
                        <select id="role" name="role" onchange="this.form.submit()" class="form-select">
                            <option value="">Semua Role</option>
                            @foreach ($roles as $role)
                                <option value="{{ $role->role_name }}" {{ request('role') == $role->role_name ? 'selected' : '' }}>
                                    {{ ucfirst($role->role_name) }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    @if (request('role') == 'siswa')
                        <div class="col-md-3">
                            <label for="kelas_id" class="form-label">Kelas</label>
                            <select id="kelas_id" name="kelas_id" onchange="this.form.submit()" class="form-select">
                                <option value="">Semua Kelas</option>
                                @foreach ($kelasList as $kelas)
                                    <option value="{{ $kelas->id }}" {{ request('kelas_id') == $kelas->id ? 'selected' : '' }}>
                                        {{ $kelas->nama_kelas }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    <div class="col-md-5">
                        <label for="search" class="form-label">Pencarian</label>
                        <input id="search" type="text" name="search" placeholder="Cari nama, NIS/NIP, atau email..." value="{{ request('search') }}" class="form-control">
                    </div>

                    <div class="col-md-auto d-flex gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-search me-1" aria-hidden="true"></i> Filter
                        </button>
                        @if (request()->has('role') || request()->has('kelas_id') || request()->has('search'))
                            <a href="{{ route('admin.users.index') }}" class="btn btn-outline-danger">Reset</a>
                        @endif
                    </div>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="h6 mb-0 fw-bold">Daftar User</h3>
                <span class="badge bg-secondary-subtle text-secondary-emphasis ea-tabular-num">{{ $users->total() }} user</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th style="width: 60px;">No</th>
                                <th>Nama</th>
                                <th>NIS / NIP</th>
                                <th>Email</th>
                                <th>Kelas</th>
                                <th>Role</th>
                                <th class="text-center" style="width: 110px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($users as $user)
                                @php $userName = $user->nama ?? $user->name; @endphp
                                <tr>
                                    <td>{{ ($users->currentPage() - 1) * $users->perPage() + $loop->iteration }}</td>
                                    <td class="fw-semibold">{{ $userName }}</td>
                                    <td><code>{{ $user->nip }}</code></td>
                                    <td class="text-muted">{{ $user->email }}</td>
                                    <td>
                                        @if ($user->hasRole('siswa'))
                                            {{ $user->kelas?->nama_kelas ?? '-' }}
                                        @elseif ($user->hasRole('walikelas') || $user->hasRole('wali_kelas'))
                                            {{ $user->waliKelas?->nama_kelas ?? '-' }}
                                        @else
                                            -
                                        @endif
                                    </td>
                                    <td>
                                        @if(method_exists($user, 'roleNames'))
                                            @foreach ($user->roleNames() as $role)
                                                <span class="badge bg-primary-subtle text-primary-emphasis">{{ $role }}</span>
                                            @endforeach
                                        @else
                                            <span class="badge bg-secondary-subtle text-secondary-emphasis">{{ $user->role ?? 'No Role' }}</span>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        <div class="d-inline-flex gap-1">
                                            <a href="{{ route('admin.users.edit', $user) }}" class="btn btn-sm btn-outline-warning" aria-label="Edit {{ $userName }}" title="Edit">
                                                <i class="fas fa-edit" aria-hidden="true"></i>
                                            </a>
                                            <form action="{{ route('admin.users.destroy', $user) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus user {{ $userName }}?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger" aria-label="Hapus {{ $userName }}" title="Hapus">
                                                    <i class="fas fa-trash" aria-hidden="true"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7">
                                        <div class="ea-empty-state">
                                            <div class="ea-empty-state-icon">
                                                <i class="fas fa-users" aria-hidden="true"></i>
                                            </div>
                                            <div class="fw-semibold text-dark mb-1">Belum ada data user</div>
                                            <p class="small mb-0">Tambahkan user baru untuk memberikan akses ke panel admin.</p>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            @if ($users->hasPages())
                <div class="card-footer d-flex justify-content-center">
                    {{ $users->links() }}
                </div>
            @endif
        </div>
    </div>
@endsection
