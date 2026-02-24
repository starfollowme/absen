import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import 'package:shared_preferences/shared_preferences.dart';

// Assuming these files exist in your project structure
import 'package:flutter_absensi/services/api_service.dart';
import 'package:flutter_absensi/utils/error_handler.dart';
import 'package:flutter_absensi/config/api_config.dart';
import 'login_walikelas_page.dart';
import 'scan_qr.dart';
import 'settings_page.dart';
import 'profile_guru_page.dart';

class DashboardWalikelasPage extends StatefulWidget {
  const DashboardWalikelasPage({Key? key}) : super(key: key);

  @override
  _DashboardWalikelasPageState createState() => _DashboardWalikelasPageState();
}

class _DashboardWalikelasPageState extends State<DashboardWalikelasPage> {
  int _selectedIndex = 0;

  // User data
  String _userName = 'Memuat...';
  String _userNip = 'Memuat...';
  String _email = 'Memuat...';
  String _alamat = 'Memuat...';
  String _noTelepon = 'Memuat...';
  String _jabatan = 'Memuat...';
  String _kelasName = 'Memuat...';
  int _kelasId = 0;
  String _currentDate = '';
  bool _isLoading = true;
  String? _errorMessage;
  String? _imageErrorMessage;

  // Daily attendance data
  List<Map<String, dynamic>> _dailyAttendance = [];
  Map<String, int> _dailyStats = {};
  String _selectedDate = '';

  // Monthly stats data
  Map<String, int> _monthlyStats = {};

  // Documents data
  List<Map<String, dynamic>> _documents = [];
  bool _documentsLoading = false;

  // Students data
  List<Map<String, dynamic>> _students = [];

  @override
  void initState() {
    super.initState();
    _setCurrentDate();
    _selectedDate = DateFormat('yyyy-MM-dd').format(DateTime.now().toUtc().add(const Duration(hours: 7)));
    _loadNgrokUrl();
    Future.delayed(Duration.zero, _fetchInitialData);
  }

  @override
  void dispose() {
    super.dispose();
  }

  Future<void> _loadNgrokUrl() async {
    try {
      final prefs = await SharedPreferences.getInstance();
      final ngrokUrl = prefs.getString('ngrok_url');

      if (ngrokUrl != null && ngrokUrl.isNotEmpty) {
        await ApiService().discoverNgrokUrl(ngrokUrl);
      } else {
        // Fallback to a default URL if none is saved
        const defaultUrl = 'https://66af96b38f4b.ngrok-free.app';
        await ApiService().discoverNgrokUrl(defaultUrl);
        await prefs.setString('ngrok_url', defaultUrl);
      }
    } catch (e) {
      print('Error loading ngrok URL: ${e.toString()}');
      // Non-critical error, don't show to user
    }
  }

  void _setCurrentDate() {
    final now = DateTime.now().toUtc().add(const Duration(hours: 7));
    final formatter = DateFormat('EEEE, d MMMM yyyy', 'id_ID');
    setState(() {
      _currentDate = formatter.format(now);
    });
  }

  String _formatTimeToWIB(String? timeString) {
    if (timeString == null || timeString.isEmpty) {
      return '-';
    }
    try {
      DateTime parsedTime = DateTime.parse(timeString).toLocal();
      final wibTime = parsedTime.add(const Duration(hours: 7));
      return DateFormat('HH:mm:ss').format(wibTime);
    } catch (e) {
      return timeString;
    }
  }

  Future<void> _fetchInitialData() async {
    if (!mounted) return;
    setState(() {
      _isLoading = true;
      _errorMessage = null;
    });

    try {
      await _fetchUserData();
      // Fetch students first to get class ID
      await _fetchStudents();

      // Now fetch other data if we have a valid class ID
      if (_kelasId != 0) {
        await Future.wait([
          _fetchDailyAttendance(),
          _fetchMonthlyStats(),
          _fetchDocuments(),
        ]);
      }
    } catch (e) {
        if (mounted) {
            setState(() {
                _errorMessage = 'Gagal memuat data awal: ${e.toString()}';
            });
        }
    } finally {
        if (mounted) {
            setState(() {
                _isLoading = false;
            });
        }
    }
  }

  Future<void> _fetchUserData() async {
    try {
      final token = await ApiService().getToken();
      if (token == null || token.isEmpty) {
        _handleTokenExpired();
        return;
      }

      final response = await ApiService().getWalikelasData();
      if (!mounted) return;

      if (response['success'] == true) {
        final user = response['user'];
        setState(() {
          _userName = user['name'] ?? 'Wali Kelas';
          _userNip = user['nip'] ?? 'NIP tidak tersedia';
          _email = user['email'] ?? 'Email tidak tersedia';
          _alamat = user['alamat'] ?? 'Alamat tidak tersedia';
          _noTelepon = user['no_telepon'] ?? 'No telepon tidak tersedia';
          _jabatan = user['jabatan'] ?? 'Wali Kelas';
        });
      } else {
        if (response['message']?.contains('token') ?? false) {
           _handleTokenExpired();
        } else {
            setState(() => _errorMessage = response['message'] ?? 'Gagal memuat data user');
        }
      }
    } catch (e) {
      if (mounted) setState(() => _errorMessage = 'Error: ${e.toString()}');
    }
  }

  Future<void> _fetchStudents() async {
    try {
      final response = await ApiService().getWalikelasStudents();
      if (!mounted) return;

      if (response['success'] == true) {
        final kelasData = response['kelas'];
        final data = response['data'];
        setState(() {
          _students = data is Iterable ? List<Map<String, dynamic>>.from(data) : [];
          if (kelasData != null) {
            _kelasName = kelasData['nama_kelas'] ?? 'Nama Kelas Tidak Ada';
            _kelasId = kelasData['id'] ?? 0;
          }
        });
      } else {
        setState(() => _errorMessage = response['message'] ?? 'Gagal memuat data siswa');
      }
    } catch (e) {
      if (mounted) setState(() => _errorMessage = 'Error: ${e.toString()}');
    }
  }

  Future<void> _fetchDailyAttendance() async {
    try {
      final response = await ApiService().getWalikelasDailyAttendance(tanggal: _selectedDate);
      if (!mounted) return;

      if (response['success'] == true) {
        final data = response['data'];
        final stats = response['stats'];
        setState(() {
          _dailyAttendance = data is Iterable ? List<Map<String, dynamic>>.from(data) : [];
          _dailyStats = stats is Map ? Map<String, int>.from(stats.map((k, v) => MapEntry(k, v as int))) : {};
        });
      } else {
        setState(() => _errorMessage = response['message'] ?? 'Gagal memuat absen harian');
      }
    } catch (e) {
       // Silently fail is okay for this widget
       print("Error fetching daily attendance: ${e.toString()}");
    }
  }

  Future<void> _fetchMonthlyStats() async {
    try {
      final now = DateTime.now();
      final response = await ApiService().getWalikelasMonthlyStats(
        bulan: now.month,
        tahun: now.year,
      );
      if (!mounted) return;

      if (response['success'] == true) {
        final stats = response['overall_stats'];
        setState(() {
          _monthlyStats = stats is Map ? Map<String, int>.from(stats.map((k, v) => MapEntry(k, v as int))) : {};
        });
      } else {
        setState(() => _errorMessage = response['message'] ?? 'Gagal memuat rekap bulanan');
      }
    } catch (e) {
      // Silently fail is okay for this widget
      print("Error fetching monthly stats: ${e.toString()}");
    }
  }

  Future<void> _fetchDocuments() async {
    if (!mounted) return;
    setState(() => _documentsLoading = true);

    try {
      final response = await ApiService().getWalikelasUploadedDocuments();
      if (!mounted) return;
      if (response['success'] == true) {
        final data = response['data'];
        setState(() {
          _documents = data is Iterable ? List<Map<String, dynamic>>.from(data) : [];
        });
      } else {
        setState(() => _errorMessage = response['message'] ?? 'Gagal memuat dokumen');
      }
    } catch (e) {
      if (mounted) setState(() => _errorMessage = 'Error memuat dokumen: ${e.toString()}');
    } finally {
      if (mounted) setState(() => _documentsLoading = false);
    }
  }

  void _logout() async {
    try {
      await ApiService().logout();
      if (!mounted) return;
      // Clear local storage
      final prefs = await SharedPreferences.getInstance();
      await prefs.clear();

      Navigator.of(context).pushAndRemoveUntil(
        MaterialPageRoute(builder: (context) => const LoginWalikelasPage()),
        (route) => false,
      );
    } catch (e) {
      if (!mounted) return;
      ErrorHandler.showErrorSnackBar(context, 'Error saat logout: ${e.toString()}');
    }
  }

  Future<void> _changePassword() async {
    final result = await _showChangePasswordDialog();
    if (result == null || !mounted) return;

    try {
        final response = await ApiService().changePassword(result['currentPassword']!, result['newPassword']!);
        if (!mounted) return;

        if (response['success'] == true) {
            ScaffoldMessenger.of(context).showSnackBar(
                const SnackBar(content: Text('Password berhasil diubah'), backgroundColor: Colors.green),
            );
        } else {
            ScaffoldMessenger.of(context).showSnackBar(
                SnackBar(content: Text(response['message'] ?? 'Gagal mengubah password'), backgroundColor: Colors.red),
            );
        }
    } catch (e) {
        if (!mounted) return;
        ErrorHandler.showErrorSnackBar(context, e.toString());
    }
  }

  Future<Map<String, String>?> _showChangePasswordDialog() async {
    final currentPasswordController = TextEditingController();
    final newPasswordController = TextEditingController();
    final confirmPasswordController = TextEditingController();

    // Add variables to control password visibility
    bool _obscureCurrentPassword = true;
    bool _obscureNewPassword = true;
    bool _obscureConfirmPassword = true;

    return showDialog<Map<String, String>>(
      context: context,
      builder: (context) {
        // Use StatefulBuilder to manage state inside the dialog
        return StatefulBuilder(
          builder: (context, setState) {
            return AlertDialog(
              title: const Text('Ubah Password'),
              content: Column(
                mainAxisSize: MainAxisSize.min,
                children: [
                  TextField(
                    controller: currentPasswordController,
                    decoration: InputDecoration(
                      labelText: 'Password Saat Ini',
                      border: const OutlineInputBorder(),
                      suffixIcon: IconButton(
                        icon: Icon(
                          _obscureCurrentPassword ? Icons.visibility : Icons.visibility_off,
                        ),
                        onPressed: () {
                          setState(() {
                            _obscureCurrentPassword = !_obscureCurrentPassword;
                          });
                        },
                      ),
                    ),
                    obscureText: _obscureCurrentPassword,
                  ),
                  const SizedBox(height: 16),
                  TextField(
                    controller: newPasswordController,
                    decoration: InputDecoration(
                      labelText: 'Password Baru',
                      border: const OutlineInputBorder(),
                      suffixIcon: IconButton(
                        icon: Icon(
                          _obscureNewPassword ? Icons.visibility : Icons.visibility_off,
                        ),
                        onPressed: () {
                          setState(() {
                            _obscureNewPassword = !_obscureNewPassword;
                          });
                        },
                      ),
                    ),
                    obscureText: _obscureNewPassword,
                  ),
                  const SizedBox(height: 16),
                  TextField(
                    controller: confirmPasswordController,
                    decoration: InputDecoration(
                      labelText: 'Konfirmasi Password Baru',
                      border: const OutlineInputBorder(),
                      suffixIcon: IconButton(
                        icon: Icon(
                          _obscureConfirmPassword ? Icons.visibility : Icons.visibility_off,
                        ),
                        onPressed: () {
                          setState(() {
                            _obscureConfirmPassword = !_obscureConfirmPassword;
                          });
                        },
                      ),
                    ),
                    obscureText: _obscureConfirmPassword,
                  ),
                ],
              ),
              actions: [
                TextButton(
                  onPressed: () => Navigator.pop(context),
                  child: const Text('Batal'),
                ),
                ElevatedButton(
                  onPressed: () {
                    if (newPasswordController.text != confirmPasswordController.text) {
                      ScaffoldMessenger.of(context).showSnackBar(
                        const SnackBar(content: Text('Password baru dan konfirmasi tidak cocok')),
                      );
                      return;
                    }
                    if (currentPasswordController.text.isEmpty || newPasswordController.text.isEmpty) {
                        ScaffoldMessenger.of(context).showSnackBar(
                        const SnackBar(content: Text('Semua field harus diisi')),
                      );
                      return;
                    }
                    Navigator.pop(context, {
                      'currentPassword': currentPasswordController.text,
                      'newPassword': newPasswordController.text,
                    });
                  },
                  child: const Text('Simpan'),
                ),
              ],
            );
          },
        );
      },
    );
  }

  Widget _buildBerandaPage() {
    return RefreshIndicator(
      onRefresh: _fetchInitialData,
      child: SingleChildScrollView(
        padding: const EdgeInsets.all(16.0),
        physics: const AlwaysScrollableScrollPhysics(),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            const Text(
              'Selamat Datang, Wali Kelas!',
              style: TextStyle(fontSize: 24, fontWeight: FontWeight.bold),
            ),
            const SizedBox(height: 20),
            _buildProfilWalikelas(),
            const SizedBox(height: 20),
            _buildScanQRButton(),
            const SizedBox(height: 20),
            _buildQuickStats(),
            const SizedBox(height: 20),
            _buildRecentActivity(),
            const SizedBox(height: 20),
            const Text(
              'Absensi Harian',
              style: TextStyle(fontSize: 18, fontWeight: FontWeight.bold),
            ),
            const SizedBox(height: 8),
            _buildDatePickerCard(),
            const SizedBox(height: 8),
             _isLoading && _dailyAttendance.isEmpty
            ? const Center(child: CircularProgressIndicator())
            : _dailyAttendance.isEmpty
                ? const Center(child: Text("Tidak ada data absensi untuk tanggal ini."))
                : ListView.builder(
                    shrinkWrap: true,
                    physics: const NeverScrollableScrollPhysics(),
                    itemCount: _dailyAttendance.length,
                    itemBuilder: (context, index) {
                      final student = _dailyAttendance[index];
                      return _buildStudentAttendanceCard(student);
                    },
                  ),
            if (_errorMessage != null) ...[
              const SizedBox(height: 20),
              _buildErrorCard(context),
            ],
          ],
        ),
      ),
    );
  }

  Widget _buildProfilPage() {
    return RefreshIndicator(
      onRefresh: _fetchUserData,
      child: SingleChildScrollView(
        padding: const EdgeInsets.all(16.0),
        physics: const AlwaysScrollableScrollPhysics(),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            const Text(
              'Profil Wali Kelas',
              style: TextStyle(fontSize: 24, fontWeight: FontWeight.bold),
            ),
            const SizedBox(height: 24),
            Card(
              elevation: 4,
              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
              child: Padding(
                padding: const EdgeInsets.all(16.0),
                child: Row(
                  children: [
                    const CircleAvatar(
                      radius: 40,
                      backgroundColor: Color(0xFF508EEB),
                      child: Icon(Icons.school, size: 40, color: Colors.white),
                    ),
                    const SizedBox(width: 16),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            _userName,
                            style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 20),
                          ),
                          const SizedBox(height: 4),
                          Text(
                            'NIP: $_userNip',
                            style: const TextStyle(fontSize: 16, color: Colors.black54),
                          ),
                          const SizedBox(height: 4),
                          Text(
                            _jabatan,
                            style: const TextStyle(fontSize: 14, color: Colors.grey),
                          ),
                          const SizedBox(height: 4),
                          Text(
                            'Wali Kelas: $_kelasName',
                            style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w600),
                          ),
                        ],
                      ),
                    ),
                  ],
                ),
              ),
            ),
            const SizedBox(height: 24),
            Card(
              elevation: 4,
              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
              child: Padding(
                padding: const EdgeInsets.all(16.0),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    const Text(
                      'Informasi Kontak',
                      style: TextStyle(fontSize: 18, fontWeight: FontWeight.bold),
                    ),
                    const SizedBox(height: 16),
                    _buildInfoRow('Email', _email),
                    _buildInfoRow('Alamat', _alamat),
                    _buildInfoRow('No. Telepon', _noTelepon),
                  ],
                ),
              ),
            ),
            const SizedBox(height: 24),
            ElevatedButton.icon(
              onPressed: _changePassword,
              icon: const Icon(Icons.lock),
              label: const Text('Ubah Password'),
              style: ElevatedButton.styleFrom(
                backgroundColor: Colors.blue,
                foregroundColor: Colors.white,
                padding: const EdgeInsets.symmetric(vertical: 16),
                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                textStyle: const TextStyle(fontSize: 16),
              ),
            ),
            const SizedBox(height: 16),
            ElevatedButton.icon(
              onPressed: _logout,
              icon: const Icon(Icons.logout),
              label: const Text('Logout'),
              style: ElevatedButton.styleFrom(
                backgroundColor: Colors.redAccent,
                foregroundColor: Colors.white,
                padding: const EdgeInsets.symmetric(vertical: 16),
                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                textStyle: const TextStyle(fontSize: 16),
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildInfoRow(String label, String value) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 12.0),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            label,
            style: const TextStyle(fontSize: 14, color: Colors.grey),
          ),
          const SizedBox(height: 4),
          Text(
            value,
            style: const TextStyle(fontSize: 16),
          ),
          const Divider(),
        ],
      ),
    );
  }

  Widget _buildDatePickerCard() {
    final display = DateFormat('dd/MM/yyyy').format(DateTime.parse(_selectedDate));
    return Container(
      margin: const EdgeInsets.only(bottom: 8),
      child: Card(
        elevation: 4,
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
        child: InkWell(
          onTap: _pickDate,
          borderRadius: BorderRadius.circular(12),
          child: Padding(
            padding: const EdgeInsets.all(16.0),
            child: Row(
              children: [
                Container(
                  padding: const EdgeInsets.all(10),
                  decoration: BoxDecoration(
                    color: const Color(0xFF508eeb).withOpacity(0.1),
                    borderRadius: BorderRadius.circular(10),
                  ),
                  child: const Icon(Icons.calendar_today, color: Color(0xFF508eeb)),
                ),
                const SizedBox(width: 16),
                const Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        'Pilih Tanggal',
                        style: TextStyle(
                          fontSize: 16,
                          fontWeight: FontWeight.w600,
                        ),
                      ),
                      SizedBox(height: 4),
                      Text(
                        'Ubah tanggal untuk melihat rekap absensi',
                        style: TextStyle(fontSize: 12, color: Colors.grey),
                      ),
                    ],
                  ),
                ),
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
                  decoration: BoxDecoration(
                    color: const Color(0xFF508eeb).withOpacity(0.08),
                    borderRadius: BorderRadius.circular(20),
                    border: Border.all(color: const Color(0xFF508eeb).withOpacity(0.25)),
                  ),
                  child: Row(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      const Icon(Icons.event, size: 16, color: Color(0xFF508eeb)),
                      const SizedBox(width: 6),
                      Text(
                        display,
                        style: const TextStyle(
                          color: Color(0xFF508eeb),
                          fontWeight: FontWeight.w700,
                        ),
                      ),
                    ],
                  ),
                ),
                const SizedBox(width: 8),
                const Icon(Icons.arrow_forward_ios, size: 16, color: Colors.grey),
              ],
            ),
          ),
        ),
      ),
    );
  }

  Future<void> _pickDate() async {
    final initial = DateTime.tryParse(_selectedDate) ?? DateTime.now();
    final DateTime? date = await showDatePicker(
      context: context,
      initialDate: initial,
      firstDate: DateTime.now().subtract(const Duration(days: 365)),
      lastDate: DateTime.now(),
      builder: (context, child) {
        return Theme(
          data: Theme.of(context).copyWith(
            colorScheme: const ColorScheme.light(
              primary: Color(0xFF508eeb),
              onPrimary: Colors.white,
              surface: Colors.white,
              onSurface: Colors.black,
            ),
          ),
          child: child!,
        );
      },
    );
    if (date != null) {
      setState(() {
        _selectedDate = DateFormat('yyyy-MM-dd').format(date);
      });
      _fetchDailyAttendance();
    }
  }

  Widget _buildProfilWalikelas() {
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
              child: const Icon(Icons.school, size: 40, color: Color(0xFF508eeb)),
            ),
            const SizedBox(width: 16),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    _userName,
                    style: const TextStyle(
                      fontSize: 18,
                      fontWeight: FontWeight.bold,
                      color: Colors.black87,
                    ),
                  ),
                  const SizedBox(height: 4),
                  Text(
                    'NIP: $_userNip',
                    style: const TextStyle(fontSize: 14),
                  ),
                  const SizedBox(height: 4),
                  Text(
                    'Jabatan: $_jabatan',
                    style: const TextStyle(fontSize: 14),
                  ),
                  const SizedBox(height: 4),
                  Text(
                    'Wali Kelas: $_kelasName',
                    style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w600),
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

  Widget _buildQuickStats() {
    return Card(
      elevation: 4,
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
      child: Padding(
        padding: const EdgeInsets.all(16.0),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              'Rekap ${DateFormat('MMMM yyyy', 'id_ID').format(DateTime.now())}',
              style: const TextStyle(fontSize: 18, fontWeight: FontWeight.bold),
            ),
            const SizedBox(height: 16),
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceAround,
              children: [
                _buildStatItem('Total', _monthlyStats['total_murid']?.toString() ?? '0', Colors.blue, Icons.people),
                _buildStatItem('Hadir', _monthlyStats['hadir']?.toString() ?? '0', Colors.green, Icons.check_circle),
                _buildStatItem('Izin', _monthlyStats['izin']?.toString() ?? '0', Colors.orange, Icons.event_note),
                _buildStatItem('Sakit', _monthlyStats['sakit']?.toString() ?? '0', Colors.purple, Icons.healing),
                _buildStatItem('Alpha', _monthlyStats['alpha']?.toString() ?? '0', Colors.red, Icons.cancel),
                _buildStatItem('Terlambat', _monthlyStats['terlambat']?.toString() ?? '0', Colors.amber, Icons.access_time),
              ],
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildStatItem(String label, String count, Color color, IconData icon) {
    return Column(
      children: [
        CircleAvatar(
          radius: 20,
          backgroundColor: color.withOpacity(0.2),
          child: Icon(icon, color: color, size: 20),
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

  Widget _buildScanQRButton() {
    return Card(
      elevation: 4,
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
      child: InkWell(
        onTap: () {
          Navigator.push(
            context,
            MaterialPageRoute(builder: (context) => const ScanQRPage()),
          );
        },
        borderRadius: BorderRadius.circular(10),
        child: Padding(
          padding: const EdgeInsets.all(16.0),
          child: Row(
            children: [
              Container(
                padding: const EdgeInsets.all(8),
                decoration: BoxDecoration(
                  color: const Color(0xFF508eeb).withOpacity(0.1),
                  borderRadius: BorderRadius.circular(8),
                ),
                child: const Icon(
                  Icons.qr_code_scanner,
                  color: Color(0xFF508eeb),
                  size: 24,
                ),
              ),
              const SizedBox(width: 16),
              const Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      'Scan QR Absensi',
                      style: TextStyle(
                        fontSize: 16,
                        fontWeight: FontWeight.bold,
                      ),
                    ),
                    SizedBox(height: 4),
                    Text(
                      'Pindai QR code untuk absensi cepat',
                      style: TextStyle(
                        color: Colors.grey,
                        fontSize: 12,
                      ),
                    ),
                  ],
                ),
              ),
              const Icon(Icons.arrow_forward_ios, size: 16),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildRecentActivity() {
    return Card(
      elevation: 4,
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
      child: Padding(
        padding: const EdgeInsets.all(16.0),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            const Text(
              'Aktivitas Terbaru',
              style: TextStyle(fontSize: 18, fontWeight: FontWeight.bold),
            ),
            const SizedBox(height: 16),
            _documentsLoading
                ? const Center(child: CircularProgressIndicator())
                : _documents.isEmpty
                    ? const Center(
                        child: Text('Belum ada aktivitas terbaru'),
                      )
                    : Column(
                        children: _documents.take(3).map((doc) => ListTile(
                              leading: CircleAvatar(
                                backgroundColor: doc['status'] == 'izin' ? Colors.orange : Colors.purple,
                                child: Icon(
                                  doc['status'] == 'izin' ? Icons.event_note : Icons.healing,
                                  color: Colors.white,
                                ),
                              ),
                              title: Text(doc['murid_nama'] ?? ''),
                              subtitle: Text('${doc['status']} - ${_formatTimeToWIB(doc['waktu_upload_readable'])}'),
                              trailing: const Icon(Icons.arrow_forward_ios, size: 16),
                            )).toList(),
                      ),
          ],
        ),
      ),
    );
  }

  Widget _buildStudentAttendanceCard(Map<String, dynamic> student) {
    Color statusColor;
    IconData statusIcon;
    String statusText = student['status'] ?? 'belum_absen';
    String displayText;

    switch (statusText.toLowerCase()) {
      case 'hadir':
        statusColor = Colors.green;
        statusIcon = Icons.check_circle;
        displayText = 'HADIR';
        break;
      case 'izin':
        statusColor = Colors.blue;
        statusIcon = Icons.event_note;
        displayText = 'IZIN';
        break;
      case 'sakit':
        statusColor = Colors.purple;
        statusIcon = Icons.healing;
        displayText = 'SAKIT';
        break;
      case 'alpha':
        statusColor = Colors.red;
        statusIcon = Icons.cancel;
        displayText = 'ALPHA';
        break;
      case 'terlambat':
        statusColor = Colors.amber;
        statusIcon = Icons.access_time;
        displayText = 'TERLAMBAT';
        break;
      case 'belum_absen':
      default:
        statusColor = Colors.red;
        statusIcon = Icons.cancel;
        displayText = 'ALPHA';
    }

    Map<String, dynamic>? relatedDocument;
    if ((statusText.toLowerCase() == 'izin' || statusText.toLowerCase() == 'sakit') && student['foto_bukti'] != null) {
      for (var doc in _documents) {
        if (doc['murid_nis'] == student['nis'] && doc['foto_bukti'] == student['foto_bukti']) {
          relatedDocument = doc;
          break;
        }
      }
    }

    return Card(
      margin: const EdgeInsets.only(bottom: 8.0),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          ListTile(
            leading: CircleAvatar(
              backgroundColor: statusColor.withOpacity(0.2),
              child: Icon(statusIcon, color: statusColor),
            ),
            title: Text(
              student['nama'] ?? '',
              style: const TextStyle(fontWeight: FontWeight.bold),
            ),
            subtitle: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text('NIS: ${student['nis'] ?? ''}'),
                if (student['waktu_absen'] != null)
                  Row(
                    children: [
                      const Icon(Icons.access_time, size: 12, color: Colors.grey),
                      const SizedBox(width: 4),
                      Text(
                        _formatTimeToWIB(student['waktu_absen']),
                        style: const TextStyle(
                          color: Colors.grey,
                          fontSize: 12,
                          fontWeight: FontWeight.w500,
                        ),
                      ),
                    ],
                  ),
              ],
            ),
            trailing: Column(
              mainAxisAlignment: MainAxisAlignment.center,
              children: [
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                  decoration: BoxDecoration(
                    color: statusColor,
                    borderRadius: BorderRadius.circular(12),
                  ),
                  child: Text(
                    displayText,
                    style: const TextStyle(
                      color: Colors.white,
                      fontSize: 10,
                      fontWeight: FontWeight.bold,
                    ),
                  ),
                ),
                if (student['foto_bukti'] != null)
                  const Icon(Icons.attachment, size: 16, color: Colors.blue),
              ],
            ),
            onTap: student['foto_bukti'] != null
                ? () => _showPhotoDialog(student['foto_bukti'], student['nama'])
                : null,
          ),
          if ((statusText.toLowerCase() == 'izin' || statusText.toLowerCase() == 'sakit') &&
              (student['keterangan'] != null || student['foto_bukti'] != null))
            Padding(
              padding: const EdgeInsets.only(left: 16.0, right: 16.0, bottom: 12.0),
              child: Container(
                width: double.infinity,
                padding: const EdgeInsets.all(8.0),
                decoration: BoxDecoration(
                  color: Colors.grey[50],
                  borderRadius: BorderRadius.circular(8),
                  border: Border.all(color: Colors.grey[200]!),
                ),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    if (student['keterangan'] != null) ...[
                      Row(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Icon(Icons.description, size: 14, color: Colors.grey[600]),
                          const SizedBox(width: 4),
                          Expanded(
                            child: Text(
                              'Keterangan: ${student['keterangan']}',
                              style: TextStyle(fontSize: 12, color: Colors.grey[800]),
                            ),
                          ),
                        ],
                      ),
                      const SizedBox(height: 4),
                    ],
                    if (relatedDocument != null && relatedDocument['waktu_upload_readable'] != null) ...[
                      Row(
                        children: [
                          Icon(Icons.access_time, size: 14, color: Colors.grey[600]),
                          const SizedBox(width: 4),
                          Text(
                            'Upload: ${_formatTimeToWIB(relatedDocument['waktu_upload_readable'])}',
                            style: TextStyle(fontSize: 12, color: Colors.grey[800]),
                          ),
                        ],
                      ),
                    ],
                    if (student['foto_bukti'] != null) ...[
                      const SizedBox(height: 6),
                      InkWell(
                        onTap: () => _showPhotoDialog(student['foto_bukti'], student['nama']),
                        child: Row(
                          children: [
                            Icon(Icons.image, size: 14, color: Colors.blue[600]),
                            const SizedBox(width: 4),
                            Text(
                              'Lihat Bukti',
                              style: TextStyle(
                                fontSize: 12,
                                color: Colors.blue[600],
                                fontWeight: FontWeight.w500,
                              ),
                            ),
                          ],
                        ),
                      ),
                    ],
                  ],
                ),
              ),
            ),
        ],
      ),
    );
  }

  void _showPhotoDialog(String? photoUrl, String? studentName) {
    if (photoUrl == null || photoUrl.isEmpty) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(
          content: Text('Foto bukti tidak tersedia'),
          backgroundColor: Colors.orange,
        ),
      );
      return;
    }

    setState(() {
      _imageErrorMessage = null;
    });

    final fullUrl = ApiConfig.getImageUrl(photoUrl);

    _displayPhotoDialog(fullUrl, studentName);
  }

  void _displayPhotoDialog(String photoUrl, String? studentName) {
    Map<String, dynamic>? documentDetails;
    for (var doc in _documents) {
      if (ApiConfig.getImageUrl(doc['foto_bukti']) == photoUrl && doc['murid_nama'] == studentName) {
        documentDetails = doc;
        break;
      }
    }

    if (documentDetails == null) {
      for (var student in _dailyAttendance) {
        if (ApiConfig.getImageUrl(student['foto_bukti']) == photoUrl && student['nama'] == studentName) {
          documentDetails = student;
          break;
        }
      }
    }

    showDialog(
      context: context,
      barrierDismissible: true,
      builder: (BuildContext context) {
        return Dialog(
          backgroundColor: Colors.transparent,
          child: TweenAnimationBuilder<double>(
            tween: Tween(begin: 0.0, end: 1.0),
            duration: const Duration(milliseconds: 300),
            curve: Curves.easeOut,
            builder: (context, value, child) {
              return Transform.scale(
                scale: 0.8 + (value * 0.2),
                child: Opacity(
                  opacity: value.clamp(0.0, 1.0),
                  child: child,
                ),
              );
            },
            child: Container(
              constraints: const BoxConstraints(
                maxWidth: 350,
                maxHeight: 600,
              ),
              decoration: BoxDecoration(
                color: Colors.white,
                borderRadius: BorderRadius.circular(16),
                boxShadow: [
                  BoxShadow(
                    color: Colors.black.withOpacity(0.2),
                    blurRadius: 15,
                    offset: const Offset(0, 8),
                  ),
                ],
              ),
              child: Column(
                mainAxisSize: MainAxisSize.min,
                children: [
                  Container(
                    width: double.infinity,
                    padding: const EdgeInsets.all(16),
                    decoration: const BoxDecoration(
                      color: Color(0xFF508eeb),
                      borderRadius: BorderRadius.only(
                        topLeft: Radius.circular(16),
                        topRight: Radius.circular(16),
                      ),
                    ),
                    child: Row(
                      children: [
                        const Icon(
                          Icons.photo_library,
                          color: Colors.white,
                          size: 24,
                        ),
                        const SizedBox(width: 12),
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              const Text(
                                'Bukti Izin/Sakit',
                                style: TextStyle(
                                  color: Colors.white,
                                  fontSize: 16,
                                  fontWeight: FontWeight.bold,
                                ),
                              ),
                              if (studentName != null)
                                Text(
                                  studentName,
                                  style: const TextStyle(
                                    color: Colors.white70,
                                    fontSize: 14,
                                  ),
                                ),
                            ],
                          ),
                        ),
                        IconButton(
                          onPressed: () => Navigator.pop(context),
                          icon: const Icon(
                            Icons.close,
                            color: Colors.white,
                          ),
                        ),
                      ],
                    ),
                  ),
                  Flexible(
                    child: SingleChildScrollView(
                      child: Column(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          Container(
                            width: double.infinity,
                            padding: const EdgeInsets.all(16),
                            child: ClipRRect(
                              borderRadius: BorderRadius.circular(12),
                              child: Image.network(
                                photoUrl,
                                headers: const {
                                  'ngrok-skip-browser-warning': 'true',
                                },
                                fit: BoxFit.contain,
                                loadingBuilder: (context, child, loadingProgress) {
                                  if (loadingProgress == null) return child;
                                  return Container(
                                    height: 300,
                                    decoration: BoxDecoration(
                                      color: Colors.grey[200],
                                      borderRadius: BorderRadius.circular(12),
                                    ),
                                    child: const Center(
                                      child: CircularProgressIndicator(
                                        valueColor: AlwaysStoppedAnimation<Color>(Color(0xFF508eeb)),
                                      ),
                                    ),
                                  );
                                },
                                errorBuilder: (context, error, stackTrace) {
                                  return Container(
                                    height: 200,
                                    decoration: BoxDecoration(
                                      color: Colors.grey[100],
                                      borderRadius: BorderRadius.circular(12),
                                      border: Border.all(color: Colors.grey[300]!),
                                    ),
                                    child: const Center(
                                      child: Column(
                                          mainAxisAlignment: MainAxisAlignment.center,
                                          children: [
                                              Icon(Icons.broken_image, size: 64, color: Colors.grey),
                                              SizedBox(height: 8),
                                              Text('Gagal memuat gambar'),
                                          ],
                                      ),
                                    )
                                  );
                                },
                              ),
                            ),
                          ),
                          if (documentDetails != null) ...[
                            Container(
                              width: double.infinity,
                              margin: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
                              padding: const EdgeInsets.all(12),
                              decoration: BoxDecoration(
                                color: Colors.grey[50],
                                borderRadius: BorderRadius.circular(8),
                                border: Border.all(color: Colors.grey[200]!),
                              ),
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  _buildIconInfoRow(
                                    Icons.calendar_today,
                                    'Tanggal',
                                    documentDetails['tanggal'] ?? 'N/A'
                                  ),
                                  const SizedBox(height: 8),
                                  if (documentDetails['keterangan'] != null &&
                                      documentDetails['keterangan'].toString().isNotEmpty) ...[
                                    _buildIconInfoRow(
                                      Icons.description,
                                      'Keterangan',
                                      documentDetails['keterangan']
                                    ),
                                    const SizedBox(height: 8),
                                  ],
                                  _buildIconInfoRow(
                                    Icons.access_time,
                                    'Upload',
                                    _formatTimeToWIB(documentDetails['waktu_upload_readable'] ?? documentDetails['waktu_upload'] ?? 'N/A')
                                  ),
                                  const SizedBox(height: 8),
                                  _buildIconInfoRow(
                                    documentDetails['status']?.toLowerCase() == 'izin'
                                      ? Icons.event_note
                                      : Icons.healing,
                                    'Status',
                                    documentDetails['status']?.toString().toUpperCase() ?? 'N/A'
                                  ),
                                ],
                              ),
                            ),
                          ],
                        ],
                      ),
                    ),
                  ),
                ],
              ),
            ),
          ),
        );
      },
    );
  }

  Widget _buildIconInfoRow(IconData icon, String label, String value) {
    return Row(
      children: [
        Icon(icon, size: 16, color: Colors.grey[600]),
        const SizedBox(width: 8),
        Text(
          '$label: ',
          style: TextStyle(
            fontWeight: FontWeight.w500,
            color: Colors.grey[700],
            fontSize: 14,
          ),
        ),
        Expanded(
          child: Text(
            value,
            style: const TextStyle(
              fontSize: 14,
              color: Colors.black87,
            ),
          ),
        ),
      ],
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
              onPressed: _fetchInitialData,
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

  void _handleTokenExpired() {
    if(!mounted) return;
    ApiService().clearToken();
    Navigator.pushAndRemoveUntil(
      context,
      MaterialPageRoute(builder: (_) => const LoginWalikelasPage()),
      (route) => false,
    );
  }

  @override
  Widget build(BuildContext context) {
    final List<Widget> _pages = [
      _buildBerandaPage(),
      _buildProfilPage(),
    ];

    return Scaffold(
      appBar: AppBar(
        title: Text(_selectedIndex == 0 ? 'Dashboard Wali Kelas' : 'Profil'),
        backgroundColor: const Color(0xFF508eeb),
        actions: [
          IconButton(
            icon: const Icon(Icons.settings),
            onPressed: () {
              Navigator.push(
                context,
                MaterialPageRoute(builder: (context) => const SettingsPage()),
              ).then((_) {
                _fetchInitialData();
              });
            },
            tooltip: 'Settings',
          ),
          IconButton(
            icon: const Icon(Icons.refresh),
            onPressed: _fetchInitialData,
            tooltip: 'Refresh Data',
          ),
        ],
      ),
      floatingActionButton: _selectedIndex == 0 ? FloatingActionButton(
        onPressed: () {
          Navigator.push(
            context,
            MaterialPageRoute(builder: (context) => const ScanQRPage()),
          );
        },
        backgroundColor: const Color(0xFF508eeb),
        child: const Icon(Icons.qr_code_scanner),
        tooltip: 'Scan QR Code',
      ) : null,
      body: _isLoading && _students.isEmpty
          ? const Center(child: CircularProgressIndicator())
          : IndexedStack(
              index: _selectedIndex,
              children: _pages,
            ),
      bottomNavigationBar: BottomNavigationBar(
        items: const <BottomNavigationBarItem>[
          BottomNavigationBarItem(
            icon: Icon(Icons.home),
            label: 'Beranda',
          ),
          BottomNavigationBarItem(
            icon: Icon(Icons.person),
            label: 'Profil',
          ),
        ],
        currentIndex: _selectedIndex,
        selectedItemColor: const Color(0xFF508eeb),
        unselectedItemColor: Colors.grey,
        onTap: (index) {
          setState(() {
            _selectedIndex = index;
          });
        },
      ),
    );
  }
}
