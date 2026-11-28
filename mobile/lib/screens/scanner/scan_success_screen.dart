import 'package:flutter/material.dart';
import 'package:intl/intl.dart';

import '../../services/api_service.dart';
import '../../utils/wib_time_utils.dart';
import '../guru/dashboard_guru_screen.dart';
import '../murid/dashboard_murid_screen.dart';
import '../walikelas/dashboard_walikelas_screen.dart';

class ScanSuccessScreen extends StatelessWidget {
  final String? studentName;
  final String? status;
  final String? waktu;

  const ScanSuccessScreen({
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
    final muted = Theme.of(context).colorScheme.onSurfaceVariant;

    return Scaffold(
      appBar: AppBar(
        title: const Text('e-Absen Sebelas'),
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
                  color: Colors.green.withValues(alpha: 0.1),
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
                style: TextStyle(fontSize: 16, color: muted),
                textAlign: TextAlign.center,
              ),
              const SizedBox(height: 28),
              Card(
                child: Padding(
                  padding: const EdgeInsets.all(20.0),
                  child: Column(
                    children: [
                      Row(
                        mainAxisAlignment: MainAxisAlignment.center,
                        children: [
                          Icon(
                            Icons.access_time,
                            color: Theme.of(context).colorScheme.primary,
                          ),
                          const SizedBox(width: 8),
                          Text(
                            '$timeFormatted WIB',
                            style: TextStyle(
                              fontSize: 22,
                              fontWeight: FontWeight.bold,
                              color: Theme.of(context).colorScheme.primary,
                            ),
                          ),
                        ],
                      ),
                      const SizedBox(height: 10),
                      Text(
                        dateFormatted,
                        style: TextStyle(fontSize: 15, color: muted),
                        textAlign: TextAlign.center,
                      ),
                    ],
                  ),
                ),
              ),
              const SizedBox(height: 28),
              Row(
                children: [
                  Expanded(
                    child: ElevatedButton.icon(
                      onPressed: () async {
                        final userType =
                            (await ApiService().getUserType())?.toLowerCase();
                        if (!context.mounted) return;
                        final Widget dest = switch (userType) {
                          'murid' || 'siswa' => const DashboardMuridScreen(),
                          'walikelas' => const DashboardWalikelasScreen(),
                          _ => const DashboardGuruScreen(),
                        };
                        Navigator.pushAndRemoveUntil(
                          context,
                          MaterialPageRoute(builder: (_) => dest),
                          (route) => false,
                        );
                      },
                      icon: const Icon(Icons.home),
                      label: const Text('Dashboard'),
                    ),
                  ),
                  const SizedBox(width: 12),
                  Expanded(
                    child: OutlinedButton.icon(
                      onPressed: () => Navigator.pop(context),
                      icon: const Icon(Icons.qr_code_scanner),
                      label: const Text('Scan Lagi'),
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
