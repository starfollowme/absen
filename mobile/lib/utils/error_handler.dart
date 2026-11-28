import 'dart:async';
import 'dart:io';

import 'package:flutter/material.dart';

/// User-friendly error translation and safe dialog/snackbar helpers.
class ErrorHandler {
  static String getErrorMessage(dynamic error) {
    if (error == null) return 'Terjadi kesalahan yang tidak diketahui.';

    if (error is SocketException) {
      return 'Tidak ada koneksi internet. Pastikan Wi-Fi atau data seluler aktif.';
    }
    if (error is TimeoutException) {
      return 'Waktu koneksi habis. Pastikan server berjalan atau URL server benar.';
    }

    final msg = error.toString();
    final lower = msg.toLowerCase();

    if (lower.contains('socketexception') || lower.contains('failed host lookup')) {
      return 'Tidak dapat menjangkau server. Periksa internet atau pengaturan URL server.';
    }
    if (lower.contains('timeoutexception') || lower.contains('timed out')) {
      return 'Koneksi ke server melebihi batas waktu. Coba lagi sebentar lagi.';
    }
    if (lower.contains('handshakeexception') || lower.contains('certificate')) {
      return 'Gagal koneksi aman (SSL). Periksa tanggal perangkat atau URL server.';
    }
    if (lower.contains('401') || lower.contains('unauthenticated')) {
      return 'Sesi berakhir. Silakan login kembali.';
    }
    if (lower.contains('403')) {
      return 'Akses ditolak untuk akun ini.';
    }
    if (lower.contains('404')) {
      return 'Data tidak ditemukan di server.';
    }
    if (lower.contains('422')) {
      return 'Data yang dikirim tidak valid. Periksa kembali isian Anda.';
    }
    if (lower.contains('500')) {
      return 'Terjadi kesalahan internal pada server.';
    }

    return msg.replaceFirst('Exception: ', '');
  }

  static void showErrorSnackBar(BuildContext context, String message) {
    if (!context.mounted) return;
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
        content: Row(
          children: [
            const Icon(Icons.error_outline, color: Colors.white),
            const SizedBox(width: 8),
            Expanded(child: Text(message)),
          ],
        ),
        backgroundColor: Colors.red.shade600,
        behavior: SnackBarBehavior.floating,
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
        duration: const Duration(seconds: 4),
      ),
    );
  }

  static void showSuccessSnackBar(BuildContext context, String message) {
    if (!context.mounted) return;
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
        content: Row(
          children: [
            const Icon(Icons.check_circle_outline, color: Colors.white),
            const SizedBox(width: 8),
            Expanded(child: Text(message)),
          ],
        ),
        backgroundColor: Colors.green.shade600,
        behavior: SnackBarBehavior.floating,
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
        duration: const Duration(seconds: 3),
      ),
    );
  }

  static void showLoadingDialog(BuildContext context, String message) {
    if (!context.mounted) return;
    showDialog(
      context: context,
      barrierDismissible: false,
      builder: (_) => AlertDialog(
        content: Row(
          children: [
            const CircularProgressIndicator(),
            const SizedBox(width: 16),
            Expanded(child: Text(message)),
          ],
        ),
      ),
    );
  }

  static void hideLoadingDialog(BuildContext context) {
    if (!context.mounted) return;
    final navigator = Navigator.of(context, rootNavigator: true);
    if (navigator.canPop()) {
      navigator.pop();
    }
  }
}
