<!DOCTYPE html>
<html lang="id">
<head>
    @include('partials.theme-head')
    <title>@yield('title', 'Admin Panel') — e-Absen Sebelas</title>
    @stack('styles')
</head>
<body>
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
                <a class="ea-nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}" href="{{ route('admin.dashboard') }}">
                    <i class="fas fa-chart-pie" aria-hidden="true"></i>
                    <span>Dashboard</span>
                </a>

                <div class="ea-nav-label">Data Master</div>
                <a class="ea-nav-link {{ request()->routeIs('admin.kelas.*') ? 'active' : '' }}" href="{{ route('admin.kelas.index') }}">
                    <i class="fas fa-school" aria-hidden="true"></i>
                    <span>Manajemen Kelas</span>
                </a>
                <a class="ea-nav-link {{ request()->routeIs('admin.guru.*') ? 'active' : '' }}" href="{{ route('admin.guru.index') }}">
                    <i class="fas fa-chalkboard-teacher" aria-hidden="true"></i>
                    <span>Manajemen Guru</span>
                </a>
                <a class="ea-nav-link {{ request()->routeIs('admin.murid.*') ? 'active' : '' }}" href="{{ route('admin.murid.index') }}">
                    <i class="fas fa-user-graduate" aria-hidden="true"></i>
                    <span>Manajemen Murid</span>
                </a>
                <a class="ea-nav-link {{ request()->routeIs('admin.users.*') ? 'active' : '' }}" href="{{ route('admin.users.index') }}">
                    <i class="fas fa-users-cog" aria-hidden="true"></i>
                    <span>Manajemen User</span>
                </a>

                <div class="ea-nav-label">Akademik &amp; Laporan</div>
                <a class="ea-nav-link {{ request()->routeIs('admin.assignments.*') ? 'active' : '' }}" href="{{ route('admin.assignments.index') }}">
                    <i class="fas fa-tasks" aria-hidden="true"></i>
                    <span>Penugasan Guru</span>
                </a>
                <a class="ea-nav-link {{ request()->routeIs('admin.tahun-ajaran.*') ? 'active' : '' }}" href="{{ route('admin.tahun-ajaran.index') }}">
                    <i class="fas fa-calendar-alt" aria-hidden="true"></i>
                    <span>Tahun Ajaran</span>
                </a>
                <a class="ea-nav-link {{ request()->routeIs('admin.laporan.*') ? 'active' : '' }}" href="{{ route('admin.laporan.index') }}">
                    <i class="fas fa-chart-line" aria-hidden="true"></i>
                    <span>Laporan Absensi</span>
                </a>
                <a class="ea-nav-link {{ request()->routeIs('admin.excel.cleaner') ? 'active' : '' }}" href="{{ route('admin.excel.cleaner') }}">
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

                <div class="d-flex align-items-center gap-3">
                    <span class="d-none d-md-inline-flex align-items-center gap-2 text-muted small">
                        <i class="far fa-calendar-alt" aria-hidden="true"></i>
                        <span>{{ \Carbon\Carbon::now('Asia/Jakarta')->isoFormat('dddd, D MMMM Y') }}</span>
                    </span>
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

            document.addEventListener('submit', function(e) {
                const form = e.target;
                if (!form || !form.matches('form[data-confirm]') || form.dataset.confirmed === 'true') {
                    return;
                }
                e.preventDefault();
                const message = form.dataset.confirm || 'Lanjutkan tindakan ini?';
                if (typeof Swal === 'undefined') {
                    if (window.confirm(message)) {
                        form.dataset.confirmed = 'true';
                        form.submit();
                    }
                    return;
                }
                Swal.fire({
                    title: form.dataset.confirmTitle || 'Konfirmasi',
                    text: message,
                    icon: form.dataset.confirmIcon || 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#DC2626',
                    cancelButtonColor: '#64748B',
                    confirmButtonText: form.dataset.confirmButton || 'Ya, hapus',
                    cancelButtonText: 'Batal'
                }).then(function(result) {
                    if (result.isConfirmed) {
                        form.dataset.confirmed = 'true';
                        form.submit();
                    }
                });
            });
        });
    </script>
    @stack('scripts')
</body>
</html>
