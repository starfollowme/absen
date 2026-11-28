import 'package:cached_network_image/cached_network_image.dart';
import 'package:flutter/material.dart';
import 'package:intl/intl.dart';

import '../config/api_config.dart';
import '../services/api_service.dart';
import '../utils/attendance_ui_utils.dart';
import '../utils/error_handler.dart';
import '../utils/wib_time_utils.dart';
import '../widgets/change_password_dialog.dart';
import 'role_select_page.dart';
import 'scan_qr.dart';
import 'settings_page.dart';

class DashboardWalikelasPage extends StatefulWidget {
  const DashboardWalikelasPage({super.key});

  @override
  State<DashboardWalikelasPage> createState() => _DashboardWalikelasPageState();
}

class _DashboardWalikelasPageState extends State<DashboardWalikelasPage> {
  int _selectedIndex = 0;

  String _userName = 'Loading...';
  String _userNip = '-';
  String _kelasName = '-';
  late DateTime _selectedDate;
  bool _isLoading = true;
  String? _errorMessage;

  List<dynamic> _students = [];
  List<dynamic> _dailyAttendance = [];
  Map<String, dynamic> _monthlyStats = {};
  List<dynamic> _documents = [];

  @override
  void initState() {
    super.initState();
    _selectedDate = WibTimeUtils.nowWib();
    _fetchInitialData();
  }

  int _toInt(dynamic value) {
    if (value is int) return value;
    if (value is num) return value.toInt();
    return int.tryParse(value?.toString() ?? '') ?? 0;
  }

  Future<void> _fetchInitialData() async {
    if (!mounted) return;
    setState(() {
      _isLoading = true;
      _errorMessage = null;
    });

    try {
      final token = await ApiService().getToken();
      if (token == null || token.isEmpty) {
        _handleSessionEnded();
        return;
      }

      await Future.wait([
        _fetchWalikelasData(),
        _fetchStudents(),
        _fetchDailyAttendance(),
        _fetchMonthlyStats(),
        _fetchDocuments(),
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

  Future<void> _fetchWalikelasData() async {
    final res = await ApiService().getWalikelasUser();
    if (!mounted) return;
    if (res['status_code'] == 401) {
      _handleSessionEnded();
      return;
    }

    if (res['success'] == true && res['user'] is Map) {
      final user = res['user'] as Map;
      setState(() {
        _userName = (user['name'] ?? user['nama'])?.toString() ?? 'Wali Kelas';
        _userNip = user['nip']?.toString() ?? '-';
        if (user['kelas'] is Map) {
          _kelasName = user['kelas']['nama_kelas']?.toString() ?? '-';
        }
      });
    } else {
      setState(() {
        _errorMessage = res['message']?.toString() ?? 'Gagal memuat profil';
      });
    }
  }

  Future<void> _fetchStudents() async {
    final res = await ApiService().getWalikelasStudents();
    if (!mounted) return;
    if (res['success'] == true && res['data'] is List) {
      setState(() {
        _students = List<dynamic>.from(res['data'] as List);
        if (res['kelas'] is Map && res['kelas']['nama_kelas'] != null) {
          _kelasName = res['kelas']['nama_kelas'].toString();
        }
      });
    }
  }

  Future<void> _fetchDailyAttendance() async {
    final dateStr = DateFormat('yyyy-MM-dd').format(_selectedDate);
    final res =
        await ApiService().getWalikelasDailyAttendance(tanggal: dateStr);
    if (!mounted) return;

    if (res['success'] == true && res['data'] is List) {
      setState(() {
        _dailyAttendance = List<dynamic>.from(res['data'] as List);
      });
    }
  }

  Future<void> _fetchMonthlyStats() async {
    final nowWib = WibTimeUtils.nowWib();
    final res = await ApiService().getWalikelasMonthlyStats(
      month: nowWib.month,
      year: nowWib.year,
    );
    if (!mounted) return;

    if (res['success'] == true) {
      final overall = res['overall_stats'];
      if (overall is Map) {
        final stats = <String, dynamic>{
          'total_murid': _students.length,
        };
        overall.forEach((k, v) {
          stats[k.toString()] = _toInt(v);
        });
        setState(() => _monthlyStats = stats);
      }
    }
  }

  Future<void> _fetchDocuments() async {
    final dateStr = DateFormat('yyyy-MM-dd').format(_selectedDate);
    final res = await ApiService().getWalikelasDocuments(tanggal: dateStr);
    if (!mounted) return;

    if (res['success'] == true && res['data'] is List) {
      setState(() {
        _documents = List<dynamic>.from(res['data'] as List);
      });
    }
  }

  void _handleSessionEnded() {
    if (!mounted) return;
    ApiService().clearSession();
    Navigator.pushAndRemoveUntil(
      context,
      MaterialPageRoute(builder: (_) => const RoleSelectPage()),
      (route) => false,
    );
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

  Future<void> _pickDate() async {
    final picked = await showDatePicker(
      context: context,
      initialDate: _selectedDate,
      firstDate: DateTime(2020),
      lastDate: WibTimeUtils.nowWib(),
    );
    if (picked != null && mounted) {
      setState(() => _selectedDate = picked);
      await Future.wait([_fetchDailyAttendance(), _fetchDocuments()]);
    }
  }

  Future<void> _showUpdateStatusDialog(Map student) async {
    final muridId = _toInt(student['murid_id']);
    if (muridId <= 0) return;

    final currentNormalized =
        AttendanceUiUtils.normalizeLabel(student['status']?.toString());
    const allowed = ['Hadir', 'Terlambat', 'Izin', 'Sakit', 'Alpha'];
    var selected =
        allowed.contains(currentNormalized) ? currentNormalized : 'Hadir';

    final confirmed = await showDialog<String>(
      context: context,
      builder: (dialogCtx) => StatefulBuilder(
        builder: (ctx, setDialogState) => AlertDialog(
          title: Text('Ubah Status • ${student['nama'] ?? ''}'),
          content: DropdownButtonFormField<String>(
            initialValue: selected,
            decoration: const InputDecoration(
              labelText: 'Status Kehadiran',
              border: OutlineInputBorder(),
            ),
            items: allowed
                .map(
                  (st) => DropdownMenuItem(
                    value: st,
                    child: Row(
                      children: [
                        Icon(
                          AttendanceUiUtils.statusIcon(st),
                          color: AttendanceUiUtils.statusColor(st),
                          size: 18,
                        ),
                        const SizedBox(width: 8),
                        Text(st),
                      ],
                    ),
                  ),
                )
                .toList(),
            onChanged: (v) {
              if (v != null) setDialogState(() => selected = v);
            },
          ),
          actions: [
            TextButton(
              onPressed: () => Navigator.of(dialogCtx).pop(),
              child: const Text('Batal'),
            ),
            ElevatedButton(
              onPressed: () => Navigator.of(dialogCtx).pop(selected),
              style: ElevatedButton.styleFrom(
                backgroundColor: const Color(0xFF508eeb),
                foregroundColor: Colors.white,
              ),
              child: const Text('Simpan'),
            ),
          ],
        ),
      ),
    );

    if (confirmed == null || !mounted) return;

    ErrorHandler.showLoadingDialog(context, 'Menyimpan perubahan...');
    final res = await ApiService().absensiManual(
      muridId: muridId,
      status: confirmed,
    );
    if (!mounted) return;
    ErrorHandler.hideLoadingDialog(context);

    if (res['success'] == true) {
      ErrorHandler.showSuccessSnackBar(
        context,
        res['message']?.toString() ?? 'Status absensi diperbarui.',
      );
      await _fetchDailyAttendance();
      await _fetchMonthlyStats();
    } else {
      ErrorHandler.showErrorSnackBar(
        context,
        res['message']?.toString() ?? 'Gagal memperbarui status.',
      );
    }
  }

  void _showPhotoDialog(String? rawUrl, String? studentName) {
    final fullUrl = ApiConfig.getImageUrl(rawUrl);
    if (fullUrl.isEmpty) {
      ErrorHandler.showErrorSnackBar(context, 'Foto bukti tidak tersedia');
      return;
    }

    showDialog<void>(
      context: context,
      builder: (dialogCtx) => Dialog(
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Container(
              padding: const EdgeInsets.all(14),
              decoration: const BoxDecoration(
                color: Color(0xFF508eeb),
                borderRadius: BorderRadius.vertical(top: Radius.circular(16)),
              ),
              child: Row(
                children: [
                  const Icon(Icons.photo_library, color: Colors.white),
                  const SizedBox(width: 10),
                  Expanded(
                    child: Text(
                      studentName?.isNotEmpty == true
                          ? 'Bukti • $studentName'
                          : 'Bukti Izin/Sakit',
                      style: const TextStyle(
                        color: Colors.white,
                        fontWeight: FontWeight.bold,
                      ),
                    ),
                  ),
                  IconButton(
                    icon: const Icon(Icons.close, color: Colors.white),
                    onPressed: () => Navigator.of(dialogCtx).pop(),
                  ),
                ],
              ),
            ),
            SizedBox(
              height: 320,
              width: double.infinity,
              child: InteractiveViewer(
                child: CachedNetworkImage(
                  imageUrl: fullUrl,
                  httpHeaders: ApiConfig.imageHeaders,
                  fit: BoxFit.contain,
                  placeholder: (_, __) =>
                      const Center(child: CircularProgressIndicator()),
                  errorWidget: (_, __, ___) => const Center(
                    child: Column(
                      mainAxisAlignment: MainAxisAlignment.center,
                      children: [
                        Icon(Icons.broken_image, size: 54, color: Colors.grey),
                        SizedBox(height: 8),
                        Text('Gagal memuat gambar'),
                      ],
                    ),
                  ),
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildBerandaPage() {
    final dateLabel = DateFormat('EEEE, d MMMM yyyy', 'id_ID').format(
      _selectedDate,
    );
    final isTodaySelected = DateFormat('yyyy-MM-dd').format(_selectedDate) ==
        DateFormat('yyyy-MM-dd').format(WibTimeUtils.nowWib());

    return RefreshIndicator(
      onRefresh: _fetchInitialData,
      child: SingleChildScrollView(
        physics: const AlwaysScrollableScrollPhysics(),
        padding: const EdgeInsets.all(16.0),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      const Text(
                        'Selamat Datang!',
                        style: TextStyle(
                          fontSize: 26,
                          fontWeight: FontWeight.bold,
                        ),
                      ),
                      Text(
                        '$_userName • Kelas $_kelasName',
                        style: const TextStyle(
                          fontSize: 14,
                          color: Colors.black54,
                        ),
                      ),
                    ],
                  ),
                ),
                OutlinedButton.icon(
                  onPressed: _pickDate,
                  icon: const Icon(Icons.calendar_today, size: 16),
                  label: Text(DateFormat('d MMM', 'id_ID').format(_selectedDate)),
                ),
              ],
            ),
            const SizedBox(height: 8),
            Text(
              dateLabel,
              style: const TextStyle(color: Colors.grey, fontSize: 13),
            ),
            const SizedBox(height: 14),
            if (_errorMessage != null) _buildErrorCard(),
            _buildMonthlyStatsCard(),
            const SizedBox(height: 16),
            const Text(
              'Kehadiran Siswa',
              style: TextStyle(fontSize: 18, fontWeight: FontWeight.bold),
            ),
            const SizedBox(height: 8),
            if (_dailyAttendance.isEmpty)
              const Card(
                child: Padding(
                  padding: EdgeInsets.all(20),
                  child: Text(
                    'Belum ada data siswa atau absensi pada tanggal ini.',
                    textAlign: TextAlign.center,
                  ),
                ),
              )
            else
              ..._dailyAttendance.map((raw) {
                if (raw is! Map) return const SizedBox.shrink();
                return _buildStudentCard(raw, canEdit: isTodaySelected);
              }),
          ],
        ),
      ),
    );
  }

  Widget _buildMonthlyStatsCard() {
    final totalMurid = _students.length;
    return Card(
      elevation: 3,
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
      child: Padding(
        padding: const EdgeInsets.all(16.0),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              'Rekap ${DateFormat('MMMM yyyy', 'id_ID').format(WibTimeUtils.nowWib())}',
              style: const TextStyle(fontSize: 16, fontWeight: FontWeight.bold),
            ),
            const SizedBox(height: 12),
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceAround,
              children: [
                _statItem('Murid', '$totalMurid', Colors.blue),
                _statItem(
                  'Hadir',
                  '${_monthlyStats['hadir'] ?? 0}',
                  AttendanceUiUtils.statusColor('hadir'),
                ),
                _statItem(
                  'Telat',
                  '${_monthlyStats['terlambat'] ?? 0}',
                  AttendanceUiUtils.statusColor('terlambat'),
                ),
                _statItem(
                  'Izin',
                  '${_monthlyStats['izin'] ?? 0}',
                  AttendanceUiUtils.statusColor('izin'),
                ),
                _statItem(
                  'Sakit',
                  '${_monthlyStats['sakit'] ?? 0}',
                  AttendanceUiUtils.statusColor('sakit'),
                ),
                _statItem(
                  'Alpha',
                  '${_monthlyStats['alpha'] ?? 0}',
                  AttendanceUiUtils.statusColor('alpha'),
                ),
              ],
            ),
          ],
        ),
      ),
    );
  }

  Widget _statItem(String label, String value, Color color) {
    return Column(
      children: [
        Text(
          value,
          style: TextStyle(
            fontSize: 18,
            fontWeight: FontWeight.bold,
            color: color,
          ),
        ),
        const SizedBox(height: 2),
        Text(label, style: const TextStyle(fontSize: 11, color: Colors.black54)),
      ],
    );
  }

  Widget _buildStudentCard(Map student, {required bool canEdit}) {
    final rawStatus = student['status']?.toString();
    final statusLabel = AttendanceUiUtils.normalizeLabel(rawStatus);
    final statusColor = AttendanceUiUtils.statusColor(rawStatus);
    final statusIcon = AttendanceUiUtils.statusIcon(rawStatus);
    final waktu = WibTimeUtils.formatJam(student['waktu_absen']);
    final fotoBukti = student['foto_bukti']?.toString();
    final keterangan = student['keterangan']?.toString() ?? '';

    Map? docMatch;
    if (fotoBukti != null && fotoBukti.isNotEmpty) {
      for (final d in _documents) {
        if (d is Map && d['murid_nis'] == student['nis']) {
          docMatch = d;
          break;
        }
      }
    }

    return Card(
      margin: const EdgeInsets.only(bottom: 8),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          ListTile(
            leading: CircleAvatar(
              backgroundColor: statusColor.withValues(alpha: 0.15),
              child: Icon(statusIcon, color: statusColor),
            ),
            title: Text(
              student['nama']?.toString() ?? '-',
              style: const TextStyle(fontWeight: FontWeight.bold),
            ),
            subtitle: Text(
              'NIS: ${student['nis'] ?? '-'}${waktu == '-' ? '' : ' • $waktu WIB'}',
            ),
            trailing: Row(
              mainAxisSize: MainAxisSize.min,
              children: [
                Container(
                  padding:
                      const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                  decoration: BoxDecoration(
                    color: statusColor,
                    borderRadius: BorderRadius.circular(12),
                  ),
                  child: Text(
                    statusLabel.toUpperCase(),
                    style: const TextStyle(
                      color: Colors.white,
                      fontSize: 10,
                      fontWeight: FontWeight.bold,
                    ),
                  ),
                ),
                if (canEdit)
                  IconButton(
                    icon: const Icon(Icons.edit_outlined, size: 20),
                    tooltip: 'Ubah Status',
                    onPressed: () => _showUpdateStatusDialog(student),
                  ),
              ],
            ),
            onTap: fotoBukti != null && fotoBukti.isNotEmpty
                ? () => _showPhotoDialog(fotoBukti, student['nama']?.toString())
                : null,
          ),
          if (keterangan.isNotEmpty || (fotoBukti != null && fotoBukti.isNotEmpty))
            Padding(
              padding: const EdgeInsets.fromLTRB(16, 0, 16, 12),
              child: Container(
                width: double.infinity,
                padding: const EdgeInsets.all(10),
                decoration: BoxDecoration(
                  color: Colors.grey[50],
                  borderRadius: BorderRadius.circular(8),
                  border: Border.all(color: Colors.grey.shade200),
                ),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    if (keterangan.isNotEmpty)
                      Text(
                        'Keterangan: $keterangan',
                        style: const TextStyle(fontSize: 12),
                      ),
                    if (docMatch != null &&
                        docMatch['waktu_upload_readable'] != null)
                      Text(
                        'Upload: ${WibTimeUtils.formatJam(docMatch['waktu_upload_readable'])} WIB',
                        style: const TextStyle(fontSize: 12, color: Colors.grey),
                      ),
                    if (fotoBukti != null && fotoBukti.isNotEmpty)
                      InkWell(
                        onTap: () => _showPhotoDialog(
                          fotoBukti,
                          student['nama']?.toString(),
                        ),
                        child: Padding(
                          padding: const EdgeInsets.only(top: 6),
                          child: Row(
                            mainAxisSize: MainAxisSize.min,
                            children: [
                              Icon(Icons.image, size: 15, color: Colors.blue[700]),
                              const SizedBox(width: 4),
                              Text(
                                'Lihat Bukti Foto',
                                style: TextStyle(
                                  fontSize: 12,
                                  color: Colors.blue[700],
                                  fontWeight: FontWeight.w600,
                                ),
                              ),
                            ],
                          ),
                        ),
                      ),
                  ],
                ),
              ),
            ),
        ],
      ),
    );
  }

  Widget _buildProfilPage() {
    return SingleChildScrollView(
      padding: const EdgeInsets.all(20),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          const Center(
            child: CircleAvatar(
              radius: 48,
              backgroundColor: Color(0xFF508eeb),
              child: Icon(Icons.supervisor_account, size: 50, color: Colors.white),
            ),
          ),
          const SizedBox(height: 16),
          Center(
            child: Text(
              _userName,
              style: const TextStyle(fontSize: 22, fontWeight: FontWeight.bold),
            ),
          ),
          const SizedBox(height: 6),
          Center(
            child: Text(
              'Wali Kelas $_kelasName • NIP: $_userNip',
              style: const TextStyle(color: Colors.black54),
            ),
          ),
          const SizedBox(height: 24),
          ListTile(
            leading: const Icon(Icons.lock_reset, color: Color(0xFF508eeb)),
            title: const Text('Ubah Password'),
            trailing: const Icon(Icons.arrow_forward_ios, size: 16),
            onTap: () => showChangePasswordDialog(context),
          ),
          ListTile(
            leading: const Icon(Icons.settings, color: Color(0xFF508eeb)),
            title: const Text('Pengaturan Server'),
            trailing: const Icon(Icons.arrow_forward_ios, size: 16),
            onTap: () {
              Navigator.push(
                context,
                MaterialPageRoute(builder: (_) => const SettingsPage()),
              );
            },
          ),
          const SizedBox(height: 16),
          ElevatedButton.icon(
            onPressed: _logout,
            icon: const Icon(Icons.logout),
            label: const Text('Logout'),
            style: ElevatedButton.styleFrom(
              backgroundColor: Colors.red,
              foregroundColor: Colors.white,
              padding: const EdgeInsets.symmetric(vertical: 14),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildErrorCard() {
    return Card(
      margin: const EdgeInsets.only(bottom: 14),
      color: Colors.red.shade50,
      child: Padding(
        padding: const EdgeInsets.all(14),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              _errorMessage ?? 'Terjadi kesalahan',
              style: TextStyle(color: Colors.red.shade700),
            ),
            const SizedBox(height: 8),
            ElevatedButton(
              onPressed: _fetchInitialData,
              style: ElevatedButton.styleFrom(
                backgroundColor: Colors.red.shade700,
                foregroundColor: Colors.white,
              ),
              child: const Text('Coba Lagi'),
            ),
          ],
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final pages = [_buildBerandaPage(), _buildProfilPage()];
    return Scaffold(
      appBar: AppBar(
        title: Text(_selectedIndex == 0 ? 'Dashboard Wali Kelas' : 'Profil'),
        backgroundColor: const Color(0xFF508eeb),
        automaticallyImplyLeading: false,
      ),
      floatingActionButton: _selectedIndex == 0
          ? FloatingActionButton(
              onPressed: () async {
                await Navigator.push(
                  context,
                  MaterialPageRoute(builder: (_) => const ScanQRPage()),
                );
                if (mounted) {
                  await Future.wait([
                    _fetchDailyAttendance(),
                    _fetchMonthlyStats(),
                  ]);
                }
              },
              backgroundColor: const Color(0xFF508eeb),
              tooltip: 'Scan QR Code',
              child: const Icon(Icons.qr_code_scanner, color: Colors.white),
            )
          : null,
      body: _isLoading && _students.isEmpty
          ? const Center(child: CircularProgressIndicator())
          : IndexedStack(index: _selectedIndex, children: pages),
      bottomNavigationBar: NavigationBar(
        selectedIndex: _selectedIndex,
        onDestinationSelected: (i) => setState(() => _selectedIndex = i),
        indicatorColor: const Color(0xFF508eeb).withValues(alpha: 0.2),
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
}
