import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import 'package:flutter_absensi/services/api_service.dart';
import 'package:flutter_absensi/config/api_config.dart';
import 'package:cached_network_image/cached_network_image.dart';

class RiwayatAbsensiPage extends StatefulWidget {
  const RiwayatAbsensiPage({Key? key}) : super(key: key);

  @override
  State<RiwayatAbsensiPage> createState() => _RiwayatAbsensiPageState();
}

class _RiwayatAbsensiPageState extends State<RiwayatAbsensiPage> {
  bool _loading = true;
  String? _error;
  List<dynamic> _items = [];
  int _page = 1;
  bool _hasMore = true;
  final _scrollController = ScrollController();
  int _bulan = DateTime.now().month;
  int _tahun = DateTime.now().year;

  @override
  void initState() {
    super.initState();
    _fetch(reset: true);
    _scrollController.addListener(() {
      if (_scrollController.position.pixels >=
          _scrollController.position.maxScrollExtent - 120) {
        if (!_loading && _hasMore) {
          _fetch();
        }
      }
    });
  }

  Future<void> _fetch({bool reset = false}) async {
    if (reset) {
      setState(() {
        _page = 1;
        _items = [];
        _hasMore = true;
        _loading = true;
        _error = null;
      });
    }

    if (_loading && !reset) return;

    setState(() {
      _loading = true;
      _error = null;
    });

    try {
      final resp = await ApiService()
          .getMuridRiwayat(page: _page, perPage: 30, bulan: _bulan, tahun: _tahun);

      if (mounted) {
        if (resp['success'] == true) {
          final data = resp['data'];
          List<dynamic> pageItems = [];

          if (data is Map) {
            if (data['data'] is List) {
              pageItems = List<dynamic>.from(data['data']);
            } else if (data['items'] is List) {
              pageItems = List<dynamic>.from(data['items']);
            }
          } else if (data is List) {
            pageItems = data;
          }

          setState(() {
            _items.addAll(pageItems);
            _page += 1;
            _hasMore = pageItems.isNotEmpty && pageItems.length >= 30;
            _loading = false;
          });
        } else {
          setState(() {
            _error = resp['message']?.toString() ?? 'Gagal memuat riwayat';
            _loading = false;
          });
        }
      }
    } catch (e) {
      if (mounted) {
        setState(() {
          _error = 'Gagal memuat data: ${e.toString()}';
          _loading = false;
        });
      }
    }
  }

  String _formatTanggal(String raw) {
    try {
      final dt = DateTime.parse(raw);
      return DateFormat('EEEE, d MMM yyyy', 'id_ID').format(dt);
    } catch (_) {
      return raw;
    }
  }

  Color _statusColor(String status) {
    switch (status.toLowerCase()) {
      case 'hadir':
        return Colors.green.shade600;
      case 'terlambat':
        return Colors.orange.shade600;
      case 'sakit':
        return Colors.blue.shade600;
      case 'izin':
        return Colors.teal.shade600;
      case 'alpa':
      case 'alpha':
        return Colors.red.shade600;
      default:
        return Colors.grey.shade600;
    }
  }

  String _statusLetter(String status) {
    switch (status.toLowerCase()) {
      case 'hadir':
        return "H";
      case 'terlambat':
        return "T";
      case 'sakit':
        return "S";
      case 'izin':
        return "I";
      case 'alpa':
      case 'alpha':
        return "A";
      default:
        return "?";
    }
  }

  String _getMonthName(int month) {
    const monthNames = [
      'Januari',
      'Februari',
      'Maret',
      'April',
      'Mei',
      'Juni',
      'Juli',
      'Agustus',
      'September',
      'Oktober',
      'November',
      'Desember'
    ];
    return monthNames[month - 1];
  }

  Future<void> _viewBuktiImage(String? rawUrl) async {
    if (rawUrl == null || rawUrl.isEmpty) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text('Bukti tidak tersedia')),
        );
      }
      return;
    }

    // Quick loading overlay while checking URL
    showDialog(
      context: context,
      barrierDismissible: false,
      builder: (_) => const Center(child: CircularProgressIndicator()),
    );

    String finalUrl = ApiConfig.getImageUrl(rawUrl);
    bool accessible = true;
    try {
      final resp = await ApiService().checkImageUrl(finalUrl);
      if (resp['url'] is String) finalUrl = resp['url'];
      accessible = resp['success'] == true;
    } catch (_) {
      accessible = false;
    }

    if (mounted) Navigator.pop(context); // close loading

    if (!mounted) return;

    // Coba URL alternatif jika URL utama tidak dapat diakses
    if (!accessible) {
      // Coba gunakan URL langsung dari server
      finalUrl = ApiConfig.localhostImageUrl + '/' + (rawUrl.startsWith('/') ? rawUrl.substring(1) : rawUrl);
    }

    showDialog(
      context: context,
      builder: (_) => Dialog(
        insetPadding: const EdgeInsets.all(16),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            AspectRatio(
              aspectRatio: 1,
              child: InteractiveViewer(
                minScale: 0.9,
                maxScale: 4.0,
                child: CachedNetworkImage(
                  imageUrl: finalUrl,
                  httpHeaders: const {
                    'ngrok-skip-browser-warning': 'true',
                    'User-Agent': 'curl/8.0',
                  },
                  fit: BoxFit.contain,
                  placeholder: (context, url) => Center(
                    child: Column(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        const CircularProgressIndicator(),
                        const SizedBox(height: 8),
                        const Text(
                          'Memuat gambar...',
                          style: TextStyle(fontSize: 12),
                        ),
                      ],
                    ),
                  ),
                  errorWidget: (context, url, error) => Center(
                    child: Column(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        const Icon(Icons.broken_image, size: 64, color: Colors.red),
                        const SizedBox(height: 16),
                        Text(
                          accessible ? 'Gagal memuat gambar' : 'Bukti tidak dapat diakses',
                          textAlign: TextAlign.center,
                          style: const TextStyle(color: Colors.red),
                        ),
                        const SizedBox(height: 8),
                        const Text(
                          'Pastikan server berjalan dan gambar tersedia',
                          textAlign: TextAlign.center,
                          style: TextStyle(fontSize: 12, color: Colors.grey),
                        ),
                      ],
                    ),
                  ),
                ),
              ),
            ),
            TextButton(
              onPressed: () => Navigator.pop(context),
              child: const Text('Tutup'),
            )
          ],
        ),
      ),
    );
  }

  void _showDetailDialog(dynamic item) {
    if (item is! Map) return;
    
    final tanggal = item['tanggal']?.toString() ?? '-';
    final waktu = item['waktu']?.toString() ?? '-';
    final status = item['status']?.toString() ?? '-';
    final ket = item['keterangan']?.toString() ?? '';
    final buktiUrl = item['bukti_url']?.toString();
    final kelas = item['kelas']?.toString() ?? '-';
    
    showDialog(
      context: context,
      builder: (BuildContext context) {
        return AlertDialog(
          title: const Text('Detail Absensi'),
          content: SingleChildScrollView(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                _buildDetailRow('Tanggal', _formatTanggal(tanggal)),
                _buildDetailRow('Waktu', waktu == 'null' ? '-' : waktu),
                _buildDetailRow('Status', status),
                _buildDetailRow('Kelas', kelas),
                if (ket.isNotEmpty) _buildDetailRow('Keterangan', ket),
                if (buktiUrl != null) ...[
                  const SizedBox(height: 16),
                  const Text('Bukti Absensi:', style: TextStyle(fontWeight: FontWeight.bold)),
                  const SizedBox(height: 8),
                  Container(
                    height: 200,
                    decoration: BoxDecoration(
                      border: Border.all(color: Colors.grey),
                      borderRadius: BorderRadius.circular(8),
                    ),
                    child: CachedNetworkImage(
                      imageUrl: ApiConfig.getImageUrl(buktiUrl),
                      httpHeaders: const {
                        'ngrok-skip-browser-warning': 'true',
                        'User-Agent': 'curl/8.0',
                      },
                      fit: BoxFit.contain,
                      placeholder: (context, url) => const Center(
                        child: CircularProgressIndicator(),
                      ),
                      errorWidget: (context, url, error) => const Center(
                        child: Icon(Icons.broken_image, size: 50),
                      ),
                    ),
                  ),
                ],
              ],
            ),
          ),
          actions: [
            TextButton(
              onPressed: () => Navigator.pop(context),
              child: const Text('Tutup'),
            ),
          ],
        );
      },
    );
  }

  Widget _buildDetailRow(String label, String value) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 4.0),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          SizedBox(
            width: 100,
            child: Text(
              '$label:',
              style: const TextStyle(fontWeight: FontWeight.bold),
            ),
          ),
          Expanded(
            child: Text(value),
          ),
        ],
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('Riwayat Absensi'),
        backgroundColor: const Color(0xFF508eeb),
        actions: [
          IconButton(
            icon: const Icon(Icons.refresh),
            onPressed: () => _fetch(reset: true),
          )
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
                    value: _bulan,
                    decoration: const InputDecoration(labelText: 'Bulan'),
                    items: List.generate(12, (i) => i + 1)
                        .map((b) => DropdownMenuItem(
                              value: b,
                              child: Text(_getMonthName(b)),
                            ))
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
                    value: _tahun,
                    decoration: const InputDecoration(labelText: 'Tahun'),
                    items: List.generate(6, (i) => DateTime.now().year - i)
                        .map((t) =>
                            DropdownMenuItem(value: t, child: Text(t.toString())))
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
                            Center(
                                child: Padding(
                              padding: const EdgeInsets.all(20.0),
                              child: Text(_error!,
                                  style: const TextStyle(color: Colors.red)),
                            ))
                          ],
                        )
                      : _items.isEmpty
                          ? ListView(
                              children: const [
                                Center(
                                    child: Padding(
                                  padding: EdgeInsets.all(20.0),
                                  child: Text("Belum ada riwayat"),
                                ))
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
                                        child: CircularProgressIndicator()),
                                  );
                                }
                                final it = _items[index];
                                final tanggal = (it is Map)
                                    ? (it['tanggal']?.toString() ?? '-')
                                    : '-';
                                final waktu = (it is Map)
                                    ? (it['waktu']?.toString() ?? '-')
                                    : '-';
                                final status = (it is Map)
                                    ? (it['status']?.toString() ?? '-')
                                    : '-';
                                final ket = (it is Map)
                                    ? (it['keterangan']?.toString() ?? '')
                                    : '';
                                final buktiUrl =
                                    (it is Map) ? (it['bukti_url']?.toString()) : null;
                                return ListTile(
                                  leading: CircleAvatar(
                                    backgroundColor:
                                        _statusColor(status).withOpacity(0.15),
                                    child: Text(
                                      _statusLetter(status),
                                      style: TextStyle(
                                        fontWeight: FontWeight.bold,
                                        fontSize: 18,
                                        color: _statusColor(status),
                                      ),
                                    ),
                                  ),
                                  title: Text(_formatTanggal(tanggal)),
                                  subtitle: Column(
                                    crossAxisAlignment: CrossAxisAlignment.start,
                                    children: [
                                      Text(
                                          'Status: $status • Jam: ${waktu == 'null' ? '-' : waktu}'),
                                      if (ket.isNotEmpty) Text('Keterangan: $ket'),
                                    ],
                                  ),
                                  trailing: buktiUrl != null
                                      ? InkWell(
                                          onTap: () => _viewBuktiImage(buktiUrl),
                                          child: Container(
                                            width: 50,
                                            height: 50,
                                            decoration: BoxDecoration(
                                              borderRadius: BorderRadius.circular(8),
                                              border: Border.all(color: Colors.grey.shade300),
                                            ),
                                            child: ClipRRect(
                                              borderRadius: BorderRadius.circular(7),
                                              child: CachedNetworkImage(
                                                imageUrl: ApiConfig.getImageUrl(buktiUrl),
                                                httpHeaders: const {
                                                  'ngrok-skip-browser-warning': 'true',
                                                  'User-Agent': 'curl/8.0',
                                                },
                                                fit: BoxFit.cover,
                                                placeholder: (context, url) => const Center(
                                                  child: SizedBox(
                                                    width: 20,
                                                    height: 20,
                                                    child: CircularProgressIndicator(strokeWidth: 2),
                                                  ),
                                                ),
                                                errorWidget: (_, __, ___) => const Icon(
                                                  Icons.image,
                                                  color: Colors.blue,
                                                  size: 30,
                                                ),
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
