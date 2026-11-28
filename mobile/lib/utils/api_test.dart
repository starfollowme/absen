import 'package:flutter/foundation.dart';
import '../config/api_config.dart';
import '../services/api_service.dart';

/// Optional developer diagnostic helper (never bypasses auth on public startup).
class ApiTest {
  static Future<void> printDebugInfo() async {
    if (!ApiConfig.enableDebugLogs) return;
    debugPrint('API Config -> baseUrl=${ApiConfig.baseUrl}, imageBase=${ApiConfig.imageBaseUrl}');
  }

  static Future<void> runApiDiagnostics() async {
    if (!ApiConfig.enableDebugLogs) return;
    final apiService = ApiService();
    final pingResult = await apiService.testConnection();
    debugPrint('Ping check: ${pingResult['success']} (${pingResult['message']})');
    final token = await apiService.getToken();
    if (token != null && token.isNotEmpty) {
      final me = await apiService.getCurrentUser();
      debugPrint('Authenticated profile check: ${me['success']}');
    }
  }
}
