import 'package:cached_network_image/cached_network_image.dart';
import 'package:flutter/material.dart';
import 'package:intl/intl.dart';

import '../config/api_config.dart';
import '../services/api_service.dart';
import '../utils/attendance_ui_utils.dart';
import '../utils/error_handler.dart';
import '../utils/wib_time_utils.dart';
import '../widgets/live_wib_clock.dart';

class AbsenHariIniPage extends StatefulWidget {
  final int id;
  const AbsenHariIniPage({super.key, required this.id});

  @override
  State<AbsenHariIniPage> createState() => _AbsenHariIniPageState();
}

class _AbsenHariIniPageState extends State<AbsenHariIniPage> {
  List<dynamic> _absensiData = [];
  bool _isLoading = true;
  String? _errorMessage;
  String _kelasName = '';
  Map<String, dynamic> _stats = {};
  late DateTime _selectedDate;

  @override
  void initState() {
    super.initState();
    _selectedDate = WibTimeUtils.nowWib();
    _fetchAbsensiData();
  }

  Future<void> _fetchAbsensiData() async {
    if (!mounted) return;
    setState(() {
      _isLoading = true;
      _errorMessage = null;
    });

    try {
      final dateStr = DateFormat('yyyy-MM-dd').format(_selectedDate);
      final response = await ApiService().getAbsensiByClass(
        widget.id,
        tanggal: dateStr,
      );

      if (!mounted) return;

      if (response['success'] == true) {
        setState(() {
          _absensiData = response['data'] is List
              ? List<dynamic>.from(response['data'] as List)
              : [];
          _kelasName = response['kelas']?.toString() ?? 'Kelas ${widget.id}';
          _stats = response['stats'] is Map
              ? Map<String, dynamic>.from(response['stats'] as Map)
              : {};
          _isLoading = false;
        });
      } else {
        setState(() {
          _errorMessage =
              response['message']?.toString() ?? 'Gagal memuat data absensi';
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

  Future<void> _selectDate(BuildContext context) async {
    final picked = await showDatePicker(
      context: context,
      initialDate: _selectedDate,
      firstDate: DateTime(2020),
      lastDate: WibTimeUtils.nowWib(),
    );
    if (picked != null && picked != _selectedDate) {
      setState(() => _selectedDate = picked);
      await _fetchAbsensiData();
    }
  }

  Future<void> _showUpdateStatusDialog(Map student) async {
    final rawMuridId = student['murid_id'];
    final muridId = rawMuridId is int
        ? rawMuridId
        : int.tryParse(rawMuridId?.toString() ?? '');
    if (muridId == null) return;

    final currentStatus = _resolveStatus(student);
    const allowed = ['Hadir', 'Terlambat', 'Izin', 'Sakit', 'Alpha'];
    var selected = allowed.contains(currentStatus) ? currentStatus : 'Hadir';

    final chosen = await showDialog<String>(
      context: context,
      builder: (dialogCtx) => StatefulBuilder(
        builder: (ctx, setDialogState) => AlertDialog(
          title: Text('Update Status • ${student['nama'] ?? ''}'),
          content: DropdownButtonFormField<String>(
            initialValue: selected,
            decoration: const InputDecoration(
              labelText: 'Pilih Status Baru',
              border: OutlineInputBorder(),
            ),
            items: allowed
                .map(
                  (value) => DropdownMenuItem(
                    value: value,
                    child: Row(
                      children: [
                        Icon(
                          AttendanceUiUtils.statusIcon(value),
                          color: AttendanceUiUtils.statusColor(value),
                          size: 20,
                        ),
                        const SizedBox(width: 8),
                        Text(value),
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

    if (chosen == null || !mounted) return;

    ErrorHandler.showLoadingDialog(context, 'Menyimpan absensi...');
    final res = await ApiService().absensiManual(
      muridId: muridId,
      status: chosen,
    );
    if (!mounted) return;
    ErrorHandler.hideLoadingDialog(context);

    if (res['success'] == true) {
      ErrorHandler.showSuccessSnackBar(
        context,
        res['message']?.toString() ?? 'Absensi berhasil diperbarui.',
      );
      await _fetchAbsensiData();
    } else {
      ErrorHandler.showErrorSnackBar(
        context,
        res['message']?.toString() ?? 'Gagal memperbarui absensi.',
      );
    }
  }

  String _resolveStatus(Map item) {
    final resolved = WibTimeUtils.resolveEffectiveStatus(
      rawStatus: item['status']?.toString(),
      selectedDate: _selectedDate,
    );
    return AttendanceUiUtils.normalizeLabel(resolved);
  }

  String _resolveJam(Map item) {
    for (final key in ['waktu', 'jam_datang', 'waktu_absen']) {
      final jam = WibTimeUtils.formatJam(item[key]);
      if (jam != '-') return jam;
    }
    return '-';
  }

  void _openBuktiViewer(String rawUrl, String studentName) {
    final url = ApiConfig.getImageUrl(rawUrl);
    if (url.isEmpty) return;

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
                  const Icon(Icons.image, color: Colors.white),
                  const SizedBox(width: 8),
                  Expanded(
                    child: Text(
                      'Bukti Absensi - $studentName',
                      style: const TextStyle(
                        color: Colors.white,
                        fontWeight: FontWeight.bold,
                      ),
                      overflow: TextOverflow.ellipsis,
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
              height: 300,
              width: double.infinity,
              child: InteractiveViewer(
                child: CachedNetworkImage(
                  imageUrl: url,
                  httpHeaders: ApiConfig.imageHeaders,
                  fit: BoxFit.contain,
                  placeholder: (_, __) =>
                      const Center(child: CircularProgressIndicator()),
                  errorWidget: (_, __, ___) => const Center(
                    child: Icon(Icons.broken_image, size: 54, color: Colors.grey),
                  ),
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }

  void _showDetailDialog(Map item) {
    final studentName = item['nama']?.toString() ?? 'Tanpa Nama';
    final studentNis = item['nis']?.toString() ?? '-';
    final status = _resolveStatus(item);
    final waktu = _resolveJam(item);
    final ket = item['keterangan']?.toString() ?? '';
    final tanggal = item['tanggal']?.toString() ??
        DateFormat('yyyy-MM-dd').format(_selectedDate);
    final buktiUrl = (item['bukti_url'] ?? item['foto_bukti'])?.toString();

    showDialog<void>(
      context: context,
      builder: (dialogCtx) => AlertDialog(
        title: const Text('Detail Absensi'),
        content: SingleChildScrollView(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            mainAxisSize: MainAxisSize.min,
            children: [
              _detailRow('Nama', studentName),
              _detailRow('NIS', studentNis),
              _detailRow('Kelas', _kelasName),
              _detailRow('Tanggal', WibTimeUtils.formatTanggal(tanggal)),
              _detailRow('Waktu', waktu == '-' ? '-' : '$waktu WIB'),
              _detailRow('Status', status),
              if (ket.isNotEmpty) _detailRow('Keterangan', ket),
              if (buktiUrl != null && buktiUrl.isNotEmpty) ...[
                const SizedBox(height: 12),
                const Text(
                  'Bukti Absensi:',
                  style: TextStyle(fontWeight: FontWeight.bold),
                ),
                const SizedBox(height: 8),
                SizedBox(
                  height: 180,
                  width: double.infinity,
                  child: CachedNetworkImage(
                    imageUrl: ApiConfig.getImageUrl(buktiUrl),
                    httpHeaders: ApiConfig.imageHeaders,
                    fit: BoxFit.contain,
                    placeholder: (_, __) =>
                        const Center(child: CircularProgressIndicator()),
                    errorWidget: (_, __, ___) => const Center(
                      child: Icon(Icons.broken_image, size: 48),
                    ),
                  ),
                ),
              ],
            ],
          ),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(dialogCtx).pop(),
            child: const Text('Tutup'),
          ),
        ],
      ),
    );
  }

  Widget _detailRow(String label, String value) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 4),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          SizedBox(
            width: 90,
            child: Text(
              '$label:',
              style: const TextStyle(fontWeight: FontWeight.bold),
            ),
          ),
          Expanded(child: Text(value)),
        ],
      ),
    );
  }

  Widget _buildStatsBar() {
    return Card(
      margin: const EdgeInsets.symmetric(horizontal: 14, vertical: 6),
      child: Padding(
        padding: const EdgeInsets.symmetric(vertical: 10, horizontal: 12),
        child: Row(
          mainAxisAlignment: MainAxisAlignment.spaceAround,
          children: [
            _statBadge('Hadir', _stats['hadir'] ?? 0, 'hadir'),
            _statBadge('Telat', _stats['terlambat'] ?? 0, 'terlambat'),
            _statBadge('Izin', _stats['izin'] ?? 0, 'izin'),
            _statBadge('Sakit', _stats['sakit'] ?? 0, 'sakit'),
            _statBadge('Alpha', _stats['alpha'] ?? 0, 'alpha'),
          ],
        ),
      ),
    );
  }

  Widget _statBadge(String label, dynamic value, String rawStatus) {
    final col = AttendanceUiUtils.statusColor(rawStatus);
    return Column(
      mainAxisSize: MainAxisSize.min,
      children: [
        Text(
          value.toString(),
          style: TextStyle(fontSize: 16, fontWeight: FontWeight.bold, color: col),
        ),
        Text(label, style: const TextStyle(fontSize: 11, color: Colors.black54)),
      ],
    );
  }

  @override
  Widget build(BuildContext context) {
    final isTodaySelected = DateFormat('yyyy-MM-dd').format(_selectedDate) ==
        DateFormat('yyyy-MM-dd').format(WibTimeUtils.nowWib());

    return Scaffold(
      appBar: AppBar(
        title: Text(_kelasName.isEmpty ? 'Absen Hari Ini' : _kelasName),
        backgroundColor: const Color(0xFF508eeb),
        actions: [
          IconButton(
            icon: const Icon(Icons.refresh),
            onPressed: _fetchAbsensiData,
            tooltip: 'Refresh Data',
          ),
          IconButton(
            icon: const Icon(Icons.calendar_today),
            onPressed: () => _selectDate(context),
            tooltip: 'Pilih Tanggal',
          ),
        ],
      ),
      body: _isLoading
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
                          onPressed: _fetchAbsensiData,
                          icon: const Icon(Icons.refresh),
                          label: const Text('Coba Lagi'),
                          style: ElevatedButton.styleFrom(
                            backgroundColor: const Color(0xFF508eeb),
                            foregroundColor: Colors.white,
                          ),
                        ),
                      ],
                    ),
                  ),
                )
              : RefreshIndicator(
                  onRefresh: _fetchAbsensiData,
                  child: Column(
                    children: [
                      Padding(
                        padding: const EdgeInsets.fromLTRB(14, 10, 14, 4),
                        child: Row(
                          children: [
                            Expanded(
                              child: OutlinedButton.icon(
                                onPressed: () => _selectDate(context),
                                icon: const Icon(Icons.calendar_today, size: 16),
                                label: Text(
                                  DateFormat('EEEE, d MMMM yyyy', 'id_ID')
                                      .format(_selectedDate),
                                  overflow: TextOverflow.ellipsis,
                                ),
                              ),
                            ),
                            const SizedBox(width: 8),
                            const LiveWibClock(),
                          ],
                        ),
                      ),
                      _buildStatsBar(),
                      Expanded(
                        child: _absensiData.isEmpty
                            ? ListView(
                                children: const [
                                  Padding(
                                    padding: EdgeInsets.all(32),
                                    child: Text(
                                      'Belum ada data siswa di kelas ini.',
                                      textAlign: TextAlign.center,
                                      style: TextStyle(color: Colors.grey),
                                    ),
                                  ),
                                ],
                              )
                            : ListView.builder(
                                padding: const EdgeInsets.only(bottom: 24),
                                itemCount: _absensiData.length,
                                itemBuilder: (context, index) {
                                  final item = _absensiData[index];
                                  if (item is! Map) {
                                    return const SizedBox.shrink();
                                  }

                                  final studentName =
                                      item['nama']?.toString() ?? 'Tanpa Nama';
                                  final studentNis =
                                      item['nis']?.toString() ?? '-';
                                  final status = _resolveStatus(item);
                                  final statusColor =
                                      AttendanceUiUtils.statusColor(status);
                                  final jam = _resolveJam(item);
                                  final buktiUrl =
                                      (item['bukti_url'] ?? item['foto_bukti'])
                                          ?.toString();
                                  final initial = studentName.isNotEmpty
                                      ? studentName[0].toUpperCase()
                                      : '?';

                                  return Card(
                                    margin: const EdgeInsets.symmetric(
                                      horizontal: 14,
                                      vertical: 5,
                                    ),
                                    shape: RoundedRectangleBorder(
                                      borderRadius: BorderRadius.circular(12),
                                    ),
                                    child: ListTile(
                                      onTap: () => _showDetailDialog(item),
                                      leading: CircleAvatar(
                                        backgroundColor:
                                            const Color(0xFF508eeb),
                                        child: Text(
                                          initial,
                                          style: const TextStyle(
                                            color: Colors.white,
                                            fontWeight: FontWeight.bold,
                                          ),
                                        ),
                                      ),
                                      title: Text(
                                        studentName,
                                        style: const TextStyle(
                                          fontWeight: FontWeight.bold,
                                        ),
                                      ),
                                      subtitle: Text(
                                        'NIS: $studentNis${jam == '-' ? '' : ' • $jam WIB'}',
                                      ),
                                      trailing: Row(
                                        mainAxisSize: MainAxisSize.min,
                                        children: [
                                          if (buktiUrl != null &&
                                              buktiUrl.isNotEmpty)
                                            IconButton(
                                              icon: const Icon(
                                                Icons.image_outlined,
                                                color: Color(0xFF508eeb),
                                              ),
                                              tooltip: 'Lihat Bukti',
                                              onPressed: () => _openBuktiViewer(
                                                buktiUrl,
                                                studentName,
                                              ),
                                            ),
                                          Container(
                                            padding: const EdgeInsets.symmetric(
                                              horizontal: 10,
                                              vertical: 4,
                                            ),
                                            decoration: BoxDecoration(
                                              color: statusColor,
                                              borderRadius:
                                                  BorderRadius.circular(10),
                                            ),
                                            child: Text(
                                              status.toUpperCase(),
                                              style: const TextStyle(
                                                color: Colors.white,
                                                fontSize: 10,
                                                fontWeight: FontWeight.bold,
                                              ),
                                            ),
                                          ),
                                          if (isTodaySelected)
                                            IconButton(
                                              icon: const Icon(
                                                Icons.edit_outlined,
                                                size: 20,
                                              ),
                                              tooltip: 'Ubah Status',
                                              onPressed: () =>
                                                  _showUpdateStatusDialog(item),
                                            ),
                                        ],
                                      ),
                                    ),
                                  );
                                },
                              ),
                      ),
                    ],
                  ),
                ),
    );
  }
}
