import 'package:flutter/material.dart';
import 'package:intl/intl.dart';

import '../../services/api_service.dart';
import '../../theme/app_theme.dart';
import '../../utils/error_handler.dart';
import '../../utils/wib_time_utils.dart';
import '../../widgets/app_logo_badge.dart';
import '../../widgets/live_wib_clock.dart';
import '../scanner/scan_qr_screen.dart';
import 'absen_kelas_screen.dart';

class GuruHomeTab extends StatefulWidget {
  const GuruHomeTab({super.key});

  @override
  State<GuruHomeTab> createState() => _GuruHomeTabState();
}

class _GuruHomeTabState extends State<GuruHomeTab> {
  String _userName = 'Loading...';
  String _userNip = '-';
  late final String _currentDate;
  List<dynamic> _classes = [];
  String? _errorMessage;
  bool _isLoading = true;

  @override
  void initState() {
    super.initState();
    _currentDate = DateFormat('EEEE, d MMMM yyyy', 'id_ID')
        .format(WibTimeUtils.nowWib());
    _initializeData();
  }

  Future<void> _initializeData() async {
    if (!mounted) return;
    setState(() {
      _errorMessage = null;
      _isLoading = true;
    });

    try {
      await Future.wait([
        _loadUserData(),
        _loadClassesData(),
      ]);
    } catch (e) {
      if (mounted) {
        setState(() => _errorMessage = ErrorHandler.getErrorMessage(e));
      }
    } finally {
      if (mounted) {
        setState(() => _isLoading = false);
      }
    }
  }

  Future<void> _loadUserData() async {
    final response = await ApiService().getCurrentUser();
    if (!mounted) return;

    if (response['success'] == true) {
      final userData = response['data'] ?? response['user'];
      if (userData is Map) {
        setState(() {
          _userName =
              (userData['nama'] ?? userData['name'])?.toString() ?? 'Guru';
          _userNip = userData['nip']?.toString() ?? '-';
        });
        return;
      }
    }

    if (response['status_code'] != 401) {
      setState(() {
        _errorMessage =
            response['message']?.toString() ?? 'Gagal memuat profil guru';
      });
    }
  }

  Future<void> _loadClassesData() async {
    final response = await ApiService().getClasses();
    if (!mounted) return;

    if (response['success'] == true && response['data'] is List) {
      setState(() {
        _classes = List<dynamic>.from(response['data'] as List);
      });
    } else if (response['status_code'] != 401) {
      setState(() {
        _errorMessage =
            response['message']?.toString() ?? 'Gagal memuat daftar kelas';
      });
    }
  }

  Future<void> _testConnection() async {
    ErrorHandler.showLoadingDialog(context, 'Menguji koneksi server...');
    final res = await ApiService().testConnection();
    if (!mounted) return;
    ErrorHandler.hideLoadingDialog(context);

    if (res['success'] == true) {
      ErrorHandler.showSuccessSnackBar(context, 'Koneksi server berhasil!');
    } else {
      ErrorHandler.showErrorSnackBar(
        context,
        res['message']?.toString() ?? 'Tidak dapat terhubung ke server.',
      );
    }
  }

  @override
  Widget build(BuildContext context) {
    final muted = Theme.of(context).colorScheme.onSurfaceVariant;

    return Scaffold(
      floatingActionButton: FloatingActionButton.extended(
        onPressed: () {
          Navigator.push(
            context,
            MaterialPageRoute(builder: (_) => const ScanQrScreen()),
          );
        },
        icon: const Icon(Icons.qr_code_scanner),
        label: const Text('Scan QR'),
      ),
      body: _isLoading
          ? const Center(child: CircularProgressIndicator())
          : RefreshIndicator(
              onRefresh: _initializeData,
              child: SingleChildScrollView(
                physics: const AlwaysScrollableScrollPhysics(),
                padding: const EdgeInsets.fromLTRB(16, 16, 16, 88),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    Container(
                      padding: const EdgeInsets.all(18),
                      decoration: BoxDecoration(
                        gradient: AppTheme.heroGradient,
                        borderRadius: BorderRadius.circular(18),
                      ),
                      child: Row(
                        children: [
                          const AppLogoBadge(
                            size: 58,
                            padding: 8,
                            borderRadius: 16,
                          ),
                          const SizedBox(width: 14),
                          Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Text(
                                  _userName,
                                  style: const TextStyle(
                                    fontSize: 18,
                                    fontWeight: FontWeight.w800,
                                    color: Colors.white,
                                  ),
                                  overflow: TextOverflow.ellipsis,
                                ),
                                const SizedBox(height: 4),
                                Text(
                                  'NIP $_userNip',
                                  style: TextStyle(
                                    fontSize: 13,
                                    color: Colors.white.withValues(alpha: 0.88),
                                  ),
                                ),
                              ],
                            ),
                          ),
                        ],
                      ),
                    ),
                    const SizedBox(height: 14),
                    Card(
                      child: Padding(
                        padding: const EdgeInsets.all(16),
                        child: Row(
                          children: [
                            Expanded(
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  const Text(
                                    'Hari Ini',
                                    style: TextStyle(
                                      fontSize: 15,
                                      fontWeight: FontWeight.w700,
                                    ),
                                  ),
                                  const SizedBox(height: 4),
                                  Text(
                                    _currentDate,
                                    style: TextStyle(fontSize: 13, color: muted),
                                  ),
                                ],
                              ),
                            ),
                            const LiveWibClock(),
                          ],
                        ),
                      ),
                    ),
                    const SizedBox(height: 14),
                    if (_errorMessage != null) ...[
                      _buildErrorCard(),
                      const SizedBox(height: 14),
                    ],
                    Card(
                      child: Padding(
                        padding: const EdgeInsets.all(16),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            const Text(
                              'Daftar Kelas',
                              style: TextStyle(
                                fontSize: 17,
                                fontWeight: FontWeight.w700,
                              ),
                            ),
                            const SizedBox(height: 8),
                            if (_classes.isEmpty)
                              Padding(
                                padding:
                                    const EdgeInsets.symmetric(vertical: 12),
                                child: Text(
                                  'Belum ada kelas ditugaskan pada tahun ajaran aktif.',
                                  style: TextStyle(color: muted),
                                ),
                              )
                            else
                              ..._classes.map((kelas) {
                                if (kelas is! Map) {
                                  return const SizedBox.shrink();
                                }
                                final className =
                                    kelas['nama_kelas']?.toString() ??
                                        'Kelas Tidak Diketahui';
                                final tingkat =
                                    kelas['tingkat']?.toString() ?? '';
                                final jurusan =
                                    kelas['jurusan']?.toString() ?? '';
                                final rawId = kelas['id'];
                                final classId = rawId is int
                                    ? rawId
                                    : int.tryParse(rawId?.toString() ?? '');
                                if (classId == null) {
                                  return const SizedBox.shrink();
                                }

                                return ListTile(
                                  contentPadding: EdgeInsets.zero,
                                  leading: CircleAvatar(
                                    backgroundColor: AppTheme.primaryBright
                                        .withValues(alpha: 0.12),
                                    child: const Icon(
                                      Icons.class_rounded,
                                      color: AppTheme.primaryBright,
                                    ),
                                  ),
                                  title: Text(
                                    className,
                                    style: const TextStyle(
                                      fontWeight: FontWeight.w600,
                                    ),
                                  ),
                                  subtitle: Text('$tingkat • $jurusan'),
                                  trailing: const Icon(Icons.chevron_right),
                                  onTap: () {
                                    Navigator.push(
                                      context,
                                      MaterialPageRoute(
                                        builder: (_) =>
                                            AbsenKelasScreen(id: classId),
                                      ),
                                    );
                                  },
                                );
                              }),
                          ],
                        ),
                      ),
                    ),
                  ],
                ),
              ),
            ),
    );
  }

  Widget _buildErrorCard() {
    return Card(
      color: Colors.red.withValues(alpha: 0.08),
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              _errorMessage!,
              style: const TextStyle(fontSize: 14, color: Colors.red),
            ),
            const SizedBox(height: 12),
            Row(
              children: [
                Expanded(
                  child: ElevatedButton.icon(
                    onPressed: _initializeData,
                    icon: const Icon(Icons.refresh),
                    label: const Text('Coba Lagi'),
                    style: ElevatedButton.styleFrom(
                      backgroundColor: Colors.red,
                    ),
                  ),
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: OutlinedButton.icon(
                    onPressed: _testConnection,
                    icon: const Icon(Icons.wifi),
                    label: const Text('Test Koneksi'),
                  ),
                ),
              ],
            ),
          ],
        ),
      ),
    );
  }
}
