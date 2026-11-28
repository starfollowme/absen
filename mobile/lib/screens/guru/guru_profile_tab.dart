import 'package:flutter/material.dart';

import '../../services/api_service.dart';
import '../../utils/error_handler.dart';
import '../../widgets/app_logo_badge.dart';
import '../../widgets/change_password_dialog.dart';
import '../auth/role_select_screen.dart';
import '../auth/settings_screen.dart';

class GuruProfileTab extends StatefulWidget {
  const GuruProfileTab({super.key});

  @override
  State<GuruProfileTab> createState() => _GuruProfileTabState();
}

class _GuruProfileTabState extends State<GuruProfileTab> {
  Map<String, dynamic>? _guruData;
  bool _isLoading = true;
  String? _errorMessage;

  @override
  void initState() {
    super.initState();
    _fetchGuruProfile();
  }

  Future<void> _fetchGuruProfile() async {
    if (!mounted) return;
    setState(() {
      _isLoading = true;
      _errorMessage = null;
    });

    try {
      final res = await ApiService().getCurrentUser();
      if (!mounted) return;

      if (res['success'] == true) {
        final rawUser = res['data'] ?? res['user'];
        if (rawUser is Map) {
          setState(() {
            _guruData = Map<String, dynamic>.from(rawUser);
            _isLoading = false;
          });
          return;
        }
      }

      setState(() {
        _errorMessage =
            res['message']?.toString() ?? 'Gagal memuat profil guru.';
        _isLoading = false;
      });
    } catch (e) {
      if (mounted) {
        setState(() {
          _errorMessage = ErrorHandler.getErrorMessage(e);
          _isLoading = false;
        });
      }
    }
  }

  Future<void> _logout() async {
    try {
      await ApiService().logout();
      if (!mounted) return;
      Navigator.pushAndRemoveUntil(
        context,
        MaterialPageRoute(builder: (_) => const RoleSelectScreen()),
        (route) => false,
      );
    } catch (e) {
      if (mounted) {
        ErrorHandler.showErrorSnackBar(
          context,
          'Gagal logout: ${ErrorHandler.getErrorMessage(e)}',
        );
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final muted = Theme.of(context).colorScheme.onSurfaceVariant;
    if (_isLoading) {
      return const Center(child: CircularProgressIndicator());
    }
    if (_errorMessage != null) {
      return Center(
        child: Padding(
          padding: const EdgeInsets.all(24.0),
          child: Column(
            mainAxisAlignment: MainAxisAlignment.center,
            children: [
              Text(_errorMessage!, textAlign: TextAlign.center),
              const SizedBox(height: 12),
              ElevatedButton.icon(
                onPressed: _fetchGuruProfile,
                icon: const Icon(Icons.refresh),
                label: const Text('Coba Lagi'),
              ),
            ],
          ),
        ),
      );
    }

    return SingleChildScrollView(
      padding: const EdgeInsets.all(20.0),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          const Center(
            child: AppLogoBadge(size: 84, padding: 12, borderRadius: 22),
          ),
          const SizedBox(height: 16),
          Center(
            child: Text(
              (_guruData?['nama'] ?? _guruData?['name'])?.toString() ?? '-',
              style: const TextStyle(fontSize: 21, fontWeight: FontWeight.bold),
              textAlign: TextAlign.center,
            ),
          ),
          const SizedBox(height: 20),
          Card(
            child: Padding(
              padding: const EdgeInsets.all(16),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text('NIP', style: TextStyle(fontSize: 12, color: muted)),
                  const SizedBox(height: 3),
                  Text(
                    _guruData?['nip']?.toString() ?? '-',
                    style: const TextStyle(fontSize: 15),
                  ),
                  const Divider(height: 20),
                  Text('Email', style: TextStyle(fontSize: 12, color: muted)),
                  const SizedBox(height: 3),
                  Text(
                    _guruData?['email']?.toString() ?? '-',
                    style: const TextStyle(fontSize: 15),
                  ),
                ],
              ),
            ),
          ),
          const SizedBox(height: 18),
          Card(
            child: Column(
              children: [
                ListTile(
                  leading: const Icon(Icons.lock_reset),
                  title: const Text('Ubah Password'),
                  trailing: const Icon(Icons.chevron_right),
                  onTap: () => showChangePasswordDialog(context),
                ),
                const Divider(height: 1),
                ListTile(
                  leading: const Icon(Icons.settings),
                  title: const Text('Pengaturan Server'),
                  trailing: const Icon(Icons.chevron_right),
                  onTap: () {
                    Navigator.push(
                      context,
                      MaterialPageRoute(
                        builder: (_) => const SettingsScreen(),
                      ),
                    );
                  },
                ),
              ],
            ),
          ),
          const SizedBox(height: 16),
          ElevatedButton.icon(
            onPressed: _logout,
            icon: const Icon(Icons.logout),
            label: const Text('Logout'),
            style: ElevatedButton.styleFrom(backgroundColor: Colors.red),
          ),
        ],
      ),
    );
  }
}
