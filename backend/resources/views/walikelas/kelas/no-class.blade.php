@extends('layout.walikelas')
@section('title', 'Tidak Ada Kelas')

@section('content')
<div class="container-fluid px-0">
    <div class="row justify-content-center">
        <div class="col-lg-6">
            <div class="card">
                <div class="ea-empty-state py-5 px-4">
                    <div class="ea-empty-state-icon">
                        <i class="fas fa-school" aria-hidden="true"></i>
                    </div>
                    <h2 class="h5 fw-bold text-dark mb-2">Anda Belum Memiliki Kelas</h2>
                    <p class="small text-muted mb-4">
                        Anda belum ditugaskan sebagai wali kelas untuk kelas mana pun. Silakan hubungi administrator untuk mendapatkan akses kelas.
                    </p>
                    <a href="{{ route('walikelas.dashboard') }}" class="btn btn-primary">
                        <i class="fas fa-home me-1" aria-hidden="true"></i> Kembali ke Dashboard
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
