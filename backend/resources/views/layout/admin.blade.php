<!DOCTYPE html>
<html lang="id">
<head>
    @include('partials.theme-head')
    <title>@yield('title', 'Admin Panel') — e-Absen Sebelas</title>
    @stack('styles')
</head>
<body>
    <div id="eaTopLoader" class="ea-top-loader" aria-hidden="true"></div>
    <a href="#main-content" class="ea-skip-link">Lewati ke konten utama</a>

    @php
        $adminUser = Auth::guard('admin')->user();
        $adminName = $adminUser?->nama ?? $adminUser?->name ?? 'Admin';
        $adminInitials = strtoupper(mb_substr($adminName, 0, 2));
    @endphp

    <div class="ea-shell">
        <div class="ea-backdrop" id="sidebarBackdrop" aria-hidden="true"></div>

        <aside class="ea-sidebar" id="sidebar" aria-label="Navigasi Admin">
            <a href="{{ route('admin.dashboard') }}" class="ea-sidebar-brand">
                <img src="{{ asset('img/logo11.png') }}" alt="Logo SMK Negeri 11 Bandung">
                <div>
                    <div class="ea-sidebar-brand-title">e-Absen Sebelas</div>
                    <div class="ea-sidebar-brand-sub">Admin Panel</div>
                </div>
            </a>

            <nav class="ea-sidebar-nav">
                <div class="ea-nav-label">Ringkasan</div>
                <a class="ea-nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}" href="{{ route('admin.dashboard') }}" @if(request()->routeIs('admin.dashboard')) aria-current="page" @endif>
                    <i class="fas fa-chart-pie" aria-hidden="true"></i>
                    <span>Dashboard</span>
                </a>

                <div class="ea-nav-label">Data Master</div>
                <a class="ea-nav-link {{ request()->routeIs('admin.kelas.*') ? 'active' : '' }}" href="{{ route('admin.kelas.index') }}" @if(request()->routeIs('admin.kelas.*')) aria-current="page" @endif>
                    <i class="fas fa-school" aria-hidden="true"></i>
                    <span>Manajemen Kelas</span>
                </a>
                <a class="ea-nav-link {{ request()->routeIs('admin.guru.*') ? 'active' : '' }}" href="{{ route('admin.guru.index') }}" @if(request()->routeIs('admin.guru.*')) aria-current="page" @endif>
                    <i class="fas fa-chalkboard-teacher" aria-hidden="true"></i>
                    <span>Manajemen Guru</span>
                </a>
                <a class="ea-nav-link {{ request()->routeIs('admin.murid.*') ? 'active' : '' }}" href="{{ route('admin.murid.index') }}" @if(request()->routeIs('admin.murid.*')) aria-current="page" @endif>
                    <i class="fas fa-user-graduate" aria-hidden="true"></i>
                    <span>Manajemen Murid</span>
                </a>
                <a class="ea-nav-link {{ request()->routeIs('admin.users.*') ? 'active' : '' }}" href="{{ route('admin.users.index') }}" @if(request()->routeIs('admin.users.*')) aria-current="page" @endif>
                    <i class="fas fa-users-cog" aria-hidden="true"></i>
                    <span>Manajemen User</span>
                </a>

                <div class="ea-nav-label">Akademik &amp; Laporan</div>
                <a class="ea-nav-link {{ request()->routeIs('admin.assignments.*') ? 'active' : '' }}" href="{{ route('admin.assignments.index') }}" @if(request()->routeIs('admin.assignments.*')) aria-current="page" @endif>
                    <i class="fas fa-tasks" aria-hidden="true"></i>
                    <span>Penugasan Guru</span>
                </a>
                <a class="ea-nav-link {{ request()->routeIs('admin.tahun-ajaran.*') ? 'active' : '' }}" href="{{ route('admin.tahun-ajaran.index') }}" @if(request()->routeIs('admin.tahun-ajaran.*')) aria-current="page" @endif>
                    <i class="fas fa-calendar-alt" aria-hidden="true"></i>
                    <span>Tahun Ajaran</span>
                </a>
                <a class="ea-nav-link {{ request()->routeIs('admin.laporan.*') ? 'active' : '' }}" href="{{ route('admin.laporan.index') }}" @if(request()->routeIs('admin.laporan.*')) aria-current="page" @endif>
                    <i class="fas fa-chart-line" aria-hidden="true"></i>
                    <span>Laporan Absensi</span>
                </a>
                <a class="ea-nav-link {{ request()->routeIs('admin.excel.cleaner') ? 'active' : '' }}" href="{{ route('admin.excel.cleaner') }}" @if(request()->routeIs('admin.excel.cleaner')) aria-current="page" @endif>
                    <i class="fas fa-broom" aria-hidden="true"></i>
                    <span>Excel Cleaner</span>
                </a>
            </nav>

            @auth('admin')
            <div class="ea-sidebar-footer">
                <div class="dropdown">
                    <button type="button" class="ea-sidebar-user-btn dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
                        <span class="ea-avatar-circle">{{ $adminInitials }}</span>
                        <span class="flex-grow-1 text-truncate">
                            <span class="d-block fw-semibold small text-white text-truncate">{{ $adminName }}</span>
                            <span class="d-block text-secondary" style="font-size: 0.72rem;">Administrator</span>
                        </span>
                        <i class="fas fa-chevron-up small text-secondary" aria-hidden="true"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-dark w-100 shadow-lg">
                        <li>
                            <a class="dropdown-item" href="{{ route('admin.dashboard') }}">
                                <i class="fas fa-home me-2" aria-hidden="true"></i>Dashboard
                            </a>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="dropdown-item text-danger">
                                    <i class="fas fa-sign-out-alt me-2" aria-hidden="true"></i>Logout
                                </button>
                            </form>
                        </li>
                    </ul>
                </div>
            </div>
            @endauth
        </aside>

        <div class="ea-main">
            <header class="ea-topbar">
                <div class="d-flex align-items-center gap-3">
                    <button type="button" class="ea-mobile-menu-btn" id="mobileToggle" aria-label="Buka menu navigasi" aria-controls="sidebar" aria-expanded="false">
                        <i class="fas fa-bars" aria-hidden="true"></i>
                    </button>
                    <div>
                        <h1 class="ea-topbar-title">@yield('title', 'Admin Panel')</h1>
                    </div>
                </div>

                <div class="d-flex align-items-center gap-2 gap-sm-3">
                    <span class="d-none d-md-inline-flex align-items-center gap-2 text-muted small">
                        <i class="far fa-calendar-alt" aria-hidden="true"></i>
                        <span>{{ \Carbon\Carbon::now('Asia/Jakarta')->isoFormat('dddd, D MMMM Y') }}</span>
                    </span>
                    @include('partials.theme-toggle')
                    @auth('admin')
                    <form method="POST" action="{{ route('logout') }}" class="d-none d-sm-inline">
                        @csrf
                        <button type="submit" class="btn btn-outline-secondary btn-sm">
                            <i class="fas fa-sign-out-alt me-1" aria-hidden="true"></i> Logout
                        </button>
                    </form>
                    @endauth
                </div>
            </header>

            <main class="ea-content fade-in" id="main-content" tabindex="-1">
                @yield('content')
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1"></script>
    @include('partials.app-scripts')
    @stack('scripts')
</body>
</html>
