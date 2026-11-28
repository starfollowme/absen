<!DOCTYPE html>
<html lang="id">
<head>
    @include('partials.theme-head')
    <title>Masuk — e-Absen Sebelas</title>
    <style>
        .ea-auth-wrapper {
            position: relative;
            min-height: 100vh;
            background:
                radial-gradient(circle at 15% 15%, rgba(37, 99, 235, 0.10), transparent 45%),
                radial-gradient(circle at 85% 85%, rgba(2, 132, 199, 0.09), transparent 45%),
                var(--ea-bg);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px 16px;
        }

        .ea-auth-card {
            width: 100%;
            max-width: 920px;
            background: var(--ea-surface);
            border: 1px solid var(--ea-border);
            border-radius: 20px;
            box-shadow: var(--ea-shadow-md);
            overflow: hidden;
        }

        .ea-auth-aside {
            background: linear-gradient(160deg, #0F172A 0%, #1E3A8A 100%);
            color: #FFFFFF;
            padding: 40px 36px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            position: relative;
        }

        .ea-auth-logo-box {
            width: 56px;
            height: 56px;
            border-radius: 14px;
            background: rgba(255, 255, 255, 0.96);
            padding: 6px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 6px 18px rgba(0, 0, 0, 0.18);
        }

        .ea-auth-feature {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            font-size: 0.875rem;
            color: #CBD5E1;
        }

        .ea-auth-feature-icon {
            width: 30px;
            height: 30px;
            border-radius: 8px;
            background: rgba(255, 255, 255, 0.12);
            color: #93C5FD;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .ea-auth-form-pane {
            padding: 40px 36px;
        }

        @media (max-width: 767.98px) {
            .ea-auth-aside {
                padding: 28px 24px;
            }
            .ea-auth-form-pane {
                padding: 28px 24px;
            }
        }
    </style>
</head>
<body>
    <div id="eaTopLoader" class="ea-top-loader" aria-hidden="true"></div>
    <main class="ea-auth-wrapper">
        <div class="position-absolute top-0 end-0 p-3" style="z-index: 20;">
            @include('partials.theme-toggle')
        </div>
        <div class="ea-auth-card fade-in">
            <div class="row g-0">
                <div class="col-md-5 ea-auth-aside">
                    <div>
                        <div class="d-flex align-items-center gap-3 mb-4">
                            <div class="ea-auth-logo-box">
                                <img src="{{ asset('img/logo11.png') }}" alt="Logo SMK Negeri 11 Bandung" class="img-fluid">
                            </div>
                            <div>
                                <div class="fw-bold fs-5 lh-sm">e-Absen Sebelas</div>
                                <div class="small text-info-emphasis" style="color: #93C5FD !important;">SMK Negeri 11 Bandung</div>
                            </div>
                        </div>

                        <h1 class="h4 fw-bold mb-2">Portal Absensi Sekolah Terpadu</h1>
                        <p class="small mb-4" style="color: #CBD5E1;">
                            Satu akses masuk untuk Admin, Guru, Wali Kelas, dan Murid dalam memantau kehadiran harian secara real-time.
                        </p>

                        <div class="d-none d-md-flex flex-column gap-3 mt-4">
                            <div class="ea-auth-feature">
                                <span class="ea-auth-feature-icon"><i class="fas fa-shield-alt" aria-hidden="true"></i></span>
                                <span>Login aman otomatis mendeteksi peran Admin, Guru, atau Murid.</span>
                            </div>
                            <div class="ea-auth-feature">
                                <span class="ea-auth-feature-icon"><i class="fas fa-chart-line" aria-hidden="true"></i></span>
                                <span>Rekap kehadiran dan ekspor laporan kelas lebih cepat.</span>
                            </div>
                        </div>
                    </div>

                    <div class="d-none d-md-block pt-4 mt-4 border-top border-white border-opacity-10 small" style="color: #94A3B8;">
                        &copy; {{ date('Y') }} SMK Negeri 11 Bandung
                    </div>
                </div>

                <div class="col-md-7 ea-auth-form-pane">
                    <div class="mb-4">
                        <span class="badge bg-primary-subtle text-primary-emphasis mb-2">
                            <i class="fas fa-lock me-1" aria-hidden="true"></i> Autentikasi Akun
                        </span>
                        <h2 class="h4 fw-bold mb-1">Masuk ke Akun Anda</h2>
                        <p class="text-muted small mb-0">Gunakan <strong>NIP</strong> (Admin/Guru) atau <strong>NIS</strong> (Murid) untuk melanjutkan.</p>
                    </div>

                    @if ($errors->any())
                        <div class="alert alert-danger d-flex align-items-start gap-2" role="alert" tabindex="-1" id="login-error-summary">
                            <i class="fas fa-exclamation-circle mt-1" aria-hidden="true"></i>
                            <div>
                                <div class="fw-semibold small">Login gagal</div>
                                <ul class="mb-0 small ps-3">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('login.post') }}" novalidate>
                        @csrf

                        <div class="mb-3">
                            <label for="nip" class="form-label">NIP / NIS</label>
                            <div class="input-group">
                                <span class="input-group-text bg-body-tertiary text-muted border-end-0">
                                    <i class="fas fa-id-card" aria-hidden="true"></i>
                                </span>
                                <input
                                    id="nip"
                                    type="text"
                                    name="nip"
                                    value="{{ old('nip') }}"
                                    class="form-control border-start-0 ea-tabular @error('nip') is-invalid @enderror"
                                    placeholder="Contoh: 19800101... atau 230651..."
                                    autocomplete="username"
                                    required
                                    autofocus
                                >
                                @error('nip')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="password" class="form-label">Password</label>
                            <div class="input-group">
                                <span class="input-group-text bg-body-tertiary text-muted border-end-0">
                                    <i class="fas fa-key" aria-hidden="true"></i>
                                </span>
                                <input
                                    id="password"
                                    type="password"
                                    name="password"
                                    class="form-control border-start-0 border-end-0 @error('password') is-invalid @enderror"
                                    placeholder="Masukkan password"
                                    autocomplete="current-password"
                                    required
                                >
                                <button
                                    type="button"
                                    class="btn btn-outline-secondary border-start-0"
                                    id="togglePasswordBtn"
                                    aria-label="Tampilkan password"
                                    aria-pressed="false"
                                >
                                    <i class="far fa-eye" id="togglePasswordIcon" aria-hidden="true"></i>
                                </button>
                                @error('password')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="remember" id="remember" {{ old('remember') ? 'checked' : '' }}>
                                <label class="form-check-label small text-muted" for="remember">
                                    Ingat sesi saya
                                </label>
                            </div>
                        </div>

                        <div class="d-grid">
                            <button type="submit" class="btn btn-primary py-2" data-loading-text="Memverifikasi...">
                                <i class="fas fa-sign-in-alt me-2" aria-hidden="true"></i>Masuk Sekarang
                            </button>
                        </div>

                        <div class="text-center mt-4 d-md-none">
                            <small class="text-muted">&copy; {{ date('Y') }} SMK Negeri 11 Bandung</small>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const toggleBtn = document.getElementById('togglePasswordBtn');
            const passwordInput = document.getElementById('password');
            const toggleIcon = document.getElementById('togglePasswordIcon');

            if (toggleBtn && passwordInput && toggleIcon) {
                toggleBtn.addEventListener('click', function() {
                    const isHidden = passwordInput.type === 'password';
                    passwordInput.type = isHidden ? 'text' : 'password';
                    toggleBtn.setAttribute('aria-pressed', isHidden ? 'true' : 'false');
                    toggleBtn.setAttribute('aria-label', isHidden ? 'Sembunyikan password' : 'Tampilkan password');
                    toggleIcon.className = isHidden ? 'far fa-eye-slash' : 'far fa-eye';
                });
            }

            const errBox = document.getElementById('login-error-summary');
            if (errBox) {
                errBox.focus();
            }
        });
    </script>
    @include('partials.app-scripts')
</body>
</html>
