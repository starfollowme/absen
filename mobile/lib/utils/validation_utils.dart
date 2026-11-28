/// Shared form validation helpers.
class ValidationUtils {
  static String? validateRequired(String? value, String fieldName) {
    if (value == null || value.trim().isEmpty) {
      return '$fieldName tidak boleh kosong';
    }
    return null;
  }

  static String? validateNip(String? value) {
    if (value == null || value.trim().isEmpty) {
      return 'NIP tidak boleh kosong';
    }
    if (!RegExp(r'^[0-9]{6,20}$').hasMatch(value.trim())) {
      return 'NIP harus berupa angka 6-20 digit';
    }
    return null;
  }

  static String? validateNis(String? value) {
    if (value == null || value.trim().isEmpty) {
      return 'NIS tidak boleh kosong';
    }
    if (!RegExp(r'^[0-9]{4,15}$').hasMatch(value.trim())) {
      return 'NIS harus berupa angka 4-15 digit';
    }
    return null;
  }

  static String? validateEmail(String? value) {
    if (value == null || value.trim().isEmpty) {
      return 'Email tidak boleh kosong';
    }
    final emailRegex = RegExp(
      r'^[a-zA-Z0-9.!#$%&*+/=?^_`{|}~-]+@[a-zA-Z0-9-]+(?:\.[a-zA-Z0-9-]+)*\.[a-zA-Z]{2,}$',
    );
    if (!emailRegex.hasMatch(value.trim())) {
      return 'Format email tidak valid';
    }
    return null;
  }

  static String? validatePassword(String? value) {
    if (value == null || value.isEmpty) {
      return 'Password tidak boleh kosong';
    }
    if (value.length < 6) {
      return 'Password minimal 6 karakter';
    }
    return null;
  }

  static String? validateConfirmPassword(
    String? password,
    String? confirmPassword,
  ) {
    if (confirmPassword == null || confirmPassword.isEmpty) {
      return 'Konfirmasi password tidak boleh kosong';
    }
    if (password != confirmPassword) {
      return 'Konfirmasi password tidak cocok';
    }
    return null;
  }

  static String? validatePhone(String? value) {
    if (value == null || value.trim().isEmpty) {
      return 'Nomor telepon tidak boleh kosong';
    }
    var clean = value.trim().replaceAll(RegExp(r'[\s\-\(\)]'), '');
    if (clean.startsWith('+62')) {
      clean = '0${clean.substring(3)}';
    } else if (clean.startsWith('62') && clean.length >= 11) {
      clean = '0${clean.substring(2)}';
    }
    if (!RegExp(r'^08[0-9]{8,12}$').hasMatch(clean)) {
      return 'Nomor telepon harus diawali 08 atau +628 (10-14 digit)';
    }
    return null;
  }
}
