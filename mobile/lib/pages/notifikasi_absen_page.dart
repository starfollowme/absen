import 'package:flutter/material.dart';
import 'package:intl/intl.dart';

import '../services/api_service.dart';
import '../utils/wib_time_utils.dart';
import 'dashboard_guru_page.dart';
import 'dashboard_murid_page.dart';
import 'dashboard_walikelas_page.dart';

class NotifikasiAbsenPage extends StatelessWidget {
  final String? studentName;
  final String? status;
  final String? waktu;

  const NotifikasiAbsenPage({
    super.key,
    this.studentName,
    this.status,
    this.waktu,
  });

  @override
  Widget build(BuildContext context) {
    final wibNow = WibTimeUtils.nowWib();
    final timeFormatted = waktu?.isNotEmpty == true
        ? WibTimeUtils.formatJamDetik(waktu)
        : DateFormat('HH:mm:ss').format(wibNow);
    final dateFormatted = DateFormat('EEEE, d MMMM yyyy', 'id_ID').format(wibNow);

    return Scaffold(
      appBar: AppBar(
        title: const Text('e-Absen Sebelas'),
        backgroundColor: const Color(0xFF508eeb),
        automaticallyImplyLeading: false,
      ),
      body: Center(
        child: Padding(
          padding: const EdgeInsets.all(24.0),
          child: Column(
            mainAxisAlignment: MainAxisAlignment.center,
            children: [
              Container(
                width: 112,
                height: 112,
                decoration: BoxDecoration(
                  color: Colors.green[50],
                  shape: BoxShape.circle,
                  border: Border.all(color: Colors.green, width: 3),
                ),
                child: const Icon(
                  Icons.check_circle,
                  color: Colors.green,
                  size: 72,
                ),
              ),
              const SizedBox(height: 24),
              const Text(
                'Absen Sukses!',
                style: TextStyle(
                  fontSize: 28,
                  fontWeight: FontWeight.bold,
                  color: Colors.green,
                ),
              ),
              const SizedBox(height: 10),
              Text(
                studentName != null && studentName!.isNotEmpty
                    ? '$studentName (${status ?? 'Hadir'})'
                    : 'Data absensi telah berhasil dicatat',
                style: const TextStyle(fontSize: 16, color: Colors.black54),
                textAlign: TextAlign.center,
              ),
              const SizedBox(height: 32),
              Card(
                elevation: 3,
                shape: RoundedRectangleBorder(
                  borderRadius: BorderRadius.circular(16),
                ),
                child: Padding(
                  padding: const EdgeInsets.all(20.0),
                  child: Column(
                    children: [
                      Row(
                        mainAxisAlignment: MainAxisAlignment.center,
                        children: [
                          const Icon(
                            Icons.access_time,
                            color: Color(0xFF508eeb),
                          ),
                          const SizedBox(width: 8),
                          Text(
                            '$timeFormatted WIB',
                            style: const TextStyle(
                              fontSize: 22,
                              fontWeight: FontWeight.bold,
                              color: Color(0xFF508eeb),
                            ),
                          ),
                        ],
                      ),
                      const SizedBox(height: 12),
                      Text(
                        dateFormatted,
                        style: const TextStyle(fontSize: 15, color: Colors.grey),
                        textAlign: TextAlign.center,
                      ),
                    ],
                  ),
                ),
              ),
              const SizedBox(height: 32),
              Row(
                children: [
                  Expanded(
                    child: ElevatedButton.icon(
                      onPressed: () async {
                        final userType =
                            (await ApiService().getUserType())?.toLowerCase();
                        if (!context.mounted) return;
                        final Widget dest = switch (userType) {
                          'murid' || 'siswa' => const DashboardMuridPage(),
                          'walikelas' => const DashboardWalikelasPage(),
                          _ => const DashboardGuruPage(),
                        };
                        Navigator.pushAndRemoveUntil(
                          context,
                          MaterialPageRoute(builder: (_) => dest),
                          (route) => false,
                        );
                      },
                      icon: const Icon(Icons.home),
                      label: const Text('Dashboard'),
                      style: ElevatedButton.styleFrom(
                        backgroundColor: const Color(0xFF508eeb),
                        foregroundColor: Colors.white,
                        shape: RoundedRectangleBorder(
                          borderRadius: BorderRadius.circular(12),
                        ),
                        padding: const EdgeInsets.symmetric(vertical: 14),
                      ),
                    ),
                  ),
                  const SizedBox(width: 14),
                  Expanded(
                    child: OutlinedButton.icon(
                      onPressed: () => Navigator.pop(context),
                      icon: const Icon(Icons.qr_code_scanner),
                      label: const Text('Scan Lagi'),
                      style: OutlinedButton.styleFrom(
                        foregroundColor: const Color(0xFF508eeb),
                        side: const BorderSide(color: Color(0xFF508eeb)),
                        shape: RoundedRectangleBorder(
                          borderRadius: BorderRadius.circular(12),
                        ),
                        padding: const EdgeInsets.symmetric(vertical: 14),
                      ),
                    ),
                  ),
                ],
              ),
            ],
          ),
        ),
      ),
    );
  }
}
