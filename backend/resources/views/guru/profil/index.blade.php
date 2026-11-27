@extends('layout.guru')

@section('title', 'Profil Saya')

@section('content')
    @php
        $guruName = $user->nama ?? $user->name ?? 'Guru';
        $guruInitials = strtoupper(mb_substr($guruName, 0, 2));
    @endphp

    <div class="row justify-content-center">
        <div class="col-lg-7">
            <div class="card overflow-hidden">
                <div class="p-4 text-center text-white" style="background: linear-gradient(135deg, #0F172A 0%, #1E3A8A 100%);">
                    <div class="mx-auto mb-3 d-inline-flex align-items-center justify-content-center rounded-circle fw-bold fs-2"
                         style="width: 84px; height: 84px; background: rgba(255,255,255,0.16); border: 2px solid rgba(255,255,255,0.28);">
                        {{ $guruInitials }}
                    </div>
                    <h2 class="h4 fw-bold mb-1">{{ $guruName }}</h2>
                    <span class="badge bg-light text-primary fw-semibold">
                        {{ $user->is_wali_kelas ? 'Wali Kelas / Guru' : 'Guru' }}
                    </span>
                </div>

                <div class="card-body p-0">
                    <ul class="list-group list-group-flush">
                        <li class="list-group-item d-flex justify-content-between align-items-center px-4 py-3">
                            <span class="text-muted small fw-semibold">NIP</span>
                            <code class="fs-6">{{ $user->nip ?? '-' }}</code>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center px-4 py-3">
                            <span class="text-muted small fw-semibold">Email</span>
                            <span class="fw-medium">{{ $user->email ?? '-' }}</span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center px-4 py-3">
                            <span class="text-muted small fw-semibold">No. Telepon</span>
                            <span class="ea-tabular">{{ $user->no_telp ?? '-' }}</span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center px-4 py-3">
                            <span class="text-muted small fw-semibold">Alamat</span>
                            <span class="text-end">{{ $user->alamat ?? '-' }}</span>
                        </li>
                    </ul>
                </div>

                <div class="card-footer d-flex justify-content-between align-items-center">
                    <a href="{{ route('guru.dashboard') }}" class="btn btn-outline-secondary btn-sm">
                        <i class="fas fa-arrow-left me-1" aria-hidden="true"></i> Kembali
                    </a>
                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit" class="btn btn-outline-danger btn-sm">
                            <i class="fas fa-sign-out-alt me-1" aria-hidden="true"></i> Logout
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
