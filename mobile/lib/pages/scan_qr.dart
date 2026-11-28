import 'package:flutter/material.dart';
import 'package:mobile_scanner/mobile_scanner.dart';

import '../services/api_service.dart';
import '../utils/error_handler.dart';
import 'notifikasi_absen_page.dart';

class ScanQRPage extends StatefulWidget {
  const ScanQRPage({super.key});

  @override
  State<ScanQRPage> createState() => _ScanQRPageState();
}

class _ScanQRPageState extends State<ScanQRPage> {
  final MobileScannerController controller = MobileScannerController();
  bool isProcessing = false;
  bool isTorchOn = false;

  @override
  void dispose() {
    controller.dispose();
    super.dispose();
  }

  Future<void> _resumeScanner() async {
    if (!mounted) return;
    setState(() => isProcessing = false);
    try {
      await controller.start();
    } catch (_) {
      // Ignore if controller already active or disposed during route transition.
    }
  }

  Future<void> _onDetect(BarcodeCapture capture) async {
    if (isProcessing || capture.barcodes.isEmpty) return;

    final rawCode = capture.barcodes.first.rawValue?.trim() ?? '';
    if (rawCode.isEmpty) return;

    setState(() => isProcessing = true);
    try {
      await controller.stop();
    } catch (_) {}

    if (!mounted) return;
    showDialog<void>(
      context: context,
      barrierDismissible: false,
      builder: (_) => const Dialog(
        backgroundColor: Colors.transparent,
        child: Center(
          child: Card(
            child: Padding(
              padding: EdgeInsets.all(20),
              child: Column(
                mainAxisSize: MainAxisSize.min,
                children: [
                  CircularProgressIndicator(),
                  SizedBox(height: 12),
                  Text('Memproses absensi...'),
                ],
              ),
            ),
          ),
        ),
      ),
    );

    try {
      final result = await ApiService().scanQrCode(rawCode);
      if (!mounted) return;
      ErrorHandler.hideLoadingDialog(context);

      if (result['success'] == true) {
        final data = result['data'];
        final muridName = (data is Map && data['murid'] is Map)
            ? data['murid']['nama']?.toString()
            : null;
        final absensi = (data is Map && data['absensi'] is Map)
            ? data['absensi'] as Map
            : null;
        final status = absensi?['status']?.toString();
        final waktu = absensi?['waktu_absen']?.toString() ??
            absensi?['jam_datang']?.toString();

        await Navigator.push(
          context,
          MaterialPageRoute(
            builder: (_) => NotifikasiAbsenPage(
              studentName: muridName,
              status: status,
              waktu: waktu,
            ),
          ),
        );
        await _resumeScanner();
      } else {
        ErrorHandler.showErrorSnackBar(
          context,
          result['message']?.toString() ?? 'Gagal memproses QR Code',
        );
        await Future<void>.delayed(const Duration(seconds: 2));
        await _resumeScanner();
      }
    } catch (e) {
      if (!mounted) return;
      ErrorHandler.hideLoadingDialog(context);
      ErrorHandler.showErrorSnackBar(context, ErrorHandler.getErrorMessage(e));
      await Future<void>.delayed(const Duration(seconds: 2));
      await _resumeScanner();
    }
  }

  Future<void> _toggleFlash() async {
    try {
      await controller.toggleTorch();
      if (mounted) {
        setState(() => isTorchOn = !isTorchOn);
      }
    } catch (e) {
      if (mounted) {
        ErrorHandler.showErrorSnackBar(
          context,
          'Flash tidak tersedia: ${ErrorHandler.getErrorMessage(e)}',
        );
      }
    }
  }

  Future<void> _switchCamera() async {
    try {
      await controller.switchCamera();
    } catch (e) {
      if (mounted) {
        ErrorHandler.showErrorSnackBar(
          context,
          'Kamera tidak dapat diganti: ${ErrorHandler.getErrorMessage(e)}',
        );
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('Scan QR Code Absen'),
        backgroundColor: const Color(0xFF508eeb),
        actions: [
          IconButton(
            icon: Icon(isTorchOn ? Icons.flash_on : Icons.flash_off),
            onPressed: _toggleFlash,
            tooltip: 'Toggle Flash',
          ),
          IconButton(
            icon: const Icon(Icons.switch_camera),
            onPressed: _switchCamera,
            tooltip: 'Ganti Kamera',
          ),
        ],
      ),
      body: Column(
        children: [
          Expanded(
            flex: 4,
            child: Stack(
              children: [
                MobileScanner(
                  controller: controller,
                  onDetect: _onDetect,
                  errorBuilder: (context, error, child) {
                    return Center(
                      child: Column(
                        mainAxisAlignment: MainAxisAlignment.center,
                        children: [
                          const Icon(
                            Icons.camera_alt_outlined,
                            size: 64,
                            color: Colors.grey,
                          ),
                          const SizedBox(height: 16),
                          Text(
                            'Kamera tidak dapat diakses',
                            style: TextStyle(
                              fontSize: 16,
                              color: Colors.grey[600],
                            ),
                          ),
                          const SizedBox(height: 8),
                          Text(
                            'Pastikan izin kamera sudah diberikan',
                            style: TextStyle(
                              fontSize: 14,
                              color: Colors.grey[500],
                            ),
                          ),
                        ],
                      ),
                    );
                  },
                ),
                Center(
                  child: Container(
                    width: 250,
                    height: 250,
                    decoration: BoxDecoration(
                      border: Border.all(
                        color: const Color(0xFF508eeb),
                        width: 3,
                      ),
                      borderRadius: BorderRadius.circular(12),
                    ),
                    child: isProcessing
                        ? Container(
                            decoration: BoxDecoration(
                              color: Colors.black.withValues(alpha: 0.5),
                              borderRadius: BorderRadius.circular(9),
                            ),
                            child: const Center(
                              child: CircularProgressIndicator(
                                color: Colors.white,
                              ),
                            ),
                          )
                        : null,
                  ),
                ),
              ],
            ),
          ),
          Expanded(
            flex: 1,
            child: Container(
              padding: const EdgeInsets.all(16),
              decoration: BoxDecoration(
                color: Colors.white,
                boxShadow: [
                  BoxShadow(
                    color: Colors.grey.withValues(alpha: 0.2),
                    spreadRadius: 1,
                    blurRadius: 5,
                    offset: const Offset(0, -2),
                  ),
                ],
              ),
              child: const Column(
                mainAxisAlignment: MainAxisAlignment.center,
                children: [
                  Row(
                    mainAxisAlignment: MainAxisAlignment.center,
                    children: [
                      Icon(Icons.qr_code_scanner, color: Color(0xFF508eeb)),
                      SizedBox(width: 8),
                      Text(
                        'Arahkan kamera ke QR Code siswa',
                        style: TextStyle(
                          fontSize: 16,
                          fontWeight: FontWeight.w600,
                          color: Colors.black87,
                        ),
                      ),
                    ],
                  ),
                  SizedBox(height: 6),
                  Text(
                    'Pastikan QR Code berada di dalam kotak pemindaian',
                    style: TextStyle(fontSize: 12, color: Colors.grey),
                    textAlign: TextAlign.center,
                  ),
                ],
              ),
            ),
          ),
        ],
      ),
    );
  }
}
