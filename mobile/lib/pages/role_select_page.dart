import 'package:flutter/material.dart';
import 'package:flutter_absensi/pages/login_page.dart';
import 'package:flutter_absensi/pages/login_walikelas_page.dart';

class RoleSelectPage extends StatelessWidget {
  const RoleSelectPage({Key? key}) : super(key: key);

  void _goToLogin(BuildContext context, {required bool isMurid}) {
    Navigator.push(
      context,
      MaterialPageRoute(builder: (_) => LoginPage(initialIsMurid: isMurid)),
    );
  }

  void _goToWalikelasLogin(BuildContext context) {
    Navigator.push(
      context,
      MaterialPageRoute(builder: (_) => const LoginWalikelasPage()),
    );
  }

  @override
  Widget build(BuildContext context) {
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
          child: Column(
            children: [
              // Header image placeholder like screenshot (top rounded)
              Expanded(
                child: Stack(
                  children: [
                    Positioned.fill(
                      child: Align(
                        alignment: Alignment.bottomCenter,
                        child: Container(
                          width: double.infinity,
                          decoration: const BoxDecoration(
                            color: Color(0xFFE5E7EB),
                            borderRadius: BorderRadius.vertical(top: Radius.circular(40)),
                          ),
                          padding: const EdgeInsets.fromLTRB(20, 24, 20, 32),
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              const SizedBox(height: 8),
                              const Center(
                                child: Text(
                                  'e-Absen Sebelas',
                                  style: TextStyle(
                                    fontSize: 20,
                                    fontWeight: FontWeight.w700,
                                  ),
                                ),
                              ),
                              const SizedBox(height: 16),
                              const Text(
                                'Login sebagai:',
                                style: TextStyle(fontWeight: FontWeight.w600),
                              ),
                              const SizedBox(height: 12),
                              _RoleButton(
                                icon: Icons.school,
                                label: 'MURID',
                                color: const Color(0xFF508eeb),
                                onTap: () => _goToLogin(context, isMurid: true),
                              ),
                              const SizedBox(height: 12),
                              _RoleButton(
                                icon: Icons.person,
                                label: 'GURU',
                                color: const Color(0xFF508eeb),
                                onTap: () => _goToLogin(context, isMurid: false),
                              ),
                              const SizedBox(height: 12),
                              _RoleButton(
                                icon: Icons.supervisor_account,
                                label: 'WALI KELAS',
                                color: const Color(0xFF508eeb),
                                onTap: () => _goToWalikelasLogin(context),
                              ),
                            ],
                          ),
                        ),
                      ),
                    ),
                  ],
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _RoleButton extends StatelessWidget {
  final IconData icon;
  final String label;
  final Color color;
  final VoidCallback onTap;

  const _RoleButton({
    Key? key,
    required this.icon,
    required this.label,
    required this.color,
    required this.onTap,
  }) : super(key: key);

  @override
  Widget build(BuildContext context) {
    return SizedBox(
      width: double.infinity,
      child: ElevatedButton.icon(
        onPressed: onTap,
        icon: Icon(icon, color: Colors.white),
        label: Padding(
          padding: const EdgeInsets.symmetric(vertical: 12.0),
          child: Text(
            label,
            style: const TextStyle(
              color: Colors.white,
              fontWeight: FontWeight.w700,
              letterSpacing: 0.5,
            ),
          ),
        ),
        style: ElevatedButton.styleFrom(
          backgroundColor: color,
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
          elevation: 1,
        ),
      ),
    );
  }
}


