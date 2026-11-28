import 'package:flutter/material.dart';

import '../../services/api_service.dart';
import '../../theme/app_theme.dart';
import '../../utils/error_handler.dart';
import '../../utils/validation_utils.dart';
import '../../widgets/app_logo_badge.dart';
import '../guru/dashboard_guru_screen.dart';
import '../murid/dashboard_murid_screen.dart';
import '../walikelas/dashboard_walikelas_screen.dart';
import 'login_walikelas_screen.dart';
import 'settings_screen.dart';

class LoginScreen extends StatefulWidget {
  final bool initialIsMurid;
  const LoginScreen({super.key, this.initialIsMurid = false});

  @override
  State<LoginScreen> createState() => _LoginScreenState();
}

class _LoginScreenState extends State<LoginScreen> {
  final _formKey = GlobalKey<FormState>();
  final _identifierController = TextEditingController();
  final _passwordController = TextEditingController();

  bool _isLoading = false;
  bool _obscurePassword = true;
  late bool _isMuridLogin;

  @override
  void initState() {
    super.initState();
    _isMuridLogin = widget.initialIsMurid;
  }

  @override
  void dispose() {
    _identifierController.dispose();
    _passwordController.dispose();
    super.dispose();
  }

  void _toggleMode() {
    setState(() {
      _isMuridLogin = !_isMuridLogin;
      _identifierController.clear();
      _passwordController.clear();
    });
  }

  Future<void> _login() async {
    if (!_formKey.currentState!.validate()) return;

    setState(() => _isLoading = true);

    try {
      final identifier = _identifierController.text.trim();
      final password = _passwordController.text;
      final apiService = ApiService();

      final response = _isMuridLogin
          ? await apiService.muridLogin(identifier, password)
          : await apiService.login(identifier, password);

      if (!mounted) return;
      setState(() => _isLoading = false);

      if (response['success'] == true) {
        final rawRole = (response['user_type'] ??
                response['role'] ??
                (response['user'] is Map ? response['user']['role'] : null) ??
                (_isMuridLogin ? 'murid' : 'guru'))
            .toString()
            .toLowerCase();

        final Widget destination = switch (rawRole) {
          'murid' || 'siswa' => const DashboardMuridScreen(),
          'walikelas' => const DashboardWalikelasScreen(),
          _ => const DashboardGuruScreen(),
        };

        Navigator.of(context).pushAndRemoveUntil(
          MaterialPageRoute(builder: (_) => destination),
          (route) => false,
        );
      } else {
        ErrorHandler.showErrorSnackBar(
          context,
          response['message']?.toString() ?? 'Login gagal',
        );
      }
    } catch (e) {
      if (!mounted) return;
      setState(() => _isLoading = false);
      ErrorHandler.showErrorSnackBar(context, ErrorHandler.getErrorMessage(e));
    }
  }

  @override
  Widget build(BuildContext context) {
    final accentColor =
        _isMuridLogin ? AppTheme.muridRoleColor : AppTheme.guruRoleColor;

    return Scaffold(
      appBar: AppBar(
        backgroundColor: Colors.transparent,
        foregroundColor: Theme.of(context).colorScheme.primary,
        actions: [
          IconButton(
            icon: const Icon(Icons.settings),
            tooltip: 'Pengaturan Server',
            onPressed: () {
              Navigator.push(
                context,
                MaterialPageRoute(builder: (_) => const SettingsScreen()),
              );
            },
          ),
        ],
      ),
      body: SafeArea(
        child: Center(
          child: SingleChildScrollView(
            padding: const EdgeInsets.fromLTRB(24, 8, 24, 24),
            child: Column(
              mainAxisAlignment: MainAxisAlignment.center,
              children: [
                const AppLogoBadge(size: 76, padding: 10, borderRadius: 20),
                const SizedBox(height: 16),
                Text(
                  'e-Absen Sebelas',
                  style: Theme.of(context).textTheme.headlineSmall?.copyWith(
                        fontWeight: FontWeight.w800,
                        color: Theme.of(context).colorScheme.primary,
                      ),
                ),
                const SizedBox(height: 8),
                Container(
                  padding: const EdgeInsets.symmetric(
                    horizontal: 14,
                    vertical: 5,
                  ),
                  decoration: BoxDecoration(
                    color: accentColor.withValues(alpha: 0.12),
                    borderRadius: BorderRadius.circular(999),
                  ),
                  child: Text(
                    _isMuridLogin ? 'MASUK SEBAGAI MURID' : 'MASUK SEBAGAI GURU',
                    style: TextStyle(
                      fontSize: 12,
                      fontWeight: FontWeight.w700,
                      color: accentColor,
                      letterSpacing: 0.5,
                    ),
                  ),
                ),
                const SizedBox(height: 24),
                Card(
                  child: Padding(
                    padding: const EdgeInsets.all(22.0),
                    child: Form(
                      key: _formKey,
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.stretch,
                        children: [
                          TextFormField(
                            controller: _identifierController,
                            keyboardType: TextInputType.number,
                            textInputAction: TextInputAction.next,
                            decoration: InputDecoration(
                              labelText: _isMuridLogin ? 'NIS' : 'NIP',
                              hintText: _isMuridLogin
                                  ? 'Masukkan NIS Anda'
                                  : 'Masukkan NIP Anda',
                              prefixIcon: const Icon(Icons.badge_outlined),
                            ),
                            validator: _isMuridLogin
                                ? ValidationUtils.validateNis
                                : ValidationUtils.validateNip,
                          ),
                          const SizedBox(height: 16),
                          TextFormField(
                            controller: _passwordController,
                            obscureText: _obscurePassword,
                            textInputAction: TextInputAction.done,
                            onFieldSubmitted: (_) => _isLoading ? null : _login(),
                            decoration: InputDecoration(
                              labelText: 'Password',
                              hintText: 'Masukkan Password Anda',
                              prefixIcon: const Icon(Icons.lock_outline),
                              suffixIcon: IconButton(
                                icon: Icon(
                                  _obscurePassword
                                      ? Icons.visibility_outlined
                                      : Icons.visibility_off_outlined,
                                ),
                                onPressed: () => setState(
                                  () => _obscurePassword = !_obscurePassword,
                                ),
                              ),
                            ),
                            validator: ValidationUtils.validatePassword,
                          ),
                          const SizedBox(height: 24),
                          ElevatedButton(
                            onPressed: _isLoading ? null : _login,
                            style: ElevatedButton.styleFrom(
                              backgroundColor: accentColor,
                            ),
                            child: _isLoading
                                ? const SizedBox(
                                    height: 20,
                                    width: 20,
                                    child: CircularProgressIndicator(
                                      strokeWidth: 2,
                                      valueColor: AlwaysStoppedAnimation<Color>(
                                        Colors.white,
                                      ),
                                    ),
                                  )
                                : Text(
                                    _isMuridLogin
                                        ? 'Login Murid'
                                        : 'Login Guru',
                                  ),
                          ),
                          const SizedBox(height: 12),
                          Row(
                            mainAxisAlignment: MainAxisAlignment.center,
                            children: [
                              Text(
                                _isMuridLogin
                                    ? 'Akun Guru?'
                                    : 'Akun Murid?',
                                style: TextStyle(
                                  color: Theme.of(context)
                                      .colorScheme
                                      .onSurfaceVariant,
                                ),
                              ),
                              TextButton(
                                onPressed: _isLoading ? null : _toggleMode,
                                child: Text(
                                  _isMuridLogin ? 'Login Guru' : 'Login Murid',
                                  style: const TextStyle(
                                    fontWeight: FontWeight.w700,
                                  ),
                                ),
                              ),
                            ],
                          ),
                        ],
                      ),
                    ),
                  ),
                ),
                const SizedBox(height: 16),
                TextButton(
                  onPressed: _isLoading
                      ? null
                      : () => Navigator.push(
                            context,
                            MaterialPageRoute(
                              builder: (_) => const LoginWalikelasScreen(),
                            ),
                          ),
                  child: const Text(
                    'Login sebagai Wali Kelas',
                    style: TextStyle(fontWeight: FontWeight.w600),
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}
