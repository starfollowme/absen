<!DOCTYPE html>
<html lang="id">
<head>
    @include('partials.theme-head')
    <title>@yield('title', 'Portal Guru') — e-Absen Sebelas</title>
    @stack('styles')
</head>
<body>
    <div id="eaTopLoader" class="ea-top-loader" aria-hidden="true"></div>
    <a href="#main-content" class="ea-skip-link">Lewati ke konten utama</a>

    @php
        $guruUser = Auth::guard('guru')->user();
        $guruName = $guruUser?->nama ?? $guruUser?->name ?? 'Guru';
        $guruInitials = strtoupper(mb_substr($guruName, 0, 2));
    @endphp

    <header class="ea-portal-nav">
        <div class="ea-portal-container d-flex align-items-center justify-content-between py-2" style="min-height: 64px;">
            <a href="{{ route('guru.dashboard') }}" class="d-flex align-items-center gap-2 text-decoration-none">
                <img src="{{ asset('img/logo11.png') }}" alt="Logo SMK Negeri 11 Bandung" width="36" height="36" class="rounded-2 object-fit-contain">
                <div>
                    <div class="fw-bold text-body lh-sm" style="font-size: 0.95rem;">e-Absen Sebelas</div>
                    <div class="text-muted" style="font-size: 0.72rem;">Portal Guru</div>
                </div>
            </a>

            <nav class="d-none d-md-flex align-items-center gap-1" aria-label="Menu Guru">
                <a href="{{ route('guru.dashboard') }}" class="ea-portal-link {{ request()->routeIs('guru.dashboard') ? 'active' : '' }}" @if(request()->routeIs('guru.dashboard')) aria-current="page" @endif>
                    <i class="fas fa-home" aria-hidden="true"></i> Beranda
                </a>
                <a href="{{ route('guru.attendance.index') }}" class="ea-portal-link {{ request()->routeIs('guru.attendance.*') ? 'active' : '' }}" @if(request()->routeIs('guru.attendance.*')) aria-current="page" @endif>
                    <i class="fas fa-clipboard-check" aria-hidden="true"></i> Input Absen
                </a>
                <a href="{{ route('guru.riwayat.index') }}" class="ea-portal-link {{ request()->routeIs('guru.riwayat.*') ? 'active' : '' }}" @if(request()->routeIs('guru.riwayat.*')) aria-current="page" @endif>
                    <i class="fas fa-history" aria-hidden="true"></i> Riwayat
                </a>
                <a href="{{ route('guru.profile.index') }}" class="ea-portal-link {{ request()->routeIs('guru.profile.*') ? 'active' : '' }}" @if(request()->routeIs('guru.profile.*')) aria-current="page" @endif>
                    <i class="fas fa-user" aria-hidden="true"></i> Profil
                </a>
            </nav>

            <div class="d-flex align-items-center gap-2">
                @include('partials.theme-toggle')
                <div class="dropdown">
                    <button type="button" class="btn btn-outline-secondary btn-sm dropdown-toggle d-flex align-items-center gap-2" data-bs-toggle="dropdown" aria-expanded="false">
                        <span class="ea-avatar-circle" style="width: 26px; height: 26px; font-size: 0.7rem;">{{ $guruInitials }}</span>
                        <span class="d-none d-sm-inline text-truncate" style="max-width: 140px;">{{ $guruName }}</span>
                    </button>
                <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                    @if($guruUser?->is_wali_kelas)
                        <li>
                            <a class="dropdown-item" href="{{ route('walikelas.kelas.dashboard') }}">
                                <i class="fas fa-chalkboard me-2 text-primary" aria-hidden="true"></i>Dashboard Wali Kelas
                            </a>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                    @endif
                    <li>
                        <a class="dropdown-item" href="{{ route('guru.profile.index') }}">
                            <i class="fas fa-user me-2" aria-hidden="true"></i>Profil Saya
                        </a>
                    </li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <form action="{{ route('logout') }}" method="POST">
                            @csrf
                            <button type="submit" class="dropdown-item text-danger">
                                <i class="fas fa-sign-out-alt me-2" aria-hidden="true"></i>Logout
                            </button>
                        </form>
                    </li>
                </ul>
                </div>
            </div>
        </div>
    </header>

    <main class="ea-portal-main fade-in" id="main-content" tabindex="-1">
        @yield('content')
    </main>

    <nav class="ea-bottom-nav" aria-label="Navigasi Bawah Guru">
        <a href="{{ route('guru.dashboard') }}" class="ea-bottom-nav-item {{ request()->routeIs('guru.dashboard') ? 'active' : '' }}" @if(request()->routeIs('guru.dashboard')) aria-current="page" @endif>
            <i class="fas fa-home" aria-hidden="true"></i>
            <span>Beranda</span>
        </a>
        <a href="{{ route('guru.attendance.index') }}" class="ea-bottom-nav-item {{ request()->routeIs('guru.attendance.*') ? 'active' : '' }}" @if(request()->routeIs('guru.attendance.*')) aria-current="page" @endif>
            <i class="fas fa-clipboard-check" aria-hidden="true"></i>
            <span>Absen</span>
        </a>
        <a href="{{ route('guru.riwayat.index') }}" class="ea-bottom-nav-item {{ request()->routeIs('guru.riwayat.*') ? 'active' : '' }}" @if(request()->routeIs('guru.riwayat.*')) aria-current="page" @endif>
            <i class="fas fa-history" aria-hidden="true"></i>
            <span>Riwayat</span>
        </a>
        <a href="{{ route('guru.profile.index') }}" class="ea-bottom-nav-item {{ request()->routeIs('guru.profile.*') ? 'active' : '' }}" @if(request()->routeIs('guru.profile.*')) aria-current="page" @endif>
            <i class="fas fa-user" aria-hidden="true"></i>
            <span>Profil</span>
        </a>
    </nav>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    @include('partials.app-scripts')
    @stack('scripts')
</body>
</html>
