import 'package:flutter/material.dart';

import '../services/api_service.dart';
import '../utils/error_handler.dart';
import '../utils/validation_utils.dart';

/// Shows a validated, leak-free change-password dialog across all roles.
Future<void> showChangePasswordDialog(BuildContext context) async {
  final formKey = GlobalKey<FormState>();
  final currentCtrl = TextEditingController();
  final newCtrl = TextEditingController();
  final confirmCtrl = TextEditingController();

  await showDialog<void>(
    context: context,
    barrierDismissible: false,
    builder: (dialogContext) {
      var isSubmitting = false;
      var obscureCurrent = true;
      var obscureNew = true;
      var obscureConfirm = true;

      return StatefulBuilder(
        builder: (dialogCtx, setDialogState) {
          Future<void> submit() async {
            if (!formKey.currentState!.validate()) return;
            setDialogState(() => isSubmitting = true);

            try {
              final res = await ApiService().changePassword(
                currentPassword: currentCtrl.text,
                newPassword: newCtrl.text,
                newPasswordConfirmation: confirmCtrl.text,
              );

              if (!dialogContext.mounted) return;
              if (res['success'] == true) {
                Navigator.of(dialogContext).pop();
                if (context.mounted) {
                  ErrorHandler.showSuccessSnackBar(
                    context,
                    res['message']?.toString() ?? 'Password berhasil diubah',
                  );
                }
              } else {
                setDialogState(() => isSubmitting = false);
                ErrorHandler.showErrorSnackBar(
                  dialogCtx,
                  res['message']?.toString() ?? 'Gagal mengubah password',
                );
              }
            } catch (e) {
              if (dialogCtx.mounted) {
                setDialogState(() => isSubmitting = false);
                ErrorHandler.showErrorSnackBar(
                  dialogCtx,
                  ErrorHandler.getErrorMessage(e),
                );
              }
            }
          }

          return AlertDialog(
            shape:
                RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
            title: const Row(
              children: [
                Icon(Icons.lock_reset, color: Color(0xFF508eeb)),
                SizedBox(width: 8),
                Text('Ubah Password'),
              ],
            ),
            content: SingleChildScrollView(
              child: Form(
                key: formKey,
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    TextFormField(
                      controller: currentCtrl,
                      obscureText: obscureCurrent,
                      decoration: InputDecoration(
                        labelText: 'Password Saat Ini',
                        border: const OutlineInputBorder(),
                        suffixIcon: IconButton(
                          icon: Icon(
                            obscureCurrent
                                ? Icons.visibility_outlined
                                : Icons.visibility_off_outlined,
                          ),
                          onPressed: () => setDialogState(
                            () => obscureCurrent = !obscureCurrent,
                          ),
                        ),
                      ),
                      validator: (v) => ValidationUtils.validateRequired(
                        v,
                        'Password saat ini',
                      ),
                    ),
                    const SizedBox(height: 12),
                    TextFormField(
                      controller: newCtrl,
                      obscureText: obscureNew,
                      decoration: InputDecoration(
                        labelText: 'Password Baru',
                        border: const OutlineInputBorder(),
                        suffixIcon: IconButton(
                          icon: Icon(
                            obscureNew
                                ? Icons.visibility_outlined
                                : Icons.visibility_off_outlined,
                          ),
                          onPressed: () =>
                              setDialogState(() => obscureNew = !obscureNew),
                        ),
                      ),
                      validator: ValidationUtils.validatePassword,
                    ),
                    const SizedBox(height: 12),
                    TextFormField(
                      controller: confirmCtrl,
                      obscureText: obscureConfirm,
                      decoration: InputDecoration(
                        labelText: 'Konfirmasi Password Baru',
                        border: const OutlineInputBorder(),
                        suffixIcon: IconButton(
                          icon: Icon(
                            obscureConfirm
                                ? Icons.visibility_outlined
                                : Icons.visibility_off_outlined,
                          ),
                          onPressed: () => setDialogState(
                            () => obscureConfirm = !obscureConfirm,
                          ),
                        ),
                      ),
                      validator: (v) => ValidationUtils.validateConfirmPassword(
                        newCtrl.text,
                        v,
                      ),
                    ),
                  ],
                ),
              ),
            ),
            actions: [
              TextButton(
                onPressed: isSubmitting
                    ? null
                    : () => Navigator.of(dialogContext).pop(),
                child: const Text('Batal'),
              ),
              ElevatedButton(
                onPressed: isSubmitting ? null : submit,
                style: ElevatedButton.styleFrom(
                  backgroundColor: const Color(0xFF508eeb),
                  foregroundColor: Colors.white,
                ),
                child: isSubmitting
                    ? const SizedBox(
                        width: 18,
                        height: 18,
                        child: CircularProgressIndicator(
                          strokeWidth: 2,
                          valueColor:
                              AlwaysStoppedAnimation<Color>(Colors.white),
                        ),
                      )
                    : const Text('Simpan'),
              ),
            ],
          );
        },
      );
    },
  );

  currentCtrl.dispose();
  newCtrl.dispose();
  confirmCtrl.dispose();
}
