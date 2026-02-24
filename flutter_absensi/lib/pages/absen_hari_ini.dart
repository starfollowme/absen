import 'package:flutter/material.dart';
import 'package:flutter_absensi/services/api_service.dart';
import 'package:flutter_absensi/config/api_config.dart';
import 'package:intl/intl.dart';
import 'package:intl/date_symbol_data_local.dart';
import 'dart:async';
import 'package:cached_network_image/cached_network_image.dart';

class AbsenHariIniPage extends StatefulWidget {
  final int id;
  const AbsenHariIniPage({Key? key, required this.id}) : super(key: key);

  @override
  State<AbsenHariIniPage> createState() => _AbsenHariIniPageState();
}

class _AbsenHariIniPageState extends State<AbsenHariIniPage> {
  List<dynamic> _absensiData = [];
  bool _isLoading = true;
  String? _errorMessage;
  String _kelasName = '';
  String _tanggal = '';
  DateTime _selectedDate = DateTime.now();
  Map<String, int> _dailyStats = {};
  String _currentTime = '';
  Timer? _clockTimer;

  // Resolve image URL to a working one by normalizing path
  // and fixing outdated/localhost domains when needed.
  Future<String> _prepareImageUrl(String raw) async {
    String url = ApiConfig.getImageUrl(raw);
    if (ApiConfig.enableDebugLogs) {
      // ignore: avoid_print
      print('🖼️ [AbsenHariIni] Initial image URL: $url (raw: $raw)');
    }

    try {
      final resp = await ApiService().checkImageUrl(url);
      if (resp['url'] is String) url = resp['url'];
      if (resp['success'] == true) {
        if (ApiConfig.enableDebugLogs) {
          // ignore: avoid_print
          print('🖼️ [AbsenHariIni] Image URL OK: $url');
        }
        return url;
      }
    } catch (_) {
      // proceed to fallbacks
    }

    // Fallback 1: raw absolute URL ke localhost/127.0.0.1/10.0.2.2 -> ganti host ke ngrok saat ini
    try {
      final uri = Uri.parse(raw);
      if (uri.hasScheme &&
          (uri.host == 'localhost' || uri.host == '127.0.0.1' || uri.host == '10.0.2.2')) {
        final base = Uri.parse(ApiConfig.imageBaseUrl);
        final fixed = uri.replace(scheme: base.scheme, host: base.host, port: base.port);
        url = fixed.toString();
        if (ApiConfig.enableDebugLogs) {
          // ignore: avoid_print
          print('🖼️ [AbsenHariIni] Replaced localhost with ngrok: $url');
        }
        return url;
      }
    } catch (_) {}

    // Fallback 2: anggap raw adalah relative path dan gabungkan dengan imageBaseUrl
    String baseUrl = ApiConfig.imageBaseUrl;
    if (baseUrl.endsWith('/')) baseUrl = baseUrl.substring(0, baseUrl.length - 1);
    String p = raw.startsWith('/') ? raw.substring(1) : raw;
    final rebuilt = '$baseUrl/$p';
    if (ApiConfig.enableDebugLogs) {
      // ignore: avoid_print
      print('🖼️ [AbsenHariIni] Fallback rebuilt URL: $rebuilt');
    }
    return rebuilt;
  }

  @override
  void initState() {
    super.initState();
    initializeDateFormatting('id_ID', null);
    _fetchAbsensiData();
    _startClock();
  }

  void _startClock() {
    void tick() {
      final now = DateTime.now();
      final fmt = DateFormat('HH:mm:ss');
      if (!mounted) return;
      setState(() {
        _currentTime = fmt.format(now);
      });
    }

    tick();
    _clockTimer?.cancel();
    _clockTimer = Timer.periodic(const Duration(seconds: 1), (_) => tick());
  }

  @override
  void dispose() {
    _clockTimer?.cancel();
    super.dispose();
  }

  // Buka bukti langsung dari item (tanpa melalui detail dulu)
  Future<void> _openBuktiFromItem(Map data, String studentName) async {
    final raw = (data['bukti_url'] ?? data['foto_bukti'])?.toString();
    if (raw == null || raw.trim().isEmpty) return;

    // Loading ringan saat menyiapkan URL
    showDialog(
      context: context,
      barrierDismissible: false,
      builder: (_) => const Center(child: CircularProgressIndicator()),
    );

    String url = await _prepareImageUrl(raw);
    if (mounted) Navigator.pop(context);
    if (!mounted) return;

    _showBuktiViewer(url, studentName);
  }

  void _showBuktiViewer(String url, String studentName) {
    showDialog(
      context: context,
      barrierDismissible: true,
      builder: (ctx) {
        return Dialog(
          insetPadding: const EdgeInsets.all(16),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              Container(
                width: double.infinity,
                padding: const EdgeInsets.all(12),
                decoration: const BoxDecoration(
                  color: Color(0xFF508eeb),
                  borderRadius: BorderRadius.only(
                    topLeft: Radius.circular(12),
                    topRight: Radius.circular(12),
                  ),
                ),
                child: Row(
                  children: [
                    const Icon(Icons.image, color: Colors.white),
                    const SizedBox(width: 8),
                    Expanded(
                      child: Text(
                        'Bukti Izin/Sakit - $studentName',
                        style: const TextStyle(
                          color: Colors.white,
                          fontWeight: FontWeight.bold,
                        ),
                        overflow: TextOverflow.ellipsis,
                      ),
                    ),
                  ],
                ),
              ),
              AspectRatio(
                aspectRatio: 1,
                child: InteractiveViewer(
                  minScale: 0.9,
                  maxScale: 4.0,
                  child: Image.network(
                    url,
                    headers: const {
                      'ngrok-skip-browser-warning': 'true',
                      'User-Agent': 'curl/8.0',
                    },
                    fit: BoxFit.contain,
                    loadingBuilder: (context, child, progress) {
                      if (progress == null) return child;
                      return const Center(child: CircularProgressIndicator());
                    },
                    errorBuilder: (context, error, stack) {
                      return Center(
                        child: Column(
                          mainAxisSize: MainAxisSize.min,
                          children: const [
                            Icon(Icons.broken_image, size: 64, color: Colors.red),
                            SizedBox(height: 8),
                            Text('Gagal memuat gambar',
                                style: TextStyle(color: Colors.red)),
                          ],
                        ),
                      );
                    },
                  ),
                ),
              ),
              TextButton(
                onPressed: () => Navigator.pop(context),
                child: const Text('Tutup'),
              ),
            ],
          ),
        );
      },
    );
  }

  Future<void> _fetchAbsensiData() async {
    setState(() {
      _isLoading = true;
      _errorMessage = null;
    });

    try {
      final formattedDate = DateFormat('yyyy-MM-dd').format(_selectedDate);
      final response = await ApiService().getAbsensiByKelas(
        idKelas: widget.id,
        tanggal: formattedDate,
      );

      if (mounted) {
        if (response['success'] == true) {
          final data = response['data'];
          final kelasName = response['kelas'];
          final tanggal = response['tanggal'];
          final stats = response['stats'];

          if (data is List) {
            setState(() {
              _absensiData = data;
              _kelasName = kelasName?.toString() ?? 'Kelas Tidak Diketahui';
              _tanggal = tanggal?.toString() ?? formattedDate;
              _dailyStats = stats is Map ? Map<String, int>.from(stats) : {};
            });
          } else {
            setState(() {
              _absensiData = [];
              _errorMessage = 'Format data absensi tidak valid';
            });
          }
        } else {
          setState(() {
            _errorMessage = response['message'] ?? 'Gagal mengambil data';
          });
        }
      }
    } catch (e) {
      if (mounted) {
        setState(() {
          _errorMessage = 'Terjadi kesalahan: ${e.toString()}';
        });
      }
    } finally {
      if (mounted) {
        setState(() => _isLoading = false);
      }
    }
  }

  Future<void> _updateAbsensi(int idAbsensi, String status) async {
    showDialog(
      context: context,
      barrierDismissible: false,
      builder: (BuildContext context) {
        return const Center(
          child: CircularProgressIndicator(
            valueColor: AlwaysStoppedAnimation<Color>(Color(0xFF508eeb)),
          ),
        );
      },
    );

    try {
      final response =
          await ApiService().updateAbsensi(idAbsensi, {'status': status});

      if (mounted) Navigator.of(context).pop();

      if (mounted) {
        if (response['success'] == true) {
          ScaffoldMessenger.of(context).showSnackBar(
            SnackBar(
              content: const Row(
                children: [
                  Icon(Icons.check_circle, color: Colors.white),
                  SizedBox(width: 8),
                  Text('Status absensi berhasil diperbarui'),
                ],
              ),
              backgroundColor: Colors.green,
              behavior: SnackBarBehavior.floating,
              shape: RoundedRectangleBorder(
                borderRadius: BorderRadius.circular(10),
              ),
            ),
          );
          await _fetchAbsensiData();
        } else {
          ScaffoldMessenger.of(context).showSnackBar(
            SnackBar(
              content: Row(
                children: [
                  const Icon(Icons.error, color: Colors.white),
                  const SizedBox(width: 8),
                  Text(response['message'] ?? 'Gagal memperbarui absensi'),
                ],
              ),
              backgroundColor: Colors.red,
              behavior: SnackBarBehavior.floating,
              shape: RoundedRectangleBorder(
                borderRadius: BorderRadius.circular(10),
              ),
            ),
          );
        }
      }
    } catch (e) {
      if (mounted) Navigator.of(context).pop();

      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Row(
              children: [
                const Icon(Icons.warning, color: Colors.white),
                const SizedBox(width: 8),
                Text('Error: ${e.toString()}'),
              ],
            ),
            backgroundColor: Colors.orange,
            behavior: SnackBarBehavior.floating,
            shape: RoundedRectangleBorder(
              borderRadius: BorderRadius.circular(10),
            ),
          ),
        );
      }
    }
  }

  void _showUpdateDialog(int idAbsensi, String currentStatus) {
    showDialog(
      context: context,
      builder: (BuildContext context) {
        String selectedStatus = currentStatus;
        return StatefulBuilder(
          builder: (context, setState) {
            return AlertDialog(
              shape: RoundedRectangleBorder(
                borderRadius: BorderRadius.circular(15),
              ),
              title: Row(
                children: [
                  Container(
                    padding: const EdgeInsets.all(8),
                    decoration: BoxDecoration(
                      color: const Color(0xFF508eeb).withOpacity(0.1),
                      borderRadius: BorderRadius.circular(8),
                    ),
                    child: const Icon(
                      Icons.edit,
                      color: Color(0xFF508eeb),
                    ),
                  ),
                  const SizedBox(width: 12),
                  const Text(
                    'Update Status Absensi',
                    style: TextStyle(
                      fontWeight: FontWeight.bold,
                      color: Color(0xFF2c3e50),
                    ),
                  ),
                ],
              ),
              content: Column(
                mainAxisSize: MainAxisSize.min,
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  const Text(
                    'Pilih status absensi baru:',
                    style: TextStyle(
                      color: Color(0xFF7f8c8d),
                      fontSize: 14,
                    ),
                  ),
                  const SizedBox(height: 16),
                  Container(
                    padding: const EdgeInsets.symmetric(horizontal: 12),
                    decoration: BoxDecoration(
                      border: Border.all(color: Colors.grey.shade300),
                      borderRadius: BorderRadius.circular(8),
                    ),
                    child: DropdownButton<String>(
                      value: selectedStatus,
                      isExpanded: true,
                      underline: const SizedBox(),
                      items: <String>[
                        'Hadir',
                        'Sakit',
                        'Izin',
                        'Alpha',
                        'Terlambat'
                      ].map((String value) {
                        return DropdownMenuItem<String>(
                          value: value,
                          child: Row(
                            children: [
                              Icon(
                                _getStatusIcon(value),
                                color: _getStatusColor(value),
                                size: 20,
                              ),
                              const SizedBox(width: 8),
                              Text(
                                value,
                                style: TextStyle(
                                  color: _getStatusColor(value),
                                  fontWeight: FontWeight.w500,
                                ),
                              ),
                            ],
                          ),
                        );
                      }).toList(),
                      onChanged: (String? newValue) {
                        if (newValue != null) {
                          setState(() => selectedStatus = newValue);
                        }
                      },
                    ),
                  ),
                ],
              ),
              actions: [
                TextButton(
                  child: const Text(
                    'Batal',
                    style: TextStyle(color: Colors.grey),
                  ),
                  onPressed: () => Navigator.of(context).pop(),
                ),
                ElevatedButton(
                  style: ElevatedButton.styleFrom(
                    backgroundColor: const Color(0xFF508eeb),
                    foregroundColor: Colors.white,
                    shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(8),
                    ),
                  ),
                  child: const Row(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Icon(Icons.save, size: 18),
                      SizedBox(width: 4),
                      Text('Simpan'),
                    ],
                  ),
                  onPressed: () {
                    Navigator.of(context).pop();
                    _updateAbsensi(idAbsensi, selectedStatus);
                  },
                ),
              ],
            );
          },
        );
      },
    );
  }

  Color _getStatusColor(String status) {
    const statusMap = {
      'hadir': Colors.green,
      'sakit': Colors.orange,
      'izin': Colors.blue,
      'alpha': Colors.red,
      'terlambat': Colors.purple,
    };
    return statusMap[status.toLowerCase()] ??
        Colors.red; // Default ke merah untuk status tidak dikenali
  }

  String _getStatusText(dynamic absensiData) {
    if (absensiData is Map) {
      if (absensiData.containsKey('status') && absensiData['status'] != null) {
        return absensiData['status'].toString();
      }

      if (absensiData.containsKey('absensi')) {
        final absensi = absensiData['absensi'];
        if (absensi is Map &&
            absensi.containsKey('status') &&
            absensi['status'] != null) {
          return absensi['status'].toString();
        }
      }

      if (absensiData.containsKey('tanggal')) {
        final tanggal = absensiData['tanggal']?.toString();
        final today = DateFormat('yyyy-MM-dd').format(_selectedDate);
        if (tanggal == today) {
          return absensiData['status']?.toString() ?? 'Alpha';
        }
      }
    }
    return 'Alpha'; // Status awal diatur ke Alpha
  }

  String _getJamDatang(dynamic absensiData) {
    if (absensiData is Map) {
      // Coba beberapa kemungkinan nama field waktu dari backend
      final candidates = [
        'jam_datang',
        'waktu_absen',
        'waktu',
        'jam',
        'jam_masuk',
        'waktu_masuk',
        'time',
        'timestamp',
        'created_at',
        'createdAt',
        'created',
        'jam_absen'
      ];
      for (final key in candidates) {
        if (absensiData.containsKey(key) && absensiData[key] != null) {
          final v = absensiData[key].toString();
          if (v.trim().isNotEmpty && v.toLowerCase() != 'null') {
            return _formatJam(v);
          }
        }
      }

      if (absensiData.containsKey('absensi')) {
        final absensi = absensiData['absensi'];
        if (absensi is Map) {
          final innerCandidates = [
            'jam_datang',
            'waktu_absen',
            'waktu',
            'jam',
            'jam_masuk',
            'waktu_masuk',
            'time',
            'timestamp',
            'created_at',
            'createdAt',
            'created',
            'jam_absen'
          ];
          for (final key in innerCandidates) {
            if (absensi.containsKey(key) && absensi[key] != null) {
              final v = absensi[key].toString();
              if (v.trim().isNotEmpty && v.toLowerCase() != 'null') {
                return _formatJam(v);
              }
            }
          }
          // Fallback: if there is a created_at or similar timestamp in the nested map
          for (final fallback in [
            'created_at',
            'createdAt',
            'created',
            'timestamp'
          ]) {
            if (absensi.containsKey(fallback) && absensi[fallback] != null) {
              final v = absensi[fallback].toString();
              if (v.trim().isNotEmpty && v.toLowerCase() != 'null') {
                return _formatJam(v);
              }
            }
          }
        }
      }
    }
    return '-';
  }

  // Ambil waktu pengiriman dokumen (izin/sakit) bila tersedia
  String _getWaktuKirim(dynamic data) {
    if (data is! Map) return '-';

    String? tryParse(dynamic v) {
      if (v == null) return null;
      final s = v.toString().trim();
      if (s.isEmpty || s.toLowerCase() == 'null') return null;
      return _formatJam(s);
    }

    // Kandidat key pada level teratas
    const topKeys = [
      'waktu_upload_readable',
      'waktu_upload',
      'upload_time',
      'waktu_kirim',
      'uploaded_at',
      'document_uploaded_at',
      'created_at',
      'createdAt',
    ];
    for (final k in topKeys) {
      final r = tryParse(data[k]);
      if (r != null) return r;
    }

    // Cek di dalam nested map seperti 'absensi' atau 'document'
    for (final nk in ['document', 'dokumen', 'absensi']) {
      if (data[nk] is Map) {
        final nested = data[nk] as Map;
        for (final k in topKeys) {
          final r = tryParse(nested[k]);
          if (r != null) return r;
        }
      }
    }

    return '-';
  }

  String _formatJam(String raw) {
    final s = raw.trim();
    if (s.isEmpty || s.toLowerCase() == 'null') return '-';

    try {
      DateTime parsedTime;

      // Try different time formats
      if (s.contains('T')) {
        // ISO format: 2024-01-01T14:30:00.000000Z
        parsedTime = DateTime.parse(s);
      } else if (s.contains(':') && s.split(':').length >= 2) {
        // Time only format: 14:30:00 or 14:30
        final today = DateTime.now();
        final timeParts = s.split(':');
        final hours = int.parse(timeParts[0]);
        final minutes = int.parse(timeParts[1]);
        final seconds = timeParts.length > 2 ? int.parse(timeParts[2]) : 0;
        parsedTime = DateTime(
            today.year, today.month, today.day, hours, minutes, seconds);
      } else {
        // Try to parse as a full date string
        parsedTime = DateTime.parse(s);
      }

      // Convert to local device timezone
      final localTime = parsedTime.toLocal();

      // Format as HH:mm in local time
      return DateFormat('HH:mm').format(localTime);
    } catch (e) {
      // If parsing fails, try the simpler approach
      try {
        final hhmm = RegExp(r'^\d{2}:\d{2}(:\d{2})?$');
        if (hhmm.hasMatch(s)) {
          return s.substring(0, 5);
        }
      } catch (_) {}
      // fallback tampilkan apa adanya
      return s;
    }
  }

  int? _getAbsensiId(dynamic absensiData) {
    if (absensiData is Map) {
      if (absensiData.containsKey('id') && absensiData['id'] != null) {
        final id = absensiData['id'];
        if (id is int) return id;
        if (id is String) return int.tryParse(id);
      }

      if (absensiData.containsKey('absensi')) {
        final absensi = absensiData['absensi'];
        if (absensi is Map && absensi.containsKey('id')) {
          final id = absensi['id'];
          if (id is int) return id;
          if (id is String) return int.tryParse(id);
        }
      }

      if (absensiData.containsKey('absensi_id') &&
          absensiData['absensi_id'] != null) {
        final id = absensiData['absensi_id'];
        if (id is int) return id;
        if (id is String) return int.tryParse(id);
      }
    }
    return null;
  }

  Widget _buildAnimatedAvatar(int index, String studentName) {
    return TweenAnimationBuilder<double>(
      tween: Tween(begin: 0.0, end: 1.0),
      duration: Duration(milliseconds: 500 + (index * 50)),
      curve: Curves.elasticOut,
      builder: (context, value, child) {
        return Transform.scale(
          scale: value,
          child: Container(
            decoration: BoxDecoration(
              borderRadius: BorderRadius.circular(18),
              boxShadow: [
                BoxShadow(
                  color: const Color(0xFF508eeb).withOpacity(0.3),
                  blurRadius: 5,
                  offset: const Offset(0, 2),
                ),
              ],
            ),
            child: CircleAvatar(
              radius: 18,
              backgroundColor: const Color(0xFF508eeb),
              child: ClipRRect(
                borderRadius: BorderRadius.circular(18),
                child: FadeInImage.assetNetwork(
                  placeholder: 'assets/absen-icon.png',
                  image:
                      'https://ui-avatars.com/api/?name=${Uri.encodeComponent(studentName)}&background=508eeb&color=ffffff&size=72',
                  fit: BoxFit.cover,
                  width: 36,
                  height: 36,
                  fadeInDuration: const Duration(milliseconds: 300),
                  imageErrorBuilder: (context, error, stackTrace) {
                    return Container(
                      decoration: BoxDecoration(
                        gradient: LinearGradient(
                          colors: [
                            const Color(0xFF508eeb),
                            const Color(0xFF508eeb).withOpacity(0.8),
                          ],
                          begin: Alignment.topLeft,
                          end: Alignment.bottomRight,
                        ),
                        borderRadius: BorderRadius.circular(18),
                      ),
                      child: Center(
                        child: Text(
                          studentName.isNotEmpty
                              ? studentName[0].toUpperCase()
                              : '?',
                          style: const TextStyle(
                            color: Colors.white,
                            fontSize: 14,
                            fontWeight: FontWeight.bold,
                          ),
                        ),
                      ), // FIXED: Added missing closing parenthesis for the Center widget.
                    );
                  },
                ),
              ),
            ),
          ),
        );
      },
    );
  }

  Widget _buildAnimatedStatusBadge(String status, int index) {
    return TweenAnimationBuilder<double>(
      tween: Tween(begin: 0.0, end: 1.0),
      duration: Duration(milliseconds: 400 + (index * 30)),
      curve: Curves.easeOutBack,
      builder: (context, value, child) {
        return Transform.scale(
          scale: value,
          child: Container(
            constraints: const BoxConstraints(
              maxWidth: 60,
              minWidth: 50,
            ),
            padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 3),
            decoration: BoxDecoration(
              color: _getStatusColor(status),
              borderRadius: BorderRadius.circular(10),
              boxShadow: [
                BoxShadow(
                  color: _getStatusColor(status).withOpacity(0.3),
                  blurRadius: 3,
                  offset: const Offset(0, 1),
                ),
              ],
            ),
            child: Center(
              child: Text(
                _getShortStatusText(status),
                style: const TextStyle(
                  color: Colors.white,
                  fontSize: 10,
                  fontWeight: FontWeight.w600,
                ),
                textAlign: TextAlign.center,
                overflow: TextOverflow.ellipsis,
              ),
            ),
          ),
        );
      },
    );
  }

  Widget _buildStatusWithTimeBadge(String status, String jam, int index) {
    return TweenAnimationBuilder<double>(
      tween: Tween(begin: 0.0, end: 1.0),
      duration: Duration(milliseconds: 400 + (index * 30)),
      curve: Curves.easeOutBack,
      builder: (context, value, child) {
        return Transform.scale(
          scale: value,
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.end,
            children: [
              // Status pill
              Container(
                constraints: const BoxConstraints(maxWidth: 90, minWidth: 60),
                padding:
                    const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
                decoration: BoxDecoration(
                  color: _getStatusColor(status),
                  borderRadius: BorderRadius.circular(14),
                  boxShadow: [
                    BoxShadow(
                      color: _getStatusColor(status).withOpacity(0.25),
                      blurRadius: 4,
                      offset: const Offset(0, 2),
                    ),
                  ],
                ),
                child: Text(
                  status.toUpperCase(),
                  style: const TextStyle(
                    color: Colors.white,
                    fontSize: 11,
                    fontWeight: FontWeight.w700,
                  ),
                  overflow: TextOverflow.ellipsis,
                ),
              ),
              if (jam != '-' && jam.trim().isNotEmpty) ...[
                const SizedBox(height: 6),
                Container(
                  padding:
                      const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                  decoration: BoxDecoration(
                    color: const Color(0xFF508eeb).withOpacity(0.08),
                    borderRadius: BorderRadius.circular(12),
                    border: Border.all(
                        color: const Color(0xFF508eeb).withOpacity(0.2)),
                  ),
                  child: Row(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      const Icon(Icons.access_time,
                          size: 14, color: Color(0xFF508eeb)),
                      const SizedBox(width: 4),
                      Text(
                        jam,
                        style: const TextStyle(
                          color: Color(0xFF508eeb),
                          fontSize: 11,
                          fontWeight: FontWeight.w600,
                        ),
                      ),
                    ],
                  ),
                ),
              ],
            ],
          ),
        );
      },
    );
  }

  String _getShortStatusText(String status) {
    const statusTextMap = {
      'hadir': 'H',
      'sakit': 'S',
      'izin': 'I',
      'alpha': 'A',
      'terlambat': 'T',
      'belum absen': 'B',
      'belum_absen': 'B',
    };
    return statusTextMap[status.toLowerCase()] ??
        status.substring(0, 1).toUpperCase();
  }

  void _showDetailDialog(dynamic item) {
    if (item is! Map) return;

    final tanggal = item['tanggal']?.toString() ??
        DateFormat('yyyy-MM-dd').format(_selectedDate);
    final waktu = _getJamDatang(item);
    final waktuKirim = _getWaktuKirim(item);
    final status = _getStatusText(item);
    final ket = item['keterangan']?.toString() ?? '';
    // Ambil URL bukti dari beberapa kemungkinan field
    final buktiUrl = (item['bukti_url'] ?? item['foto_bukti'])?.toString();
    final studentName = item['nama']?.toString() ?? 'Tanpa Nama';
    final studentNis = item['nis']?.toString() ?? 'N/A';
    final kelas = _kelasName;

    showDialog(
      context: context,
      builder: (BuildContext context) {
        return AlertDialog(
          title: const Text('Detail Absensi'),
          content: SingleChildScrollView(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                _buildDetailRow('Nama', studentName),
                _buildDetailRow('NIS', studentNis),
                _buildDetailRow('Tanggal', _formatTanggal(tanggal)),
                _buildDetailRow('Waktu', waktu == '-' ? '-' : waktu),
                _buildDetailRow('Status', status),
                _buildDetailRow('Kelas', kelas),
                if (ket.isNotEmpty) _buildDetailRow('Keterangan', ket),
                if ((status.toLowerCase() == 'izin' || status.toLowerCase() == 'sakit') && waktuKirim != '-')
                  _buildDetailRow('Dikirim', waktuKirim),
                if (buktiUrl != null && buktiUrl.isNotEmpty) ...[
                  const SizedBox(height: 16),
                  const Text('Bukti Absensi:',
                      style: TextStyle(fontWeight: FontWeight.bold)),
                  const SizedBox(height: 8),
                  Container(
                    height: 200,
                    decoration: BoxDecoration(
                      border: Border.all(color: Colors.grey),
                      borderRadius: BorderRadius.circular(8),
                    ),
                    child: FutureBuilder<String>(
                      future: _prepareImageUrl(buktiUrl!),
                      builder: (context, snapshot) {
                        if (snapshot.connectionState == ConnectionState.waiting) {
                          return const Center(child: CircularProgressIndicator());
                        }
                        final url = snapshot.data ?? ApiConfig.getImageUrl(buktiUrl);
                        if (ApiConfig.enableDebugLogs) {
                          // ignore: avoid_print
                          print('🖼️ [AbsenHariIni] Using image URL: $url');
                        }
                        return Image.network(
                          url,
                          headers: const {
                            'ngrok-skip-browser-warning': 'true',
                            'User-Agent': 'curl/8.0',
                          },
                          fit: BoxFit.contain,
                          loadingBuilder: (context, child, loadingProgress) {
                            if (loadingProgress == null) return child;
                            return const Center(child: CircularProgressIndicator());
                          },
                          errorBuilder: (context, error, stackTrace) {
                            return const Center(child: Icon(Icons.broken_image, size: 50));
                          },
                        );
                      },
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

  String _formatTanggal(String tanggal) {
    try {
      final date = DateTime.parse(tanggal);
      return DateFormat('dd MMMM yyyy', 'id_ID').format(date);
    } catch (e) {
      return tanggal;
    }
  }

  IconData _getStatusIcon(String status) {
    const statusIconMap = {
      'hadir': Icons.check_circle,
      'sakit': Icons.healing,
      'izin': Icons.event_note,
      'alpha': Icons.cancel,
      'terlambat': Icons.access_time,
    };
    return statusIconMap[status.toLowerCase()] ?? Icons.help_outline;
  }

  Future<void> _selectDate(BuildContext context) async {
    final DateTime? picked = await showDatePicker(
      context: context,
      initialDate: _selectedDate,
      firstDate: DateTime(2020),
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
    if (picked != null && picked != _selectedDate) {
      setState(() {
        _selectedDate = picked;
      });
      _fetchAbsensiData();
    }
  }

  Widget _buildDatePickerButton() {
    return Container(
      margin: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
      child: Card(
        elevation: 4,
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
        child: InkWell(
          onTap: () => _selectDate(context),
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
                    Icons.calendar_today,
                    color: Color(0xFF508eeb),
                    size: 24,
                  ),
                ),
                const SizedBox(width: 16),
                // FIXED: Removed 'const' because child widgets are not constant.
                const Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        'Pilih Tanggal',
                        style: TextStyle(
                          fontSize: 16,
                          fontWeight: FontWeight.bold,
                        ),
                      ),
                      SizedBox(height: 4),
                      Text(
                        'Ubah tanggal untuk melihat rekap absensi',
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
      ),
    );
  }

  Widget _buildStatsCard() {
    if (_dailyStats.isEmpty) return const SizedBox.shrink();

    // Create a list of stats in the same order as the homeroom teacher dashboard
    final statItems = [
      {
        'label': 'Total',
        'value': _dailyStats['total_murid']?.toString() ?? '0',
        'color': Colors.blue,
        'icon': Icons.people
      },
      {
        'label': 'Hadir',
        'value': _dailyStats['hadir']?.toString() ?? '0',
        'color': Colors.green,
        'icon': Icons.check_circle
      },
      {
        'label': 'Izin',
        'value': _dailyStats['izin']?.toString() ?? '0',
        'color': Colors.orange,
        'icon': Icons.event_note
      },
      {
        'label': 'Sakit',
        'value': _dailyStats['sakit']?.toString() ?? '0',
        'color': Colors.purple,
        'icon': Icons.healing
      },
      {
        'label': 'Alpha',
        'value': _dailyStats['alpha']?.toString() ?? '0',
        'color': Colors.red,
        'icon': Icons.cancel
      },
      // Add Terlambat stat
      {
        'label': 'Terlambat',
        'value': _dailyStats['terlambat']?.toString() ?? '0',
        'color': Colors.amber,
        'icon': Icons.access_time
      },
    ];

    return Container(
      margin: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(15),
        boxShadow: [
          BoxShadow(
            color: Colors.grey.withOpacity(0.1),
            blurRadius: 10,
            offset: const Offset(0, 2),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const Text(
            'Statistik Absensi',
            style: TextStyle(
              fontSize: 18,
              fontWeight: FontWeight.bold,
              color: Color(0xFF508eeb),
            ),
          ),
          const SizedBox(height: 16),
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceAround,
            children: statItems.map((item) {
              return _buildStatItem(
                item['label'] as String,
                item['value'] as String,
                item['color'] as Color,
                item['icon'] as IconData,
              );
            }).toList(),
          ),
        ],
      ),
    );
  }

  // Add a method to build individual stat items similar to the homeroom teacher dashboard
  Widget _buildStatItem(
      String label, String count, Color color, IconData icon) {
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
          style:
              TextStyle(fontSize: 16, fontWeight: FontWeight.bold, color: color),
        ),
        const SizedBox(height: 4),
        Text(
          label,
          style: const TextStyle(fontSize: 12),
        ),
      ],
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
        statusColor = Colors.grey;
        statusIcon = Icons.help_outline;
        displayText = 'BELUM ABSEN';
    }

    final studentName = student['nama']?.toString() ?? 'Tanpa Nama';
    final studentNis = student['nis']?.toString() ?? 'N/A';
    final jamDatang = _getJamDatang(student);

    return Card(
      margin: const EdgeInsets.symmetric(horizontal: 16.0, vertical: 6.0),
      elevation: 2,
      shadowColor: const Color(0xFF508eeb).withOpacity(0.1),
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(15),
      ),
      child: Container(
        decoration: BoxDecoration(
          borderRadius: BorderRadius.circular(15),
          gradient: LinearGradient(
            colors: [
              Colors.white,
              Colors.grey.shade50,
            ],
            begin: Alignment.topLeft,
            end: Alignment.bottomRight,
          ),
        ),
        child: Padding(
          padding: const EdgeInsets.all(12.0),
          child: Row(
            children: [
              // Student number
              Container(
                width: 36,
                alignment: Alignment.center,
                child: Text(
                  '${_absensiData.indexOf(student) + 1}',
                  style: const TextStyle(
                    fontWeight: FontWeight.bold,
                    fontSize: 16,
                    color: Color(0xFF508eeb),
                  ),
                ),
              ),
              const SizedBox(width: 8),
              // Student avatar
              _buildAnimatedAvatar(_absensiData.indexOf(student), studentName),
              const SizedBox(width: 12),
              // Student info
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Text(
                      studentName,
                      style: const TextStyle(
                        fontWeight: FontWeight.bold,
                        fontSize: 15,
                        color: Color(0xFF2c3e50),
                      ),
                      overflow: TextOverflow.ellipsis,
                      maxLines: 1,
                    ),
                    const SizedBox(height: 2),
                    Text(
                      'NIS: $studentNis',
                      style: TextStyle(
                        color: Colors.grey[600],
                        fontSize: 11,
                      ),
                      overflow: TextOverflow.ellipsis,
                    ),
                    const SizedBox(height: 2),
                    // Show time more prominently
                    Row(
                      children: [
                        const Icon(Icons.access_time,
                            size: 12, color: Colors.grey),
                        const SizedBox(width: 4),
                        Text(
                          jamDatang,
                          style: const TextStyle(
                            color: Colors.grey,
                            fontSize: 11,
                            fontWeight: FontWeight.w600,
                          ),
                        ),
                      ],
                    ),
                  ],
                ),
              ),
              const SizedBox(width: 8),
              // Status badge
              _buildAnimatedStatusBadge(
                  statusText, _absensiData.indexOf(student)),
            ],
          ),
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: Hero(
          tag: 'attendance_title',
          child: Material(
            color: Colors.transparent,
            child: Row(
              children: [
                Container(
                  padding: const EdgeInsets.all(4),
                  decoration: BoxDecoration(
                    color: Colors.white.withOpacity(0.2),
                    borderRadius: BorderRadius.circular(8),
                  ),
                  child: const Icon(
                    Icons.school,
                    color: Colors.white,
                    size: 24,
                  ),
                ),
                const SizedBox(width: 8),
                Expanded(
                  child: Text(
                    'Absen $_kelasName',
                    style: const TextStyle(
                      color: Colors.white,
                      fontWeight: FontWeight.bold,
                      fontSize: 20,
                    ),
                    overflow: TextOverflow.ellipsis,
                  ),
                ),
              ],
            ),
          ),
        ),
        backgroundColor: const Color(0xFF508eeb),
        elevation: 0,
        iconTheme: const IconThemeData(color: Colors.white),
        centerTitle: true,
        actions: [
          Padding(
            padding: const EdgeInsets.only(right: 12.0),
            child: Container(
              padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
              decoration: BoxDecoration(
                color: Colors.white.withOpacity(0.15),
                borderRadius: BorderRadius.circular(20),
              ),
              child: Row(
                children: [
                  const Icon(Icons.access_time, size: 16, color: Colors.white),
                  const SizedBox(width: 6),
                  Text(
                    _currentTime,
                    style: const TextStyle(
                      color: Colors.white,
                      fontWeight: FontWeight.w600,
                    ),
                  ),
                ],
              ),
            ),
          ),
        ],
        flexibleSpace: Container(
          decoration: BoxDecoration(
            gradient: LinearGradient(
              colors: [
                const Color(0xFF508eeb),
                const Color(0xFF508eeb).withOpacity(0.8),
              ],
              begin: Alignment.topLeft,
              end: Alignment.bottomRight,
            ),
          ),
        ),
      ),
      body: _isLoading
          ? Center(
              child: TweenAnimationBuilder<double>(
                tween: Tween(begin: 0.0, end: 1.0),
                duration: const Duration(milliseconds: 800),
                curve: Curves.easeOut,
                builder: (context, value, child) {
                  return Transform.scale(
                    scale: 0.5 + (value * 0.5),
                    child: Opacity(
                      opacity: value.clamp(0.0, 1.0),
                      child: Column(
                        mainAxisAlignment: MainAxisAlignment.center,
                        children: [
                          Container(
                            padding: const EdgeInsets.all(20),
                            decoration: BoxDecoration(
                              color: const Color(0xFF508eeb).withOpacity(0.1),
                              borderRadius: BorderRadius.circular(50),
                            ),
                            child: const CircularProgressIndicator(
                              valueColor: AlwaysStoppedAnimation<Color>(
                                  Color(0xFF508eeb)),
                              strokeWidth: 3,
                            ),
                          ),
                          const SizedBox(height: 20),
                          const Text(
                            'Memuat data absensi...',
                            style: TextStyle(
                              fontSize: 16,
                              color: Color(0xFF508eeb),
                              fontWeight: FontWeight.w500,
                            ),
                          ),
                        ],
                      ),
                    ),
                  );
                },
              ),
            )
          : _errorMessage != null
              ? Center(
                  child: TweenAnimationBuilder<double>(
                    tween: Tween(begin: 0.0, end: 1.0),
                    duration: const Duration(milliseconds: 600),
                    curve: Curves.elasticOut,
                    builder: (context, value, child) {
                      return Transform.scale(
                        scale: value,
                        child: Transform.translate(
                          offset: Offset(0, 20 * (1 - value)),
                          child: Opacity(
                            opacity: value.clamp(0.0, 1.0),
                            child: Padding(
                              padding: const EdgeInsets.all(32.0),
                              child: Column(
                                mainAxisAlignment: MainAxisAlignment.center,
                                children: [
                                  Container(
                                    padding: const EdgeInsets.all(20),
                                    decoration: BoxDecoration(
                                      color: Colors.red.withOpacity(0.1),
                                      borderRadius: BorderRadius.circular(50),
                                    ),
                                    child: Icon(
                                      Icons.error_outline,
                                      size: 64,
                                      color: Colors.red[400],
                                    ),
                                  ),
                                  const SizedBox(height: 24),
                                  Text(
                                    'Oops!',
                                    style: TextStyle(
                                      fontSize: 24,
                                      fontWeight: FontWeight.bold,
                                      color: Colors.red[600],
                                    ),
                                  ),
                                  const SizedBox(height: 12),
                                  Text(
                                    _errorMessage!,
                                    textAlign: TextAlign.center,
                                    style: TextStyle(
                                      fontSize: 16,
                                      color: Colors.grey[600],
                                      height: 1.4,
                                    ),
                                  ),
                                  const SizedBox(height: 24),
                                  ElevatedButton(
                                    onPressed: _fetchAbsensiData,
                                    style: ElevatedButton.styleFrom(
                                      backgroundColor: const Color(0xFF508eeb),
                                      foregroundColor: Colors.white,
                                      padding: const EdgeInsets.symmetric(
                                        horizontal: 32,
                                        vertical: 12,
                                      ),
                                      shape: RoundedRectangleBorder(
                                        borderRadius:
                                            BorderRadius.circular(25),
                                      ),
                                    ),
                                    child: const Row(
                                      mainAxisSize: MainAxisSize.min,
                                      children: [
                                        Icon(Icons.refresh, size: 20),
                                        SizedBox(width: 8),
                                        Text(
                                          'Coba Lagi',
                                          style: TextStyle(
                                            fontSize: 16,
                                            fontWeight: FontWeight.w600,
                                          ),
                                        ),
                                      ],
                                    ),
                                  ),
                                ],
                              ),
                            ),
                          ),
                        ),
                      );
                    },
                  ),
                )
              : _absensiData.isEmpty
                  ? Center(
                      child: TweenAnimationBuilder<double>(
                        tween: Tween(begin: 0.0, end: 1.0),
                        duration: const Duration(milliseconds: 700),
                        curve: Curves.easeOutBack,
                        builder: (context, value, child) {
                          return Transform.scale(
                            scale: 0.8 + (value * 0.2),
                            child: Opacity(
                              opacity: value.clamp(0.0, 1.0),
                              child: Padding(
                                padding: const EdgeInsets.all(32.0),
                                child: Column(
                                  mainAxisAlignment: MainAxisAlignment.center,
                                  children: [
                                    Container(
                                      padding: const EdgeInsets.all(24),
                                      decoration: BoxDecoration(
                                        color: Colors.grey.withOpacity(0.1),
                                        borderRadius:
                                            BorderRadius.circular(50),
                                      ),
                                      child: Icon(
                                        Icons.people_outline,
                                        size: 64,
                                        color: Colors.grey[400],
                                      ),
                                    ),
                                    const SizedBox(height: 24),
                                    Text(
                                      'Tidak ada data',
                                      style: TextStyle(
                                        fontSize: 20,
                                        fontWeight: FontWeight.bold,
                                        color: Colors.grey[600],
                                      ),
                                    ),
                                    const SizedBox(height: 8),
                                    Text(
                                      'Belum ada data absensi untuk kelas ini',
                                      textAlign: TextAlign.center,
                                      style: TextStyle(
                                        fontSize: 16,
                                        color: Colors.grey[500],
                                      ),
                                    ),
                                  ],
                                ),
                              ),
                            ),
                          );
                        },
                      ),
                    )
                  : RefreshIndicator(
                      onRefresh: _fetchAbsensiData,
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          _buildDatePickerButton(),
                          _buildStatsCard(), // This will show the improved stats with Terlambat
                          Padding(
                            padding: const EdgeInsets.symmetric(
                                horizontal: 16, vertical: 8),
                            child: Row(
                              children: [
                                const Icon(Icons.calendar_today,
                                    size: 18, color: Color(0xFF2c3e50)),
                                const SizedBox(width: 8),
                                Expanded(
                                  child: Text(
                                    DateFormat('dd MMMM yyyy', 'id_ID')
                                        .format(_selectedDate),
                                    style: const TextStyle(
                                      fontSize: 16,
                                      fontWeight: FontWeight.w600,
                                      color: Color(0xFF2c3e50),
                                    ),
                                    overflow: TextOverflow.ellipsis,
                                  ),
                                ),
                                const SizedBox(width: 8),
                                Container(
                                  padding: const EdgeInsets.symmetric(
                                      horizontal: 10, vertical: 6),
                                  decoration: BoxDecoration(
                                    color: const Color(0xFF508eeb)
                                        .withOpacity(0.08),
                                    borderRadius: BorderRadius.circular(20),
                                    border: Border.all(
                                        color: const Color(0xFF508eeb)
                                            .withOpacity(0.25)),
                                  ),
                                  child: Row(
                                    mainAxisSize: MainAxisSize.min,
                                    children: [
                                      const Icon(Icons.access_time,
                                          size: 16, color: Color(0xFF508eeb)),
                                      const SizedBox(width: 6),
                                      Text(
                                        _currentTime,
                                        style: const TextStyle(
                                          fontSize: 13,
                                          fontWeight: FontWeight.w700,
                                          color: Color(0xFF508eeb),
                                        ),
                                      ),
                                    ],
                                  ),
                                ),
                              ],
                            ),
                          ),
                          Expanded(
                            child: ListView.builder(
                              itemCount: _absensiData.length,
                              itemBuilder: (context, index) {
                                final data = _absensiData[index];
                                if (data is! Map) {
                                  return const SizedBox.shrink();
                                }

                                final status = _getStatusText(data);
                                final jamDatang = _getJamDatang(data);
                                final studentName =
                                    data['nama']?.toString() ?? 'Tanpa Nama';
                                final studentNis =
                                    data['nis']?.toString() ?? 'N/A';
                                final buktiUrl =
                                    (data['bukti_url'] ?? data['foto_bukti'])
                                        ?.toString();

                                return TweenAnimationBuilder<double>(
                                  tween: Tween(begin: 0.0, end: 1.0),
                                  duration: Duration(
                                      milliseconds: 300 + (index * 50)),
                                  curve: Curves.easeOutBack,
                                  builder: (context, value, child) {
                                    return Transform.translate(
                                      offset: Offset(0, 20 * (1 - value)),
                                      child: Opacity(
                                        opacity: value.clamp(0.0, 1.0),
                                        child: Card(
                                          margin: const EdgeInsets.symmetric(
                                              horizontal: 12.0, vertical: 6.0),
                                          elevation: 2,
                                          shadowColor: const Color(0xFF508eeb)
                                              .withOpacity(0.1),
                                          shape: RoundedRectangleBorder(
                                            borderRadius:
                                                BorderRadius.circular(15),
                                          ),
                                          child: InkWell(
                                            borderRadius:
                                                BorderRadius.circular(15),
                                            onTap: () =>
                                                _showDetailDialog(data),
                                            child: Container(
                                              decoration: BoxDecoration(
                                                borderRadius:
                                                    BorderRadius.circular(15),
                                                gradient: LinearGradient(
                                                  colors: [
                                                    Colors.white,
                                                    Colors.grey.shade50,
                                                  ],
                                                  begin: Alignment.topLeft,
                                                  end: Alignment.bottomRight,
                                                ),
                                              ),
                                              child: Padding(
                                                padding:
                                                    const EdgeInsets.symmetric(
                                                  horizontal: 12,
                                                  vertical: 8,
                                                ),
                                                child: Row(
                                                  children: [
                                                    Container(
                                                      width: 36,
                                                      alignment:
                                                          Alignment.center,
                                                      child: Text(
                                                        '${index + 1}',
                                                        style: const TextStyle(
                                                          fontWeight:
                                                              FontWeight.bold,
                                                          fontSize: 16,
                                                          color: Color(
                                                              0xFF508eeb),
                                                        ),
                                                      ),
                                                    ),
                                                    const SizedBox(width: 8),
                                                    _buildAnimatedAvatar(
                                                        index, studentName),
                                                    const SizedBox(width: 12),
                                                    Expanded(
                                                      child: Column(
                                                        crossAxisAlignment:
                                                            CrossAxisAlignment
                                                                .start,
                                                        mainAxisSize:
                                                            MainAxisSize.min,
                                                        children: [
                                                          Text(
                                                            studentName,
                                                            style:
                                                                const TextStyle(
                                                              fontWeight:
                                                                  FontWeight
                                                                      .bold,
                                                              fontSize: 15,
                                                              color: Color(
                                                                  0xFF2c3e50),
                                                            ),
                                                            overflow:
                                                                TextOverflow
                                                                    .ellipsis,
                                                            maxLines: 1,
                                                          ),
                                                          const SizedBox(
                                                              height: 2),
                                                          Text(
                                                            'NIS: $studentNis',
                                                            style: TextStyle(
                                                              color: Colors
                                                                  .grey[600],
                                                              fontSize: 11,
                                                            ),
                                                            overflow:
                                                                TextOverflow
                                                                    .ellipsis,
                                                          ),
                                                          const SizedBox(
                                                              height: 6),
                                                          Row(
                                                            children: [
                                                              const Icon(
                                                                  Icons
                                                                      .access_time,
                                                                  size: 12,
                                                                  color: Colors
                                                                      .grey),
                                                              const SizedBox(
                                                                  width: 6),
                                                              Text(
                                                                jamDatang,
                                                                style:
                                                                    const TextStyle(
                                                                  color: Colors
                                                                      .grey,
                                                                  fontSize: 11,
                                                                  fontWeight:
                                                                      FontWeight
                                                                          .w600,
                                                                ),
                                                              ),
                                                            ],
                                                          ),
                                                          if (status.toLowerCase() == 'izin' || status.toLowerCase() == 'sakit') ...[
                                                            const SizedBox(height: 4),
                                                            Row(
                                                              children: [
                                                                const Icon(
                                                                  Icons.schedule,
                                                                  size: 12,
                                                                  color: Colors.grey,
                                                                ),
                                                                const SizedBox(width: 6),
                                                                Text(
                                                                  _getWaktuKirim(data),
                                                                  style: const TextStyle(
                                                                    color: Colors.grey,
                                                                    fontSize: 11,
                                                                    fontWeight: FontWeight.w600,
                                                                  ),
                                                                ),
                                                              ],
                                                            ),
                                                          ],
                                                          if (buktiUrl != null &&
                                                              buktiUrl
                                                                  .trim()
                                                                  .isNotEmpty &&
                                                              (status.toLowerCase() ==
                                                                      'izin' ||
                                                                  status.toLowerCase() ==
                                                                      'sakit'))
                                                            Padding(
                                                              padding:
                                                                  const EdgeInsets
                                                                      .only(
                                                                          top:
                                                                              6),
                                                              child: Align(
                                                                alignment: Alignment
                                                                    .centerLeft,
                                                                child:
                                                                    TextButton.icon(
                                                                  onPressed: () =>
                                                                      _openBuktiFromItem(
                                                                          data,
                                                                          studentName),
                                                                  icon: const Icon(
                                                                      Icons.link,
                                                                      size: 16,
                                                                      color: Color(
                                                                          0xFF508eeb)),
                                                                  label: const Text(
                                                                    'Lihat Bukti',
                                                                    style: TextStyle(
                                                                      fontSize:
                                                                          12,
                                                                      fontWeight:
                                                                          FontWeight
                                                                              .w600,
                                                                      color: Color(
                                                                          0xFF508eeb),
                                                                      decoration:
                                                                          TextDecoration
                                                                              .underline,
                                                                    ),
                                                                  ),
                                                                ),
                                                              ),
                                                            )
                                                        ],
                                                      ),
                                                    ),
                                                    const SizedBox(width: 8),
                                                    // Status + quick action (Bukti) on the right
                                                    Column(
                                                      mainAxisSize: MainAxisSize.min,
                                                      crossAxisAlignment: CrossAxisAlignment.end,
                                                      children: [
                                                        _buildStatusWithTimeBadge(
                                                            status, jamDatang, index),
                                                        if (buktiUrl != null &&
                                                            buktiUrl.trim().isNotEmpty &&
                                                            (status.toLowerCase() == 'izin' ||
                                                                status.toLowerCase() == 'sakit'))
                                                          Padding(
                                                            padding: const EdgeInsets.only(top: 6),
                                                            child: OutlinedButton.icon(
                                                              onPressed: () => _openBuktiFromItem(data, studentName),
                                                              icon: const Icon(Icons.image, size: 14, color: Color(0xFF508eeb)),
                                                              label: const Text(
                                                                'Bukti',
                                                                style: TextStyle(
                                                                  fontSize: 11,
                                                                  fontWeight: FontWeight.w600,
                                                                  color: Color(0xFF508eeb),
                                                                ),
                                                              ),
                                                              style: OutlinedButton.styleFrom(
                                                                padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                                                                side: const BorderSide(color: Color(0xFF508eeb)),
                                                                minimumSize: const Size(0, 0),
                                                                tapTargetSize: MaterialTapTargetSize.shrinkWrap,
                                                              ),
                                                            ),
                                                          ),
                                                      ],
                                                    ),
                                                  ],
                                                ),
                                              ),
                                            ),
                                          ),
                                        ),
                                      ),
                                    );
                                  },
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
