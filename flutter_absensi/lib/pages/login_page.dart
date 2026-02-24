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
      body: Container(
        decoration: const BoxDecoration(
          gradient: LinearGradient(
            begin: Alignment.topCenter,
            end: Alignment.bottomCenter,
            colors: [Color(0xFF508eeb), Color(0xFF4080BF)],
          ),
        ),
        child: SafeArea(
          child: Center(
            child: SingleChildScrollView(
              padding: const EdgeInsets.all(24.0),
              child: Card(
                elevation: 8,
                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
                child: Padding(
                  padding: const EdgeInsets.all(32.0),
                  child: Form(
                    key: _formKey,
                    child: Column(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        Container(
                          width: 80, height: 80,
                          decoration: const BoxDecoration(
                            color: Color(0xFF508eeb),
                            shape: BoxShape.circle,
                          ),
                          child: const Icon(Icons.school, size: 40, color: Colors.white),
                        ),
                        const SizedBox(height: 16),
                        const Text('e-Absen Sebelas',
                            style: TextStyle(fontSize: 24, fontWeight: FontWeight.bold, color: Color(0xFF508eeb))),
                        Text(titleRole, style: const TextStyle(fontSize: 16, color: Colors.grey)),
                        const SizedBox(height: 32),

                        if (ApiConfig.enableDebugLogs) ...[
                          Container(
                            width: double.infinity,
                            padding: const EdgeInsets.all(12),
                            decoration: BoxDecoration(
                              color: Colors.blue[50],
                              borderRadius: BorderRadius.circular(8),
                              border: Border.all(color: Colors.blue[200]!),
                            ),
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                const Text('Debug Info:', style: TextStyle(fontWeight: FontWeight.bold, color: Colors.blue)),
                                const SizedBox(height: 4),
                                Text('API URL: ${ApiConfig.baseUrl}'),
                              ],
                            ),
                          ),
                          const SizedBox(height: 16),
                          SizedBox(
                            width: double.infinity,
                            child: ElevatedButton.icon(
                              onPressed: _isTestingConnection ? null : _testConnection,
                              icon: _isTestingConnection
                                  ? const SizedBox(width: 16, height: 16, child: CircularProgressIndicator(strokeWidth: 2))
                                  : const Icon(Icons.wifi),
                              label: Text(_isTestingConnection ? 'Testing...' : 'Test API Connection'),
                              style: ElevatedButton.styleFrom(
                                backgroundColor: Colors.orange,
                                foregroundColor: Colors.white,
                                padding: const EdgeInsets.symmetric(vertical: 12),
                              ),
                            ),
                          ),
                          const SizedBox(height: 16),
                        ],

                        if (_errorMessage != null) ...[
                          Container(
                            width: double.infinity,
                            padding: const EdgeInsets.all(12),
                            decoration: BoxDecoration(
                              color: Colors.red[50],
                              borderRadius: BorderRadius.circular(8),
                              border: Border.all(color: Colors.red[200]!),
                            ),
                            child: Row(
                              children: [
                                Icon(Icons.error_outline, color: Colors.red[700]),
                                const SizedBox(width: 8),
                                Expanded(child: Text(_errorMessage!, style: TextStyle(color: Colors.red[700]))),
                              ],
                            ),
                          ),
                          const SizedBox(height: 16),
                        ],

                        TextFormField(
                          controller: _nipController,
                          decoration: InputDecoration(
                            labelText: _isMuridLogin ? 'NIS' : 'NIP',
                            prefixIcon: const Icon(Icons.person),
                            border: const OutlineInputBorder(),
                          ),
                          keyboardType: TextInputType.number,
                          inputFormatters: [FilteringTextInputFormatter.allow(RegExp(r'[0-9]'))],
                          validator: _validateId,
                        ),
                        const SizedBox(height: 16),

                        TextFormField(
                          controller: _passwordController,
                          decoration: InputDecoration(
                            labelText: 'Password',
                            prefixIcon: const Icon(Icons.lock),
                            suffixIcon: IconButton(
                              icon: Icon(_isPasswordVisible ? Icons.visibility : Icons.visibility_off),
                              onPressed: () => setState(() => _isPasswordVisible = !_isPasswordVisible),
                            ),
                            border: const OutlineInputBorder(),
                          ),
                          obscureText: !_isPasswordVisible,
                          validator: _validatePassword,
                        ),
                        const SizedBox(height: 24),

                        Row(
                          mainAxisAlignment: MainAxisAlignment.center,
                          children: [
                            Text(_isMuridLogin ? 'Login sebagai Murid' : 'Login sebagai Guru'),
                            const SizedBox(width: 8),
                            TextButton(
                              onPressed: _isLoading ? null : _toggleMode,
                              child: Text(_isMuridLogin ? 'Beralih ke Guru' : 'Beralih ke Murid'),
                            ),
                          ],
                        ),
                        const SizedBox(height: 16),

                        SizedBox(
                          width: double.infinity,
                          child: ElevatedButton(
                            onPressed: _isLoading ? null : _login,
                            style: ElevatedButton.styleFrom(
                              backgroundColor: const Color(0xFF508eeb),
                              foregroundColor: Colors.white,
                              padding: const EdgeInsets.symmetric(vertical: 16),
                              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
                            ),
                            child: _isLoading
                                ? const Row(
                                    mainAxisAlignment: MainAxisAlignment.center,
                                    children: [
                                      SizedBox(width: 20, height: 20,
                                        child: CircularProgressIndicator(strokeWidth: 2, valueColor: AlwaysStoppedAnimation(Colors.white))),
                                      SizedBox(width: 12),
                                      Text('Logging in...'),
                                    ],
                                  )
                                : Text(_isMuridLogin ? 'Login Murid' : 'Login Guru',
                                    style: const TextStyle(fontSize: 16, fontWeight: FontWeight.bold)),
                          ),
                        ),
                        const SizedBox(height: 8),

                        TextButton(
                          onPressed: _isLoading
                              ? null
                              : () => Navigator.push(
                                    context,
                                    MaterialPageRoute(builder: (_) => const LoginWalikelasPage()),
                                  ),
                          child: const Text('Login sebagai Wali Kelas',
                              style: TextStyle(color: Color(0xFF508eeb), fontWeight: FontWeight.w600)),
                        ),
                      ],
                    ),
                  ),
                ),
              ),
            ),
          ),
        ),
      ),
    );
  }
}
