class ApiConfig {
  // API URL Configuration
  static const String emulatorUrl = 'http://10.0.2.2:8000/api';
  static const String localhostUrl = 'http://localhost:8000/api';

  // Default values for URLs
  static const String _defaultDeviceUrl = 'https://raguel-unwitched-linearly.ngrok-free.dev/api';
  static const String _defaultDeviceImageUrl = 'https://raguel-unwitched-linearly.ngrok-free.dev';
  // Dynamic URLs that can be updated at runtime
  static String _deviceUrl = _defaultDeviceUrl;
  static String _deviceImageUrl = _defaultDeviceImageUrl;

  // Getter for deviceUrl
  static String get deviceUrl => _deviceUrl;

  // Getter for deviceImageUrl
  static String get deviceImageUrl => _deviceImageUrl;

  // Method to update ngrok URLs
  static void updateNgrokUrl(String newUrl) {
    if (newUrl.isEmpty) return;

    // Format URL properly
    if (newUrl.endsWith('/'))
      newUrl = newUrl.substring(0, newUrl.length - 1);

    if (!newUrl.startsWith('http://') && !newUrl.startsWith('https://'))
      newUrl = 'https://$newUrl';

    _deviceUrl = '$newUrl/api';
    _deviceImageUrl = newUrl;

    if (enableDebugLogs) {
      print('🔗 Updated ngrok URLs:');
      print('🔗 API URL: $_deviceUrl');
      print('🔗 Image URL: $_deviceImageUrl');
    }
  }

  // Gunakan deviceUrl untuk mobile dengan ngrok
  static String get baseUrl => _deviceUrl;

  // Image base URLs (without /api path for direct file access)
  static const String emulatorImageUrl = 'http://10.0.2.2:8000';
  static const String localhostImageUrl = 'http://localhost:8000';

  // Use consistent image URL with current API config
  static String get imageBaseUrl => _deviceImageUrl;

  // Timeout configuration
  static const int timeoutDuration = 30;

  // Debug configuration
  static const bool enableDebugLogs = true;

  // Retry configuration
  static const int maxRetries = 3;
  static const int retryDelay = 2000; // 2 seconds

  // Connection test endpoints
  static const String testEndpoint = '/ping';
  static const String userEndpoint = '/user';

  // Absensi endpoints
  static const String absensiEndpoint = '/absensi';
  static const String scanEndpoint = '/scan';

  /// Constructs a proper image URL for uploaded files
  /// Handles both relative and absolute URLs
  static String getImageUrl(String? imagePath) {
    if (imagePath == null || imagePath.isEmpty) {
      return '';
    }

    // Debug logging
    if (enableDebugLogs) {
      print('🖼️ Original image path: $imagePath');
    }

    // If already a complete URL, check if it's using an outdated ngrok domain
    if (imagePath.startsWith('http://') || imagePath.startsWith('https://')) {
      try {
        final imageUri = Uri.parse(imagePath);
        final currentUri = Uri.parse(_deviceImageUrl);

        // If this is an ngrok URL but using a different domain than our current config
        if (imageUri.host.contains('ngrok-free.app') &&
            imageUri.host != currentUri.host) {

          // Extract the path part and reconstruct with current ngrok domain
          final path = imageUri.path;
          final newUrl = '$_deviceImageUrl$path';

          if (enableDebugLogs) {
            print('🖼️ Updating ngrok domain in URL:');
            print('🖼️ Old: $imagePath');
            print('🖼️ New: $newUrl');
          }

          return newUrl;
        }
      } catch (e) {
        // If parsing fails, continue with normal processing
        if (enableDebugLogs) {
          print('🖼️ Error parsing URL: $e');
        }
      }

      if (enableDebugLogs) {
        print('🖼️ Already complete URL (unchanged): $imagePath');
      }
      return imagePath;
    }

    // Try to extract the filename and path after /upload/bukti/
    String normalizedPath;
    if (imagePath.contains('upload/bukti/')) {
      // Extract just the filename portion for consistency
      final regex = RegExp(r'upload/bukti/([^/\\]+)');
      final match = regex.firstMatch(imagePath);
      if (match != null && match.group(1) != null) {
        normalizedPath = 'upload/bukti/${match.group(1)}';
      } else {
        normalizedPath = imagePath.startsWith('/') ? imagePath.substring(1) : imagePath;
      }
    } else {
      // Remove leading slash if present
      normalizedPath = imagePath.startsWith('/') ? imagePath.substring(1) : imagePath;
    }

    // Ensure the base URL doesn't end with a slash and normalized path doesn't start with one
    // to avoid double slashes in the final URL
    String baseUrl = imageBaseUrl;
    if (baseUrl.endsWith('/')) {
      baseUrl = baseUrl.substring(0, baseUrl.length - 1);
    }
    if (normalizedPath.startsWith('/')) {
      normalizedPath = normalizedPath.substring(1);
    }

    // Construct full URL using image base URL
    final fullUrl = '$baseUrl/$normalizedPath';

    if (enableDebugLogs) {
      print('🖼️ Normalized path: $normalizedPath');
      print('🖼️ Constructed URL: $fullUrl');
      print('🖼️ Using base URL: $baseUrl');
    }

    return fullUrl;
  }
}
