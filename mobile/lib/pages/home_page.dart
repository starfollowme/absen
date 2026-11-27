import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import 'dart:async';
import 'package:flutter_absensi/services/api_service.dart';
import 'package:flutter_absensi/utils/error_handler.dart';
import 'absen_hari_ini.dart';
import 'login_page.dart';
import 'scan_qr.dart';

// Updated: Teacher dashboard now shows only assigned classes

class HomePage extends StatefulWidget {
  const HomePage({Key? key}) : super(key: key);

  @override
  _HomePageState createState() => _HomePageState();
}

class _HomePageState extends State<HomePage> {
  String _userName = 'Memuat...';
  String _userNip = 'Memuat...';
  List<dynamic> _classes = [];
  String _currentDate = '';
  String _currentTime = '';
  bool _isLoading = true;
  String? _errorMessage;
  bool _isRetrying = false;
  Timer? _clockTimer;

  @override
  void initState() {
    super.initState();
    _initializeData();
    _setCurrentDate();
    _startClock();
  }

  void _setCurrentDate() {
    final now = DateTime.now();
    final formatter = DateFormat('EEEE, d MMMM yyyy', 'id_ID');
    setState(() {
      _currentDate = formatter.format(now);
    });
  }

  void _startClock() {
    void tick() {
      final now = DateTime.now();
      final timeFmt = DateFormat('HH:mm:ss');
      if (!mounted) return;
      setState(() {
        _currentTime = timeFmt.format(now);
      });
    }

    // Set immediately, then every second
    tick();
    _clockTimer?.cancel();
    _clockTimer = Timer.periodic(const Duration(seconds: 1), (_) => tick());
  }

  @override
  void dispose() {
    _clockTimer?.cancel();
    super.dispose();
  }

  Future<void> _initializeData() async {
    if (_isRetrying) return; // Prevent multiple simultaneous retries

    setState(() {
      _isLoading = true;
      _errorMessage = null;
      _isRetrying = true;
    });

    try {
      await Future.wait([
        _fetchUserData(),
        _fetchClasses(),
      ]);
    } catch (e) {
      setState(() {
        _errorMessage = 'Terjadi kesalahan: ${e.toString()}';
      });
    } finally {
      if (mounted) {
        setState(() {
          _isLoading = false;
          _isRetrying = false;
        });
      }
    }
  }

  Future<void> _fetchUserData() async {
    try {
      final response = await ApiService().getAuthenticatedUser();
      if (mounted) {
        if (response['success'] == true) {
          final userData = response['data'];
          // Fix: Use 'name' instead of 'nama' to match the API response
          setState(() {
            _userName = userData['name'] ?? 'Tidak ada nama';
            _userNip = userData['nip']?.toString() ?? 'Tidak ada NIP';
          });
        } else {
          // Check if it's an authentication error
          if (response['message']?.toString().contains('Unauthenticated') == true) {
            // Redirect to login page
            if (mounted) {
              Navigator.pushReplacement(
                context,
                MaterialPageRoute(builder: (_) => const LoginPage()),
              );
              return;
            }
          }

          setState(() {
            _userName = 'Error';
            _userNip = 'Gagal memuat';
            _errorMessage = response['message'] ?? 'Gagal memuat data pengguna';
          });
        }
      }
    } catch (e) {
      if (mounted) {
        setState(() {
          _userName = 'Error';
          _userNip = 'Gagal memuat';
          _errorMessage = 'Error saat memuat data pengguna: ${e.toString()}';
        });
      }
    }
  }

  Future<void> _fetchClasses() async {
    try {
      // Use the correct API endpoint for teacher's assigned classes
      // This will return all classes the teacher is assigned to (both homeroom and subject teaching)
      final response = await ApiService().getKelas();
      if (mounted) {
        if (response['success'] == true) {
          final data = response['data'];

          // Handle both List and other data types properly
          if (data is List) {
            setState(() {
              _classes = List<Map<String, dynamic>>.from(data);
            });
          } else if (data is Map) {
            // If it's a map, convert to list
            setState(() {
              _classes = [Map<String, dynamic>.from(data)];
            });
          } else {
            setState(() {
              _classes = [];
            });
          }
        } else {
          // Check if it's an authentication error
          if (response['message']?.toString().contains('Unauthenticated') == true) {
            // Redirect to login page
            if (mounted) {
              Navigator.pushReplacement(
                context,
                MaterialPageRoute(builder: (_) => const LoginPage()),
              );
              return;
            }
          }

          setState(() {
            _errorMessage = response['message'] ?? 'Gagal memuat data kelas';
          });
        }
      }
    } catch (e) {
      if (mounted) {
        setState(() {
          _errorMessage = 'Error saat memuat data kelas: ${e.toString()}';
        });
      }
    }
  }

  Future<void> _testConnection() async {
    setState(() => _isRetrying = true);

    try {
      final response = await ApiService().testConnection();
      if (mounted) {
        if (response['success'] == true) {
          ErrorHandler.showSuccessSnackBar(context, 'Koneksi ke server berhasil!');
          await _initializeData();
        } else {
          ErrorHandler.showErrorSnackBar(context, response['message'] ?? 'Koneksi gagal');
        }
      }
    } catch (e) {
      if (mounted) {
        ErrorHandler.showErrorSnackBar(context, 'Error testing connection: ${e.toString()}');
      }
    } finally {
      if (mounted) {
        setState(() => _isRetrying = false);
      }
    }
  }

  void _logout() async {
    try {
      await ApiService().logout();
      if (mounted) {
        Navigator.pushReplacement(
          context,
          MaterialPageRoute(builder: (_) => const LoginPage()),
        );
      }
    } catch (e) {
      if (mounted) {
        ErrorHandler.showErrorSnackBar(context, 'Error saat logout: ${e.toString()}');
      }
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
        child: const Icon(Icons.qr_code_scanner, color: Colors.white),
        tooltip: 'Scan QR Code',
      ),
      body: RefreshIndicator(
        onRefresh: _initializeData,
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
              _buildDataAbsensi(),
              const SizedBox(height: 20),
              _buildProfilGuru(),
              if (_classes.isNotEmpty) ...[
                const SizedBox(height: 20),
                _buildKelasList(),
              ],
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
            const SizedBox(height: 8),
            Container(
              padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
              decoration: BoxDecoration(
                color: const Color(0xFF508eeb).withOpacity(0.08),
                borderRadius: BorderRadius.circular(8),
              ),
              child: Row(
                mainAxisSize: MainAxisSize.min,
                children: [
                  const Icon(Icons.access_time, size: 18, color: Color(0xFF508eeb)),
                  const SizedBox(width: 8),
                  Text(
                    _currentTime,
                    style: const TextStyle(
                      fontSize: 16,
                      fontWeight: FontWeight.w600,
                      color: Color(0xFF508eeb),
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
              width: 70,
              height: 70,
              decoration: BoxDecoration(
                color: Colors.white,
                shape: BoxShape.circle,
                boxShadow: [
                  BoxShadow(
                    color: Colors.grey.withOpacity(0.3),
                    spreadRadius: 2,
                    blurRadius: 5,
                    offset: const Offset(0, 3),
                  ),
                ],
              ),
              child: const Icon(
                Icons.person,
                size: 40,
                color: Color(0xFF508eeb),
              ),
            ),
            const SizedBox(width: 20),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    _userName,
                    style: const TextStyle(fontSize: 20, fontWeight: FontWeight.bold),
                    overflow: TextOverflow.ellipsis,
                  ),
                  const SizedBox(height: 5),
                  Text(
                    'NIP: $_userNip',
                    style: const TextStyle(fontSize: 16, color: Colors.black54),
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
            ...(_classes.map((kelas) {
              if (kelas is Map) {
                final className = kelas['nama_kelas']?.toString() ?? 'Kelas Tidak Diketahui';
                final tingkat = kelas['tingkat']?.toString() ?? '';
                final jurusan = kelas['jurusan']?.toString() ?? '';
                final classId = kelas['id'];

                return ListTile(
                  leading: const Icon(Icons.class_, color: Color(0xFF508eeb)),
                  title: Text(className),
                  subtitle: Text('$tingkat - $jurusan'),
                  trailing: const Icon(Icons.arrow_forward_ios, size: 16),
                  onTap: () {
                    // Navigate to the absen hari ini page for this class
                    Navigator.push(
                      context,
                      MaterialPageRoute(
                        builder: (context) => AbsenHariIniPage(id: kelas['id']),
                      ),
                    );
                  },
                );
              } else {
                return const SizedBox.shrink();
              }
            }).toList()),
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
            Text(
              _errorMessage!,
              style: const TextStyle(fontSize: 14),
            ),
            const SizedBox(height: 12),
            Row(
              children: [
                Expanded(
                  child: ElevatedButton.icon(
                    onPressed: _isRetrying ? null : _initializeData,
                    icon: _isRetrying
                      ? const SizedBox(
                          width: 16,
                          height: 16,
                          child: CircularProgressIndicator(strokeWidth: 2),
                        )
                      : const Icon(Icons.refresh),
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
