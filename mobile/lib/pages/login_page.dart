import 'package:flutter/material.dart';

import '../services/api_service.dart';
import '../utils/error_handler.dart';
import '../utils/validation_utils.dart';
import 'dashboard_guru_page.dart';
import 'dashboard_murid_page.dart';
import 'dashboard_walikelas_page.dart';
import 'login_walikelas_page.dart';
import 'settings_page.dart';

class LoginPage extends StatefulWidget {
  final bool initialIsMurid;
  const LoginPage({super.key, this.initialIsMurid = false});

  @override
  State<LoginPage> createState() => _LoginPageState();
}

class _LoginPageState extends State<LoginPage> {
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
          'murid' || 'siswa' => const DashboardMuridPage(),
          'walikelas' => const DashboardWalikelasPage(),
          _ => const DashboardGuruPage(),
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
    return Scaffold(
      backgroundColor: Colors.grey[50],
      appBar: AppBar(
        backgroundColor: Colors.transparent,
        elevation: 0,
        iconTheme: const IconThemeData(color: Color(0xFF508eeb)),
        actions: [
          IconButton(
            icon: const Icon(Icons.settings, color: Color(0xFF508eeb)),
            tooltip: 'Pengaturan Server',
            onPressed: () {
              Navigator.push(
                context,
                MaterialPageRoute(builder: (_) => const SettingsPage()),
              );
            },
          ),
        ],
      ),
      body: SafeArea(
        child: Center(
          child: SingleChildScrollView(
            padding: const EdgeInsets.all(24.0),
            child: Column(
              mainAxisAlignment: MainAxisAlignment.center,
              children: [
                Container(
                  padding: const EdgeInsets.all(16),
                  decoration: BoxDecoration(
                    color: const Color(0xFF508eeb).withValues(alpha: 0.1),
                    shape: BoxShape.circle,
                  ),
                  child: Icon(
                    _isMuridLogin ? Icons.person : Icons.school,
                    size: 64,
                    color: const Color(0xFF508eeb),
                  ),
                ),
                const SizedBox(height: 16),
                const Text(
                  'e-Absen Sebelas',
                  style: TextStyle(
                    fontSize: 28,
                    fontWeight: FontWeight.bold,
                    color: Color(0xFF508eeb),
                  ),
                ),
                const SizedBox(height: 8),
                Container(
                  padding:
                      const EdgeInsets.symmetric(horizontal: 12, vertical: 4),
                  decoration: BoxDecoration(
                    color: const Color(0xFF508eeb).withValues(alpha: 0.1),
                    borderRadius: BorderRadius.circular(16),
                  ),
                  child: Text(
                    _isMuridLogin ? 'MURID' : 'GURU',
                    style: const TextStyle(
                      fontSize: 14,
                      fontWeight: FontWeight.bold,
                      color: Color(0xFF508eeb),
                    ),
                  ),
                ),
                const SizedBox(height: 28),
                Card(
                  elevation: 4,
                  shape: RoundedRectangleBorder(
                    borderRadius: BorderRadius.circular(16),
                  ),
                  child: Padding(
                    padding: const EdgeInsets.all(24.0),
                    child: Form(
                      key: _formKey,
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.stretch,
                        children: [
                          TextFormField(
                            controller: _identifierController,
                            keyboardType: TextInputType.number,
                            decoration: InputDecoration(
                              labelText: _isMuridLogin ? 'NIS' : 'NIP',
                              hintText: _isMuridLogin
                                  ? 'Masukkan NIS Anda'
                                  : 'Masukkan NIP Anda',
                              prefixIcon: const Icon(Icons.badge_outlined),
                              border: OutlineInputBorder(
                                borderRadius: BorderRadius.circular(12),
                              ),
                              filled: true,
                              fillColor: Colors.grey[50],
                            ),
                            validator: _isMuridLogin
                                ? ValidationUtils.validateNis
                                : ValidationUtils.validateNip,
                          ),
                          const SizedBox(height: 16),
                          TextFormField(
                            controller: _passwordController,
                            obscureText: _obscurePassword,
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
                              border: OutlineInputBorder(
                                borderRadius: BorderRadius.circular(12),
                              ),
                              filled: true,
                              fillColor: Colors.grey[50],
                            ),
                            validator: ValidationUtils.validatePassword,
                          ),
                          const SizedBox(height: 24),
                          SizedBox(
                            height: 50,
                            child: ElevatedButton(
                              onPressed: _isLoading ? null : _login,
                              style: ElevatedButton.styleFrom(
                                backgroundColor: const Color(0xFF508eeb),
                                foregroundColor: Colors.white,
                                shape: RoundedRectangleBorder(
                                  borderRadius: BorderRadius.circular(12),
                                ),
                              ),
                              child: _isLoading
                                  ? const SizedBox(
                                      height: 20,
                                      width: 20,
                                      child: CircularProgressIndicator(
                                        strokeWidth: 2,
                                        valueColor:
                                            AlwaysStoppedAnimation<Color>(
                                          Colors.white,
                                        ),
                                      ),
                                    )
                                  : Text(
                                      _isMuridLogin
                                          ? 'Login Murid'
                                          : 'Login Guru',
                                      style: const TextStyle(
                                        fontSize: 16,
                                        fontWeight: FontWeight.bold,
                                      ),
                                    ),
                            ),
                          ),
                          const SizedBox(height: 16),
                          Row(
                            mainAxisAlignment: MainAxisAlignment.center,
                            children: [
                              Text(
                                _isMuridLogin ? 'Guru?' : 'Murid?',
                                style: TextStyle(color: Colors.grey.shade600),
                              ),
                              TextButton(
                                onPressed: _isLoading ? null : _toggleMode,
                                style: TextButton.styleFrom(
                                  foregroundColor: const Color(0xFF508eeb),
                                ),
                                child: Text(
                                  _isMuridLogin ? 'Login Guru' : 'Login Murid',
                                  style: const TextStyle(
                                    fontWeight: FontWeight.bold,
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
                const SizedBox(height: 20),
                TextButton(
                  onPressed: _isLoading
                      ? null
                      : () => Navigator.push(
                            context,
                            MaterialPageRoute(
                              builder: (_) => const LoginWalikelasPage(),
                            ),
                          ),
                  child: const Text(
                    'Login sebagai Wali Kelas',
                    style: TextStyle(
                      color: Color(0xFF508eeb),
                      fontWeight: FontWeight.w600,
                      fontSize: 15,
                    ),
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
