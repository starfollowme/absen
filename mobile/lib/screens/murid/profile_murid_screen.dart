import 'package:flutter/material.dart';

import '../../services/api_service.dart';
import '../../utils/error_handler.dart';
import '../../widgets/app_logo_badge.dart';
import '../../widgets/change_password_dialog.dart';
import '../auth/role_select_screen.dart';
import '../auth/settings_screen.dart';

class ProfileMuridScreen extends StatefulWidget {
  const ProfileMuridScreen({super.key});

  @override
  State<ProfileMuridScreen> createState() => _ProfileMuridScreenState();
}

class _ProfileMuridScreenState extends State<ProfileMuridScreen> {
  Map<String, dynamic>? _muridData;
  bool _isLoading = true;
  String? _errorMessage;

  @override
  void initState() {
    super.initState();
    _fetchMuridProfile();
  }

  Future<void> _fetchMuridProfile() async {
    if (!mounted) return;
    setState(() {
      _isLoading = true;
      _errorMessage = null;
    });

    try {
      final res = await ApiService().getMuridProfile();
      if (!mounted) return;

      if (res['success'] == true && res['murid'] is Map) {
        setState(() {
          _muridData = Map<String, dynamic>.from(res['murid'] as Map);
          _isLoading = false;
        });
      } else {
        setState(() {
          _errorMessage =
              res['message']?.toString() ?? 'Gagal memuat profil murid';
          _isLoading = false;
        });
      }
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
    return Scaffold(
      appBar: AppBar(
        title: const Text('Profil Murid'),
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
      body: _isLoading
          ? const Center(child: CircularProgressIndicator())
          : _errorMessage != null
              ? Center(
                  child: Padding(
                    padding: const EdgeInsets.all(24.0),
                    child: Column(
                      mainAxisAlignment: MainAxisAlignment.center,
                      children: [
                        Text(_errorMessage!, textAlign: TextAlign.center),
                        const SizedBox(height: 12),
                        ElevatedButton.icon(
                          onPressed: _fetchMuridProfile,
                          icon: const Icon(Icons.refresh),
                          label: const Text('Coba Lagi'),
                        ),
                      ],
                    ),
                  ),
                )
              : SingleChildScrollView(
                  padding: const EdgeInsets.all(20.0),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.stretch,
                    children: [
                      const Center(
                        child: AppLogoBadge(
                          size: 86,
                          padding: 12,
                          borderRadius: 24,
                        ),
                      ),
                      const SizedBox(height: 16),
                      Center(
                        child: Text(
                          _muridData?['nama']?.toString() ?? '-',
                          style: const TextStyle(
                            fontSize: 22,
                            fontWeight: FontWeight.bold,
                          ),
                          textAlign: TextAlign.center,
                        ),
                      ),
                      const SizedBox(height: 20),
                      Card(
                        child: Padding(
                          padding: const EdgeInsets.all(16),
                          child: Column(
                            children: [
                              _buildInfoRow(
                                'NIS',
                                _muridData?['nis']?.toString() ?? '-',
                              ),
                              _buildInfoRow(
                                'Kelas',
                                (_muridData?['kelas'] is Map
                                        ? _muridData!['kelas']['nama_kelas']
                                        : null)
                                    ?.toString() ??
                                    '-',
                              ),
                              _buildInfoRow(
                                'Program Keahlian',
                                (_muridData?['program_keahlian'] ??
                                            (_muridData?['kelas'] is Map
                                                ? _muridData!['kelas']['jurusan']
                                                : null))
                                        ?.toString() ??
                                    '-',
                              ),
                              _buildInfoRow(
                                'Tahun Ajaran',
                                _muridData?['tahun_masuk']?.toString() ?? '-',
                              ),
                              _buildInfoRow(
                                'Jenis Kelamin',
                                _muridData?['jenis_kelamin']?.toString() ?? '-',
                              ),
                              _buildInfoRow(
                                'No. Telepon',
                                _muridData?['no_telp']?.toString() ?? '-',
                              ),
                              _buildInfoRow(
                                'Alamat',
                                _muridData?['alamat']?.toString() ?? '-',
                                showDivider: false,
                              ),
                            ],
                          ),
                        ),
                      ),
                      const SizedBox(height: 20),
                      OutlinedButton.icon(
                        onPressed: () => showChangePasswordDialog(context),
                        icon: const Icon(Icons.lock_reset),
                        label: const Text('Ubah Password'),
                      ),
                      const SizedBox(height: 12),
                      ElevatedButton.icon(
                        onPressed: _logout,
                        icon: const Icon(Icons.logout),
                        label: const Text('Logout'),
                        style: ElevatedButton.styleFrom(
                          backgroundColor: Colors.red,
                        ),
                      ),
                    ],
                  ),
                ),
    );
  }

  Widget _buildInfoRow(String label, String value, {bool showDivider = true}) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 10.0),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            label,
            style: TextStyle(
              fontSize: 12,
              color: Theme.of(context).colorScheme.onSurfaceVariant,
            ),
          ),
          const SizedBox(height: 3),
          Text(value, style: const TextStyle(fontSize: 15)),
          if (showDivider) const Divider(height: 16),
        ],
      ),
    );
  }
}
