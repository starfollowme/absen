import 'package:flutter/material.dart';
import 'package:mobile_scanner/mobile_scanner.dart';
import 'package:flutter_absensi/services/api_service.dart';
import 'package:flutter_absensi/utils/error_handler.dart';
import 'notifikasiabsen.dart';

class ScanQRPage extends StatefulWidget {
  const ScanQRPage({Key? key}) : super(key: key);

  @override
  State<ScanQRPage> createState() => _ScanQRPageState();
}

class _ScanQRPageState extends State<ScanQRPage> {
  final MobileScannerController controller = MobileScannerController();
  bool _isProcessing = false;
  bool _isCameraInitialized = false;
  String? _errorMessage;
  String _lastScannedCode = '';

  @override
  void initState() {
    super.initState();
    _initializeCamera();
  }

  @override
  void dispose() {
    controller.dispose();
    super.dispose();
  }

  Future<void> _initializeCamera() async {
    try {
      await controller.start();
      if (mounted) {
        setState(() {
          _isCameraInitialized = true;
        });
      }
    } catch (e) {
      if (mounted) {
        setState(() {
          _errorMessage = 'Tidak dapat mengakses kamera. Pastikan izin kamera sudah diberikan.';
        });
      }
    }
  }

  Future<void> _onQRCodeDetected(BarcodeCapture capture) async {
    if (_isProcessing) return;

    final String? code = capture.barcodes.first.rawValue;
    if (code != null && code.isNotEmpty && code != _lastScannedCode) {
      _lastScannedCode = code;
      setState(() => _isProcessing = true);

      try {
        // Tampilkan loading dialog dengan ErrorHandler
        ErrorHandler.showLoadingDialog(context, 'Memproses QR Code...');

        final response = await ApiService().scanAbsensi(code);

        if (mounted) {
          // Tutup loading dialog dengan ErrorHandler
          ErrorHandler.hideLoadingDialog(context);

          if (response['success'] == true) {
            Navigator.pushReplacement(
              context,
              MaterialPageRoute(builder: (_) => const NotifikasiAbsenPage()),
            );
          } else {
            ErrorHandler.showErrorSnackBar(
                context, response['message'] ?? 'Gagal mencatat absensi');
            Future.delayed(const Duration(seconds: 2), () {
              if (mounted) {
                setState(() {
                  _isProcessing = false;
                  _lastScannedCode = '';
                });
              }
            });
          }
        }
      } catch (e) {
        if (mounted) {
          // Pastikan dialog loading ditutup
          Navigator.of(context, rootNavigator: true).popUntil((route) => route.isFirst);

          ErrorHandler.showErrorSnackBar(context, ErrorHandler.handleApiError(e));
          Future.delayed(const Duration(seconds: 2), () {
            if (mounted) {
              setState(() {
                _isProcessing = false;
                _lastScannedCode = '';
              });
            }
          });
        }
      }
    }
  }

  void _toggleCamera() {
    controller.switchCamera();
  }

  void _toggleFlash() {
    controller.toggleTorch();
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('Scan QR Absen'),
        backgroundColor: const Color(0xFF508eeb),
        actions: [
          IconButton(
            icon: const Icon(Icons.flash_on),
            onPressed: _toggleFlash,
          ),
          IconButton(
            icon: const Icon(Icons.flip_camera_ios),
            onPressed: _toggleCamera,
          ),
        ],
      ),
      body: Column(
        children: [
          const Padding(
            padding: EdgeInsets.symmetric(vertical: 24.0),
            child: Text(
              "Arahkan kamera ke QR Code",
              style: TextStyle(fontSize: 20, fontWeight: FontWeight.w500),
            ),
          ),
          Expanded(
            child: Padding(
              padding: const EdgeInsets.all(16.0),
              child: ClipRRect(
                borderRadius: BorderRadius.circular(12),
                child: Stack(
                  children: [
                    // Camera Scanner
                    MobileScanner(
                      controller: controller,
                      onDetect: _onQRCodeDetected,
                      errorBuilder: (context, error, child) {
                        return Center(
                          child: Column(
                            mainAxisAlignment: MainAxisAlignment.center,
                            children: [
                              Icon(
                                Icons.error_outline,
                                size: 64,
                                color: Colors.red[300],
                              ),
                              const SizedBox(height: 16),
                              Text(
                                'Error: ${error.errorCode}',
                                style: const TextStyle(fontSize: 16, color: Colors.red),
                                textAlign: TextAlign.center,
                              ),
                              const SizedBox(height: 16),
                              ElevatedButton(
                                onPressed: _initializeCamera,
                                child: const Text('Coba Lagi'),
                              ),
                            ],
                          ),
                        );
                      },
                    ),

                    // Scanning overlay
                    if (!_isProcessing)
                      Positioned.fill(
                        child: Container(
                          decoration: BoxDecoration(
                            border: Border.all(
                              color: Colors.white,
                              width: 2,
                            ),
                            borderRadius: BorderRadius.circular(12),
                          ),
                          child: Center(
                            child: Container(
                              width: 200,
                              height: 200,
                              decoration: BoxDecoration(
                                border: Border.all(
                                  color: const Color(0xFF508eeb),
                                  width: 3,
                                ),
                                borderRadius: BorderRadius.circular(12),
                              ),
                            ),
                          ),
                        ),
                      ),

                    // Processing overlay
                    if (_isProcessing)
                      Positioned.fill(
                        child: Container(
                          color: Colors.black54,
                          child: const Center(
                            child: Column(
                              mainAxisAlignment: MainAxisAlignment.center,
                              children: [
                                CircularProgressIndicator(
                                  valueColor: AlwaysStoppedAnimation<Color>(Colors.white),
                                ),
                                SizedBox(height: 16),
                                Text(
                                  'Memproses QR Code...',
                                  style: TextStyle(
                                    color: Colors.white,
                                    fontSize: 18,
                                    fontWeight: FontWeight.w500,
                                  ),
                                ),
                              ],
                            ),
                          ),
                        ),
                      ),
                  ],
                ),
              ),
            ),
          ),

          // Status text
          Padding(
            padding: const EdgeInsets.symmetric(vertical: 24.0),
            child: Text(
              _isProcessing
                ? 'Memproses QR Code...'
                : _errorMessage ?? 'Menunggu QR Code',
              style: TextStyle(
                fontSize: 18,
                color: _errorMessage != null ? Colors.red : Colors.grey,
              ),
            ),
          ),

          // Error message with retry button
          if (_errorMessage != null)
            Padding(
              padding: const EdgeInsets.only(bottom: 24.0),
              child: ElevatedButton(
                onPressed: () {
                  setState(() {
                    _errorMessage = null;
                  });
                  _initializeCamera();
                },
                child: const Text('Coba Lagi'),
              ),
            ),
        ],
      ),
    );
  }
}