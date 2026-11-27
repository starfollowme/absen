@extends('layout.walikelas')
@section('title', 'Tidak Ada Kelas')

@section('content')
<div class="container-fluid">
    <div class="row justify-content-center">
        <div class="col-lg-6">
            <div class="card">
                <div class="card-body text-center py-5">
                    <div class="mb-4">
                        <i class="fas fa-school fa-4x text-muted"></i>
                    </div>
                    <h4 class="mb-3">Anda Belum Memiliki Kelas</h4>
                    <p class="text-muted mb-4">
                        Sepertinya Anda belum ditugaskan sebagai wali kelas untuk kelas manapun. 
                        Silakan hubungi administrator untuk mendapatkan akses ke kelas.
                    </p>
                    <div>
                        <a href="{{ route('walikelas.dashboard') }}" class="btn btn-primary">
                            <i class="fas fa-home me-1"></i> Kembali ke Dashboard
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection