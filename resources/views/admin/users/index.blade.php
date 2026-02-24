@extends('layout.admin')
@section('title', 'Manajemen User')

@section('content')
    <div class="container-fluid">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h3 class="mb-0">Manajemen User</h3>
            <a href="{{ route('admin.users.create') }}" class="btn btn-primary">
                <i class="fas fa-user-plus me-1"></i> Tambah User
            </a>
        </div>

        {{-- Flash Message --}}
        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="alert alert-danger">{{ session('error') }}</div>
        @endif

        {{-- Filter Form --}}
        <form method="GET" action="{{ route('admin.users.index') }}" class="mb-4 d-flex flex-wrap gap-2 align-items-center">

            {{-- Filter Role --}}
            <select name="role" onchange="this.form.submit()" class="form-select w-auto">
                <option value="">Semua Role</option>
                @foreach ($roles as $role)
                    <option value="{{ $role->role_name }}" {{ request('role') == $role->role_name ? 'selected' : '' }}>
                        {{ ucfirst($role->role_name) }}
                    </option>
                @endforeach
            </select>

            {{-- Filter Kelas (jika role siswa) --}}
            @if (request('role') == 'siswa')
                <select name="kelas_id" onchange="this.form.submit()" class="form-select w-auto">
                    <option value="">Semua Kelas</option>
                    @foreach ($kelasList as $kelas)
                        <option value="{{ $kelas->id }}" {{ request('kelas_id') == $kelas->id ? 'selected' : '' }}>
                            {{ $kelas->nama_kelas }}
                        </option>
                    @endforeach
                </select>
            @endif

            {{-- Search --}}
            <input type="text" name="search" placeholder="Cari nama/NIS/NIP/email" value="{{ request('search') }}"
                class="form-control w-auto">

            <button type="submit" class="btn btn-secondary">Filter</button>

            {{-- Tombol Reset --}}
            @if (request()->has('role') || request()->has('kelas_id') || request()->has('search'))
                <a href="{{ route('admin.users.index') }}" class="btn btn-outline-danger">
                    Reset
                </a>
            @endif
        </form>

        {{-- Table User --}}
        <div class="card">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-striped mb-0">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Nama</th>
                                <th>NIS/NIP</th>
                                <th>Email</th>
                                <th>Kelas</th>
                                <th>Role</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($users as $user)
                                <tr>
                                    <td>{{ ($users->currentPage() - 1) * $users->perPage() + $loop->iteration }}</td>
                                    <td>{{ $user->name }}</td>
                                    <td>{{ $user->nip }}</td>
                                    <td>{{ $user->email }}</td>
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
                                                <span class="badge text-bg-secondary">{{ $role }}</span>
                                            @endforeach
                                        @else
                                            <span class="badge text-bg-secondary">{{ $user->role ?? 'No Role' }}</span>
                                        @endif
                                    </td>
                                    <td>
                                        <a href="{{ route('admin.users.edit', $user) }}" class="btn btn-sm btn-warning">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <form action="{{ route('admin.users.destroy', $user) }}" method="POST"
                                            class="d-inline" onsubmit="return confirm('Hapus user ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-danger">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center py-4">Belum ada data user</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            @if ($users->hasPages())
                <div class="card-footer">
                    {{ $users->links() }}
                </div>
            @endif
        </div>
    </div>
@endsection