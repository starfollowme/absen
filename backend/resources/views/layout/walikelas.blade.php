<!DOCTYPE html>
<html lang="id">
<head>
    @include('partials.theme-head')
    <title>@yield('title', 'Dashboard Wali Kelas') — e-Absen Sebelas</title>
    @stack('styles')
</head>
<body>
    <a href="#main-content" class="ea-skip-link">Lewati ke konten utama</a>

    @php
        $wkUser = Auth::guard('guru')->user() ?? Auth::user();
        $wkName = $wkUser?->nama ?? $wkUser?->name ?? 'Wali Kelas';
        $wkInitials = strtoupper(mb_substr($wkName, 0, 2));
    @endphp

    <div class="ea-shell">
        <div class="ea-backdrop" id="sidebarBackdrop" aria-hidden="true"></div>

        <aside class="ea-sidebar" id="sidebar" aria-label="Navigasi Wali Kelas">
            <a href="{{ route('walikelas.kelas.dashboard') }}" class="ea-sidebar-brand">
                <img src="{{ asset('img/logo11.png') }}" alt="Logo SMK Negeri 11 Bandung">
                <div>
                    <div class="ea-sidebar-brand-title">e-Absen Sebelas</div>
                    <div class="ea-sidebar-brand-sub">Portal Wali Kelas</div>
                </div>
            </a>

            <nav class="ea-sidebar-nav">
                <div class="ea-nav-label">Menu Utama</div>
                <a class="ea-nav-link {{ request()->routeIs('walikelas.dashboard') ? 'active' : '' }}" href="{{ route('walikelas.dashboard') }}">
                    <i class="fas fa-home" aria-hidden="true"></i>
                    <span>Dashboard Guru</span>
                </a>
                <a class="ea-nav-link {{ request()->routeIs('walikelas.kelas.dashboard') ? 'active' : '' }}" href="{{ route('walikelas.kelas.dashboard') }}">
                    <i class="fas fa-chalkboard" aria-hidden="true"></i>
                    <span>Dashboard Kelas</span>
                </a>

                <div class="ea-nav-label">Manajemen Kelas</div>
                <a class="ea-nav-link {{ request()->routeIs('walikelas.kelas.students') ? 'active' : '' }}" href="{{ route('walikelas.kelas.students') }}">
                    <i class="fas fa-users" aria-hidden="true"></i>
                    <span>Daftar Murid</span>
                </a>
                <a class="ea-nav-link {{ request()->routeIs('walikelas.kelas.attendance-reports') ? 'active' : '' }}" href="{{ route('walikelas.kelas.attendance-reports') }}">
                    <i class="fas fa-chart-bar" aria-hidden="true"></i>
                    <span>Laporan Absensi</span>
                </a>
                <a class="ea-nav-link {{ request()->routeIs('walikelas.kelas.info') ? 'active' : '' }}" href="{{ route('walikelas.kelas.info') }}">
                    <i class="fas fa-info-circle" aria-hidden="true"></i>
                    <span>Info Kelas</span>
                </a>
                <a class="ea-nav-link {{ request()->routeIs('walikelas.murid.export') ? 'active' : '' }}" href="{{ route('walikelas.murid.export') }}">
                    <i class="fas fa-file-excel" aria-hidden="true"></i>
                    <span>Export Data</span>
                </a>

                <div class="ea-nav-label">Akun</div>
                <a class="ea-nav-link {{ request()->routeIs('walikelas.profile.*') ? 'active' : '' }}" href="{{ route('walikelas.profile.index') }}">
                    <i class="fas fa-user" aria-hidden="true"></i>
                    <span>Profil Saya</span>
                </a>
            </nav>

            <div class="ea-sidebar-footer">
                <div class="dropdown">
                    <button type="button" class="ea-sidebar-user-btn dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
                        <span class="ea-avatar-circle">{{ $wkInitials }}</span>
                        <span class="flex-grow-1 text-truncate">
                            <span class="d-block fw-semibold small text-white text-truncate">{{ $wkName }}</span>
                            <span class="d-block text-secondary" style="font-size: 0.72rem;">Wali Kelas</span>
                        </span>
                        <i class="fas fa-chevron-up small text-secondary" aria-hidden="true"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-dark w-100 shadow-lg">
                        <li>
                            <a class="dropdown-item" href="{{ route('walikelas.profile.index') }}">
                                <i class="fas fa-user me-2" aria-hidden="true"></i>Profil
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
        </aside>

        <div class="ea-main">
            <header class="ea-topbar">
                <div class="d-flex align-items-center gap-3">
                    <button type="button" class="ea-mobile-menu-btn" id="mobileToggle" aria-label="Buka menu navigasi" aria-controls="sidebar" aria-expanded="false">
                        <i class="fas fa-bars" aria-hidden="true"></i>
                    </button>
                    <h1 class="ea-topbar-title">@yield('title', 'Dashboard Wali Kelas')</h1>
                </div>

                <div class="d-flex align-items-center gap-3">
                    <span class="badge bg-primary-subtle text-primary-emphasis d-none d-sm-inline-flex align-items-center gap-1">
                        <i class="fas fa-chalkboard-teacher" aria-hidden="true"></i> Wali Kelas
                    </span>
                    <div class="dropdown">
                        <button class="btn btn-outline-secondary btn-sm dropdown-toggle d-flex align-items-center gap-2" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="fas fa-user-circle" aria-hidden="true"></i>
                            <span class="d-none d-sm-inline">{{ $wkName }}</span>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                            <li>
                                <a class="dropdown-item" href="{{ route('walikelas.profile.index') }}">
                                    <i class="fas fa-user me-2" aria-hidden="true"></i>Profil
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
            </header>

            <main class="ea-content fade-in" id="main-content" tabindex="-1">
                @yield('content')
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const mobileToggle = document.getElementById('mobileToggle');
            const sidebar = document.getElementById('sidebar');
            const backdrop = document.getElementById('sidebarBackdrop');

            function setSidebarOpen(open) {
                if (!sidebar || !backdrop || !mobileToggle) return;
                sidebar.classList.toggle('show', open);
                backdrop.classList.toggle('show', open);
                mobileToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            }

            if (mobileToggle) {
                mobileToggle.addEventListener('click', function() {
                    setSidebarOpen(!sidebar.classList.contains('show'));
                });
            }

            if (backdrop) {
                backdrop.addEventListener('click', function() {
                    setSidebarOpen(false);
                });
            }

            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape' && sidebar && sidebar.classList.contains('show')) {
                    setSidebarOpen(false);
                }
            });

            document.querySelectorAll('.alert-auto-dismiss').forEach(function(alertEl) {
                setTimeout(function() {
                    if (document.body.contains(alertEl)) {
                        bootstrap.Alert.getOrCreateInstance(alertEl).close();
                    }
                }, 5000);
            });
        });
    </script>
    @stack('scripts')
</body>
</html>
