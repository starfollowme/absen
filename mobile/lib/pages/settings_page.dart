import 'package:flutter/material.dart';
import 'package:flutter/services.dart';

import '../config/api_config.dart';
import '../services/api_service.dart';
import '../utils/error_handler.dart';

class SettingsPage extends StatefulWidget {
  const SettingsPage({super.key});

  @override
  State<SettingsPage> createState() => _SettingsPageState();
}

class _SettingsPageState extends State<SettingsPage> {
  final _serverUrlController = TextEditingController();
  bool _testingConnection = false;

  @override
  void initState() {
    super.initState();
    _serverUrlController.text = ApiConfig.imageBaseUrl;
  }

  @override
  void dispose() {
    _serverUrlController.dispose();
    super.dispose();
  }

  Future<void> _saveServerUrl() async {
    final input = _serverUrlController.text.trim();
    if (input.isEmpty) {
      ErrorHandler.showErrorSnackBar(
        context,
        'Masukkan URL atau host server yang valid.',
      );
      return;
    }

    setState(() => _testingConnection = true);

    try {
      final ok = await ApiService().validateAndSaveServerUrl(input);
      if (!mounted) return;

      if (ok) {
        _serverUrlController.text = ApiConfig.imageBaseUrl;
        ErrorHandler.showSuccessSnackBar(
          context,
          'Koneksi berhasil & URL server disimpan.',
        );
      } else {
        ErrorHandler.showErrorSnackBar(
          context,
          'Tidak dapat menjangkau server (/ping). Periksa URL & pastikan Laravel berjalan.',
        );
      }
    } catch (e) {
      if (mounted) {
        ErrorHandler.showErrorSnackBar(
          context,
          'Format URL server tidak valid: ${ErrorHandler.getErrorMessage(e)}',
        );
      }
    } finally {
      if (mounted) {
        setState(() => _testingConnection = false);
      }
    }
  }

  Future<void> _resetDefault() async {
    await ApiConfig.resetToDefault(clearStorage: true);
    if (!mounted) return;
    setState(() {
      _serverUrlController.text = ApiConfig.imageBaseUrl;
    });
    ErrorHandler.showSuccessSnackBar(
      context,
      'URL server dikembalikan ke pengaturan default.',
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('Pengaturan Server'),
        backgroundColor: const Color(0xFF508eeb),
      ),
      body: SingleChildScrollView(
        padding: const EdgeInsets.all(16.0),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Card(
              elevation: 3,
              shape: RoundedRectangleBorder(
                borderRadius: BorderRadius.circular(12),
              ),
              child: Padding(
                padding: const EdgeInsets.all(16.0),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    const Row(
                      children: [
                        Icon(Icons.dns_outlined, color: Color(0xFF508eeb)),
                        SizedBox(width: 8),
                        Expanded(
                          child: Text(
                            'Konfigurasi URL Server API',
                            style: TextStyle(
                              fontSize: 18,
                              fontWeight: FontWeight.bold,
                            ),
                          ),
                        ),
                      ],
                    ),
                    const SizedBox(height: 8),
                    const Text(
                      'Masukkan alamat server Laravel (LAN IP seperti 192.168.1.10:8000, emulator 10.0.2.2:8000, atau domain ngrok).',
                      style: TextStyle(fontSize: 13, color: Colors.black54),
                    ),
                    const SizedBox(height: 16),
                    TextField(
                      controller: _serverUrlController,
                      decoration: InputDecoration(
                        labelText: 'URL / Host Server',
                        hintText: 'Contoh: 10.0.2.2:8000 atau xxx.ngrok-free.dev',
                        border: OutlineInputBorder(
                          borderRadius: BorderRadius.circular(8),
                        ),
                        prefixIcon: const Icon(Icons.link),
                        suffixIcon: IconButton(
                          icon: const Icon(Icons.clear),
                          onPressed: _serverUrlController.clear,
                        ),
                      ),
                    ),
                    const SizedBox(height: 16),
                    SizedBox(
                      width: double.infinity,
                      child: ElevatedButton.icon(
                        onPressed: _testingConnection ? null : _saveServerUrl,
                        style: ElevatedButton.styleFrom(
                          backgroundColor: const Color(0xFF508eeb),
                          foregroundColor: Colors.white,
                          padding: const EdgeInsets.symmetric(vertical: 12),
                        ),
                        icon: _testingConnection
                            ? const SizedBox(
                                width: 16,
                                height: 16,
                                child: CircularProgressIndicator(
                                  strokeWidth: 2,
                                  valueColor: AlwaysStoppedAnimation<Color>(
                                    Colors.white,
                                  ),
                                ),
                              )
                            : const Icon(Icons.check_circle_outline),
                        label: Text(
                          _testingConnection
                              ? 'Menguji Koneksi...'
                              : 'Uji & Simpan URL',
                        ),
                      ),
                    ),
                    const SizedBox(height: 8),
                    SizedBox(
                      width: double.infinity,
                      child: OutlinedButton(
                        onPressed: _testingConnection ? null : _resetDefault,
                        child: const Text('Reset ke Default (10.0.2.2:8000)'),
                      ),
                    ),
                  ],
                ),
              ),
            ),
            const SizedBox(height: 16),
            Card(
              elevation: 2,
              shape: RoundedRectangleBorder(
                borderRadius: BorderRadius.circular(12),
              ),
              child: Padding(
                padding: const EdgeInsets.all(16.0),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    const Text(
                      'Konfigurasi Aktif Saat Ini',
                      style: TextStyle(
                        fontSize: 16,
                        fontWeight: FontWeight.bold,
                      ),
                    ),
                    const SizedBox(height: 12),
                    _copyRow('API URL', ApiConfig.baseUrl),
                    const SizedBox(height: 8),
                    _copyRow('Media URL', ApiConfig.imageBaseUrl),
                  ],
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _copyRow(String label, String value) {
    return Container(
      padding: const EdgeInsets.all(10),
      decoration: BoxDecoration(
        color: Colors.grey[100],
        borderRadius: BorderRadius.circular(8),
      ),
      child: Row(
        children: [
          Text('$label: ', style: const TextStyle(fontWeight: FontWeight.bold)),
          Expanded(
            child: Text(
              value,
              style: const TextStyle(fontFamily: 'monospace', fontSize: 12),
              overflow: TextOverflow.ellipsis,
            ),
          ),
          IconButton(
            icon: const Icon(Icons.copy, size: 16),
            padding: EdgeInsets.zero,
            constraints: const BoxConstraints(),
            onPressed: () {
              Clipboard.setData(ClipboardData(text: value));
              ErrorHandler.showSuccessSnackBar(
                context,
                '$label disalin ke clipboard',
              );
            },
          ),
        ],
      ),
    );
  }
}
