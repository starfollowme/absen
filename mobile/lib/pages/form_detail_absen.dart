import 'package:flutter/material.dart';

class AbsenDetail {
  final String nis;
  final String nama;
  final String kelas;
  final String waktu;
  final String tanggal;
  final String status;

  AbsenDetail({
    required this.nis, required this.nama, required this.kelas,
    required this.waktu, required this.tanggal, required this.status,
  });
}

class FormDetailPage extends StatelessWidget {
  final AbsenDetail detail;

  const FormDetailPage({Key? key, required this.detail}) : super(key: key);

  Color _getStatusColor(String status) {
    const statusMap = {
      'hadir': Colors.green, 'sakit': Colors.orange, 'izin': Colors.blue,
      'alpha': Colors.red, 'terlambat': Colors.purple
    };
    return statusMap[status.toLowerCase()] ?? Colors.grey;
  }

  IconData _getStatusIcon(String status) {
    const iconMap = {
      'hadir': Icons.check_circle_outline, 'sakit': Icons.local_hospital_outlined,
      'izin': Icons.info_outline, 'alpha': Icons.cancel_outlined,
      'terlambat': Icons.hourglass_bottom_outlined
    };
    return iconMap[status.toLowerCase()] ?? Icons.help_outline;
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('Detail Absen'),
        backgroundColor: const Color(0xFF508eeb),
      ),
      body: SingleChildScrollView(
        padding: const EdgeInsets.all(20.0),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.center,
          children: [
            Icon(
              _getStatusIcon(detail.status),
              color: _getStatusColor(detail.status),
              size: 100,
            ),
            const SizedBox(height: 16),
            Text(
              detail.status,
              style: TextStyle(
                fontSize: 24,
                color: _getStatusColor(detail.status),
                fontWeight: FontWeight.bold,
              ),
            ),
            const SizedBox(height: 32),
            _infoItem(Icons.credit_card, "NIS", detail.nis),
            _infoItem(Icons.person_outline, "Nama", detail.nama),
            _infoItem(Icons.school_outlined, "Kelas", detail.kelas),
            _infoItem(Icons.access_time_outlined, "Waktu", detail.waktu),
            _infoItem(Icons.calendar_today_outlined, "Tanggal", detail.tanggal),
            const SizedBox(height: 40),
            SizedBox(
              width: double.infinity,
              child: ElevatedButton(
                style: ElevatedButton.styleFrom(
                  backgroundColor: const Color(0xFF508EEB),
                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                  padding: const EdgeInsets.symmetric(vertical: 12),
                ),
                onPressed: () => Navigator.pop(context),
                child: const Text("Kembali", style: TextStyle(fontWeight: FontWeight.w600, fontSize: 16)),
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _infoItem(IconData icon, String label, String value) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 16),
      child: Container(
        padding: const EdgeInsets.only(bottom: 8),
        decoration: const BoxDecoration(
          border: Border(bottom: BorderSide(color: Color(0xFFDCDCDC))),
        ),
        child: Row(
          children: [
            Icon(icon, color: Colors.grey[600]),
            const SizedBox(width: 16),
            SizedBox(
              width: 80,
              child: Text(label, style: const TextStyle(fontWeight: FontWeight.w600, fontSize: 16)),
            ),
            const Text(": ", style: TextStyle(fontSize: 16)),
            Expanded(
              child: Text(
                value,
                style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w500, color: Color(0xFF4C7099)),
              ),
            ),
          ],
        ),
      ),
    );
  }
}
