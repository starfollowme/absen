import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_absensi/services/api_service.dart';
import 'package:flutter_absensi/utils/error_handler.dart';
import 'package:flutter_absensi/config/api_config.dart';
import 'package:flutter_absensi/utils/validation_utils.dart';
import 'dashboard_guru_page.dart';
import 'dashboard_murid_page.dart';
import 'login_walikelas_page.dart';

class LoginPage extends StatefulWidget {
  final bool initialIsMurid;
  const LoginPage({Key? key, this.initialIsMurid = false}) : super(key: key);

  @override
  _LoginPageState createState() => _LoginPageState();
}

class _LoginPageState extends State<LoginPage> {
  final _formKey = GlobalKey<FormState>();
  final _nipController = TextEditingController();
  final _passwordController = TextEditingController();

  bool _isLoading = false;
  bool _isPasswordVisible = false;
  String? _errorMessage;
  bool _isTestingConnection = false;
  bool _isMuridLogin = false;

  @override
  void initState() {
    super.initState();
    _isMuridLogin = widget.initialIsMurid;
    _setPrefillForMode();
    _passwordController.text = 'password';
  }

  void _setPrefillForMode() {
    if (_isMuridLogin) {
      _nipController.text = '1234567890'; // contoh NIS
    } else {
      _nipController.text = '198504152022011002'; // contoh NIP
    }
  }

  @override
  void dispose() {
    _nipController.dispose();
    _passwordController.dispose();
    super.dispose();
  }

  String? _validateId(String? value) {
    final v = (value ?? '').trim();
    if (_isMuridLogin) {
      if (v.isEmpty) return 'NIS tidak boleh kosong';
      if (!RegExp(r'^\d+$').hasMatch(v)) return 'NIS hanya angka';
      if (v.length < 5 || v.length > 20) return 'NIS 5–20 digit';
      return null;
    } else {
      return ValidationUtils.validateNIP(v);
    }
  }

  String? _validatePassword(String? value) => ValidationUtils.validatePassword(value);

  Future<void> _login() async {
    if (!_formKey.currentState!.validate()) return;

    FocusScope.of(context).unfocus();
    setState(() {
      _isLoading = true;
      _errorMessage = null;
    });

    ErrorHandler.showLoadingDialog(context, 'Sedang login...');

    try {
      final res = await ApiService().login(
        _nipController.text.trim(),
        _passwordController.text,
        isMurid: _isMuridLogin,
      );

      if (!mounted) return;
      ErrorHandler.hideLoadingDialog(context);

      if (res['success'] == true) {
        if (_isMuridLogin) {
          Navigator.pushReplacement(
            context,
            MaterialPageRoute(builder: (_) => const DashboardMuridPage()),
          );
        } else {
          Navigator.pushReplacement(
            context,
            MaterialPageRoute(builder: (_) => const DashboardGuruPage()),
          );
        }
      } else {
        setState(() => _errorMessage = res['message']?.toString() ?? 'Login gagal');
        ErrorHandler.showErrorSnackBar(context, _errorMessage!);
      }
    } catch (e) {
      if (!mounted) return;
      ErrorHandler.hideLoadingDialog(context);
      final msg = ErrorHandler.handleApiError(e);
      setState(() => _errorMessage = msg);
      ErrorHandler.showErrorSnackBar(context, msg);
    } finally {
      if (mounted) setState(() => _isLoading = false);
    }
  }

  Future<void> _testConnection() async {
    setState(() => _isTestingConnection = true);
    try {
      final r = await ApiService().testConnection();
      if (!mounted) return;
      if (r['success'] == true) {
        ErrorHandler.showSuccessSnackBar(context, 'API OK: ${r['message'] ?? 'pong'}');
      } else {
        ErrorHandler.showErrorSnackBar(context, r['message']?.toString() ?? 'Koneksi gagal');
      }
    } catch (e) {
      if (mounted) {
        ErrorHandler.showErrorSnackBar(context, 'Error testing connection: $e');
      }
    } finally {
      if (mounted) setState(() => _isTestingConnection = false);
    }
  }

  void _toggleMode() {
    setState(() {
      _isMuridLogin = !_isMuridLogin;
      _setPrefillForMode();
      _errorMessage = null;
    });
  }

  @override
  Widget build(BuildContext context) {
    final titleRole = _isMuridLogin ? 'Login Murid' : 'Login Guru';

    return Scaffold(
      backgroundColor: const Color(0xFFF5F5F5),
      body: SafeArea(
        child: Center(
          child: SingleChildScrollView(
            padding: const EdgeInsets.all(24.0),
            child: Column(
              mainAxisAlignment: MainAxisAlignment.center,
              children: [
                // Logo and Title
                Container(
                  width: double.infinity,
                  padding: const EdgeInsets.all(24),
                  decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(20),
                    boxShadow: [
                      BoxShadow(
                        color: Colors.grey.withOpacity(0.1),
                        spreadRadius: 1,
                        blurRadius: 10,
                        offset: const Offset(0, 3),
                      ),
                    ],
                  ),
                  child: Column(
                    children: [
                      Container(
                        width: 80,
                        height: 80,
                        decoration: BoxDecoration(
                          color: const Color(0xFF508eeb).withOpacity(0.1),
                          shape: BoxShape.circle,
                        ),
                        child: const Icon(Icons.school, size: 40, color: Color(0xFF508eeb)),
                      ),
                      const SizedBox(height: 16),
                      const Text(
                        'e-Absen Sebelas',
                        style: TextStyle(
                          fontSize: 24,
                          fontWeight: FontWeight.bold,
                          color: Color(0xFF508eeb),
                        ),
                      ),
                      const SizedBox(height: 8),
                      Text(
                        titleRole,
                        style: const TextStyle(
                          fontSize: 16,
                          color: Colors.grey,
                        ),
                      ),
                    ],
                  ),
                ),
                const SizedBox(height: 30),
                // Form Container
                Container(
                  padding: const EdgeInsets.all(24),
                  decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(20),
                    boxShadow: [
                      BoxShadow(
                        color: Colors.grey.withOpacity(0.1),
                        spreadRadius: 1,
                        blurRadius: 10,
                        offset: const Offset(0, 3),
                      ),
                    ],
                  ),
                  child: Form(
                    key: _formKey,
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.stretch,
                      children: [
                        if (_errorMessage != null) ...[
                          Container(
                            padding: const EdgeInsets.all(12),
                            decoration: BoxDecoration(
                              color: Colors.red.shade50,
                              borderRadius: BorderRadius.circular(12),
                              border: Border.all(color: Colors.red.shade200),
                            ),
                            child: Row(
                              children: [
                                Icon(Icons.error_outline, color: Colors.red.shade700, size: 20),
                                const SizedBox(width: 8),
                                Expanded(
                                  child: Text(
                                    _errorMessage!,
                                    style: TextStyle(color: Colors.red.shade700, fontSize: 13),
                                  ),
                                ),
                              ],
                            ),
                          ),
                          const SizedBox(height: 20),
                        ],
                        // ID Field
                        TextFormField(
                          controller: _nipController,
                          decoration: InputDecoration(
                            labelText: _isMuridLogin ? 'NIS' : 'NIP',
                            hintText: _isMuridLogin ? 'Masukkan NIS Anda' : 'Masukkan NIP Anda',
                            prefixIcon: const Icon(Icons.person),
                            border: OutlineInputBorder(
                              borderRadius: BorderRadius.circular(12),
                            ),
                            focusedBorder: OutlineInputBorder(
                              borderRadius: BorderRadius.circular(12),
                              borderSide: const BorderSide(
                                color: Color(0xFF508eeb),
                                width: 2,
                              ),
                            ),
                          ),
                          keyboardType: TextInputType.number,
                          inputFormatters: [FilteringTextInputFormatter.allow(RegExp(r'[0-9]'))],
                          validator: _validateId,
                        ),
                        const SizedBox(height: 20),
                        // Password Field
                        TextFormField(
                          controller: _passwordController,
                          obscureText: !_isPasswordVisible,
                          decoration: InputDecoration(
                            labelText: 'Password',
                            hintText: 'Masukkan password Anda',
                            prefixIcon: const Icon(Icons.lock),
                            suffixIcon: IconButton(
                              icon: Icon(
                                _isPasswordVisible ? Icons.visibility : Icons.visibility_off,
                              ),
                              onPressed: () => setState(() => _isPasswordVisible = !_isPasswordVisible),
                            ),
                            border: OutlineInputBorder(
                              borderRadius: BorderRadius.circular(12),
                            ),
                            focusedBorder: OutlineInputBorder(
                              borderRadius: BorderRadius.circular(12),
                              borderSide: const BorderSide(
                                color: Color(0xFF508eeb),
                                width: 2,
                              ),
                            ),
                          ),
                          validator: _validatePassword,
                        ),
                        const SizedBox(height: 24),
                        // Login Button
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
                              elevation: 2,
                            ),
                            child: _isLoading
                                ? const SizedBox(
                                    height: 20,
                                    width: 20,
                                    child: CircularProgressIndicator(
                                      strokeWidth: 2,
                                      valueColor: AlwaysStoppedAnimation<Color>(Colors.white),
                                    ),
                                  )
                                : Text(
                                    _isMuridLogin ? 'Login Murid' : 'Login Guru',
                                    style: const TextStyle(
                                      fontSize: 16,
                                      fontWeight: FontWeight.bold,
                                    ),
                                  ),
                          ),
                        ),
                        const SizedBox(height: 16),
                        // Toggle Logic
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
                                style: const TextStyle(fontWeight: FontWeight.bold),
                              ),
                            ),
                          ],
                        ),
                      ],
                    ),
                  ),
                ),
                const SizedBox(height: 24),
                // Walikelas Text Button
                TextButton(
                  onPressed: _isLoading
                      ? null
                      : () => Navigator.push(
                            context,
                            MaterialPageRoute(builder: (_) => const LoginWalikelasPage()),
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
