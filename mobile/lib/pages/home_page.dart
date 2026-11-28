import 'package:flutter/material.dart';
import 'package:intl/intl.dart';

import '../services/api_service.dart';
import '../utils/error_handler.dart';
import '../utils/wib_time_utils.dart';
import '../widgets/live_wib_clock.dart';
import 'absen_hari_ini.dart';
import 'role_select_page.dart';
import 'scan_qr.dart';

class HomePage extends StatefulWidget {
  const HomePage({super.key});

  @override
  State<HomePage> createState() => _HomePageState();
}

class _HomePageState extends State<HomePage> {
  String _userName = 'Loading...';
  String _userNip = 'Loading...';
  late final String _currentDate;
  List<dynamic> _classes = [];
  String? _errorMessage;
  bool _isLoading = true;
  bool _isRetrying = false;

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
      _isRetrying = true;
    });

    try {
      await Future.wait([
        _loadUserData(),
        _loadClassesData(),
      ]);
    } catch (e) {
      if (mounted) {
        setState(() {
          _errorMessage = ErrorHandler.getErrorMessage(e);
        });
      }
    } finally {
      if (mounted) {
        setState(() {
          _isLoading = false;
          _isRetrying = false;
        });
      }
    }
  }

  Future<void> _loadUserData() async {
    try {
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
    } catch (e) {
      if (mounted) {
        setState(() => _errorMessage = ErrorHandler.getErrorMessage(e));
      }
    }
  }

  Future<void> _loadClassesData() async {
    try {
      final response = await ApiService().getClasses();
      if (!mounted) return;

      if (response['success'] == true && response['data'] is List) {
        setState(() {
          _classes = List<dynamic>.from(response['data'] as List);
        });
      } else if (response['status_code'] != 401) {
        setState(() {
          _errorMessage =
              response['message']?.toString() ?? 'Gagal memuat data kelas';
        });
      }
    } catch (e) {
      if (mounted) {
        setState(() => _errorMessage = ErrorHandler.getErrorMessage(e));
      }
    }
  }

  Future<void> _testConnection() async {
    ErrorHandler.showLoadingDialog(context, 'Menguji koneksi ke server...');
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

  Future<void> _logout() async {
    try {
      await ApiService().logout();
      if (!mounted) return;
      Navigator.pushAndRemoveUntil(
        context,
        MaterialPageRoute(builder: (_) => const RoleSelectPage()),
        (route) => false,
      );
    } catch (e) {
      if (mounted) {
        ErrorHandler.showErrorSnackBar(
          context,
          'Error saat logout: ${ErrorHandler.getErrorMessage(e)}',
        );
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('Dashboard Guru'),
        backgroundColor: const Color(0xFF508eeb),
        automaticallyImplyLeading: false,
        actions: [
          IconButton(
            icon: const Icon(Icons.refresh),
            onPressed: _isRetrying ? null : _initializeData,
            tooltip: 'Refresh Data',
          ),
          IconButton(
            icon: const Icon(Icons.logout),
            onPressed: _logout,
            tooltip: 'Logout',
          ),
        ],
      ),
      floatingActionButton: FloatingActionButton(
        onPressed: () {
          Navigator.push(
            context,
            MaterialPageRoute(builder: (_) => const ScanQRPage()),
          );
        },
        backgroundColor: const Color(0xFF508eeb),
        tooltip: 'Scan QR Code',
        child: const Icon(Icons.qr_code_scanner, color: Colors.white),
      ),
      body: RefreshIndicator(
        onRefresh: _initializeData,
        child: _isLoading
            ? const Center(child: CircularProgressIndicator())
            : SingleChildScrollView(
                padding: const EdgeInsets.all(16.0),
                physics: const AlwaysScrollableScrollPhysics(),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    const Text(
                      'Selamat Datang !',
                      style:
                          TextStyle(fontSize: 28, fontWeight: FontWeight.bold),
                    ),
                    const SizedBox(height: 16),
                    _buildDataAbsensi(),
                    const SizedBox(height: 16),
                    _buildProfilGuru(),
                    const SizedBox(height: 16),
                    _buildKelasList(),
                    if (_errorMessage != null) ...[
                      const SizedBox(height: 16),
                      _buildErrorCard(context),
                    ],
                  ],
                ),
              ),
      ),
    );
  }

  Widget _buildDataAbsensi() {
    return Card(
      elevation: 4,
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
      child: Padding(
        padding: const EdgeInsets.all(16.0),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            const Text(
              'Data Absensi',
              style: TextStyle(fontSize: 20, fontWeight: FontWeight.w600),
            ),
            const SizedBox(height: 10),
            Row(
              children: [
                const Icon(Icons.calendar_today, size: 18, color: Colors.grey),
                const SizedBox(width: 8),
                Expanded(
                  child: Text(
                    _currentDate,
                    style: const TextStyle(fontSize: 16, color: Colors.grey),
                    overflow: TextOverflow.ellipsis,
                  ),
                ),
              ],
            ),
            const SizedBox(height: 10),
            const LiveWibClock(),
          ],
        ),
      ),
    );
  }

  Widget _buildProfilGuru() {
    return Card(
      elevation: 4,
      color: const Color(0xFFD1E1FB),
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
      child: Padding(
        padding: const EdgeInsets.all(16.0),
        child: Row(
          children: [
            Container(
              width: 64,
              height: 64,
              decoration: BoxDecoration(
                color: Colors.white,
                shape: BoxShape.circle,
                boxShadow: [
                  BoxShadow(
                    color: Colors.grey.withValues(alpha: 0.3),
                    spreadRadius: 2,
                    blurRadius: 5,
                    offset: const Offset(0, 3),
                  ),
                ],
              ),
              child: const Icon(
                Icons.person,
                size: 36,
                color: Color(0xFF508eeb),
              ),
            ),
            const SizedBox(width: 16),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    _userName,
                    style: const TextStyle(
                      fontSize: 19,
                      fontWeight: FontWeight.bold,
                    ),
                    overflow: TextOverflow.ellipsis,
                  ),
                  const SizedBox(height: 4),
                  Text(
                    'NIP: $_userNip',
                    style: const TextStyle(fontSize: 15, color: Colors.black54),
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildKelasList() {
    return Card(
      elevation: 4,
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
      child: Padding(
        padding: const EdgeInsets.all(16.0),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            const Text(
              'Daftar Kelas',
              style: TextStyle(fontSize: 18, fontWeight: FontWeight.w600),
            ),
            const SizedBox(height: 10),
            if (_classes.isEmpty)
              const Padding(
                padding: EdgeInsets.symmetric(vertical: 12),
                child: Text(
                  'Belum ada kelas ditugaskan pada tahun ajaran aktif.',
                  style: TextStyle(color: Colors.grey),
                ),
              )
            else
              ..._classes.map((kelas) {
                if (kelas is! Map) return const SizedBox.shrink();
                final className =
                    kelas['nama_kelas']?.toString() ?? 'Kelas Tidak Diketahui';
                final tingkat = kelas['tingkat']?.toString() ?? '';
                final jurusan = kelas['jurusan']?.toString() ?? '';
                final rawId = kelas['id'];
                final classId = rawId is int
                    ? rawId
                    : int.tryParse(rawId?.toString() ?? '');
                if (classId == null) return const SizedBox.shrink();

                return ListTile(
                  leading: const Icon(Icons.class_, color: Color(0xFF508eeb)),
                  title: Text(className),
                  subtitle: Text('$tingkat - $jurusan'),
                  trailing: const Icon(Icons.arrow_forward_ios, size: 16),
                  onTap: () {
                    Navigator.push(
                      context,
                      MaterialPageRoute(
                        builder: (_) => AbsenHariIniPage(id: classId),
                      ),
                    );
                  },
                );
              }),
          ],
        ),
      ),
    );
  }

  Widget _buildErrorCard(BuildContext context) {
    return Card(
      elevation: 4,
      color: Colors.red[50],
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
      child: Padding(
        padding: const EdgeInsets.all(16.0),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                Icon(Icons.error_outline, color: Colors.red[700]),
                const SizedBox(width: 8),
                const Text(
                  'Error',
                  style: TextStyle(
                    fontSize: 18,
                    fontWeight: FontWeight.bold,
                    color: Colors.red,
                  ),
                ),
              ],
            ),
            const SizedBox(height: 8),
            Text(_errorMessage!, style: const TextStyle(fontSize: 14)),
            const SizedBox(height: 12),
            Row(
              children: [
                Expanded(
                  child: ElevatedButton.icon(
                    onPressed: _isRetrying ? null : _initializeData,
                    icon: const Icon(Icons.refresh),
                    label: Text(_isRetrying ? 'Retrying...' : 'Coba Lagi'),
                    style: ElevatedButton.styleFrom(
                      backgroundColor: Colors.red[700],
                      foregroundColor: Colors.white,
                    ),
                  ),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: OutlinedButton.icon(
                    onPressed: _testConnection,
                    icon: const Icon(Icons.wifi),
                    label: const Text('Test Koneksi'),
                    style: OutlinedButton.styleFrom(
                      foregroundColor: Colors.red[700],
                      side: BorderSide(color: Colors.red[700]!),
                    ),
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
