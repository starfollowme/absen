import 'package:flutter/material.dart';

import '../../services/api_service.dart';
import '../../theme/app_theme.dart';
import '../../widgets/app_logo_badge.dart';
import '../guru/dashboard_guru_screen.dart';
import '../murid/dashboard_murid_screen.dart';
import '../walikelas/dashboard_walikelas_screen.dart';
import 'role_select_screen.dart';

/// Branded cold-start splash screen showing the SMKN 11 emblem while restoring
/// persisted configuration and validating the active authentication session.
class SplashScreen extends StatefulWidget {
  final Duration minimumDisplayDuration;
  final Future<Widget> Function()? destinationResolver;

  const SplashScreen({
    super.key,
    this.minimumDisplayDuration = const Duration(milliseconds: 1100),
    this.destinationResolver,
  });

  @override
  State<SplashScreen> createState() => _SplashScreenState();
}

class _SplashScreenState extends State<SplashScreen>
    with SingleTickerProviderStateMixin {
  late final AnimationController _animController;
  late final Animation<double> _fadeAnimation;
  late final Animation<double> _scaleAnimation;
  String _statusText = 'Menyiapkan aplikasi...';

  @override
  void initState() {
    super.initState();
    _animController = AnimationController(
      vsync: this,
      duration: const Duration(milliseconds: 650),
    );
    _fadeAnimation = CurvedAnimation(
      parent: _animController,
      curve: Curves.easeOut,
    );
    _scaleAnimation = Tween<double>(begin: 0.88, end: 1.0).animate(
      CurvedAnimation(parent: _animController, curve: Curves.easeOutBack),
    );
    _animController.forward();
    _bootAndNavigate();
  }

  @override
  void dispose() {
    _animController.dispose();
    super.dispose();
  }

  Future<void> _bootAndNavigate() async {
    final stopwatch = Stopwatch()..start();

    Widget destination;
    if (widget.destinationResolver != null) {
      destination = await widget.destinationResolver!();
    } else {
      destination = await _resolveStartDestination();
    }

    final remaining = widget.minimumDisplayDuration - stopwatch.elapsed;
    if (remaining > Duration.zero) {
      await Future<void>.delayed(remaining);
    }

    if (!mounted) return;
    Navigator.of(context).pushReplacement(
      PageRouteBuilder<void>(
        transitionDuration: const Duration(milliseconds: 350),
        pageBuilder: (_, __, ___) => destination,
        transitionsBuilder: (_, animation, __, child) =>
            FadeTransition(opacity: animation, child: child),
      ),
    );
  }

  Future<Widget> _resolveStartDestination() async {
    final api = ApiService();
    await api.init();

    if (mounted) {
      setState(() => _statusText = 'Memeriksa sesi akun...');
    }

    final token = await api.getToken();
    if (token == null || token.isEmpty) {
      return const RoleSelectScreen();
    }

    final profileRes = await api.getCurrentUser();
    String role = '';
    if (profileRes['success'] == true) {
      role = (profileRes['role'] ??
              (profileRes['user'] is Map ? profileRes['user']['role'] : null) ??
              await api.getUserType() ??
              '')
          .toString()
          .toLowerCase();
    } else if (profileRes['status_code'] != 401) {
      role = ((await api.getUserType()) ?? '').toLowerCase();
    }

    return switch (role) {
      'murid' || 'siswa' => const DashboardMuridScreen(),
      'walikelas' => const DashboardWalikelasScreen(),
      'guru' || 'admin' => const DashboardGuruScreen(),
      _ => const RoleSelectScreen(),
    };
  }

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final bgColors = isDark
        ? [const Color(0xFF0F172A), const Color(0xFF1E293B)]
        : [const Color(0xFFEFF6FF), const Color(0xFFF8FAFC)];

    return Scaffold(
      body: Container(
        width: double.infinity,
        decoration: BoxDecoration(
          gradient: LinearGradient(
            colors: bgColors,
            begin: Alignment.topCenter,
            end: Alignment.bottomCenter,
          ),
        ),
        child: SafeArea(
          child: Padding(
            padding: const EdgeInsets.symmetric(horizontal: 32, vertical: 24),
            child: Column(
              children: [
                const Spacer(flex: 2),
                FadeTransition(
                  opacity: _fadeAnimation,
                  child: ScaleTransition(
                    scale: _scaleAnimation,
                    child: Column(
                      children: [
                        const AppLogoBadge(
                          size: 118,
                          padding: 16,
                          borderRadius: 28,
                        ),
                        const SizedBox(height: 24),
                        Text(
                          'e-Absen Sebelas',
                          style: Theme.of(context)
                              .textTheme
                              .headlineMedium
                              ?.copyWith(
                                fontWeight: FontWeight.w800,
                                color: isDark
                                    ? Colors.white
                                    : const Color(0xFF1E3A8A),
                              ),
                          textAlign: TextAlign.center,
                        ),
                        const SizedBox(height: 8),
                        Container(
                          padding: const EdgeInsets.symmetric(
                            horizontal: 14,
                            vertical: 6,
                          ),
                          decoration: BoxDecoration(
                            color: AppTheme.primary.withValues(alpha: 0.1),
                            borderRadius: BorderRadius.circular(999),
                          ),
                          child: const Text(
                            'SMK Negeri 11 Bandung',
                            style: TextStyle(
                              fontSize: 13,
                              fontWeight: FontWeight.w600,
                              color: AppTheme.primaryBright,
                            ),
                          ),
                        ),
                      ],
                    ),
                  ),
                ),
                const Spacer(flex: 2),
                SizedBox(
                  width: 180,
                  child: ClipRRect(
                    borderRadius: BorderRadius.circular(999),
                    child: LinearProgressIndicator(
                      minHeight: 5,
                      backgroundColor: AppTheme.primary.withValues(alpha: 0.15),
                      valueColor: const AlwaysStoppedAnimation<Color>(
                        AppTheme.primaryBright,
                      ),
                    ),
                  ),
                ),
                const SizedBox(height: 14),
                Text(
                  _statusText,
                  style: Theme.of(context).textTheme.bodySmall?.copyWith(
                        color: Theme.of(context).colorScheme.onSurfaceVariant,
                      ),
                ),
                const SizedBox(height: 16),
              ],
            ),
          ),
        ),
      ),
    );
  }
}
