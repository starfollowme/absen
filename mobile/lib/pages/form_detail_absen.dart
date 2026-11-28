import 'package:flutter/material.dart';

import '../utils/attendance_ui_utils.dart';

class AbsenDetail {
  final String nis;
  final String nama;
  final String kelas;
  final String waktu;
  final String tanggal;
  final String status;

  AbsenDetail({
    required this.nis,
    required this.nama,
    required this.kelas,
    required this.waktu,
    required this.tanggal,
    required this.status,
  });
}

class FormDetailPage extends StatelessWidget {
  final AbsenDetail detail;

  const FormDetailPage({super.key, required this.detail});

  @override
  Widget build(BuildContext context) {
    final statusColor = AttendanceUiUtils.statusColor(detail.status);
    final statusIcon = AttendanceUiUtils.statusIcon(detail.status);
    final statusLabel = AttendanceUiUtils.normalizeLabel(detail.status);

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
            Icon(statusIcon, color: statusColor, size: 100),
            const SizedBox(height: 16),
            Text(
              statusLabel,
              style: TextStyle(
                fontSize: 24,
                color: statusColor,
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
