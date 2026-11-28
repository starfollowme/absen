import 'package:flutter/foundation.dart';
import 'package:shared_preferences/shared_preferences.dart';

/// Normalized API and asset origin pair derived from user server configuration.
class ServerUrlPair {
  final String baseUrl;
  final String imageBaseUrl;

  const ServerUrlPair({
    required this.baseUrl,
    required this.imageBaseUrl,
  });
}

/// Centralized, persistent server URL configuration for API and media assets.
class ApiConfig {
  static const String serverBaseUrlPrefKey = 'server_base_url';
  static const String legacyNgrokPrefKey = 'ngrok_url';

  static const String emulatorUrl = 'http://10.0.2.2:8000/api';
  static const String emulatorImageUrl = 'http://10.0.2.2:8000';
  static const String localhostUrl = 'http://localhost:8000/api';
  static const String localhostImageUrl = 'http://localhost:8000';

  static const String defaultBaseUrl = emulatorUrl;
  static const String defaultImageBaseUrl = emulatorImageUrl;

  static String _baseUrl = defaultBaseUrl;
  static String _imageBaseUrl = defaultImageBaseUrl;

  static const Duration timeout = Duration(seconds: 30);
  static const bool enableDebugLogs = kDebugMode;

  static const Map<String, String> imageHeaders = {
    'ngrok-skip-browser-warning': 'true',
    'User-Agent': 'eAbsen-Mobile/1.0',
  };

  static String get baseUrl => _baseUrl;
  static String get imageBaseUrl => _imageBaseUrl;

  static final RegExp _ipv4HostPattern =
      RegExp(r'^\d{1,3}(\.\d{1,3}){3}(:\d+)?$');
  static final RegExp _localHostPattern =
      RegExp(r'^(localhost|127\.0\.0\.1|10\.0\.2\.2)(:\d+)?$');

  /// Normalizes a domain, LAN IP:port, or full URL into `{baseUrl, imageBaseUrl}`.
  static ServerUrlPair normalizeBaseUrls(String rawInput) {
    final trimmed = rawInput.trim();
    if (trimmed.isEmpty) {
      throw ArgumentError('Server URL cannot be empty');
    }

    var candidate = trimmed;
    if (!candidate.startsWith('http://') && !candidate.startsWith('https://')) {
      final hostSegment = candidate.split('/').first.toLowerCase();
      final isLocal = _localHostPattern.hasMatch(hostSegment) ||
          _ipv4HostPattern.hasMatch(hostSegment);
      candidate = '${isLocal ? 'http' : 'https'}://$candidate';
    }

    final uri = Uri.tryParse(candidate);
    if (uri == null || uri.host.isEmpty) {
      throw ArgumentError('Invalid server URL: $rawInput');
    }

    var path = uri.path.replaceAll(RegExp(r'/+$'), '');
    if (path == '/api') {
      path = '';
    } else if (path.endsWith('/api')) {
      path = path.substring(0, path.length - 4);
    }

    final portPart = uri.hasPort ? ':${uri.port}' : '';
    final normalizedImageBase = '${uri.scheme}://${uri.host}$portPart$path';
    return ServerUrlPair(
      baseUrl: '$normalizedImageBase/api',
      imageBaseUrl: normalizedImageBase,
    );
  }

  /// Updates the active API & asset URLs in memory from any domain or URL.
  static void updateNgrokUrl(String newUrl) {
    final pair = normalizeBaseUrls(newUrl);
    _baseUrl = pair.baseUrl;
    _imageBaseUrl = pair.imageBaseUrl;
    if (enableDebugLogs) {
      debugPrint('Updated server URLs -> API: $_baseUrl, Media: $_imageBaseUrl');
    }
  }

  /// Semantic alias for [updateNgrokUrl].
  static void updateServerUrl(String newUrl) => updateNgrokUrl(newUrl);

  /// Loads any persisted server URL from [SharedPreferences] (migrating legacy key).
  static Future<void> loadSavedBaseUrl([SharedPreferences? prefs]) async {
    final store = prefs ?? await SharedPreferences.getInstance();
    final savedPrimary = store.getString(serverBaseUrlPrefKey)?.trim();
    final savedLegacy = store.getString(legacyNgrokPrefKey)?.trim();
    final candidate =
        (savedPrimary != null && savedPrimary.isNotEmpty) ? savedPrimary : savedLegacy;

    if (candidate == null || candidate.isEmpty) {
      return;
    }

    try {
      final pair = normalizeBaseUrls(candidate);
      _baseUrl = pair.baseUrl;
      _imageBaseUrl = pair.imageBaseUrl;
      if (savedPrimary == null || savedPrimary.isEmpty) {
        await store.setString(serverBaseUrlPrefKey, pair.imageBaseUrl);
      }
    } catch (_) {
      // Ignore malformed stored URL so app falls back safely to defaults.
    }
  }

  /// Validates, activates, and persists the configured server URL.
  static Future<void> saveServerUrl(
    String rawUrl, [
    SharedPreferences? prefs,
  ]) async {
    final pair = normalizeBaseUrls(rawUrl);
    _baseUrl = pair.baseUrl;
    _imageBaseUrl = pair.imageBaseUrl;

    final store = prefs ?? await SharedPreferences.getInstance();
    await store.setString(serverBaseUrlPrefKey, pair.imageBaseUrl);
    await store.setString(legacyNgrokPrefKey, pair.imageBaseUrl);
  }

  /// Resets active configuration back to default base URLs.
  static Future<void> resetToDefault({
    bool clearStorage = false,
    SharedPreferences? prefs,
  }) async {
    _baseUrl = defaultBaseUrl;
    _imageBaseUrl = defaultImageBaseUrl;
    if (clearStorage) {
      final store = prefs ?? await SharedPreferences.getInstance();
      await store.remove(serverBaseUrlPrefKey);
      await store.remove(legacyNgrokPrefKey);
    }
  }

  /// Rewrites relative, localhost, emulator, and stale tunnel URLs to current host.
  static String getImageUrl(String? rawPath) {
    if (rawPath == null) return '';
    final path = rawPath.trim();
    if (path.isEmpty || path.toLowerCase() == 'null') return '';
    if (path.startsWith('assets/')) return path;

    if (path.startsWith('http://') || path.startsWith('https://')) {
      final uri = Uri.tryParse(path);
      if (uri == null) return path;

      final host = uri.host.toLowerCase();
      final isVolatileHost = host == 'localhost' ||
          host == '127.0.0.1' ||
          host == '10.0.2.2' ||
          host.contains('ngrok');

      if (!isVolatileHost) {
        return path;
      }

      final current = Uri.parse(_imageBaseUrl);
      final rebuilt = Uri(
        scheme: current.scheme,
        host: current.host,
        port: current.hasPort ? current.port : null,
        path: uri.path,
        query: uri.hasQuery ? uri.query : null,
      );
      return rebuilt.toString();
    }

    final cleanRelative = path.replaceFirst(RegExp(r'^/+'), '');
    return '$_imageBaseUrl/$cleanRelative';
  }
}
