<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>@yield('title', 'Dashboard Wali Kelas') - e-Absen Sebelas</title>
    
    {{-- Bootstrap CSS --}}
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    {{-- Font Awesome --}}
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    {{-- Google Fonts --}}
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --primary-color: #508eeb;
            --primary-dark: #3b7dd8;
            --sidebar-width: 250px;
            --header-height: 60px;
        }
        
        * {
            font-family: 'Inter', sans-serif;
        }
        
        body {
            background-color: #f8f9fa;
            margin: 0;
            padding: 0;
        }
        
        .main-wrapper {
            display: flex;
            min-height: 100vh;
        }
        
        .sidebar {
            width: var(--sidebar-width);
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            color: white;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
            z-index: 1000;
            box-shadow: 2px 0 10px rgba(0,0,0,0.1);
        }
        
        .sidebar-header {
            padding: 1rem;
            text-align: center;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        
        .sidebar-header h4 {
            margin: 0;
            font-weight: 600;
            font-size: 1.1rem;
        }
        
        .sidebar-header small {
            opacity: 0.8;
            font-size: 0.8rem;
        }
        
        .sidebar-menu {
            padding: 1rem 0;
        }
        
        .sidebar-menu a {
            display: block;
            padding: 0.75rem 1.5rem;
            color: rgba(255,255,255,0.9);
            text-decoration: none;
            transition: all 0.3s ease;
            border-left: 3px solid transparent;
        }
        
        .sidebar-menu a:hover,
        .sidebar-menu a.active {
            background-color: rgba(255,255,255,0.1);
            border-left-color: #fff;
            color: #fff;
        }
        
        .sidebar-menu a i {
            width: 20px;
            margin-right: 0.5rem;
        }
        
        .main-content {
            margin-left: var(--sidebar-width);
            flex: 1;
            display: flex;
            flex-direction: column;
        }
        
        .topbar {
            background: white;
            height: var(--header-height);
            border-bottom: 1px solid #dee2e6;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 1.5rem;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
        }
        
        .topbar h5 {
            margin: 0;
            color: #495057;
            font-weight: 600;
        }
        
        .user-dropdown .dropdown-toggle {
            background: none;
            border: none;
            color: #495057;
            font-weight: 500;
        }
        
        .user-dropdown .dropdown-toggle:focus {
            box-shadow: none;
        }
        
        .content-wrapper {
            flex: 1;
            padding: 1.5rem;
            overflow-y: auto;
        }
        
        .card {
            border: none;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
            border-radius: 8px;
        }
        
        .card-header {
            background-color: #f8f9fa;
            border-bottom: 1px solid #dee2e6;
            font-weight: 600;
        }
        
        .btn-primary {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
        }
        
        .btn-primary:hover {
            background-color: var(--primary-dark);
            border-color: var(--primary-dark);
        }
        
        .text-primary {
            color: var(--primary-color) !important;
        }
        
        .border-primary {
            border-color: var(--primary-color) !important;
        }
        
        .bg-primary {
            background-color: var(--primary-color) !important;
        }
        
        /* Responsive Design */
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
                transition: transform 0.3s ease;
            }
            
            .sidebar.show {
                transform: translateX(0);
            }
            
            .main-content {
                margin-left: 0;
            }
            
            .mobile-menu-btn {
                display: block !important;
            }
        }
        
        .mobile-menu-btn {
            display: none;
            background: none;
            border: none;
            font-size: 1.2rem;
            color: #495057;
        }
    </style>
    
    @stack('styles')
</head>
<body>
    <div class="main-wrapper">
        {{-- Sidebar --}}
        <div class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <h4>e-Absen Sebelas</h4>
                <small>Wali Kelas Dashboard</small>
            </div>
            
            <div class="sidebar-menu">
                <a class="{{ request()->routeIs('walikelas.dashboard') ? 'active' : '' }}" href="{{ route('walikelas.dashboard') }}">
                    <i class="fas fa-home"></i> Dashboard
                </a>
                <a class="{{ request()->routeIs('walikelas.kelas.dashboard') ? 'active' : '' }}" href="{{ route('walikelas.kelas.dashboard') }}">
                    <i class="fas fa-chalkboard"></i> Dashboard Kelas
                </a>
                <a class="{{ request()->routeIs('walikelas.kelas.students') ? 'active' : '' }}" href="{{ route('walikelas.kelas.students') }}">
                    <i class="fas fa-users"></i> Daftar Murid
                </a>
                <a class="{{ request()->routeIs('walikelas.kelas.attendance-reports') ? 'active' : '' }}" href="{{ route('walikelas.kelas.attendance-reports') }}">
                    <i class="fas fa-chart-bar"></i> Laporan Absensi
                </a>
                <a class="{{ request()->routeIs('walikelas.kelas.info') ? 'active' : '' }}" href="{{ route('walikelas.kelas.info') }}">
                    <i class="fas fa-info-circle"></i> Info Kelas
                </a>
                <a class="{{ request()->routeIs('walikelas.murid.export') ? 'active' : '' }}" href="{{ route('walikelas.murid.export') }}">
                    <i class="fas fa-file-excel"></i> Export Data
                </a>
                <a class="{{ request()->routeIs('walikelas.profile.*') ? 'active' : '' }}" href="{{ route('walikelas.profile.index') }}">
                    <i class="fas fa-user"></i> Profil
                </a>
            </div>
        </div>
        
        {{-- Main Content --}}
        <div class="main-content">
            {{-- Top Bar --}}
            <div class="topbar">
                <div class="d-flex align-items-center">
                    <button class="mobile-menu-btn me-3" onclick="toggleSidebar()">
                        <i class="fas fa-bars"></i>
                    </button>
                    <h5>@yield('title', 'Dashboard Wali Kelas')</h5>
                </div>
                
                <div class="dropdown user-dropdown">
                    <button class="dropdown-toggle" type="button" data-bs-toggle="dropdown">
                        <i class="fas fa-user-circle me-1"></i>
                        {{ auth()->user()->name }}
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="{{ route('walikelas.profile.index') }}">
                            <i class="fas fa-user me-2"></i>Profil
                        </a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <form action="{{ route('logout') }}" method="POST" class="d-inline">
                                @csrf
                                <button type="submit" class="dropdown-item text-danger">
                                    <i class="fas fa-sign-out-alt me-2"></i>Logout
                                </button>
                            </form>
                        </li>
                    </ul>
                </div>
            </div>
            
            {{-- Content --}}
            <div class="content-wrapper">
                @yield('content')
            </div>
        </div>
    </div>
    
    {{-- Bootstrap JS --}}
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            sidebar.classList.toggle('show');
        }
        
        // Close sidebar when clicking outside on mobile
        document.addEventListener('click', function(event) {
            const sidebar = document.getElementById('sidebar');
            const menuBtn = document.querySelector('.mobile-menu-btn');
            
            if (window.innerWidth <= 768) {
                if (!sidebar.contains(event.target) && !menuBtn.contains(event.target)) {
                    sidebar.classList.remove('show');
                }
            }
        });
        
        // Auto-hide alerts after 5 seconds
        setTimeout(function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(function(alert) {
                const bsAlert = new bootstrap.Alert(alert);
                bsAlert.close();
            });
        }, 5000);
    </script>
    
    @stack('scripts')
</body>
</html>