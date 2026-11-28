import 'package:cached_network_image/cached_network_image.dart';
import 'package:flutter/material.dart';
import 'package:intl/intl.dart';

import '../config/api_config.dart';
import '../services/api_service.dart';
import '../utils/attendance_ui_utils.dart';
import '../utils/wib_time_utils.dart';

class RiwayatAbsensiPage extends StatefulWidget {
  const RiwayatAbsensiPage({super.key});

  @override
  State<RiwayatAbsensiPage> createState() => _RiwayatAbsensiPageState();
}

class _RiwayatAbsensiPageState extends State<RiwayatAbsensiPage> {
  final _scrollController = ScrollController();

  late int _bulan;
  late int _tahun;
  final List<dynamic> _items = [];
  bool _loading = false;
  bool _loadingMore = false;
  bool _hasMore = false;
  int _page = 1;
  String? _error;

  @override
  void initState() {
    super.initState();
    final now = WibTimeUtils.nowWib();
    _bulan = now.month;
    _tahun = now.year;

    _scrollController.addListener(_onScroll);
    _fetch(reset: true);
  }

  @override
  void dispose() {
    _scrollController
      ..removeListener(_onScroll)
      ..dispose();
    super.dispose();
  }

  void _onScroll() {
    if (_scrollController.position.pixels >=
            _scrollController.position.maxScrollExtent - 120 &&
        !_loading &&
        !_loadingMore &&
        _hasMore) {
      _fetch(reset: false);
    }
  }

  Future<void> _fetch({bool reset = false}) async {
    if (reset) {
      if (_loading) return;
    } else {
      if (_loadingMore || _loading || !_hasMore) return;
    }

    setState(() {
      if (reset) {
        _loading = true;
        _page = 1;
        _hasMore = false;
        _error = null;
      } else {
        _loadingMore = true;
      }
    });

    try {
      final res = await ApiService().getMuridRiwayat(
        bulan: _bulan,
        tahun: _tahun,
        page: _page,
        perPage: 20,
      );

      if (!mounted) return;

      if (res['success'] == true) {
        final rawData = res['data'];
        List<dynamic> pageItems = [];
        var currentPage = _page;
        var lastPage = _page;

        if (rawData is Map) {
          if (rawData['data'] is List) {
            pageItems = List<dynamic>.from(rawData['data'] as List);
          }
          currentPage = (rawData['current_page'] as num?)?.toInt() ?? _page;
          lastPage = (rawData['last_page'] as num?)?.toInt() ?? currentPage;
        } else if (rawData is List) {
          pageItems = List<dynamic>.from(rawData);
        }

        setState(() {
          if (reset) {
            _items.clear();
          }
          _items.addAll(pageItems);
          _hasMore = currentPage < lastPage;
          if (_hasMore) {
            _page = currentPage + 1;
          }
        });
      } else {
        setState(() {
          _error = res['message']?.toString() ?? 'Gagal memuat riwayat';
        });
      }
    } catch (e) {
      if (mounted) {
        setState(() => _error = 'Kesalahan memuat data: $e');
      }
    } finally {
      if (mounted) {
        setState(() {
          _loading = false;
          _loadingMore = false;
        });
      }
    }
  }

  String _getMonthName(int month) {
    return DateFormat('MMMM', 'id_ID').format(DateTime(2026, month));
  }

  void _viewBuktiImage(String buktiUrl) {
    final fullUrl = ApiConfig.getImageUrl(buktiUrl);
    showDialog<void>(
      context: context,
      builder: (_) => Dialog(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            AppBar(
              title: const Text('Bukti Absensi'),
              backgroundColor: const Color(0xFF508eeb),
              foregroundColor: Colors.white,
              automaticallyImplyLeading: false,
              actions: [
                IconButton(
                  icon: const Icon(Icons.close),
                  onPressed: () => Navigator.of(context).pop(),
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
                    child: Icon(Icons.broken_image, size: 50, color: Colors.grey),
                  ),
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }

  void _showDetailDialog(dynamic item) {
    if (item is! Map) return;
    final tanggal = item['tanggal']?.toString() ?? '-';
    final waktu = WibTimeUtils.formatJam(item['waktu'] ?? item['waktu_absen'] ?? item['jam_datang']);
    final status = AttendanceUiUtils.normalizeLabel(item['status']?.toString());
    final ket = item['keterangan']?.toString() ?? '';
    final buktiUrl = item['bukti_url']?.toString();

    showDialog<void>(
      context: context,
      builder: (dialogCtx) => AlertDialog(
        title: const Text('Detail Absensi'),
        content: SingleChildScrollView(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            mainAxisSize: MainAxisSize.min,
            children: [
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
                  height: 190,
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
      padding: const EdgeInsets.symmetric(vertical: 4.0),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          SizedBox(
            width: 96,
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

  @override
  Widget build(BuildContext context) {
    final nowYear = WibTimeUtils.nowWib().year;
    return Scaffold(
      appBar: AppBar(
        title: const Text('Riwayat Absensi'),
        backgroundColor: const Color(0xFF508eeb),
        actions: [
          IconButton(
            icon: const Icon(Icons.refresh),
            onPressed: () => _fetch(reset: true),
          ),
        ],
      ),
      body: Column(
        children: [
          Padding(
            padding: const EdgeInsets.all(12.0),
            child: Row(
              children: [
                Expanded(
                  child: DropdownButtonFormField<int>(
                    initialValue: _bulan,
                    decoration: const InputDecoration(labelText: 'Bulan'),
                    items: List.generate(12, (i) => i + 1)
                        .map(
                          (b) => DropdownMenuItem(
                            value: b,
                            child: Text(_getMonthName(b)),
                          ),
                        )
                        .toList(),
                    onChanged: (v) {
                      if (v == null) return;
                      setState(() => _bulan = v);
                      _fetch(reset: true);
                    },
                  ),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: DropdownButtonFormField<int>(
                    initialValue: _tahun,
                    decoration: const InputDecoration(labelText: 'Tahun'),
                    items: List.generate(6, (i) => nowYear - i)
                        .map(
                          (t) => DropdownMenuItem(
                            value: t,
                            child: Text(t.toString()),
                          ),
                        )
                        .toList(),
                    onChanged: (v) {
                      if (v == null) return;
                      setState(() => _tahun = v);
                      _fetch(reset: true);
                    },
                  ),
                ),
              ],
            ),
          ),
          Expanded(
            child: RefreshIndicator(
              onRefresh: () => _fetch(reset: true),
              child: _loading && _items.isEmpty
                  ? const Center(child: CircularProgressIndicator())
                  : _error != null
                      ? ListView(
                          children: [
                            Padding(
                              padding: const EdgeInsets.all(20.0),
                              child: Text(
                                _error!,
                                style: const TextStyle(color: Colors.red),
                                textAlign: TextAlign.center,
                              ),
                            ),
                          ],
                        )
                      : _items.isEmpty
                          ? ListView(
                              children: const [
                                Padding(
                                  padding: EdgeInsets.all(20.0),
                                  child: Text(
                                    'Belum ada riwayat pada periode ini.',
                                    textAlign: TextAlign.center,
                                  ),
                                ),
                              ],
                            )
                          : ListView.separated(
                              controller: _scrollController,
                              itemCount: _items.length + (_hasMore ? 1 : 0),
                              separatorBuilder: (_, __) =>
                                  const Divider(height: 1),
                              itemBuilder: (context, index) {
                                if (index >= _items.length) {
                                  return const Padding(
                                    padding: EdgeInsets.all(16.0),
                                    child: Center(
                                      child: CircularProgressIndicator(),
                                    ),
                                  );
                                }
                                final it = _items[index];
                                if (it is! Map) return const SizedBox.shrink();

                                final tanggal = it['tanggal']?.toString() ?? '-';
                                final waktu = WibTimeUtils.formatJam(
                                  it['waktu'] ??
                                      it['waktu_absen'] ??
                                      it['jam_datang'],
                                );
                                final rawStatus = it['status']?.toString();
                                final statusLabel =
                                    AttendanceUiUtils.normalizeLabel(rawStatus);
                                final statusColor =
                                    AttendanceUiUtils.statusColor(rawStatus);
                                final ket = it['keterangan']?.toString() ?? '';
                                final buktiUrl = it['bukti_url']?.toString();

                                return ListTile(
                                  leading: CircleAvatar(
                                    backgroundColor:
                                        statusColor.withValues(alpha: 0.15),
                                    child: Text(
                                      AttendanceUiUtils.shortCode(rawStatus),
                                      style: TextStyle(
                                        fontWeight: FontWeight.bold,
                                        fontSize: 18,
                                        color: statusColor,
                                      ),
                                    ),
                                  ),
                                  title: Text(WibTimeUtils.formatTanggal(tanggal)),
                                  subtitle: Column(
                                    crossAxisAlignment: CrossAxisAlignment.start,
                                    children: [
                                      Text(
                                        'Status: $statusLabel • Jam: ${waktu == '-' ? '-' : '$waktu WIB'}',
                                      ),
                                      if (ket.isNotEmpty)
                                        Text('Keterangan: $ket'),
                                    ],
                                  ),
                                  trailing: buktiUrl != null &&
                                          buktiUrl.isNotEmpty
                                      ? InkWell(
                                          onTap: () => _viewBuktiImage(buktiUrl),
                                          child: ClipRRect(
                                            borderRadius:
                                                BorderRadius.circular(8),
                                            child: CachedNetworkImage(
                                              imageUrl: ApiConfig.getImageUrl(
                                                buktiUrl,
                                              ),
                                              httpHeaders:
                                                  ApiConfig.imageHeaders,
                                              width: 48,
                                              height: 48,
                                              fit: BoxFit.cover,
                                              placeholder: (_, __) =>
                                                  const SizedBox(
                                                width: 48,
                                                height: 48,
                                                child: Center(
                                                  child:
                                                      CircularProgressIndicator(
                                                    strokeWidth: 2,
                                                  ),
                                                ),
                                              ),
                                              errorWidget: (_, __, ___) =>
                                                  const Icon(
                                                Icons.image,
                                                color: Colors.blue,
                                              ),
                                            ),
                                          ),
                                        )
                                      : null,
                                  onTap: () => _showDetailDialog(it),
                                );
                              },
                            ),
            ),
          ),
        ],
      ),
    );
  }
}
