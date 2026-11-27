@extends('layout.murid')

@section('title', 'Profil Saya')

@section('content')
    @php
        $displayName = $user->nama ?? $user->name ?? 'Siswa';
        $initials = strtoupper(mb_substr($displayName, 0, 2));
    @endphp

    <div class="ea-page-header">
        <div>
            <h2 class="ea-page-title">Profil Siswa</h2>
            <p class="ea-page-subtitle mb-0">Kelola informasi kontak dan keamanan akun Anda</p>
        </div>
        <a href="{{ route('murid.dashboard') }}" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left me-1" aria-hidden="true"></i> Kembali
        </a>
    </div>

    @include('partials.alerts')

    <div class="row g-4">
        <div class="col-lg-4">
            <div class="card overflow-hidden h-100">
                <div class="p-4 text-center text-white" style="background: linear-gradient(135deg, #0F172A 0%, #1E3A8A 100%);">
                    @if(!empty($user->gambar))
                        <img src="{{ Storage::url($user->gambar) }}" alt="Foto {{ $displayName }}" class="rounded-circle object-fit-cover mb-3" style="width: 96px; height: 96px; border: 3px solid rgba(255,255,255,0.28);">
                    @else
                        <div class="mx-auto mb-3 d-inline-flex align-items-center justify-content-center rounded-circle fw-bold fs-2" style="width: 96px; height: 96px; background: rgba(255,255,255,0.16); border: 2px solid rgba(255,255,255,0.28);">
                            {{ $initials }}
                        </div>
                    @endif
                    <h3 class="h5 fw-bold mb-1">{{ $displayName }}</h3>
                    <div class="small ea-tabular" style="color: #CBD5E1;">NIS: {{ $user->nis ?? '-' }}</div>
                </div>
                <div class="card-body">
                    <ul class="list-group list-group-flush">
                        <li class="list-group-item d-flex justify-content-between px-0">
                            <span class="text-muted small">Kelas</span>
                            <span class="badge bg-primary-subtle text-primary-emphasis">{{ $user->kelas?->nama_kelas ?? '-' }}</span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between px-0">
                            <span class="text-muted small">Jenis Kelamin</span>
                            <span class="small fw-medium">{{ $user->jenis_kelamin ?? '-' }}</span>
                        </li>
                    </ul>
                </div>
                <div class="card-footer">
                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit" class="btn btn-outline-danger w-100 btn-sm">
                            <i class="fas fa-sign-out-alt me-1" aria-hidden="true"></i> Logout
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">
                    <h3 class="h6 mb-0 fw-bold">Perbarui Informasi Profil</h3>
                </div>
                <div class="card-body">
                    <form action="{{ route('murid.profile.update') }}" method="POST">
                        @csrf
                        @method('PUT')

                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <label for="name" class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                                <input id="name" type="text" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $displayName) }}" required>
                                @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6">
                                <label for="email" class="form-label">Email</label>
                                <input id="email" type="email" name="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email', $user->email ?? '') }}">
                                @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6">
                                <label for="no_telp" class="form-label">No. Telepon</label>
                                <input id="no_telp" type="text" name="no_telp" class="form-control ea-tabular @error('no_telp') is-invalid @enderror" value="{{ old('no_telp', $user->no_telp ?? '') }}">
                                @error('no_telp')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6">
                                <label for="alamat" class="form-label">Alamat</label>
                                <input id="alamat" type="text" name="alamat" class="form-control @error('alamat') is-invalid @enderror" value="{{ old('alamat', $user->alamat ?? '') }}">
                                @error('alamat')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>

                        <hr class="my-4">
                        <h4 class="h6 fw-bold mb-3">Ubah Password (Opsional)</h4>

                        <div class="row g-3 mb-4">
                            <div class="col-md-4">
                                <label for="current_password" class="form-label">Password Saat Ini</label>
                                <input id="current_password" type="password" name="current_password" class="form-control @error('current_password') is-invalid @enderror" autocomplete="current-password">
                                @error('current_password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-4">
                                <label for="password" class="form-label">Password Baru</label>
                                <input id="password" type="password" name="password" class="form-control @error('password') is-invalid @enderror" autocomplete="new-password">
                                @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-4">
                                <label for="password_confirmation" class="form-label">Konfirmasi Password Baru</label>
                                <input id="password_confirmation" type="password" name="password_confirmation" class="form-control" autocomplete="new-password">
                            </div>
                        </div>

                        <div class="d-flex justify-content-end">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save me-1" aria-hidden="true"></i> Simpan Perubahan
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
