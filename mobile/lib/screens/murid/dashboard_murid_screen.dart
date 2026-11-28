import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import 'package:qr_flutter/qr_flutter.dart';

import '../../services/api_service.dart';
import '../../theme/app_theme.dart';
import '../../utils/attendance_ui_utils.dart';
import '../../utils/error_handler.dart';
import '../../utils/wib_time_utils.dart';
import '../../widgets/app_logo_badge.dart';
import '../../widgets/status_badge.dart';
import '../auth/role_select_screen.dart';
import 'profile_murid_screen.dart';
import 'riwayat_absensi_screen.dart';
import 'upload_bukti_screen.dart';

class DashboardMuridScreen extends StatefulWidget {
  const DashboardMuridScreen({super.key});

  @override
  State<DashboardMuridScreen> createState() => _DashboardMuridScreenState();
}

class _DashboardMuridScreenState extends State<DashboardMuridScreen> {
  String _userName = 'Loading...';
  String _userNis = '-';
  String _kelas = '-';
  String? _statusAbsensi;
  bool _isAbsen = false;
  late final String _tanggalHariIni;
  String? _errorMessage;
  bool _isLoading = true;
  bool _isQrDialogVisible = false;

  int _hadirCount = 0;
  int _terlambatCount = 0;
  int _izinCount = 0;
  int _sakitCount = 0;
  int _alphaCount = 0;
  List<dynamic> _riwayatTerbaru = [];

  @override
  void initState() {
    super.initState();
    _tanggalHariIni = DateFormat('EEEE, d MMMM yyyy', 'id_ID')
        .format(WibTimeUtils.nowWib());
    _fetchData();
  }

  Future<void> _fetchData() async {
    if (!mounted) return;
    setState(() {
      _isLoading = true;
      _errorMessage = null;
    });

    try {
      await Future.wait([
        _fetchUserProfile(),
        _fetchAbsensiStatus(),
        _fetchRiwayatDanRekap(),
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

  Future<void> _fetchUserProfile() async {
    final response = await ApiService().getMuridProfile();
    if (!mounted) return;

    if (response['success'] == true) {
      final muridData = response['murid'];
      if (muridData is Map) {
        final kelasObj = muridData['kelas'];
        setState(() {
          _userName = muridData['nama']?.toString() ?? 'Murid';
          _userNis = muridData['nis']?.toString() ?? '-';
          _kelas = (kelasObj is Map
                  ? kelasObj['nama_kelas']?.toString()
                  : kelasObj?.toString()) ??
              '-';
        });
        return;
      }
    }

    if (response['status_code'] != 401) {
      setState(() {
        _errorMessage =
            response['message']?.toString() ?? 'Gagal memuat profil murid';
      });
    }
  }

  Future<void> _fetchAbsensiStatus() async {
    final response = await ApiService().getMuridTodayStatus();
    if (!mounted) return;

    if (response['success'] == true) {
      final data = response['data'];
      final rawStatus =
          (data is Map ? data['status'] : null) ?? response['status'];
      setState(() {
        _isAbsen = response['is_absen'] == true;
        _statusAbsensi = rawStatus?.toString();
      });
    } else if (response['status_code'] != 401) {
      setState(() {
        _isAbsen = false;
        _statusAbsensi = null;
      });
    }
  }

  Future<void> _fetchRiwayatDanRekap() async {
    final now = WibTimeUtils.nowWib();
    final res = await ApiService().getMuridRiwayat(
      bulan: now.month,
      tahun: now.year,
      perPage: 100,
    );
    if (!mounted || res['success'] != true) return;

    final rawData = res['data'];
    final list = (rawData is Map && rawData['data'] is List)
        ? List<dynamic>.from(rawData['data'] as List)
        : (rawData is List ? List<dynamic>.from(rawData) : <dynamic>[]);

    var hadir = 0;
    var terlambat = 0;
    var izin = 0;
    var sakit = 0;
    var alpha = 0;

    for (final item in list) {
      if (item is! Map) continue;
      final st = (item['status']?.toString() ?? '').trim().toLowerCase();
      switch (st) {
        case 'hadir':
          hadir++;
        case 'terlambat':
          terlambat++;
        case 'izin':
          izin++;
        case 'sakit':
          sakit++;
        case 'alpha':
          alpha++;
      }
    }

    setState(() {
      _hadirCount = hadir;
      _terlambatCount = terlambat;
      _izinCount = izin;
      _sakitCount = sakit;
      _alphaCount = alpha;
      _riwayatTerbaru = list.take(5).toList();
    });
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

  Future<void> _navigateToUploadPageWithType(String jenis) async {
    final uploaded = await Navigator.push<bool>(
      context,
      MaterialPageRoute(builder: (_) => UploadBuktiScreen(initialJenis: jenis)),
    );
    if (uploaded == true && mounted) {
      await _fetchData();
      if (mounted) {
        ErrorHandler.showSuccessSnackBar(context, 'Bukti berhasil diunggah!');
      }
    }
  }

  void _showBuktiTypeSelection() {
    showModalBottomSheet<void>(
      context: context,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      builder: (sheetCtx) => Padding(
        padding: const EdgeInsets.all(24.0),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            const Text(
              'Pilih Jenis Bukti',
              style: TextStyle(fontSize: 18, fontWeight: FontWeight.bold),
            ),
            const SizedBox(height: 16),
            ListTile(
              leading: CircleAvatar(
                backgroundColor: Colors.teal.withValues(alpha: 0.14),
                child: const Icon(Icons.event_note, color: Colors.teal),
              ),
              title: const Text('Izin'),
              subtitle: const Text('Upload surat atau bukti izin'),
              onTap: () {
                Navigator.pop(sheetCtx);
                _navigateToUploadPageWithType('Izin');
              },
            ),
            ListTile(
              leading: CircleAvatar(
                backgroundColor: Colors.blue.withValues(alpha: 0.14),
                child: const Icon(Icons.healing, color: Colors.blue),
              ),
              title: const Text('Sakit'),
              subtitle: const Text('Upload surat sakit'),
              onTap: () {
                Navigator.pop(sheetCtx);
                _navigateToUploadPageWithType('Sakit');
              },
            ),
          ],
        ),
      ),
    );
  }

  void _showQrModal() {
    if (_userNis.isEmpty || _userNis == '-') {
      ErrorHandler.showErrorSnackBar(
        context,
        'NIS belum dimuat. Silakan muat ulang halaman.',
      );
      return;
    }
    setState(() => _isQrDialogVisible = true);
    showDialog<void>(
      context: context,
      builder: (dialogCtx) => Dialog(
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(22)),
        child: Padding(
          padding: const EdgeInsets.all(24.0),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              const AppLogoBadge(size: 56, padding: 8, borderRadius: 16),
              const SizedBox(height: 12),
              const Text(
                'Kartu QR Absensi',
                style: TextStyle(fontSize: 19, fontWeight: FontWeight.w800),
              ),
              const SizedBox(height: 14),
              Container(
                padding: const EdgeInsets.all(14),
                decoration: BoxDecoration(
                  color: Colors.white,
                  borderRadius: BorderRadius.circular(16),
                  border: Border.all(color: AppTheme.lightBorder),
                ),
                child: QrImageView(
                  data: _userNis,
                  version: QrVersions.auto,
                  size: 186,
                  backgroundColor: Colors.white,
                ),
              ),
              const SizedBox(height: 14),
              Text(
                '$_userName • NIS $_userNis',
                style: const TextStyle(fontWeight: FontWeight.w700),
                textAlign: TextAlign.center,
              ),
              const SizedBox(height: 4),
              Text(
                'Tunjukkan QR Code ini kepada guru atau wali kelas saat pemindaian.',
                style: TextStyle(
                  fontSize: 12,
                  color: Theme.of(context).colorScheme.onSurfaceVariant,
                ),
                textAlign: TextAlign.center,
              ),
              const SizedBox(height: 16),
              SizedBox(
                width: double.infinity,
                child: OutlinedButton(
                  onPressed: () => Navigator.of(dialogCtx).pop(),
                  child: const Text('Tutup'),
                ),
              ),
            ],
          ),
        ),
      ),
    ).whenComplete(() {
      if (mounted) setState(() => _isQrDialogVisible = false);
    });
  }

  void _showDetailModal(Map item) {
    final tanggal = item['tanggal']?.toString() ?? '-';
    final waktu = WibTimeUtils.formatJam(
      item['waktu'] ?? item['waktu_absen'] ?? item['jam_datang'],
    );
    final status = AttendanceUiUtils.normalizeLabel(item['status']?.toString());
    final ket = item['keterangan']?.toString() ?? '';

    showModalBottomSheet<void>(
      context: context,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      builder: (ctx) => Padding(
        padding: const EdgeInsets.all(20),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            const Text(
              'Detail Absensi',
              style: TextStyle(fontSize: 18, fontWeight: FontWeight.bold),
            ),
            const SizedBox(height: 12),
            _detailRow('Tanggal', WibTimeUtils.formatTanggal(tanggal)),
            _detailRow('Waktu', waktu == '-' ? '-' : '$waktu WIB'),
            _detailRow('Status', status),
            _detailRow('Keterangan', ket.isEmpty ? '-' : ket),
            const SizedBox(height: 12),
            Align(
              alignment: Alignment.centerRight,
              child: TextButton(
                onPressed: () => Navigator.of(ctx).pop(),
                child: const Text('Tutup'),
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _detailRow(String label, String value) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 4),
      child: Row(
        children: [
          SizedBox(
            width: 96,
            child: Text(
              label,
              style: TextStyle(
                color: Theme.of(context).colorScheme.onSurfaceVariant,
              ),
            ),
          ),
          Expanded(child: Text(value)),
        ],
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final effectiveTodayStatus = WibTimeUtils.resolveEffectiveStatus(
      rawStatus: _isAbsen ? _statusAbsensi : _statusAbsensi,
      selectedDate: WibTimeUtils.nowWib(),
    );
    final statusLabel = AttendanceUiUtils.normalizeLabel(effectiveTodayStatus);
    final statusColor = AttendanceUiUtils.statusColor(effectiveTodayStatus);
    final statusIcon = AttendanceUiUtils.statusIcon(effectiveTodayStatus);

    return Scaffold(
      appBar: AppBar(
        title: const Text('Dashboard Murid'),
        actions: [
          IconButton(
            icon: const Icon(Icons.refresh),
            onPressed: _isLoading ? null : _fetchData,
            tooltip: 'Refresh Data',
          ),
          IconButton(
            icon: const Icon(Icons.person_outline),
            onPressed: () {
              Navigator.push(
                context,
                MaterialPageRoute(builder: (_) => const ProfileMuridScreen()),
              );
            },
            tooltip: 'Profil',
          ),
          IconButton(
            icon: const Icon(Icons.logout),
            onPressed: _logout,
            tooltip: 'Logout',
          ),
        ],
      ),
      body: _isLoading && _userName == 'Loading...'
          ? const Center(child: CircularProgressIndicator())
          : _errorMessage != null
              ? Center(
                  child: Padding(
                    padding: const EdgeInsets.all(24),
                    child: Column(
                      mainAxisAlignment: MainAxisAlignment.center,
                      children: [
                        Icon(
                          Icons.error_outline,
                          size: 64,
                          color: Colors.red[400],
                        ),
                        const SizedBox(height: 12),
                        Text(_errorMessage!, textAlign: TextAlign.center),
                        const SizedBox(height: 16),
                        ElevatedButton.icon(
                          onPressed: _fetchData,
                          icon: const Icon(Icons.refresh),
                          label: const Text('Coba Lagi'),
                        ),
                      ],
                    ),
                  ),
                )
              : RefreshIndicator(
                  onRefresh: _fetchData,
                  child: SingleChildScrollView(
                    physics: const AlwaysScrollableScrollPhysics(),
                    padding: const EdgeInsets.all(16.0),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.stretch,
                      children: [
                        _buildHeroCard(),
                        const SizedBox(height: 14),
                        Card(
                          child: Padding(
                            padding: const EdgeInsets.all(16.0),
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Text(
                                  'Hari ini • $_tanggalHariIni',
                                  style: TextStyle(
                                    fontSize: 13,
                                    color: Theme.of(context)
                                        .colorScheme
                                        .onSurfaceVariant,
                                  ),
                                ),
                                const SizedBox(height: 10),
                                Container(
                                  width: double.infinity,
                                  padding: const EdgeInsets.symmetric(
                                    vertical: 14,
                                    horizontal: 16,
                                  ),
                                  decoration: BoxDecoration(
                                    color: statusColor,
                                    borderRadius: BorderRadius.circular(12),
                                  ),
                                  child: Row(
                                    mainAxisAlignment: MainAxisAlignment.center,
                                    children: [
                                      Icon(statusIcon, color: Colors.white),
                                      const SizedBox(width: 10),
                                      Text(
                                        'Status: $statusLabel',
                                        style: const TextStyle(
                                          fontSize: 17,
                                          fontWeight: FontWeight.w700,
                                          color: Colors.white,
                                        ),
                                      ),
                                    ],
                                  ),
                                ),
                              ],
                            ),
                          ),
                        ),
                        const SizedBox(height: 14),
                        Row(
                          children: [
                            Expanded(
                              child: _actionTile(
                                icon: _isQrDialogVisible
                                    ? Icons.qr_code_2
                                    : Icons.qr_code_rounded,
                                color: AppTheme.primaryBright,
                                label: 'Lihat QR',
                                onTap: _showQrModal,
                              ),
                            ),
                            const SizedBox(width: 10),
                            Expanded(
                              child: _actionTile(
                                icon: Icons.upload_file_rounded,
                                color: AppTheme.walikelasRoleColor,
                                label: 'Upload Bukti',
                                onTap: _showBuktiTypeSelection,
                              ),
                            ),
                            const SizedBox(width: 10),
                            Expanded(
                              child: _actionTile(
                                icon: Icons.history_rounded,
                                color: AppTheme.muridRoleColor,
                                label: 'Riwayat',
                                onTap: () {
                                  Navigator.push(
                                    context,
                                    MaterialPageRoute(
                                      builder: (_) =>
                                          const RiwayatAbsensiScreen(),
                                    ),
                                  );
                                },
                              ),
                            ),
                          ],
                        ),
                        const SizedBox(height: 14),
                        Card(
                          child: Padding(
                            padding: const EdgeInsets.all(16.0),
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Text(
                                  'Rekap Bulan ${DateFormat('MMMM yyyy', 'id_ID').format(WibTimeUtils.nowWib())}',
                                  style: const TextStyle(
                                    fontSize: 16,
                                    fontWeight: FontWeight.w700,
                                  ),
                                ),
                                const SizedBox(height: 14),
                                Row(
                                  mainAxisAlignment:
                                      MainAxisAlignment.spaceAround,
                                  children: [
                                    StatMetricItem(
                                      label: 'Hadir',
                                      count: '$_hadirCount',
                                      color:
                                          AttendanceUiUtils.statusColor('hadir'),
                                    ),
                                    StatMetricItem(
                                      label: 'Telat',
                                      count: '$_terlambatCount',
                                      color: AttendanceUiUtils.statusColor(
                                          'terlambat'),
                                    ),
                                    StatMetricItem(
                                      label: 'Izin',
                                      count: '$_izinCount',
                                      color:
                                          AttendanceUiUtils.statusColor('izin'),
                                    ),
                                    StatMetricItem(
                                      label: 'Sakit',
                                      count: '$_sakitCount',
                                      color:
                                          AttendanceUiUtils.statusColor('sakit'),
                                    ),
                                    StatMetricItem(
                                      label: 'Alpha',
                                      count: '$_alphaCount',
                                      color:
                                          AttendanceUiUtils.statusColor('alpha'),
                                    ),
                                  ],
                                ),
                              ],
                            ),
                          ),
                        ),
                        const SizedBox(height: 14),
                        Card(
                          child: Padding(
                            padding: const EdgeInsets.all(16.0),
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Row(
                                  mainAxisAlignment:
                                      MainAxisAlignment.spaceBetween,
                                  children: [
                                    const Text(
                                      'Riwayat Terbaru',
                                      style: TextStyle(
                                        fontSize: 16,
                                        fontWeight: FontWeight.w700,
                                      ),
                                    ),
                                    TextButton(
                                      onPressed: () {
                                        Navigator.push(
                                          context,
                                          MaterialPageRoute(
                                            builder: (_) =>
                                                const RiwayatAbsensiScreen(),
                                          ),
                                        );
                                      },
                                      child: const Text('Lihat Semua'),
                                    ),
                                  ],
                                ),
                                if (_riwayatTerbaru.isEmpty)
                                  Padding(
                                    padding: const EdgeInsets.symmetric(
                                        vertical: 12),
                                    child: Text(
                                      'Belum ada riwayat absensi bulan ini.',
                                      style: TextStyle(
                                        color: Theme.of(context)
                                            .colorScheme
                                            .onSurfaceVariant,
                                      ),
                                    ),
                                  )
                                else
                                  ..._riwayatTerbaru.map((item) {
                                    if (item is! Map) {
                                      return const SizedBox.shrink();
                                    }
                                    final st = item['status']?.toString();
                                    final col =
                                        AttendanceUiUtils.statusColor(st);
                                    final jam = WibTimeUtils.formatJam(
                                      item['waktu'] ??
                                          item['waktu_absen'] ??
                                          item['jam_datang'],
                                    );
                                    return ListTile(
                                      contentPadding: EdgeInsets.zero,
                                      leading: CircleAvatar(
                                        backgroundColor:
                                            col.withValues(alpha: 0.14),
                                        child: Text(
                                          AttendanceUiUtils.shortCode(st),
                                          style: TextStyle(
                                            color: col,
                                            fontWeight: FontWeight.bold,
                                          ),
                                        ),
                                      ),
                                      title: Text(
                                        WibTimeUtils.formatTanggal(
                                          item['tanggal'],
                                        ),
                                      ),
                                      subtitle: Text(
                                        '${AttendanceUiUtils.normalizeLabel(st)} • ${jam == '-' ? '-' : '$jam WIB'}',
                                      ),
                                      onTap: () => _showDetailModal(item),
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

  Widget _buildHeroCard() {
    return Container(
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
                  'NIS $_userNis • Kelas $_kelas',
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
    );
  }

  Widget _actionTile({
    required IconData icon,
    required Color color,
    required String label,
    required VoidCallback onTap,
  }) {
    return Card(
      child: InkWell(
        onTap: onTap,
        borderRadius: BorderRadius.circular(16),
        child: Padding(
          padding: const EdgeInsets.symmetric(vertical: 14, horizontal: 8),
          child: Column(
            children: [
              Icon(icon, color: color, size: 28),
              const SizedBox(height: 6),
              Text(
                label,
                style: TextStyle(
                  fontSize: 12,
                  fontWeight: FontWeight.w700,
                  color: color,
                ),
                textAlign: TextAlign.center,
              ),
            ],
          ),
        ),
      ),
    );
  }
}
