import 'package:flutter/material.dart';

/// Unified status label, badge color, icon, and code mapping across all roles.
class AttendanceUiUtils {
  static String normalizeLabel(String? rawStatus) {
    final clean = (rawStatus ?? '').trim().toLowerCase();
    switch (clean) {
      case 'hadir':
        return 'Hadir';
      case 'terlambat':
        return 'Terlambat';
      case 'izin':
        return 'Izin';
      case 'sakit':
        return 'Sakit';
      case 'alpha':
        return 'Alpha';
      case 'belum_absen':
      case 'belum absen':
      case 'belum':
      case '':
      case 'null':
        return 'Belum Absen';
      default:
        return clean[0].toUpperCase() + clean.substring(1);
    }
  }

  static Color statusColor(String? rawStatus) {
    switch ((rawStatus ?? '').trim().toLowerCase()) {
      case 'hadir':
        return const Color(0xFF4CAF50);
      case 'terlambat':
        return const Color(0xFFFF9800);
      case 'sakit':
        return const Color(0xFF2196F3);
      case 'izin':
        return const Color(0xFF009688);
      case 'alpha':
        return const Color(0xFFF44336);
      case 'belum_absen':
      case 'belum absen':
      case 'belum':
      case '':
      case 'null':
        return const Color(0xFF78909C);
      default:
        return const Color(0xFF607D8B);
    }
  }

  static IconData statusIcon(String? rawStatus) {
    switch ((rawStatus ?? '').trim().toLowerCase()) {
      case 'hadir':
        return Icons.check_circle;
      case 'terlambat':
        return Icons.access_time;
      case 'sakit':
        return Icons.healing;
      case 'izin':
        return Icons.event_note;
      case 'alpha':
        return Icons.cancel;
      case 'belum_absen':
      case 'belum absen':
      case 'belum':
      case '':
      case 'null':
        return Icons.schedule;
      default:
        return Icons.help_outline;
    }
  }

  static String shortCode(String? rawStatus) {
    switch ((rawStatus ?? '').trim().toLowerCase()) {
      case 'hadir':
        return 'H';
      case 'terlambat':
        return 'T';
      case 'sakit':
        return 'S';
      case 'izin':
        return 'I';
      case 'alpha':
        return 'A';
      case 'belum_absen':
      case 'belum absen':
      case 'belum':
      case '':
      case 'null':
        return 'B';
      default:
        final label = normalizeLabel(rawStatus);
        return label.isNotEmpty ? label[0].toUpperCase() : '?';
    }
  }
}
