import 'package:cached_network_image/cached_network_image.dart';
import 'package:flutter/material.dart';
import 'package:intl/intl.dart';

import '../../config/api_config.dart';
import '../../services/api_service.dart';
import '../../theme/app_theme.dart';
import '../../utils/attendance_ui_utils.dart';
import '../../utils/error_handler.dart';
import '../../utils/wib_time_utils.dart';
import '../../widgets/app_logo_badge.dart';
import '../../widgets/change_password_dialog.dart';
import '../../widgets/status_badge.dart';
import '../auth/role_select_screen.dart';
import '../auth/settings_screen.dart';
import '../scanner/scan_qr_screen.dart';

class DashboardWalikelasScreen extends StatefulWidget {
  const DashboardWalikelasScreen({super.key});

  @override
  State<DashboardWalikelasScreen> createState() =>
      _DashboardWalikelasScreenState();
}

class _DashboardWalikelasScreenState extends State<DashboardWalikelasScreen> {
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
        final stats = <String, dynamic>{'total_murid': _students.length};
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
      MaterialPageRoute(builder: (_) => const RoleSelectScreen()),
      (route) => false,
    );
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
            decoration: const InputDecoration(labelText: 'Status Kehadiran'),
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
      await Future.wait([_fetchDailyAttendance(), _fetchMonthlyStats()]);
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
            AppBar(
              title: Text(
                studentName?.isNotEmpty == true
                    ? 'Bukti • $studentName'
                    : 'Bukti Izin/Sakit',
              ),
              automaticallyImplyLeading: false,
              actions: [
                IconButton(
                  icon: const Icon(Icons.close),
                  onPressed: () => Navigator.of(dialogCtx).pop(),
                ),
              ],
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
    final dateLabel =
        DateFormat('EEEE, d MMMM yyyy', 'id_ID').format(_selectedDate);
    final isTodaySelected = DateFormat('yyyy-MM-dd').format(_selectedDate) ==
        DateFormat('yyyy-MM-dd').format(WibTimeUtils.nowWib());
    final muted = Theme.of(context).colorScheme.onSurfaceVariant;

    return RefreshIndicator(
      onRefresh: _fetchInitialData,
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
                  const AppLogoBadge(size: 58, padding: 8, borderRadius: 16),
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
                          'Wali Kelas $_kelasName • ${_students.length} Murid',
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
            if (_errorMessage != null) _buildErrorCard(),
            _buildMonthlyStatsCard(),
            const SizedBox(height: 16),
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    const Text(
                      'Kehadiran Siswa',
                      style:
                          TextStyle(fontSize: 17, fontWeight: FontWeight.w700),
                    ),
                    Text(
                      dateLabel,
                      style: TextStyle(fontSize: 12, color: muted),
                    ),
                  ],
                ),
                OutlinedButton.icon(
                  onPressed: _pickDate,
                  icon: const Icon(Icons.calendar_today, size: 15),
                  label: Text(DateFormat('d MMM', 'id_ID').format(_selectedDate)),
                ),
              ],
            ),
            const SizedBox(height: 10),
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
    return Card(
      child: Padding(
        padding: const EdgeInsets.all(16.0),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              'Rekap ${DateFormat('MMMM yyyy', 'id_ID').format(WibTimeUtils.nowWib())}',
              style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w700),
            ),
            const SizedBox(height: 12),
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceAround,
              children: [
                StatMetricItem(
                  label: 'Murid',
                  count: '${_students.length}',
                  color: AppTheme.primaryBright,
                ),
                StatMetricItem(
                  label: 'Hadir',
                  count: '${_monthlyStats['hadir'] ?? 0}',
                  color: AttendanceUiUtils.statusColor('hadir'),
                ),
                StatMetricItem(
                  label: 'Telat',
                  count: '${_monthlyStats['terlambat'] ?? 0}',
                  color: AttendanceUiUtils.statusColor('terlambat'),
                ),
                StatMetricItem(
                  label: 'Izin',
                  count: '${_monthlyStats['izin'] ?? 0}',
                  color: AttendanceUiUtils.statusColor('izin'),
                ),
                StatMetricItem(
                  label: 'Sakit',
                  count: '${_monthlyStats['sakit'] ?? 0}',
                  color: AttendanceUiUtils.statusColor('sakit'),
                ),
                StatMetricItem(
                  label: 'Alpha',
                  count: '${_monthlyStats['alpha'] ?? 0}',
                  color: AttendanceUiUtils.statusColor('alpha'),
                ),
              ],
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildStudentCard(Map student, {required bool canEdit}) {
    final rawStatus = student['status']?.toString();
    final statusColor = AttendanceUiUtils.statusColor(rawStatus);
    final statusIcon = AttendanceUiUtils.statusIcon(rawStatus);
    final waktu = WibTimeUtils.formatJam(student['waktu_absen']);
    final fotoBukti = student['foto_bukti']?.toString();
    final keterangan = student['keterangan']?.toString() ?? '';
    final muted = Theme.of(context).colorScheme.onSurfaceVariant;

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
              backgroundColor: statusColor.withValues(alpha: 0.14),
              child: Icon(statusIcon, color: statusColor),
            ),
            title: Text(
              student['nama']?.toString() ?? '-',
              style: const TextStyle(fontWeight: FontWeight.w700),
            ),
            subtitle: Text(
              'NIS: ${student['nis'] ?? '-'}${waktu == '-' ? '' : ' • $waktu WIB'}',
            ),
            trailing: Row(
              mainAxisSize: MainAxisSize.min,
              children: [
                StatusBadge(status: rawStatus, fontSize: 10),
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
          if (keterangan.isNotEmpty ||
              (fotoBukti != null && fotoBukti.isNotEmpty))
            Padding(
              padding: const EdgeInsets.fromLTRB(16, 0, 16, 12),
              child: Container(
                width: double.infinity,
                padding: const EdgeInsets.all(10),
                decoration: BoxDecoration(
                  color: Theme.of(context)
                      .colorScheme
                      .surfaceContainerHighest
                      .withValues(alpha: 0.35),
                  borderRadius: BorderRadius.circular(10),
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
                        style: TextStyle(fontSize: 12, color: muted),
                      ),
                    if (fotoBukti != null && fotoBukti.isNotEmpty)
                      InkWell(
                        onTap: () => _showPhotoDialog(
                          fotoBukti,
                          student['nama']?.toString(),
                        ),
                        child: const Padding(
                          padding: EdgeInsets.only(top: 6),
                          child: Row(
                            mainAxisSize: MainAxisSize.min,
                            children: [
                              Icon(
                                Icons.image,
                                size: 15,
                                color: AppTheme.primaryBright,
                              ),
                              SizedBox(width: 4),
                              Text(
                                'Lihat Bukti Foto',
                                style: TextStyle(
                                  fontSize: 12,
                                  color: AppTheme.primaryBright,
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
    final muted = Theme.of(context).colorScheme.onSurfaceVariant;
    return SingleChildScrollView(
      padding: const EdgeInsets.all(20),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          const Center(
            child: AppLogoBadge(size: 84, padding: 12, borderRadius: 22),
          ),
          const SizedBox(height: 16),
          Center(
            child: Text(
              _userName,
              style: const TextStyle(fontSize: 21, fontWeight: FontWeight.bold),
            ),
          ),
          const SizedBox(height: 6),
          Center(
            child: Text(
              'Wali Kelas $_kelasName • NIP $_userNip',
              style: TextStyle(color: muted),
            ),
          ),
          const SizedBox(height: 24),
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
                      MaterialPageRoute(builder: (_) => const SettingsScreen()),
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

  Widget _buildErrorCard() {
    return Card(
      margin: const EdgeInsets.only(bottom: 14),
      color: Colors.red.withValues(alpha: 0.08),
      child: Padding(
        padding: const EdgeInsets.all(14),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              _errorMessage ?? 'Terjadi kesalahan',
              style: const TextStyle(color: Colors.red),
            ),
            const SizedBox(height: 8),
            ElevatedButton(
              onPressed: _fetchInitialData,
              style: ElevatedButton.styleFrom(backgroundColor: Colors.red),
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
        automaticallyImplyLeading: false,
      ),
      floatingActionButton: _selectedIndex == 0
          ? FloatingActionButton.extended(
              onPressed: () async {
                await Navigator.push(
                  context,
                  MaterialPageRoute(builder: (_) => const ScanQrScreen()),
                );
                if (mounted) {
                  await Future.wait([
                    _fetchDailyAttendance(),
                    _fetchMonthlyStats(),
                  ]);
                }
              },
              icon: const Icon(Icons.qr_code_scanner),
              label: const Text('Scan QR'),
            )
          : null,
      body: _isLoading && _students.isEmpty
          ? const Center(child: CircularProgressIndicator())
          : IndexedStack(index: _selectedIndex, children: pages),
      bottomNavigationBar: NavigationBar(
        selectedIndex: _selectedIndex,
        onDestinationSelected: (i) => setState(() => _selectedIndex = i),
        destinations: const [
          NavigationDestination(
            icon: Icon(Icons.home_outlined),
            selectedIcon: Icon(Icons.home),
            label: 'Beranda',
          ),
          NavigationDestination(
            icon: Icon(Icons.person_outline),
            selectedIcon: Icon(Icons.person),
            label: 'Profil',
          ),
        ],
      ),
    );
  }
}
