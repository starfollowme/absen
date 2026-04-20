import 'package:flutter/material.dart';
import 'package:flutter/foundation.dart';
import 'package:intl/intl.dart';
import 'package:flutter_absensi/services/api_service.dart';
import 'package:flutter_absensi/utils/error_handler.dart';
import 'package:image_picker/image_picker.dart';
import 'dart:io';
import 'login_page.dart';
// Removed scan_qr.dart import as QR scanning is disabled for students
import 'riwayat_absensi_page.dart';
import 'profile_page.dart';
import 'upload_success_page.dart';
import 'upload_bukti_page.dart';

class DashboardMuridPage extends StatefulWidget {
  const DashboardMuridPage({Key? key}) : super(key: key);

  @override
  _DashboardMuridPageState createState() => _DashboardMuridPageState();
}

class _DashboardMuridPageState extends State<DashboardMuridPage> {
  int _selectedIndex = 0;
  late List<Widget> _pages;
  String _userName = 'Memuat...';
  String _userNis = 'Memuat...';
  String _kelasName = 'Memuat...';
  int _kelasId = 0;
  int _muridId = 0;
  String _currentDate = '';
  bool _isLoading = true;
  bool _isRetrying = false;
  bool _isAbsen = false;
  String _statusAbsensi = 'belum_absen';
  String? _errorMessage;

  // Rekap bulan ini
  int _hadir = 0;
  int _izin = 0;
  int _sakit = 0;
  int _alpha = 0;
  int _terlambat = 0;

  // Riwayat terbaru (dashboard)
  bool _isLoadingRiwayat = false;
  String? _errorRiwayat;
  List<Map<String, dynamic>> _riwayatTerbaru = [];

  @override
  void initState() {
    super.initState();
    _pages = [
      const SizedBox.shrink(), // Akan diganti dengan konten dashboard
      const ProfilePage(),
    ];
    _setCurrentDate();
    // Jalankan fetch data dengan delay untuk memastikan widget sudah terpasang
    Future.delayed(Duration.zero, _fetchData);
  }

  Future<void> _fetchData() async {
    setState(() {
      _isLoading = true;
      _isAbsen = false;
      _statusAbsensi = 'belum_absen';
    });

    await _fetchUserData();

    await Future.wait([
      _fetchAbsensiStatus(),
      _fetchRekapBulan(),
      _fetchRiwayatTerbaru(),
    ]);

    if (mounted) {
      setState(() {
        _isLoading = false;
      });
    }
  }

  Future<void> _fetchRiwayatTerbaru() async {
    try {
      setState(() {
        _isLoadingRiwayat = true;
        _errorRiwayat = null;
      });
      final now = DateTime.now();
      final resp = await ApiService().getMuridRiwayat(
        bulan: now.month,
        tahun: now.year,
        perPage: 5,
        page: 1,
      );
      if (!mounted) return;
      if (resp['success'] == true) {
        final data = resp['data'];
        List list = [];
        if (data is Map && data['data'] is List) list = data['data'];
        if (data is List) list = data;
        setState(() {
          _riwayatTerbaru = list
              .whereType<Map>()
              .map((e) => Map<String, dynamic>.from(e as Map))
              .toList();
          _isLoadingRiwayat = false;
        });
      } else {
        setState(() {
          _isLoadingRiwayat = false;
          _errorRiwayat = resp['message']?.toString() ?? 'Gagal memuat riwayat';
        });
      }
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _isLoadingRiwayat = false;
        _errorRiwayat = 'Gagal memuat riwayat: ${e.toString()}';
      });
    }
  }

  void _setCurrentDate() {
    final now = DateTime.now();
    final formatter = DateFormat('EEEE, d MMMM yyyy', 'id_ID');
    setState(() {
      _currentDate = formatter.format(now);
    });
  }

  // ====== Helper parsers agar fleksibel dengan bentuk JSON dari backend ======
  String _pickString(dynamic v, [String fallback = '']) {
    if (v == null) return fallback;
    final s = v.toString().trim();
    return s.isEmpty ? fallback : s;
  }

  String _extractNama(Map data, Map user) {
    // prioritas: user.name -> murid.nama
    final a = _pickString(user['name']);
    if (a.isNotEmpty) return a;
    final b = _pickString(data['nama']);
    return b.isNotEmpty ? b : 'Murid';
  }

  String _extractNis(Map data, Map user) {
    // prioritas: murid.nis -> user.nip (di backend NIS murid = user.nip)
    final a = _pickString(data['nis']);
    if (a.isNotEmpty) return a;
    final b = _pickString(user['nip']);
    return b.isNotEmpty ? b : 'NIS tidak tersedia';
  }

  String _extractKelas(Map data) {
    // cari di murid.kelas.nama_kelas / nama / kelas
    final kelas = data['kelas'];
    if (kelas is Map) {
      final a = _pickString(kelas['nama_kelas']);
      if (a.isNotEmpty) return a;
      final b = _pickString(kelas['nama']);
      if (b.isNotEmpty) return b;
      final c = _pickString(kelas['kelas']);
      if (c.isNotEmpty) return c;
    }
    // mungkin API flatten: data.nama_kelas / data.kelas
    final d = _pickString(data['nama_kelas']);
    if (d.isNotEmpty) return d;
    final e = _pickString(data['kelas']);
    if (e.isNotEmpty) return e;
    return 'Kelas tidak tersedia';
  }

  /// Ambil identitas murid dari berbagai sumber fallback
  void _fillIdentityFromAny({Map? murid, Map? user, Map? fromAbsensi}) {
    final m = murid ?? <String, dynamic>{};
    final u = user ?? <String, dynamic>{};

    // Jika fromAbsensi mengandung murid, merge sebagai fallback
    Map f = fromAbsensi ?? const {};
    if (f['murid'] is Map) {
      f = Map<String, dynamic>.from(f['murid']);
    }
    final merged = {
      ...f,
      ...Map<String, dynamic>.from(m),
    };

    setState(() {
      _userName = _extractNama(merged, Map<String, dynamic>.from(u));
      _userNis = _extractNis(merged, Map<String, dynamic>.from(u));
      _kelasName = _extractKelas(merged);
      _kelasId = int.tryParse(_pickString(merged['kelas_id'], '0')) ?? 0;
      _muridId = int.tryParse(_pickString(merged['id'], '0')) ?? 0;
      _errorMessage = null;
    });
  }

  Future<void> _fetchUserData() async {
    try {
      final response = await ApiService().getMuridAuthenticatedUser();
      if (!context.mounted) return;

      if (response['success'] == true) {
        // Bentuk resmi: { success, murid: {...}, user: {...} }
        // Beberapa instance mungkin: { success, data: { murid: {...}, user: {...} } }
        final root = response;
        final dataNode = root['data'];
        final muridNode = (root['murid'] is Map)
            ? Map<String, dynamic>.from(root['murid'])
            : (dataNode is Map && dataNode['murid'] is Map)
                ? Map<String, dynamic>.from(dataNode['murid'])
                : (dataNode is Map)
                    ? Map<String, dynamic>.from(dataNode)
                    : <String, dynamic>{};
        final userNode = (root['user'] is Map)
            ? Map<String, dynamic>.from(root['user'])
            : (dataNode is Map && dataNode['user'] is Map)
                ? Map<String, dynamic>.from(dataNode['user'])
                : <String, dynamic>{};

        _fillIdentityFromAny(murid: muridNode, user: userNode);
        return;
      }

      // Kalau gagal (mis. role tidak sesuai), coba fallback dari endpoint lain
      await _fallbackIdentityFromOtherEndpoints();
    } catch (e) {
      // Jika error, masih coba fallback dari endpoint lain
      await _fallbackIdentityFromOtherEndpoints();
      if (mounted && _userNis == 'Memuat...' && _kelasName == 'Memuat...') {
        setState(() {
          _userName = 'Memuat...';
          _userNis = 'Memuat...';
          _kelasName = 'Memuat...';
          _errorMessage = 'Error saat memuat data pengguna: ${e.toString()}';
        });
      }
    }
  }

  Future<void> _fallbackIdentityFromOtherEndpoints() async {
    try {
      // 1) Coba dari status hari ini; banyak API menyertakan relasi murid+kelas
      final todayResp = await ApiService().getMuridTodayStatus();
      if (todayResp['success'] == true && todayResp['data'] is Map) {
        final data = Map<String, dynamic>.from(todayResp['data']);
        _fillIdentityFromAny(fromAbsensi: data);
        return;
      }

      // 2) Coba ambil 1 riwayat terakhir
      final now = DateTime.now();
      final riw = await ApiService().getMuridRiwayat(bulan: now.month, tahun: now.year, perPage: 1);
      if (riw['success'] == true) {
        final d = riw['data'];
        List list = [];
        if (d is Map && d['data'] is List) list = d['data'];
        if (d is List) list = d;
        if (list.isNotEmpty && list.first is Map) {
          _fillIdentityFromAny(fromAbsensi: Map<String, dynamic>.from(list.first));
          return;
        }
      }
    } catch (_) {}
  }

  Future<void> _fetchAbsensiStatus() async {
    try {
      final response = await ApiService().getMuridTodayStatus();
      if (response['success'] == true) {
        // Prefer the top-level flags from API for robustness
        bool absenHariIni = response['is_absen'] == true;

        // Determine status with safe fallbacks
        String statusAbsensi = 'belum_absen';
        final data = response['data'];
        if (data is Map && _pickString(data['status']).isNotEmpty) {
          statusAbsensi = _pickString(data['status']).toLowerCase();
        } else {
          statusAbsensi = _pickString(response['status'], 'belum_absen').toLowerCase();
        }

        // If API didn't give is_absen, infer from nested tanggal
        if (!absenHariIni && data is Map) {
          final tanggalStr = _pickString(data['tanggal']);
          if (tanggalStr.isNotEmpty) {
            try {
              final today = DateTime.now();
              final parts = tanggalStr.split('-');
              if (parts.length == 3) {
                final tgl = DateTime(int.parse(parts[0]), int.parse(parts[1]), int.parse(parts[2]));
                absenHariIni = tgl.year == today.year && tgl.month == today.month && tgl.day == today.day;
              }
            } catch (_) {}
          }
        }

        setState(() {
          _isAbsen = absenHariIni;
          _statusAbsensi = statusAbsensi;
        });
      } else {
        // If API call fails, default to not attended
        setState(() {
          _isAbsen = false;
          _statusAbsensi = 'belum_absen';
        });
      }
    } catch (e) {
      // On error, default to not attended
      setState(() {
        _isAbsen = false;
        _statusAbsensi = 'belum_absen';
      });
    }
  }

  Future<void> _fetchRekapBulan() async {
    try {
      final now = DateTime.now();
      final resp = await ApiService().getMuridRiwayat(bulan: now.month, tahun: now.year, perPage: 400);
      if (resp['success'] == true) {
        final data = resp['data'];
        List<dynamic> items = [];
        if (data is Map && data['data'] is List) {
          items = List<dynamic>.from(data['data']);
        } else if (data is List) {
          items = data;
        }
        int hadir = 0, izin = 0, sakit = 0, alpha = 0, terlambat = 0;
        for (final it in items) {
          if (it is Map) {
            final status = (it['status']?.toString() ?? '').toLowerCase();
            switch (status) {
              case 'hadir':
                hadir++;
                break;
              case 'izin':
                izin++;
                break;
              case 'sakit':
                sakit++;
                break;
              case 'alpha':
                alpha++;
                break;
              case 'terlambat':
                terlambat++;
                break;
            }
          }
        }
        if (mounted) {
          setState(() {
            _hadir = hadir;
            _izin = izin;
            _sakit = sakit;
            _alpha = alpha;
            _terlambat = terlambat;
          });
        }
      }
    } catch (e) {
      // ignore
    }
  }

  void _logout() async {
    try {
      await ApiService().logout();
      if (!context.mounted) return;
      Navigator.pushReplacement(
        context,
        MaterialPageRoute(builder: (_) => const LoginPage()),
      );
    } catch (e) {
      if (!context.mounted) return;
      ErrorHandler.showErrorSnackBar(context, 'Error saat logout: ${e.toString()}');
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('e-Absen Sebelas'),
        backgroundColor: const Color(0xFF508eeb),
        actions: [
          if (_errorMessage != null)
            IconButton(
              icon: const Icon(Icons.refresh),
              onPressed: _isRetrying
                  ? null
                  : () {
                      Navigator.pushReplacement(
                        context,
                        MaterialPageRoute(builder: (context) => const DashboardMuridPage()),
                      );
                    },
              tooltip: 'Refresh Data',
            ),
          IconButton(
            icon: const Icon(Icons.logout),
            onPressed: _logout,
            tooltip: 'Logout',
          ),
        ],
      ),
      body: IndexedStack(
        index: _selectedIndex,
        children: [
          _buildHomePage(),
          _pages[1],
        ],
      ),
      bottomNavigationBar: NavigationBar(
        selectedIndex: _selectedIndex,
        onDestinationSelected: _onItemTapped,
        indicatorColor: const Color(0xFF508eeb).withOpacity(0.2),
        backgroundColor: Colors.white,
        elevation: 10,
        destinations: const [
          NavigationDestination(
            icon: Icon(Icons.home_outlined),
            selectedIcon: Icon(Icons.home, color: Color(0xFF508eeb)),
            label: 'Beranda',
          ),
          NavigationDestination(
            icon: Icon(Icons.person_outline),
            selectedIcon: Icon(Icons.person, color: Color(0xFF508eeb)),
            label: 'Profil',
          ),
        ],
      ),
    );
  }

  void _onItemTapped(int index) {
    setState(() {
      _selectedIndex = index;
    });
  }

  Widget _buildHomePage() {
    return RefreshIndicator(
      onRefresh: () async {
        Navigator.pushReplacement(
          context,
          MaterialPageRoute(builder: (context) => const DashboardMuridPage()),
        );
      },
      child: TweenAnimationBuilder<double>(
        tween: Tween(begin: 0.0, end: 1.0),
        duration: const Duration(milliseconds: 600),
        curve: Curves.easeOut,
        builder: (context, value, child) {
          return Transform.translate(
            offset: Offset(0, 30 * (1 - value)),
            child: Opacity(
              opacity: value,
              child: child,
            ),
          );
        },
        child: SingleChildScrollView(
          padding: const EdgeInsets.all(16.0),
          physics: const AlwaysScrollableScrollPhysics(),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              const Text(
                'Selamat Datang !',
                style: TextStyle(fontSize: 28, fontWeight: FontWeight.bold),
              ),
              const SizedBox(height: 20),
              _buildProfilMurid(),
              const SizedBox(height: 20),
              _buildStatusAbsen(),
              const SizedBox(height: 20),
              _buildStudentQrCode(),
              const SizedBox(height: 20),
              _buildRekapBulan(),
              const SizedBox(height: 20),
              _buildMenuUtama(),
              if (_errorMessage != null) ...[
                const SizedBox(height: 20),
                _buildErrorCard(context),
              ],
            ],
          ),
        ),
      ),
    );
  }

  // ===== Riwayat Terbaru (ringkas di dashboard) =====
  Widget _buildRiwayatTerbaruCard() {
    return Card(
      elevation: 4,
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
      child: Padding(
        padding: const EdgeInsets.all(16.0),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                const Expanded(
                  child: Text(
                    'Riwayat Absen (Terbaru)',
                    style: TextStyle(fontSize: 18, fontWeight: FontWeight.bold),
                  ),
                ),
                TextButton(
                  onPressed: () {
                    Navigator.push(
                      context,
                      MaterialPageRoute(builder: (_) => const RiwayatAbsensiPage()),
                    );
                  },
                  child: const Text('Lihat Semua'),
                )
              ],
            ),
            const SizedBox(height: 8),
            if (_isLoadingRiwayat)
              const Center(child: Padding(
                padding: EdgeInsets.symmetric(vertical: 24.0),
                child: CircularProgressIndicator(),
              ))
            else if (_errorRiwayat != null)
              Padding(
                padding: const EdgeInsets.symmetric(vertical: 12.0),
                child: Text(
                  _errorRiwayat!,
                  style: const TextStyle(color: Colors.red),
                ),
              )
            else if (_riwayatTerbaru.isEmpty)
              const Padding(
                padding: EdgeInsets.symmetric(vertical: 12.0),
                child: Text('Belum ada riwayat bulan ini'),
              )
            else
              Column(
                children: _riwayatTerbaru.map((it) {
                  final tanggal = (it['tanggal']?.toString() ?? '-');
                  final waktu = (it['waktu']?.toString() ?? '-');
                  final status = (it['status']?.toString() ?? '-');
                  final ket = (it['keterangan']?.toString() ?? '');
                  return ListTile(
                    leading: CircleAvatar(
                      backgroundColor: _statusColor(status).withOpacity(0.15),
                      child: Text(
                        _statusLetter(status),
                        style: TextStyle(
                          color: _statusColor(status),
                          fontWeight: FontWeight.bold,
                        ),
                      ),
                    ),
                    title: Text(_formatTanggalShort(tanggal)),
                    subtitle: Text('Jam: ${waktu == 'null' ? '-' : waktu} • Status: ${status.isEmpty ? '-' : status}'),
                    onTap: () => _showDetailRiwayat(it),
                  );
                }).toList(),
              ),
          ],
        ),
      ),
    );
  }

  String _formatTanggalShort(String raw) {
    try {
      final dt = DateTime.parse(raw);
      return DateFormat('EEE, d MMM', 'id_ID').format(dt);
    } catch (_) {
      return raw;
    }
  }

  Color _statusColor(String status) {
    switch (status.toLowerCase()) {
      case 'hadir':
        return const Color(0xFF4CAF50);
      case 'terlambat':
        return const Color(0xFFFF9800);
      case 'sakit':
        return const Color(0xFF2196F3);
      case 'izin':
        return const Color(0xFF009688);
      case 'alpha':
      case 'alpa':
        return const Color(0xFFF44336);
      default:
        return Colors.grey;
    }
  }

  String _statusLetter(String status) {
    switch (status.toLowerCase()) {
      case 'hadir':
        return 'H';
      case 'terlambat':
        return 'T';
      case 'sakit':
        return 'S';
      case 'izin':
        return 'I';
      case 'alpha':
      case 'alpa':
        return 'A';
      default:
        return '?';
    }
  }

  void _showDetailRiwayat(Map<String, dynamic> item) {
    final tanggal = (item['tanggal']?.toString() ?? '-');
    final waktu = (item['waktu']?.toString() ?? '-');
    final status = (item['status']?.toString() ?? '-');
    final ket = (item['keterangan']?.toString() ?? '-');
    showModalBottomSheet(
      context: context,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(16)),
      ),
      builder: (_) {
        return Padding(
          padding: const EdgeInsets.all(16.0),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                children: [
                  CircleAvatar(
                    backgroundColor: _statusColor(status).withOpacity(0.15),
                    child: Text(
                      _statusLetter(status),
                      style: TextStyle(
                        color: _statusColor(status),
                        fontWeight: FontWeight.bold,
                      ),
                    ),
                  ),
                  const SizedBox(width: 12),
                  Expanded(
                    child: Text(
                      'Detail Absensi',
                      style: Theme.of(context).textTheme.titleMedium?.copyWith(fontWeight: FontWeight.bold),
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 12),
              _detailRow('Tanggal', _formatTanggalShort(tanggal)),
              _detailRow('Waktu', waktu == 'null' ? '-' : waktu),
              _detailRow('Status', status),
              _detailRow('Keterangan', ket.isEmpty ? '-' : ket),
              const SizedBox(height: 8),
              Align(
                alignment: Alignment.centerRight,
                child: TextButton(
                  onPressed: () => Navigator.pop(context),
                  child: const Text('Tutup'),
                ),
              )
            ],
          ),
        );
      },
    );
  }

  Widget _detailRow(String label, String value) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 4.0),
      child: Row(
        children: [
          SizedBox(width: 100, child: Text(label, style: const TextStyle(color: Colors.grey))),
          const SizedBox(width: 8),
          Expanded(child: Text(value)),
        ],
      ),
    );
  }

  Widget _buildStatusAbsen() {
    if (_isLoading) {
      return const Center(child: CircularProgressIndicator());
    }
    
    // Determine status color and text based on actual status
    Color statusColor;
    String statusText;
    IconData statusIcon;
    
    // Default status for not attended should be 'alpha'
    if (!_isAbsen) {
      // Show 'Alpha' for not attended students
      statusColor = const Color(0xFFF44336); // Red for alpha
      statusText = 'Alpha';
      statusIcon = Icons.cancel;
    } else {
      switch (_statusAbsensi.toLowerCase()) {
        case 'hadir':
          statusColor = const Color(0xFF4CAF50); // Green
          statusText = 'Hadir';
          statusIcon = Icons.check_circle;
          break;
        case 'terlambat':
          statusColor = const Color(0xFFFF9800); // Orange
          statusText = 'Terlambat';
          statusIcon = Icons.access_time;
          break;
        case 'sakit':
          statusColor = const Color(0xFF2196F3); // Blue
          statusText = 'Sakit';
          statusIcon = Icons.healing;
          break;
        case 'izin':
          statusColor = const Color(0xFF009688); // Teal
          statusText = 'Izin';
          statusIcon = Icons.event_note;
          break;
        case 'alpha':
          statusColor = const Color(0xFFF44336); // Red
          statusText = 'Alpha';
          statusIcon = Icons.cancel;
          break;
        default:
          statusColor = const Color(0xFF4CAF50); // Green as default
          statusText = 'Sudah Absen';
          statusIcon = Icons.check_circle;
      }
    }
    
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.symmetric(vertical: 16.0, horizontal: 20.0),
      decoration: BoxDecoration(
        color: statusColor,
        borderRadius: BorderRadius.circular(12),
        boxShadow: [
          BoxShadow(
            color: statusColor.withOpacity(0.3),
            blurRadius: 8,
            offset: const Offset(0, 4),
          ),
        ],
      ),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.center,
        children: [
          Icon(
            statusIcon,
            color: Colors.white,
            size: 24,
          ),
          const SizedBox(width: 12),
          Text(
            'Status: $statusText',
            style: const TextStyle(
              fontSize: 20, 
              fontWeight: FontWeight.bold, 
              color: Colors.white
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildProfilMurid() {
    return Card(
      elevation: 4,
      color: const Color(0xFFD1E1FB),
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
      child: Padding(
        padding: const EdgeInsets.all(16.0),
        child: Row(
          children: [
            CircleAvatar(
              radius: 30,
              backgroundColor: Colors.blue.shade100,
              child: const Icon(Icons.person, size: 40, color: Color(0xFF508eeb)),
            ),
            const SizedBox(width: 16),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    _userName,
                    style: const TextStyle(fontSize: 18, fontWeight: FontWeight.bold),
                    overflow: TextOverflow.ellipsis,
                  ),
                  const SizedBox(height: 4),
                  Text(
                    'NIS: $_userNis',
                    style: const TextStyle(fontSize: 14),
                  ),
                  const SizedBox(height: 4),
                  Text(
                    'Kelas: $_kelasName',
                    style: const TextStyle(fontSize: 14),
                  ),
                  const SizedBox(height: 4),
                  Text(
                    _currentDate,
                    style: const TextStyle(fontSize: 12, fontStyle: FontStyle.italic),
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildRekapBulan() {
    if (_isLoading) {
      return const Center(child: CircularProgressIndicator());
    }
    final now = DateTime.now();
    final monthName = DateFormat('MMMM', 'id_ID').format(now); // Get current month name in Indonesian
    return Card(
      elevation: 4,
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
      child: Padding(
        padding: const EdgeInsets.all(16.0),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              'Rekap $monthName',
              style: const TextStyle(fontSize: 18, fontWeight: FontWeight.bold),
            ),
            const SizedBox(height: 16),
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceAround,
              children: [
                _buildRekapItem('Hadir', _hadir.toString(), Colors.blue, Icons.check_circle),
                _buildRekapItem('Terlambat', _terlambat.toString(), Colors.orange, Icons.access_time),
                _buildRekapItem('Izin', _izin.toString(), Colors.green, Icons.event_note),
                _buildRekapItem('Sakit', _sakit.toString(), Colors.blue, Icons.healing),
                _buildRekapItem('Alpa', _alpha.toString(), Colors.red, Icons.cancel),
              ],
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildRekapItem(String label, String count, Color color, IconData icon) {
    return Column(
      children: [
        CircleAvatar(
          radius: 20,
          backgroundColor: color.withOpacity(0.2),
          child: Icon(icon, color: color),
        ),
        const SizedBox(height: 8),
        Text(
          count,
          style: TextStyle(fontSize: 16, fontWeight: FontWeight.bold, color: color),
        ),
        const SizedBox(height: 4),
        Text(
          label,
          style: const TextStyle(fontSize: 12),
        ),
      ],
    );
  }

  Widget _buildMenuUtama() {
    return Card(
      elevation: 4,
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
      child: Padding(
        padding: const EdgeInsets.all(16.0),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            const Text(
              'Menu Utama',
              style: TextStyle(fontSize: 18, fontWeight: FontWeight.bold),
            ),
            const SizedBox(height: 16),
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceAround,
              children: [
                _buildEnhancedMenuButton(
                  'Bukti Izin/Sakit',
                  Icons.upload_file,
                  Colors.orange,
                  () {
                    _navigateToUploadPage();
                  },
                ),
                _buildMenuButton(
                  'Riwayat Absensi',
                  Icons.history,
                  () {
                    Navigator.push(
                      context,
                      MaterialPageRoute(builder: (_) => const RiwayatAbsensiPage()),
                    ).then((_) {
                      _fetchAbsensiStatus();
                      _fetchRekapBulan();
                    });
                  },
                ),
              ],
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildMenuButton(String label, IconData icon, VoidCallback onPressed) {
    return InkWell(
      onTap: onPressed,
      borderRadius: BorderRadius.circular(10),
      child: Container(
        width: 80,
        padding: const EdgeInsets.all(8.0),
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Icon(icon, color: Colors.blue, size: 32),
            const SizedBox(height: 8),
            Text(
              label,
              textAlign: TextAlign.center,
              style: const TextStyle(fontSize: 12),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildEnhancedMenuButton(
    String label,
    IconData icon,
    Color iconColor,
    VoidCallback onPressed,
  ) {
    return Hero(
      tag: 'bukti_upload_title',
      child: Material(
        color: Colors.transparent,
        child: InkWell(
          onTap: () {
            // Add haptic feedback
            // HapticFeedback.lightImpact(); // Uncomment if you want haptic feedback
            onPressed();
          },
          borderRadius: BorderRadius.circular(12),
          child: AnimatedContainer(
            duration: const Duration(milliseconds: 200),
            width: 80,
            padding: const EdgeInsets.all(8.0),
            decoration: BoxDecoration(
              borderRadius: BorderRadius.circular(12),
              gradient: LinearGradient(
                begin: Alignment.topLeft,
                end: Alignment.bottomRight,
                colors: [
                  iconColor.withOpacity(0.1),
                  iconColor.withOpacity(0.05),
                ],
              ),
              border: Border.all(
                color: iconColor.withOpacity(0.2),
                width: 1,
              ),
            ),
            child: Column(
              mainAxisAlignment: MainAxisAlignment.center,
              children: [
                TweenAnimationBuilder<double>(
                  tween: Tween(begin: 0.0, end: 1.0),
                  duration: const Duration(milliseconds: 800),
                  curve: Curves.elasticOut,
                  builder: (context, value, child) {
                    return Transform.scale(
                      scale: 0.8 + (value * 0.2),
                      child: Container(
                        padding: const EdgeInsets.all(6),
                        decoration: BoxDecoration(
                          color: iconColor.withOpacity(0.15),
                          borderRadius: BorderRadius.circular(8),
                        ),
                        child: Icon(
                          icon,
                          color: iconColor,
                          size: 28,
                        ),
                      ),
                    );
                  },
                ),
                const SizedBox(height: 8),
                Text(
                  label,
                  textAlign: TextAlign.center,
                  style: TextStyle(
                    fontSize: 11,
                    fontWeight: FontWeight.w600,
                    color: iconColor.withOpacity(0.8),
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }

  void _navigateToUploadPage() {
    // Show selection dialog first
    _showBuktiTypeSelection();
  }

  void _showBuktiTypeSelection() {
    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (context) => AnimatedContainer(
        duration: const Duration(milliseconds: 300),
        curve: Curves.easeInOut,
        child: Container(
          decoration: const BoxDecoration(
            color: Colors.white,
            borderRadius: BorderRadius.only(
              topLeft: Radius.circular(20),
              topRight: Radius.circular(20),
            ),
          ),
          child: Padding(
            padding: const EdgeInsets.all(24.0),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                // Handle bar
                Container(
                  width: 40,
                  height: 4,
                  margin: const EdgeInsets.only(bottom: 20),
                  decoration: BoxDecoration(
                    color: Colors.grey[300],
                    borderRadius: BorderRadius.circular(2),
                  ),
                ),
                // Title with animation
                TweenAnimationBuilder<double>(
                  tween: Tween(begin: 0.0, end: 1.0),
                  duration: const Duration(milliseconds: 400),
                  builder: (context, value, child) {
                    return Transform.translate(
                      offset: Offset(0, 20 * (1 - value)),
                      child: Opacity(
                        opacity: value,
                        child: const Text(
                          'Pilih Jenis Bukti',
                          style: TextStyle(
                            fontSize: 20,
                            fontWeight: FontWeight.bold,
                            color: Colors.black87,
                          ),
                        ),
                      ),
                    );
                  },
                ),
                const SizedBox(height: 24),
                // Animated option buttons
                _buildAnimatedTypeOption(
                  icon: Icons.event_note,
                  iconColor: Colors.green,
                  title: 'Izin',
                  subtitle: 'Upload bukti izin',
                  delay: 100,
                  onTap: () {
                    Navigator.pop(context);
                    _navigateToUploadPageWithType('Izin');
                  },
                ),
                const SizedBox(height: 12),
                _buildAnimatedTypeOption(
                  icon: Icons.healing,
                  iconColor: Colors.blue,
                  title: 'Sakit',
                  subtitle: 'Upload bukti sakit',
                  delay: 200,
                  onTap: () {
                    Navigator.pop(context);
                    _navigateToUploadPageWithType('Sakit');
                  },
                ),
                const SizedBox(height: 20),
              ],
            ),
          ),
        ),
      ),
    );
  }

  Widget _buildAnimatedTypeOption({
    required IconData icon,
    required Color iconColor,
    required String title,
    required String subtitle,
    required int delay,
    required VoidCallback onTap,
  }) {
    return TweenAnimationBuilder<double>(
      tween: Tween(begin: 0.0, end: 1.0),
      duration: Duration(milliseconds: 300 + delay),
      curve: Curves.easeOutBack,
      builder: (context, value, child) {
        return Transform.scale(
          scale: value,
          child: Transform.translate(
            offset: Offset(50 * (1 - value), 0),
            child: Opacity(
              opacity: value.clamp(0.0, 1.0),
              child: Container(
                decoration: BoxDecoration(
                  color: Colors.grey[50],
                  borderRadius: BorderRadius.circular(12),
                  border: Border.all(color: Colors.grey[200]!),
                ),
                child: ListTile(
                  contentPadding: const EdgeInsets.symmetric(
                    horizontal: 16,
                    vertical: 8,
                  ),
                  leading: Container(
                    padding: const EdgeInsets.all(8),
                    decoration: BoxDecoration(
                      color: iconColor.withOpacity(0.1),
                      borderRadius: BorderRadius.circular(8),
                    ),
                    child: Icon(icon, color: iconColor, size: 24),
                  ),
                  title: Text(
                    title,
                    style: const TextStyle(
                      fontWeight: FontWeight.w600,
                      fontSize: 16,
                    ),
                  ),
                  subtitle: Text(
                    subtitle,
                    style: TextStyle(
                      color: Colors.grey[600],
                      fontSize: 14,
                    ),
                  ),
                  trailing: Icon(
                    Icons.arrow_forward_ios,
                    color: Colors.grey[400],
                    size: 16,
                  ),
                  onTap: onTap,
                ),
              ),
            ),
          ),
        );
      },
    );
  }

  void _navigateToUploadPageWithType(String jenis) {
    Navigator.push(
      context,
      PageRouteBuilder(
        pageBuilder: (context, animation, secondaryAnimation) => UploadBuktiPage(
          initialJenis: jenis,
        ),
        transitionsBuilder: (context, animation, secondaryAnimation, child) {
          // Hero-like slide transition from bottom
          const begin = Offset(0.0, 1.0);
          const end = Offset.zero;
          const curve = Curves.easeInOut;
          
          var tween = Tween(begin: begin, end: end).chain(CurveTween(curve: curve));
          var offsetAnimation = animation.drive(tween);
          
          // Scale animation for smooth entrance
          var scaleAnimation = Tween(
            begin: 0.9,
            end: 1.0,
          ).animate(CurvedAnimation(
            parent: animation,
            curve: Curves.easeOut,
          ));
          
          return SlideTransition(
            position: offsetAnimation,
            child: ScaleTransition(
              scale: scaleAnimation,
              child: FadeTransition(
                opacity: animation,
                child: child,
              ),
            ),
          );
        },
        transitionDuration: const Duration(milliseconds: 400),
        reverseTransitionDuration: const Duration(milliseconds: 300),
      ),
    ).then((result) {
      // Refresh data if upload was successful
      if (result == true) {
        _fetchAbsensiStatus();
        _fetchRekapBulan();
        // Show success feedback
        _showSuccessSnackBar('Bukti berhasil diunggah!');
      }
    });
  }

  Future<void> _uploadBukti(BuildContext context, {required String jenis}) async {
    final picker = ImagePicker();
    final pickedFile = await picker.pickImage(source: ImageSource.gallery, imageQuality: 85);

    if (pickedFile == null) {
        return;
    }

    if (!mounted) return;

    // Show animated loading dialog
    showDialog(
        context: context,
        barrierDismissible: false,
        builder: (BuildContext context) {
            return Dialog(
                backgroundColor: Colors.transparent,
                child: Container(
                    padding: const EdgeInsets.all(24.0),
                    decoration: BoxDecoration(
                        color: Colors.white,
                        borderRadius: BorderRadius.circular(16),
                        boxShadow: [
                            BoxShadow(
                                color: Colors.black.withOpacity(0.1),
                                blurRadius: 10,
                                offset: const Offset(0, 4),
                            ),
                        ],
                    ),
                    child: Column(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                            // Animated loading indicator
                            TweenAnimationBuilder<double>(
                                tween: Tween(begin: 0.0, end: 1.0),
                                duration: const Duration(milliseconds: 800),
                                builder: (context, value, child) {
                                    return Transform.scale(
                                        scale: 0.5 + (value * 0.5),
                                        child: Container(
                                            width: 60,
                                            height: 60,
                                            decoration: BoxDecoration(
                                                color: Colors.blue.withOpacity(0.1),
                                                borderRadius: BorderRadius.circular(30),
                                            ),
                                            child: const CircularProgressIndicator(
                                                strokeWidth: 3,
                                                valueColor: AlwaysStoppedAnimation<Color>(Colors.blue),
                                            ),
                                        ),
                                    );
                                },
                            ),
                            const SizedBox(height: 20),
                            // Animated text
                            TweenAnimationBuilder<double>(
                                tween: Tween(begin: 0.0, end: 1.0),
                                duration: const Duration(milliseconds: 600),
                                builder: (context, value, child) {
                                    return Opacity(
                                        opacity: value,
                                        child: Column(
                                            children: [
                                                Text(
                                                    "Mengunggah Bukti $jenis",
                                                    style: const TextStyle(
                                                        fontSize: 16,
                                                        fontWeight: FontWeight.w600,
                                                        color: Colors.black87,
                                                    ),
                                                ),
                                                const SizedBox(height: 8),
                                                Text(
                                                    "Mohon tunggu sebentar...",
                                                    style: TextStyle(
                                                        fontSize: 14,
                                                        color: Colors.grey[600],
                                                    ),
                                                ),
                                            ],
                                        ),
                                    );
                                },
                            ),
                        ],
                    ),
                ),
            );
        },
    );

    try {
        final result = await ApiService().uploadBuktiIzinSakit(
            jenis: jenis,
            filePath: pickedFile.path,
        );

        if (!mounted) return;
        Navigator.pop(context); // Close the loading dialog

        if (result['success'] == true) {
            // Show success animation
            _showSuccessDialog(jenis);
            // Refresh the data
            _fetchAbsensiStatus();
            _fetchRekapBulan();
        } else {
            _showErrorSnackBar(result['message'] ?? 'Gagal mengunggah bukti.');
        }
    } catch (e) {
        if (!mounted) return;
        Navigator.pop(context); // Close the loading dialog
        _showErrorSnackBar('Terjadi kesalahan: $e');
    }
}

  void _showSuccessDialog(String jenis) {
    showDialog(
      context: context,
      barrierDismissible: false,
      builder: (BuildContext context) {
        return Dialog(
          backgroundColor: Colors.transparent,
          child: Container(
            padding: const EdgeInsets.all(24.0),
            decoration: BoxDecoration(
              color: Colors.white,
              borderRadius: BorderRadius.circular(16),
              boxShadow: [
                BoxShadow(
                  color: Colors.black.withOpacity(0.1),
                  blurRadius: 10,
                  offset: const Offset(0, 4),
                ),
              ],
            ),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                // Animated success icon
                TweenAnimationBuilder<double>(
                  tween: Tween(begin: 0.0, end: 1.0),
                  duration: const Duration(milliseconds: 800),
                  curve: Curves.elasticOut,
                  builder: (context, value, child) {
                    return Transform.scale(
                      scale: value,
                      child: Container(
                        width: 80,
                        height: 80,
                        decoration: BoxDecoration(
                          color: Colors.green.withOpacity(0.1),
                          borderRadius: BorderRadius.circular(40),
                        ),
                        child: const Icon(
                          Icons.check_circle,
                          color: Colors.green,
                          size: 50,
                        ),
                      ),
                    );
                  },
                ),
                const SizedBox(height: 20),
                // Animated text
                TweenAnimationBuilder<double>(
                  tween: Tween(begin: 0.0, end: 1.0),
                  duration: const Duration(milliseconds: 600),
                  builder: (context, value, child) {
                    return Transform.translate(
                      offset: Offset(0, 20 * (1 - value)),
                      child: Opacity(
                        opacity: value,
                        child: Column(
                          children: [
                            const Text(
                              "Berhasil!",
                              style: TextStyle(
                                fontSize: 20,
                                fontWeight: FontWeight.bold,
                                color: Colors.green,
                              ),
                            ),
                            const SizedBox(height: 8),
                            Text(
                              "Bukti $jenis berhasil diunggah",
                              style: TextStyle(
                                fontSize: 14,
                                color: Colors.grey[600],
                              ),
                              textAlign: TextAlign.center,
                            ),
                          ],
                        ),
                      ),
                    );
                  },
                ),
                const SizedBox(height: 24),
                // Animated button
                TweenAnimationBuilder<double>(
                  tween: Tween(begin: 0.0, end: 1.0),
                  duration: const Duration(milliseconds: 800),
                  builder: (context, value, child) {
                    return Transform.scale(
                      scale: value,
                      child: SizedBox(
                        width: double.infinity,
                        child: ElevatedButton(
                          onPressed: () {
                            Navigator.pop(context);
                          },
                          style: ElevatedButton.styleFrom(
                            backgroundColor: Colors.green,
                            foregroundColor: Colors.white,
                            padding: const EdgeInsets.symmetric(vertical: 12),
                            shape: RoundedRectangleBorder(
                              borderRadius: BorderRadius.circular(8),
                            ),
                          ),
                          child: const Text(
                            'OK',
                            style: TextStyle(
                              fontSize: 16,
                              fontWeight: FontWeight.w600,
                            ),
                          ),
                        ),
                      ),
                    );
                  },
                ),
              ],
            ),
          ),
        );
      },
    );

    // Auto close after 3 seconds
    Future.delayed(const Duration(seconds: 3), () {
      if (mounted && Navigator.canPop(context)) {
        Navigator.pop(context);
      }
    });
  }

  void _showErrorSnackBar(String message) {
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
        content: Row(
          children: [
            const Icon(
              Icons.error_outline,
              color: Colors.white,
              size: 20,
            ),
            const SizedBox(width: 8),
            Expanded(
              child: Text(
                message,
                style: const TextStyle(
                  color: Colors.white,
                  fontSize: 14,
                ),
              ),
            ),
          ],
        ),
        backgroundColor: Colors.red,
        duration: const Duration(seconds: 4),
        behavior: SnackBarBehavior.floating,
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(8),
        ),
        margin: const EdgeInsets.all(16),
      ),
    );
  }

  void _showSuccessSnackBar(String message) {
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
        content: Row(
          children: [
            const Icon(
              Icons.check_circle,
              color: Colors.white,
              size: 20,
            ),
            const SizedBox(width: 8),
            Expanded(
              child: Text(
                message,
                style: const TextStyle(
                  color: Colors.white,
                  fontSize: 14,
                ),
              ),
            ),
          ],
        ),
        backgroundColor: Colors.green,
        duration: const Duration(seconds: 3),
        behavior: SnackBarBehavior.floating,
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(8),
        ),
        margin: const EdgeInsets.all(16),
      ),
    );
  }

  Widget _buildErrorCard(BuildContext context) {
    return Card(
      elevation: 4,
      color: Colors.red.shade50,
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
      child: Padding(
        padding: const EdgeInsets.all(16.0),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                Icon(Icons.error_outline, color: Colors.red.shade700),
                const SizedBox(width: 8),
                const Text(
                  'Error',
                  style: TextStyle(fontSize: 18, fontWeight: FontWeight.bold, color: Colors.red),
                ),
              ],
            ),
            const SizedBox(height: 8),
            Text(
              _errorMessage ?? 'Terjadi kesalahan saat memuat data',
              style: TextStyle(color: Colors.red.shade700),
            ),
            const SizedBox(height: 8),
            ElevatedButton(
              onPressed: () {
                Navigator.pushReplacement(
                  context,
                  MaterialPageRoute(builder: (context) => const DashboardMuridPage()),
                );
              },
              style: ElevatedButton.styleFrom(
                backgroundColor: Colors.red.shade700,
              ),
              child: const Text('Coba Lagi', style: TextStyle(color: Colors.white)),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildStudentQrCode() {
    return Card(
      elevation: 4,
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
      child: Padding(
        padding: const EdgeInsets.all(16.0),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            const Text(
              'QR Code Absensi',
              style: TextStyle(fontSize: 18, fontWeight: FontWeight.bold),
            ),
            const SizedBox(height: 8),
            const Text(
              'Tunjukkan QR code ini kepada guru untuk absensi',
              style: TextStyle(fontSize: 14, color: Colors.grey),
            ),
            const SizedBox(height: 16),
            Center(
              child: Column(
                children: [
                  // Student name above QR Code
                  Text(
                    _userName,
                    textAlign: TextAlign.center,
                    style: const TextStyle(
                      fontSize: 16,
                      fontWeight: FontWeight.bold,
                    ),
                    maxLines: 2,
                    overflow: TextOverflow.ellipsis,
                  ),
                  const SizedBox(height: 12),
                  
                  // QR Code
                  Container(
                    padding: const EdgeInsets.all(8),
                    decoration: BoxDecoration(
                      color: Colors.white,
                      borderRadius: BorderRadius.circular(8),
                      border: Border.all(color: Colors.grey.shade300),
                      boxShadow: [
                        BoxShadow(
                          color: Colors.grey.withOpacity(0.2),
                          blurRadius: 8,
                          offset: const Offset(0, 4),
                        ),
                      ],
                    ),
                    child: _userNis.isNotEmpty && _userNis != 'Memuat...' && _userNis != 'NIS tidak tersedia'
                        ? TweenAnimationBuilder<double>(
                            tween: Tween(begin: 0.0, end: 1.0),
                            duration: const Duration(milliseconds: 500),
                            builder: (context, value, child) {
                              return Transform.scale(
                                scale: value,
                                child: Opacity(
                                  opacity: value.clamp(0.0, 1.0),
                                  child: child,
                                ),
                              );
                            },
                            child: SizedBox(
                              width: 180,
                              height: 180,
                              child: Image.network(
                                'https://api.qrserver.com/v1/create-qr-code/?size=180x180&data=${Uri.encodeComponent(_userNis)}',
                                fit: BoxFit.contain,
                                loadingBuilder: (context, child, loadingProgress) {
                                  if (loadingProgress == null) return child;
                                  return SizedBox(
                                    width: 180,
                                    height: 180,
                                    child: Center(
                                      child: CircularProgressIndicator(
                                        value: loadingProgress.expectedTotalBytes != null
                                            ? loadingProgress.cumulativeBytesLoaded / loadingProgress.expectedTotalBytes!
                                            : null,
                                        valueColor: const AlwaysStoppedAnimation<Color>(Color(0xFF508eeb)),
                                      ),
                                    ),
                                  );
                                },
                                errorBuilder: (context, error, stackTrace) {
                                  return const Icon(
                                    Icons.qr_code,
                                    size: 100,
                                    color: Colors.grey,
                                  );
                                },
                              ),
                            ),
                          )
                        : const SizedBox(
                            width: 180,
                            height: 180,
                            child: Center(
                              child: CircularProgressIndicator(),
                            ),
                          ),
                  ),
                  const SizedBox(height: 12),
                  
                  // NIS display
                  Container(
                    padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
                    decoration: BoxDecoration(
                      color: const Color(0xFF508eeb).withOpacity(0.1),
                      borderRadius: BorderRadius.circular(20),
                    ),
                    child: Text(
                      'NIS: $_userNis',
                      style: const TextStyle(
                        fontSize: 14,
                        fontWeight: FontWeight.bold,
                        color: Color(0xFF508eeb),
                      ),
                    ),
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }
}
