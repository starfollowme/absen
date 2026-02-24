import 'package:flutter/material.dart';
import 'package:flutter_absensi/services/api_service.dart';
import 'package:flutter_absensi/utils/error_handler.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'dashboard_walikelas_page.dart';
import 'settings_page.dart';

class LoginWalikelasPage extends StatefulWidget {
  const LoginWalikelasPage({Key? key}) : super(key: key);

  @override
  _LoginWalikelasPageState createState() => _LoginWalikelasPageState();
}

class _LoginWalikelasPageState extends State<LoginWalikelasPage> {
  final _formKey = GlobalKey<FormState>();
  final _nipController = TextEditingController();
  final _passwordController = TextEditingController();
  bool _isLoading = false;
  bool _obscurePassword = true;
  
  @override
  void initState() {
    super.initState();
    _loadNgrokUrl(); // Load the saved ngrok URL
  }
  
  Future<void> _loadNgrokUrl() async {
    try {
      final prefs = await SharedPreferences.getInstance();
      final ngrokUrl = prefs.getString('ngrok_url');
      
      if (ngrokUrl != null && ngrokUrl.isNotEmpty) {
        // Update API configuration with stored ngrok URL
        await ApiService().discoverNgrokUrl(ngrokUrl);
      } else {
        // If no saved URL, try to automatically use the new URL from our configuration
        final success = await ApiService().discoverNgrokUrl('https://66af96b38f4b.ngrok-free.app');
        
        // If successful, save the working URL to preferences
        if (success) {
          await prefs.setString('ngrok_url', 'https://66af96b38f4b.ngrok-free.app');
        }
      }
    } catch (e) {
      print('Error loading ngrok URL: ${e.toString()}');
      // Non-critical error, don't show to user
    }
  }

  @override
  void dispose() {
    _nipController.dispose();
    _passwordController.dispose();
    super.dispose();
  }

  Future<void> _login() async {
    if (!_formKey.currentState!.validate()) return;

    setState(() {
      _isLoading = true;
    });

    try {
      // First check if the API is reachable
      final connectivityTest = await ApiService().testConnection();
      if (connectivityTest['success'] != true) {
        if (!mounted) return;
        ErrorHandler.showErrorSnackBar(
          context,
          'Tidak dapat terhubung ke server. Cek koneksi Anda dan coba lagi.',
        );
        setState(() {
          _isLoading = false;
        });
        return;
      }
      
      // Use walikelasLogin method specifically for walikelas authentication
      final response = await ApiService().walikelasLogin(
        _nipController.text.trim(),
        _passwordController.text,
      );

      if (!mounted) return;
      
      if (response['success'] == true) {
        // Token is auto-saved in ApiService walikelasLogin method
        Navigator.pushReplacement(
          context,
          MaterialPageRoute(builder: (_) => const DashboardWalikelasPage()),
        );
      } else {
        ErrorHandler.showErrorSnackBar(
          context,
          response['message'] ?? 'Login gagal',
        );
      }
    } catch (e) {
      if (!mounted) return;
      ErrorHandler.showErrorSnackBar(
        context,
        'Error: ${e.toString()}',
      );
    } finally {
      if (mounted) {
        setState(() {
          _isLoading = false;
        });
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: const Color(0xFFF5F5F5),
      appBar: AppBar(
        backgroundColor: Colors.transparent,
        elevation: 0,
        actions: [
          IconButton(
            icon: const Icon(Icons.settings, color: Color(0xFF508eeb)),
            onPressed: () {
              Navigator.push(
                context,
                MaterialPageRoute(builder: (context) => const SettingsPage()),
              );
            },
            tooltip: 'Settings',
          ),
        ],
      ),
      body: SafeArea(
        child: SingleChildScrollView(
          padding: const EdgeInsets.all(24.0),
          child: Column(
            children: [
              const SizedBox(height: 50),
              // Logo and Title
              Container(
                padding: const EdgeInsets.all(20),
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
                    Icon(
                      Icons.school,
                      size: 80,
                      color: const Color(0xFF508eeb),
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
                    const Text(
                      'Login Wali Kelas',
                      style: TextStyle(
                        fontSize: 16,
                        color: Colors.grey,
                      ),
                    ),
                  ],
                ),
              ),
              const SizedBox(height: 40),
              // Login Form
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
                      // NIP Field
                      TextFormField(
                        controller: _nipController,
                        decoration: InputDecoration(
                          labelText: 'NIP',
                          hintText: 'Masukkan NIP Anda',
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
                        keyboardType: TextInputType.text,
                        validator: (value) {
                          if (value == null || value.trim().isEmpty) {
                            return 'NIP tidak boleh kosong';
                          }
                          return null;
                        },
                      ),
                      const SizedBox(height: 20),
                      // Password Field
                      TextFormField(
                        controller: _passwordController,
                        obscureText: _obscurePassword,
                        decoration: InputDecoration(
                          labelText: 'Password',
                          hintText: 'Masukkan password Anda',
                          prefixIcon: const Icon(Icons.lock),
                          suffixIcon: IconButton(
                            icon: Icon(
                              _obscurePassword
                                  ? Icons.visibility
                                  : Icons.visibility_off,
                            ),
                            onPressed: () {
                              setState(() {
                                _obscurePassword = !_obscurePassword;
                              });
                            },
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
                        validator: (value) {
                          if (value == null || value.isEmpty) {
                            return 'Password tidak boleh kosong';
                          }
                          return null;
                        },
                      ),
                      const SizedBox(height: 30),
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
                                    valueColor: AlwaysStoppedAnimation<Color>(
                                        Colors.white),
                                  ),
                                )
                              : const Text(
                                  'Login',
                                  style: TextStyle(
                                    fontSize: 16,
                                    fontWeight: FontWeight.bold,
                                  ),
                                ),
                        ),
                      ),
                    ],
                  ),
                ),
              ),
              const SizedBox(height: 30),
              // Back to main login
              TextButton(
                onPressed: () {
                  Navigator.pop(context);
                },
                child: const Text(
                  'Kembali ke halaman utama',
                  style: TextStyle(
                    color: Color(0xFF508eeb),
                    fontSize: 14,
                  ),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}
