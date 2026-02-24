import 'package:flutter/material.dart';
import 'package:flutter_absensi/pages/home_page.dart';
import 'package:flutter_absensi/pages/dashboard_murid_page.dart';
import 'package:flutter_absensi/services/api_service.dart';
import 'package:intl/intl.dart';

class NotifikasiAbsenPage extends StatelessWidget {
  const NotifikasiAbsenPage({Key? key}) : super(key: key);

  @override
  Widget build(BuildContext context) {
    final now = DateTime.now();
    final timeFormatter = DateFormat('HH:mm:ss');
    final dateFormatter = DateFormat('EEEE, d MMMM yyyy', 'id_ID');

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
              // Success Icon
              Container(
                width: 120,
                height: 120,
                decoration: BoxDecoration(
                  color: Colors.green[50],
                  shape: BoxShape.circle,
                  border: Border.all(color: Colors.green, width: 3),
                ),
                child: const Icon(
                  Icons.check_circle,
                  color: Colors.green,
                  size: 80,
                ),
              ),
              const SizedBox(height: 32),
              
              // Success Title
              const Text(
                'Absen Sukses!',
                style: TextStyle(
                  fontSize: 28,
                  fontWeight: FontWeight.bold,
                  color: Colors.green,
                ),
              ),
              const SizedBox(height: 16),
              
              // Success Message
              const Text(
                'Data absensi telah berhasil dicatat',
                style: TextStyle(
                  fontSize: 16,
                  color: Colors.grey,
                ),
                textAlign: TextAlign.center,
              ),
              const SizedBox(height: 40),
              
              // Time and Date Card
              Card(
                elevation: 4,
                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
                child: Padding(
                  padding: const EdgeInsets.all(24.0),
                  child: Column(
                    children: [
                      // Time
                      Row(
                        mainAxisAlignment: MainAxisAlignment.center,
                        children: [
                          const Icon(Icons.access_time, color: Color(0xFF508eeb)),
                          const SizedBox(width: 8),
                          Text(
                            timeFormatter.format(now),
                            style: const TextStyle(
                              fontSize: 24,
                              fontWeight: FontWeight.bold,
                              color: Color(0xFF508eeb),
                            ),
                          ),
                        ],
                      ),
                      const SizedBox(height: 16),
                      
                      // Date
                      Text(
                        dateFormatter.format(now),
                        style: const TextStyle(
                          fontSize: 16,
                          color: Colors.grey,
                        ),
                        textAlign: TextAlign.center,
                      ),
                    ],
                  ),
                ),
              ),
              const SizedBox(height: 40),
              
              // Action Buttons
              Row(
                children: [
                  Expanded(
                    child: ElevatedButton.icon(
                      onPressed: () async {
                        // Arahkan sesuai tipe user yang tersimpan
                        final userType = await ApiService().getUserType();
                        if (userType == 'murid') {
                          if (context.mounted) {
                            Navigator.pushAndRemoveUntil(
                              context,
                              MaterialPageRoute(builder: (_) => const DashboardMuridPage()),
                              (route) => false,
                            );
                          }
                        } else {
                          if (context.mounted) {
                            Navigator.pushAndRemoveUntil(
                              context,
                              MaterialPageRoute(builder: (_) => const HomePage()),
                              (route) => false,
                            );
                          }
                        }
                      },
                      icon: const Icon(Icons.home),
                      label: const Text('Dashboard'),
                      style: ElevatedButton.styleFrom(
                        backgroundColor: const Color(0xFF508eeb),
                        foregroundColor: Colors.white,
                        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                        padding: const EdgeInsets.symmetric(vertical: 16),
                      ),
                    ),
                  ),
                  const SizedBox(width: 16),
                  Expanded(
                    child: OutlinedButton.icon(
                      onPressed: () {
                        Navigator.pop(context); // Kembali ke halaman scan
                      },
                      icon: const Icon(Icons.qr_code_scanner),
                      label: const Text('Scan Lagi'),
                      style: OutlinedButton.styleFrom(
                        foregroundColor: const Color(0xFF508eeb),
                        side: const BorderSide(color: Color(0xFF508eeb)),
                        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                        padding: const EdgeInsets.symmetric(vertical: 16),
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
