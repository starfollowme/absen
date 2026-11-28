import 'dart:io';

import 'package:flutter/material.dart';
import 'package:image_picker/image_picker.dart';

import '../../services/api_service.dart';
import '../../theme/app_theme.dart';
import '../../utils/error_handler.dart';

class UploadBuktiScreen extends StatefulWidget {
  final String? initialJenis;
  const UploadBuktiScreen({super.key, this.initialJenis});

  @override
  State<UploadBuktiScreen> createState() => _UploadBuktiScreenState();
}

class _UploadBuktiScreenState extends State<UploadBuktiScreen> {
  final _keteranganController = TextEditingController();
  late String _jenis;
  File? _image;
  bool _isLoading = false;

  @override
  void initState() {
    super.initState();
    _jenis = widget.initialJenis ?? 'Izin';
  }

  @override
  void dispose() {
    _keteranganController.dispose();
    super.dispose();
  }

  Future<void> _pickImage(ImageSource source) async {
    try {
      final picker = ImagePicker();
      final pickedFile = await picker.pickImage(
        source: source,
        imageQuality: 85,
      );
      if (pickedFile != null && mounted) {
        setState(() => _image = File(pickedFile.path));
      }
    } catch (e) {
      if (mounted) {
        ErrorHandler.showErrorSnackBar(
          context,
          'Gagal memilih gambar: ${ErrorHandler.getErrorMessage(e)}',
        );
      }
    }
  }

  Future<void> _uploadBukti() async {
    if (_image == null) {
      ErrorHandler.showErrorSnackBar(
        context,
        'Silakan pilih foto bukti terlebih dahulu.',
      );
      return;
    }

    setState(() => _isLoading = true);

    try {
      final response = await ApiService().uploadBuktiIzinSakit(
        jenis: _jenis,
        keterangan: _keteranganController.text.trim(),
        filePath: _image!.path,
      );

      if (!mounted) return;
      setState(() => _isLoading = false);

      if (response['success'] == true) {
        await showDialog<void>(
          context: context,
          barrierDismissible: false,
          builder: (dialogCtx) => AlertDialog(
            shape:
                RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
            content: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                Container(
                  width: 72,
                  height: 72,
                  decoration: BoxDecoration(
                    color: Colors.green.withValues(alpha: 0.12),
                    shape: BoxShape.circle,
                  ),
                  child: const Icon(
                    Icons.check_circle,
                    color: Colors.green,
                    size: 48,
                  ),
                ),
                const SizedBox(height: 16),
                Text(
                  'Bukti $_jenis Berhasil Diupload!',
                  textAlign: TextAlign.center,
                  style: const TextStyle(
                    fontSize: 18,
                    fontWeight: FontWeight.bold,
                  ),
                ),
                const SizedBox(height: 8),
                Text(
                  'Data absensi hari ini telah diperbarui sebagai $_jenis.',
                  textAlign: TextAlign.center,
                  style: TextStyle(
                    fontSize: 14,
                    color: Theme.of(context).colorScheme.onSurfaceVariant,
                  ),
                ),
              ],
            ),
            actions: [
              ElevatedButton(
                onPressed: () => Navigator.of(dialogCtx).pop(),
                style: ElevatedButton.styleFrom(backgroundColor: Colors.green),
                child: const Text('Selesai'),
              ),
            ],
          ),
        );
        if (!mounted) return;
        Navigator.of(context).pop(true);
      } else {
        ErrorHandler.showErrorSnackBar(
          context,
          response['message']?.toString() ?? 'Gagal mengupload bukti',
        );
      }
    } catch (e) {
      if (!mounted) return;
      setState(() => _isLoading = false);
      ErrorHandler.showErrorSnackBar(context, ErrorHandler.getErrorMessage(e));
    }
  }

  @override
  Widget build(BuildContext context) {
    final muted = Theme.of(context).colorScheme.onSurfaceVariant;
    return Scaffold(
      appBar: AppBar(
        title: const Text('Upload Bukti Izin/Sakit'),
        backgroundColor: AppTheme.walikelasRoleColor,
      ),
      body: SingleChildScrollView(
        padding: const EdgeInsets.all(20),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Card(
              child: Padding(
                padding: const EdgeInsets.all(16),
                child: DropdownButtonFormField<String>(
                  initialValue: _jenis,
                  decoration: const InputDecoration(
                    labelText: 'Jenis Bukti',
                    prefixIcon: Icon(
                      Icons.category,
                      color: AppTheme.walikelasRoleColor,
                    ),
                  ),
                  items: ['Izin', 'Sakit']
                      .map(
                        (value) => DropdownMenuItem(
                          value: value,
                          child: Row(
                            children: [
                              Icon(
                                value == 'Izin'
                                    ? Icons.event_note
                                    : Icons.healing,
                                color: value == 'Izin'
                                    ? AppTheme.muridRoleColor
                                    : AppTheme.primaryBright,
                                size: 20,
                              ),
                              const SizedBox(width: 8),
                              Text(value),
                            ],
                          ),
                        ),
                      )
                      .toList(),
                  onChanged: (value) {
                    if (value != null) setState(() => _jenis = value);
                  },
                ),
              ),
            ),
            const SizedBox(height: 16),
            Card(
              child: Padding(
                padding: const EdgeInsets.all(16),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    const Text(
                      'Foto Bukti',
                      style: TextStyle(
                        fontSize: 16,
                        fontWeight: FontWeight.w700,
                      ),
                    ),
                    const SizedBox(height: 12),
                    if (_image == null)
                      Container(
                        height: 190,
                        decoration: BoxDecoration(
                          border: Border.all(
                            color: Theme.of(context).dividerColor,
                          ),
                          borderRadius: BorderRadius.circular(12),
                        ),
                        child: Center(
                          child: Column(
                            mainAxisAlignment: MainAxisAlignment.center,
                            children: [
                              Icon(
                                Icons.add_photo_alternate_outlined,
                                size: 48,
                                color: muted,
                              ),
                              const SizedBox(height: 8),
                              Text(
                                'Belum ada gambar dipilih',
                                style: TextStyle(color: muted),
                              ),
                            ],
                          ),
                        ),
                      )
                    else
                      ClipRRect(
                        borderRadius: BorderRadius.circular(12),
                        child: Image.file(
                          _image!,
                          height: 220,
                          width: double.infinity,
                          fit: BoxFit.cover,
                        ),
                      ),
                    const SizedBox(height: 12),
                    Row(
                      children: [
                        Expanded(
                          child: OutlinedButton.icon(
                            onPressed: _isLoading
                                ? null
                                : () => _pickImage(ImageSource.gallery),
                            icon: const Icon(Icons.photo_library),
                            label: const Text('Galeri'),
                          ),
                        ),
                        const SizedBox(width: 12),
                        Expanded(
                          child: OutlinedButton.icon(
                            onPressed: _isLoading
                                ? null
                                : () => _pickImage(ImageSource.camera),
                            icon: const Icon(Icons.camera_alt),
                            label: const Text('Kamera'),
                          ),
                        ),
                      ],
                    ),
                  ],
                ),
              ),
            ),
            const SizedBox(height: 16),
            Card(
              child: Padding(
                padding: const EdgeInsets.all(16),
                child: TextField(
                  controller: _keteranganController,
                  decoration: const InputDecoration(
                    labelText: 'Keterangan (Opsional)',
                    hintText: 'Contoh: Demam sejak semalam / acara keluarga',
                  ),
                  maxLines: 3,
                  maxLength: 255,
                ),
              ),
            ),
            const SizedBox(height: 24),
            ElevatedButton.icon(
              onPressed: _isLoading ? null : _uploadBukti,
              style: ElevatedButton.styleFrom(
                backgroundColor: AppTheme.walikelasRoleColor,
              ),
              icon: _isLoading
                  ? const SizedBox(
                      width: 20,
                      height: 20,
                      child: CircularProgressIndicator(
                        strokeWidth: 2,
                        valueColor: AlwaysStoppedAnimation<Color>(Colors.white),
                      ),
                    )
                  : const Icon(Icons.cloud_upload),
              label: Text(_isLoading ? 'Mengunggah...' : 'Upload Bukti'),
            ),
          ],
        ),
      ),
    );
  }
}
