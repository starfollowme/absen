import 'dart:math' as math;

import 'package:flutter/material.dart';

import '../../services/api_service.dart';
import '../../theme/app_theme.dart';
import '../../widgets/app_logo_badge.dart';
import '../guru/dashboard_guru_screen.dart';
import '../murid/dashboard_murid_screen.dart';
import '../walikelas/dashboard_walikelas_screen.dart';
import 'role_select_screen.dart';

/// Animated startup splash screen showcasing the SMKN 11 Bandung emblem with
/// staggered reveals, ambient pulse rings, shimmer loader, and reduced-motion support.
class SplashScreen extends StatefulWidget {
  final Duration minimumDisplayDuration;
  final Duration transitionDuration;
  final Future<Widget> Function()? destinationResolver;

  const SplashScreen({
    super.key,
    this.minimumDisplayDuration = const Duration(milliseconds: 1900),
    this.transitionDuration = const Duration(milliseconds: 550),
    this.destinationResolver,
  });

  @override
  State<SplashScreen> createState() => _SplashScreenState();
}

class _SplashScreenState extends State<SplashScreen>
    with TickerProviderStateMixin {
  late final AnimationController _introController;
  late final AnimationController _ambientController;

  late final Animation<double> _logoScale;
  late final Animation<double> _logoOpacity;
  late final Animation<double> _titleOpacity;
  late final Animation<Offset> _titleSlide;
  late final Animation<double> _subtitleOpacity;
  late final Animation<Offset> _subtitleSlide;
  late final Animation<double> _loaderOpacity;

  String _statusText = 'Menyiapkan konfigurasi server...';
  bool _hasStartedBoot = false;
  bool _animationsDisabled = false;

  @override
  void initState() {
    super.initState();

    _introController = AnimationController(
      vsync: this,
      duration: const Duration(milliseconds: 1100),
    );

    _ambientController = AnimationController(
      vsync: this,
      duration: const Duration(milliseconds: 2200),
    );

    _logoScale = Tween<double>(begin: 0.72, end: 1.0).animate(
      CurvedAnimation(
        parent: _introController,
        curve: const Interval(0.0, 0.55, curve: Curves.easeOutBack),
      ),
    );
    _logoOpacity = CurvedAnimation(
      parent: _introController,
      curve: const Interval(0.0, 0.45, curve: Curves.easeOut),
    );

    _titleOpacity = CurvedAnimation(
      parent: _introController,
      curve: const Interval(0.28, 0.70, curve: Curves.easeOut),
    );
    _titleSlide = Tween<Offset>(
      begin: const Offset(0, 0.35),
      end: Offset.zero,
    ).animate(
      CurvedAnimation(
        parent: _introController,
        curve: const Interval(0.28, 0.72, curve: Curves.easeOutCubic),
      ),
    );

    _subtitleOpacity = CurvedAnimation(
      parent: _introController,
      curve: const Interval(0.45, 0.88, curve: Curves.easeOut),
    );
    _subtitleSlide = Tween<Offset>(
      begin: const Offset(0, 0.30),
      end: Offset.zero,
    ).animate(
      CurvedAnimation(
        parent: _introController,
        curve: const Interval(0.45, 0.88, curve: Curves.easeOutCubic),
      ),
    );

    _loaderOpacity = CurvedAnimation(
      parent: _introController,
      curve: const Interval(0.55, 1.0, curve: Curves.easeIn),
    );
  }

  @override
  void didChangeDependencies() {
    super.didChangeDependencies();
    _animationsDisabled =
        MediaQuery.maybeDisableAnimationsOf(context) ?? false;

    if (!_hasStartedBoot) {
      _hasStartedBoot = true;
      precacheImage(const AssetImage('assets/logo11.png'), context);
      if (_animationsDisabled) {
        _introController.value = 1.0;
      } else {
        _introController.forward();
        _ambientController.repeat();
      }
      _bootAndNavigate();
    }
  }

  @override
  void dispose() {
    _introController.dispose();
    _ambientController.dispose();
    super.dispose();
  }

  Future<void> _bootAndNavigate() async {
    final stopwatch = Stopwatch()..start();

    final Widget destination = widget.destinationResolver != null
        ? await widget.destinationResolver!()
        : await _resolveStartDestination();

    if (mounted) {
      setState(() => _statusText = 'Membuka aplikasi...');
    }

    final remaining = widget.minimumDisplayDuration - stopwatch.elapsed;
    if (remaining > Duration.zero) {
      await Future<void>.delayed(remaining);
    }

    if (!mounted) return;
    Navigator.of(context).pushReplacement(
      PageRouteBuilder<void>(
        transitionDuration: _animationsDisabled
            ? Duration.zero
            : widget.transitionDuration,
        pageBuilder: (_, __, ___) => destination,
        transitionsBuilder: (_, animation, __, child) {
          return FadeTransition(
            opacity: CurvedAnimation(parent: animation, curve: Curves.easeOut),
            child: child,
          );
        },
      ),
    );
  }

  Future<Widget> _resolveStartDestination() async {
    final api = ApiService();
    await api.init();

    if (mounted) {
      setState(() => _statusText = 'Memeriksa sesi login...');
    }

    final token = await api.getToken();
    if (token == null || token.isEmpty) {
      return const RoleSelectScreen();
    }

    final profileRes = await api.getCurrentUser();
    var role = '';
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
    final primary = Theme.of(context).colorScheme.primary;
    final muted = Theme.of(context).colorScheme.onSurfaceVariant;

    final gradientColors = isDark
        ? const [Color(0xFF0B1120), Color(0xFF172554), Color(0xFF0F172A)]
        : const [Color(0xFFEFF6FF), Color(0xFFDBEAFE), Color(0xFFF8FAFC)];

    return PopScope(
      canPop: false,
      child: Scaffold(
        body: Stack(
          fit: StackFit.expand,
          children: [
            Container(
              decoration: BoxDecoration(
                gradient: LinearGradient(
                  colors: gradientColors,
                  begin: Alignment.topLeft,
                  end: Alignment.bottomRight,
                ),
              ),
            ),
            // Decorative ambient orbs kept non-interactive for visual depth.
            Positioned(
              top: -80,
              right: -60,
              child: IgnorePointer(
                child: Container(
                  width: 240,
                  height: 240,
                  decoration: BoxDecoration(
                    shape: BoxShape.circle,
                    color: AppTheme.primaryBright
                        .withValues(alpha: isDark ? 0.14 : 0.10),
                  ),
                ),
              ),
            ),
            Positioned(
              bottom: -90,
              left: -70,
              child: IgnorePointer(
                child: Container(
                  width: 260,
                  height: 260,
                  decoration: BoxDecoration(
                    shape: BoxShape.circle,
                    color: AppTheme.secondary
                        .withValues(alpha: isDark ? 0.12 : 0.08),
                  ),
                ),
              ),
            ),
            SafeArea(
              child: Padding(
                padding: const EdgeInsets.symmetric(
                  horizontal: 32,
                  vertical: 28,
                ),
                child: Column(
                  children: [
                    const Spacer(flex: 2),
                    AnimatedBuilder(
                      animation: Listenable.merge([
                        _introController,
                        _ambientController,
                      ]),
                      builder: (context, child) {
                        final pulse = _animationsDisabled
                            ? 0.0
                            : _ambientController.value;
                        final ringScale = 1.0 + (pulse * 0.42);
                        final ringOpacity = (1.0 - pulse) * 0.32;
                        final ring2Progress = (pulse + 0.5) % 1.0;
                        final ring2Scale = 1.0 + (ring2Progress * 0.42);
                        final ring2Opacity = (1.0 - ring2Progress) * 0.24;

                        return SizedBox(
                          width: 176,
                          height: 176,
                          child: Stack(
                            alignment: Alignment.center,
                            children: [
                              if (!_animationsDisabled) ...[
                                Transform.scale(
                                  scale: ringScale,
                                  child: Container(
                                    width: 122,
                                    height: 122,
                                    decoration: BoxDecoration(
                                      borderRadius: BorderRadius.circular(32),
                                      border: Border.all(
                                        color: primary.withValues(
                                          alpha: ringOpacity.clamp(0.0, 1.0),
                                        ),
                                        width: 2,
                                      ),
                                    ),
                                  ),
                                ),
                                Transform.scale(
                                  scale: ring2Scale,
                                  child: Container(
                                    width: 122,
                                    height: 122,
                                    decoration: BoxDecoration(
                                      borderRadius: BorderRadius.circular(32),
                                      border: Border.all(
                                        color: AppTheme.secondary.withValues(
                                          alpha: ring2Opacity.clamp(0.0, 1.0),
                                        ),
                                        width: 1.5,
                                      ),
                                    ),
                                  ),
                                ),
                              ],
                              FadeTransition(
                                opacity: _logoOpacity,
                                child: ScaleTransition(
                                  scale: _logoScale,
                                  child: _buildGlossyHeroLogo(pulse),
                                ),
                              ),
                            ],
                          ),
                        );
                      },
                    ),
                    const SizedBox(height: 20),
                    FadeTransition(
                      opacity: _titleOpacity,
                      child: SlideTransition(
                        position: _titleSlide,
                        child: Text(
                          'e-Absen Sebelas',
                          style: Theme.of(context)
                              .textTheme
                              .headlineMedium
                              ?.copyWith(
                                fontWeight: FontWeight.w800,
                                letterSpacing: -0.4,
                                color: isDark
                                    ? Colors.white
                                    : const Color(0xFF1E3A8A),
                              ),
                          textAlign: TextAlign.center,
                        ),
                      ),
                    ),
                    const SizedBox(height: 10),
                    FadeTransition(
                      opacity: _subtitleOpacity,
                      child: SlideTransition(
                        position: _subtitleSlide,
                        child: Container(
                          padding: const EdgeInsets.symmetric(
                            horizontal: 16,
                            vertical: 6,
                          ),
                          decoration: BoxDecoration(
                            color: primary.withValues(alpha: 0.12),
                            borderRadius: BorderRadius.circular(999),
                            border: Border.all(
                              color: primary.withValues(alpha: 0.24),
                            ),
                          ),
                          child: Text(
                            'SMK NEGERI 11 BANDUNG',
                            style: TextStyle(
                              fontSize: 12,
                              fontWeight: FontWeight.w700,
                              letterSpacing: 1.0,
                              color: primary,
                            ),
                          ),
                        ),
                      ),
                    ),
                    const Spacer(flex: 2),
                    FadeTransition(
                      opacity: _loaderOpacity,
                      child: Column(
                        children: [
                          _AnimatedBeamLoader(
                            animation: _ambientController,
                            disabled: _animationsDisabled,
                          ),
                          const SizedBox(height: 14),
                          AnimatedSwitcher(
                            duration: const Duration(milliseconds: 240),
                            child: Text(
                              _statusText,
                              key: ValueKey<String>(_statusText),
                              style: Theme.of(context)
                                  .textTheme
                                  .bodySmall
                                  ?.copyWith(
                                    color: muted,
                                    fontWeight: FontWeight.w500,
                                  ),
                            ),
                          ),
                        ],
                      ),
                    ),
                    const SizedBox(height: 16),
                  ],
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildGlossyHeroLogo(double pulse) {
    final sheenOffset = -1.3 + (pulse * 2.6);
    return Hero(
      tag: 'smkn11-logo',
      child: ClipRRect(
        borderRadius: BorderRadius.circular(28),
        child: Stack(
          alignment: Alignment.center,
          children: [
            const AppLogoBadge(size: 118, padding: 16, borderRadius: 28),
            if (!_animationsDisabled)
              Positioned.fill(
                child: IgnorePointer(
                  child: Transform.rotate(
                    angle: -math.pi / 6,
                    child: FractionallySizedBox(
                      widthFactor: 0.45,
                      heightFactor: 1.8,
                      alignment: Alignment(sheenOffset, 0),
                      child: DecoratedBox(
                        decoration: BoxDecoration(
                          gradient: LinearGradient(
                            colors: [
                              Colors.white.withValues(alpha: 0.0),
                              Colors.white.withValues(alpha: 0.32),
                              Colors.white.withValues(alpha: 0.0),
                            ],
                          ),
                        ),
                      ),
                    ),
                  ),
                ),
              ),
          ],
        ),
      ),
    );
  }
}

class _AnimatedBeamLoader extends StatelessWidget {
  final Animation<double> animation;
  final bool disabled;

  const _AnimatedBeamLoader({
    required this.animation,
    required this.disabled,
  });

  @override
  Widget build(BuildContext context) {
    final trackColor =
        Theme.of(context).colorScheme.primary.withValues(alpha: 0.16);
    if (disabled) {
      return SizedBox(
        width: 196,
        child: ClipRRect(
          borderRadius: BorderRadius.circular(999),
          child: LinearProgressIndicator(
            minHeight: 5,
            backgroundColor: trackColor,
          ),
        ),
      );
    }

    return SizedBox(
      width: 196,
      height: 6,
      child: ClipRRect(
        borderRadius: BorderRadius.circular(999),
        child: AnimatedBuilder(
          animation: animation,
          builder: (context, _) {
            final t = Curves.easeInOut.transform(animation.value);
            return LayoutBuilder(
              builder: (context, constraints) {
                final width = constraints.maxWidth;
                final barWidth = width * 0.42;
                final dx = -barWidth + (width + barWidth) * t;
                return Stack(
                  children: [
                    Container(color: trackColor),
                    Transform.translate(
                      offset: Offset(dx, 0),
                      child: Container(
                        width: barWidth,
                        decoration: BoxDecoration(
                          gradient: const LinearGradient(
                            colors: [
                              AppTheme.primary,
                              AppTheme.secondary,
                              AppTheme.primaryBright,
                            ],
                          ),
                          borderRadius: BorderRadius.circular(999),
                        ),
                      ),
                    ),
                  ],
                );
              },
            );
          },
        ),
      ),
    );
  }
}
