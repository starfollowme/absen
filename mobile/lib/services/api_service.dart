import 'dart:async';
import 'dart:convert';
import 'dart:io';

import 'package:flutter/foundation.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:http/http.dart' as http;
import 'package:shared_preferences/shared_preferences.dart';

import '../config/api_config.dart';

/// Persistence contract for auth bearer tokens (injectable for unit testing).
abstract class TokenStore {
  Future<String?> readToken();
  Future<void> writeToken(String token);
  Future<void> deleteToken();
}

/// Hardware/OS-backed secure token storage with transparent migration from
/// legacy plain SharedPreferences `'auth_token'`.
class SecureTokenStore implements TokenStore {
  static const String _tokenKey = 'auth_token';
  final FlutterSecureStorage _storage;

  SecureTokenStore({FlutterSecureStorage? storage})
      : _storage = storage ??
            const FlutterSecureStorage(
              aOptions: AndroidOptions(encryptedSharedPreferences: true),
            );

  @override
  Future<String?> readToken() async {
    try {
      final secureToken = await _storage.read(key: _tokenKey);
      if (secureToken != null && secureToken.isNotEmpty) {
        return secureToken;
      }
    } catch (_) {
      // Fall back cleanly if platform secure storage channel is unavailable.
    }

    final prefs = await SharedPreferences.getInstance();
    final legacyToken = prefs.getString(_tokenKey);
    if (legacyToken != null && legacyToken.isNotEmpty) {
      try {
        await _storage.write(key: _tokenKey, value: legacyToken);
        await prefs.remove(_tokenKey);
      } catch (_) {}
      return legacyToken;
    }
    return null;
  }

  @override
  Future<void> writeToken(String token) async {
    try {
      await _storage.write(key: _tokenKey, value: token);
      final prefs = await SharedPreferences.getInstance();
      await prefs.remove(_tokenKey);
      return;
    } catch (_) {
      final prefs = await SharedPreferences.getInstance();
      await prefs.setString(_tokenKey, token);
    }
  }

  @override
  Future<void> deleteToken() async {
    try {
      await _storage.delete(key: _tokenKey);
    } catch (_) {}
    final prefs = await SharedPreferences.getInstance();
    await prefs.remove(_tokenKey);
  }
}

/// Test double keeping bearer token purely in memory.
class InMemoryTokenStore implements TokenStore {
  String? _token;

  @override
  Future<String?> readToken() async => _token;

  @override
  Future<void> writeToken(String token) async {
    _token = token;
  }

  @override
  Future<void> deleteToken() async {
    _token = null;
  }
}

/// Centralized, role-aware HTTP client aligned with Laravel Sanctum endpoints.
class ApiService {
  static final ApiService _instance = ApiService._internal();
  factory ApiService() => _instance;

  ApiService._internal()
      : _client = http.Client(),
        _ownsClient = false,
        _tokenStore = SecureTokenStore();

  @visibleForTesting
  ApiService.testable({
    required http.Client client,
    required TokenStore tokenStore,
    this.onUnauthorized,
  })  : _client = client,
        _ownsClient = false,
        _tokenStore = tokenStore;

  http.Client _client;
  final bool _ownsClient;
  final TokenStore _tokenStore;

  VoidCallback? onUnauthorized;

  static const _sessionPrefKeys = <String>[
    'user_type',
    'user_id',
    'user_name',
    'user_nip',
    'user_nis',
    'user_email',
    'walikelas_kelas_id',
    'walikelas_kelas_nama',
  ];

  void _log(String message) {
    if (ApiConfig.enableDebugLogs) {
      debugPrint(message);
    }
  }

  String _maskToken(String token) {
    if (token.length <= 8) return '***';
    return '${token.substring(0, 6)}...${token.substring(token.length - 4)}';
  }

  Future<void> init() async {
    await ApiConfig.loadSavedBaseUrl();
  }

  @visibleForTesting
  void replaceClientForTesting(http.Client client) {
    if (_ownsClient) {
      _client.close();
    }
    _client = client;
  }

  Uri _buildUri(String endpoint, [Map<String, dynamic>? queryParams]) {
    final normalizedEndpoint =
        endpoint.startsWith('/') ? endpoint : '/$endpoint';
    final uri = Uri.parse('${ApiConfig.baseUrl}$normalizedEndpoint');
    if (queryParams == null || queryParams.isEmpty) {
      return uri;
    }

    final qp = <String, String>{};
    queryParams.forEach((key, value) {
      if (value != null && value.toString().trim().isNotEmpty) {
        qp[key] = value.toString();
      }
    });
    return uri.replace(queryParameters: qp.isEmpty ? null : qp);
  }

  Future<String?> getToken() => _tokenStore.readToken();

  Future<void> setToken(String token) async {
    await _tokenStore.writeToken(token);
    _log('Saved auth token (${_maskToken(token)})');
  }

  Future<void> clearToken() async {
    await clearSession();
  }

  Future<void> clearSession() async {
    await _tokenStore.deleteToken();
    final prefs = await SharedPreferences.getInstance();
    for (final key in _sessionPrefKeys) {
      await prefs.remove(key);
    }
  }

  Future<String?> getUserType() async {
    final prefs = await SharedPreferences.getInstance();
    return prefs.getString('user_type');
  }

  Future<Map<String, String?>> getStoredProfileSummary() async {
    final prefs = await SharedPreferences.getInstance();
    return {
      'user_type': prefs.getString('user_type'),
      'user_id': prefs.getInt('user_id')?.toString(),
      'user_name': prefs.getString('user_name'),
      'user_nip': prefs.getString('user_nip'),
      'user_nis': prefs.getString('user_nis'),
      'user_email': prefs.getString('user_email'),
      'kelas_id': prefs.getInt('walikelas_kelas_id')?.toString(),
      'kelas_nama': prefs.getString('walikelas_kelas_nama'),
    };
  }

  Future<Map<String, String>> _getHeaders({bool requireAuth = true}) async {
    final headers = <String, String>{
      'Content-Type': 'application/json',
      'Accept': 'application/json',
      ...ApiConfig.imageHeaders,
    };

    if (requireAuth) {
      final token = await getToken();
      if (token != null && token.isNotEmpty) {
        headers['Authorization'] = 'Bearer $token';
      }
    }
    return headers;
  }

  Future<Map<String, dynamic>> _handleResponse(
    http.Response response, {
    bool handleUnauthorized = true,
  }) async {
    final statusCode = response.statusCode;
    final body = response.body.trim();

    Map<String, dynamic> decoded = {};
    if (body.isNotEmpty) {
      try {
        final raw = jsonDecode(body);
        if (raw is Map<String, dynamic>) {
          decoded = Map<String, dynamic>.from(raw);
        } else {
          decoded = {'data': raw};
        }
      } catch (_) {
        return {
          'success': false,
          'status_code': statusCode,
          'message': 'Respons server tidak valid (HTTP $statusCode)',
        };
      }
    }

    if (statusCode == 401 && handleUnauthorized) {
      await clearSession();
      onUnauthorized?.call();
    }

    if (statusCode >= 200 && statusCode < 300) {
      if (!decoded.containsKey('success')) {
        decoded['success'] = decoded['status'] == true || true;
      }
      decoded['status_code'] = statusCode;
      return decoded;
    }

    final validationErrors = decoded['errors'];
    String errorMessage = decoded['message']?.toString() ??
        'Terjadi kesalahan server (HTTP $statusCode)';
    if (validationErrors is Map && validationErrors.isNotEmpty) {
      final firstList = validationErrors.values.first;
      if (firstList is List && firstList.isNotEmpty) {
        errorMessage = firstList.first.toString();
      }
    }

    return {
      ...decoded,
      'success': false,
      'status_code': statusCode,
      'message': errorMessage,
    };
  }

  Future<Map<String, dynamic>> _get(
    String endpoint, {
    Map<String, dynamic>? queryParams,
    bool requireAuth = true,
  }) async {
    try {
      final uri = _buildUri(endpoint, queryParams);
      final headers = await _getHeaders(requireAuth: requireAuth);
      final response =
          await _client.get(uri, headers: headers).timeout(ApiConfig.timeout);
      return await _handleResponse(response, handleUnauthorized: requireAuth);
    } on TimeoutException {
      return {
        'success': false,
        'message': 'Waktu koneksi habis. Pastikan server aktif dan terjangkau.',
      };
    } on SocketException {
      return {
        'success': false,
        'message': 'Gagal terhubung ke server. Periksa koneksi jaringan Anda.',
      };
    } catch (e) {
      return {
        'success': false,
        'message': 'Kesalahan jaringan: $e',
      };
    }
  }

  Future<Map<String, dynamic>> _post(
    String endpoint, {
    Map<String, dynamic>? body,
    bool requireAuth = true,
  }) async {
    try {
      final uri = _buildUri(endpoint);
      final headers = await _getHeaders(requireAuth: requireAuth);
      final response = await _client
          .post(uri, headers: headers, body: jsonEncode(body ?? {}))
          .timeout(ApiConfig.timeout);
      return await _handleResponse(response, handleUnauthorized: requireAuth);
    } on TimeoutException {
      return {
        'success': false,
        'message': 'Waktu koneksi habis. Pastikan server aktif dan terjangkau.',
      };
    } on SocketException {
      return {
        'success': false,
        'message': 'Gagal terhubung ke server. Periksa koneksi jaringan Anda.',
      };
    } catch (e) {
      return {
        'success': false,
        'message': 'Kesalahan jaringan: $e',
      };
    }
  }

  Future<Map<String, dynamic>> _put(
    String endpoint, {
    Map<String, dynamic>? body,
    bool requireAuth = true,
  }) async {
    try {
      final uri = _buildUri(endpoint);
      final headers = await _getHeaders(requireAuth: requireAuth);
      final response = await _client
          .put(uri, headers: headers, body: jsonEncode(body ?? {}))
          .timeout(ApiConfig.timeout);
      return await _handleResponse(response, handleUnauthorized: requireAuth);
    } on TimeoutException {
      return {
        'success': false,
        'message': 'Waktu koneksi habis. Pastikan server aktif dan terjangkau.',
      };
    } on SocketException {
      return {
        'success': false,
        'message': 'Gagal terhubung ke server. Periksa koneksi jaringan Anda.',
      };
    } catch (e) {
      return {
        'success': false,
        'message': 'Kesalahan jaringan: $e',
      };
    }
  }

  Future<void> _persistLoginSession({
    required String token,
    required String fallbackRole,
    required Map<String, dynamic> response,
  }) async {
    await setToken(token);
    final prefs = await SharedPreferences.getInstance();

    final rawUser = response['user'] ?? response['murid'];
    final rawRole =
        (response['user_type'] ?? response['role'] ?? (rawUser is Map ? rawUser['role'] : null) ?? fallbackRole)
            .toString()
            .toLowerCase();

    final normalizedType = rawRole == 'siswa' ? 'murid' : rawRole;
    await prefs.setString('user_type', normalizedType);

    if (rawUser is Map) {
      final id = rawUser['id'];
      if (id is int) {
        await prefs.setInt('user_id', id);
      } else if (id != null && int.tryParse(id.toString()) != null) {
        await prefs.setInt('user_id', int.parse(id.toString()));
      }

      final name = (rawUser['nama'] ?? rawUser['name'])?.toString();
      if (name != null && name.isNotEmpty) {
        await prefs.setString('user_name', name);
      }

      final nip = rawUser['nip']?.toString();
      if (nip != null && nip.isNotEmpty) {
        await prefs.setString('user_nip', nip);
      }

      final nis = rawUser['nis']?.toString();
      if (nis != null && nis.isNotEmpty) {
        await prefs.setString('user_nis', nis);
      } else if (normalizedType == 'murid' && nip != null && nip.isNotEmpty) {
        await prefs.setString('user_nis', nip);
      }

      final email = rawUser['email']?.toString();
      if (email != null && email.isNotEmpty) {
        await prefs.setString('user_email', email);
      }

      if (rawUser['kelas'] is Map) {
        final kelas = rawUser['kelas'] as Map;
        if (kelas['id'] is int) {
          await prefs.setInt('walikelas_kelas_id', kelas['id'] as int);
        }
        if (kelas['nama_kelas'] != null) {
          await prefs.setString(
            'walikelas_kelas_nama',
            kelas['nama_kelas'].toString(),
          );
        }
      }
    }
  }

  // ==================== AUTH ENDPOINTS ====================

  Future<Map<String, dynamic>> login(String identifier, String password) async {
    final response = await _post(
      '/auth/login',
      body: {'nip': identifier.trim(), 'password': password},
      requireAuth: false,
    );
    if (response['success'] == true && response['token'] != null) {
      await _persistLoginSession(
        token: response['token'].toString(),
        fallbackRole: 'guru',
        response: response,
      );
    }
    return response;
  }

  Future<Map<String, dynamic>> muridLogin(String nis, String password) async {
    final response = await _post(
      '/murid/login',
      body: {'nis': nis.trim(), 'password': password},
      requireAuth: false,
    );
    if (response['success'] == true && response['token'] != null) {
      await _persistLoginSession(
        token: response['token'].toString(),
        fallbackRole: 'murid',
        response: response,
      );
    }
    return response;
  }

  Future<Map<String, dynamic>> walikelasLogin({
    required String nip,
    required String password,
    String? email,
  }) async {
    final payload = <String, dynamic>{
      'nip': nip.trim(),
      'password': password,
    };
    if (email != null && email.trim().isNotEmpty) {
      payload['email'] = email.trim();
    }

    final response = await _post(
      '/walikelas/login',
      body: payload,
      requireAuth: false,
    );
    if (response['success'] == true && response['token'] != null) {
      await _persistLoginSession(
        token: response['token'].toString(),
        fallbackRole: 'walikelas',
        response: response,
      );
    }
    return response;
  }

  /// Logs out using the endpoint matching the active role, and ALWAYS clears session.
  Future<Map<String, dynamic>> logout() async {
    final userType = (await getUserType())?.toLowerCase();
    final endpoint = switch (userType) {
      'murid' || 'siswa' => '/murid/logout',
      'walikelas' => '/walikelas/logout',
      _ => '/auth/logout',
    };

    try {
      return await _post(endpoint);
    } finally {
      await clearSession();
    }
  }

  Future<Map<String, dynamic>> muridLogout() async {
    try {
      return await _post('/murid/logout');
    } finally {
      await clearSession();
    }
  }

  Future<Map<String, dynamic>> walikelasLogout() async {
    try {
      return await _post('/walikelas/logout');
    } finally {
      await clearSession();
    }
  }

  Future<Map<String, dynamic>> getCurrentUser() async {
    final userType = (await getUserType())?.toLowerCase();
    final endpoint = switch (userType) {
      'murid' || 'siswa' => '/murid/me',
      'walikelas' => '/walikelas/user',
      _ => '/auth/user',
    };
    return _get(endpoint);
  }

  Future<Map<String, dynamic>> changePassword({
    required String currentPassword,
    required String newPassword,
    required String newPasswordConfirmation,
  }) async {
    final userType = (await getUserType())?.toLowerCase();
    final endpoint = switch (userType) {
      'murid' || 'siswa' => '/murid/change-password',
      'walikelas' => '/walikelas/change-password',
      _ => '/auth/change-password',
    };

    return _put(
      endpoint,
      body: {
        'current_password': currentPassword,
        'new_password': newPassword,
        'new_password_confirmation': newPasswordConfirmation,
      },
    );
  }

  // ==================== MURID ENDPOINTS ====================

  Future<Map<String, dynamic>> getMuridProfile() => _get('/murid/me');

  Future<Map<String, dynamic>> getMuridTodayStatus() =>
      _get('/murid/today-status');

  Future<Map<String, dynamic>> getMuridRiwayat({
    int? bulan,
    int? tahun,
    String? tanggal,
    int page = 1,
    int perPage = 15,
  }) async {
    return _get(
      '/murid/riwayat',
      queryParams: {
        'page': page,
        'per_page': perPage,
        if (bulan != null) 'bulan': bulan,
        if (tahun != null) 'tahun': tahun,
        if (tanggal != null) 'tanggal': tanggal,
      },
    );
  }

  Future<Map<String, dynamic>> uploadBuktiIzinSakit({
    required String jenis,
    String? keterangan,
    required String filePath,
  }) async {
    try {
      final token = await getToken();
      if (token == null || token.isEmpty) {
        return {
          'success': false,
          'status_code': 401,
          'message': 'Sesi login tidak ditemukan. Silakan login kembali.',
        };
      }

      final uri = _buildUri('/murid/absensi/upload-bukti');
      final request = http.MultipartRequest('POST', uri);
      request.headers.addAll({
        'Accept': 'application/json',
        'Authorization': 'Bearer $token',
        ...ApiConfig.imageHeaders,
      });

      request.fields['jenis'] = jenis;
      if (keterangan != null && keterangan.trim().isNotEmpty) {
        request.fields['keterangan'] = keterangan.trim();
      }

      final filename = filePath.split(RegExp(r'[/\\]')).last;
      request.files.add(
        await http.MultipartFile.fromPath(
          'foto',
          filePath,
          filename: filename.isEmpty ? 'bukti.jpg' : filename,
        ),
      );

      final streamed = await _client.send(request).timeout(ApiConfig.timeout);
      final response = await http.Response.fromStream(streamed);
      return await _handleResponse(response);
    } on TimeoutException {
      return {
        'success': false,
        'message': 'Upload melebihi batas waktu. Coba gunakan ukuran foto lebih kecil.',
      };
    } on SocketException {
      return {
        'success': false,
        'message': 'Koneksi terputus saat mengunggah bukti.',
      };
    } catch (e) {
      return {
        'success': false,
        'message': 'Gagal mengunggah bukti: $e',
      };
    }
  }

  // ==================== GURU & KELAS ENDPOINTS ====================

  Future<Map<String, dynamic>> getClasses() => _get('/kelas');

  Future<Map<String, dynamic>> getGuruMapelClasses() => _get('/guru/kelas-saya');

  Future<Map<String, dynamic>> getAbsensiByClass(
    int classId, {
    String? tanggal,
  }) {
    return _get(
      '/absensi/kelas/$classId',
      queryParams: {if (tanggal != null) 'tanggal': tanggal},
    );
  }

  Future<Map<String, dynamic>> getAbsensiByKelas(
    int classId, {
    String? tanggal,
  }) =>
      getAbsensiByClass(classId, tanggal: tanggal);

  Future<Map<String, dynamic>> scanQrCode(String qrCode) {
    final trimmed = qrCode.trim();
    return _post(
      '/absensi/scan',
      body: {'nis': trimmed, 'code': trimmed},
    );
  }

  Future<Map<String, dynamic>> absensiManual({
    required int muridId,
    required String status,
    String? keterangan,
  }) {
    return _post(
      '/absensi/manual',
      body: {
        'murid_id': muridId,
        'status': status,
        if (keterangan != null && keterangan.trim().isNotEmpty)
          'keterangan': keterangan.trim(),
      },
    );
  }

  Future<Map<String, dynamic>> updateAbsensi(
    int idAbsensi,
    Map<String, dynamic> data,
  ) =>
      _put('/absensi/$idAbsensi', body: data);

  Future<Map<String, dynamic>> getAttendanceDetail(int idAbsensi) =>
      _get('/absensi/detail/$idAbsensi');

  Future<Map<String, dynamic>> getAttendanceStats({
    String? tanggal,
    int? month,
    int? year,
  }) {
    return _get(
      '/absensi/stats',
      queryParams: {
        if (tanggal != null) 'tanggal': tanggal,
        if (month != null) 'bulan': month,
        if (year != null) 'tahun': year,
      },
    );
  }

  // ==================== WALIKELAS ENDPOINTS ====================

  Future<Map<String, dynamic>> getWalikelasUser() => _get('/walikelas/user');

  Future<Map<String, dynamic>> getWalikelasStudents() =>
      _get('/walikelas/students');

  Future<Map<String, dynamic>> getWalikelasDailyAttendance({String? tanggal}) {
    return _get(
      '/walikelas/attendance/daily',
      queryParams: {if (tanggal != null) 'tanggal': tanggal},
    );
  }

  Future<Map<String, dynamic>> getWalikelasAttendanceHistory({
    int? month,
    int? year,
    int? muridId,
    String? status,
    int page = 1,
    int perPage = 20,
  }) {
    return _get(
      '/walikelas/attendance/history',
      queryParams: {
        'page': page,
        'per_page': perPage,
        if (month != null) 'bulan': month,
        if (year != null) 'tahun': year,
        if (muridId != null) 'murid_id': muridId,
        if (status != null) 'status': status,
      },
    );
  }

  Future<Map<String, dynamic>> getWalikelasMonthlyStats({
    int? month,
    int? year,
  }) {
    return _get(
      '/walikelas/stats/monthly',
      queryParams: {
        if (month != null) 'bulan': month,
        if (year != null) 'tahun': year,
      },
    );
  }

  Future<Map<String, dynamic>> getWalikelasDocuments({
    String? status,
    String? tanggal,
    int page = 1,
    int perPage = 20,
  }) {
    return _get(
      '/walikelas/documents',
      queryParams: {
        'page': page,
        'per_page': perPage,
        if (status != null) 'status': status,
        if (tanggal != null) 'tanggal': tanggal,
      },
    );
  }

  // ==================== SERVER CONNECTION & IMAGE CHECKS ====================

  Future<Map<String, dynamic>> testConnection() =>
      _get('/ping', requireAuth: false);

  /// Validates and saves a new server/ngrok URL using public `GET /ping`.
  Future<bool> validateAndSaveServerUrl(String suggestedUrl) async {
    try {
      final pair = ApiConfig.normalizeBaseUrls(suggestedUrl);
      final pingUri = Uri.parse('${pair.baseUrl}/ping');
      final response = await _client
          .get(
            pingUri,
            headers: {
              'Accept': 'application/json',
              ...ApiConfig.imageHeaders,
            },
          )
          .timeout(const Duration(seconds: 10));

      if (response.statusCode == 200) {
        await ApiConfig.saveServerUrl(pair.imageBaseUrl);
        return true;
      }
      return false;
    } catch (e) {
      _log('Server URL validation failed: $e');
      return false;
    }
  }

  /// Backward-compatible alias for [validateAndSaveServerUrl].
  Future<bool> discoverNgrokUrl(String suggestedUrl) =>
      validateAndSaveServerUrl(suggestedUrl);

  /// Probes an image URL cleanly using the shared HTTP client.
  Future<bool> checkImageUrl(String imageUrl) async {
    try {
      final normalizedUrl = ApiConfig.getImageUrl(imageUrl);
      if (normalizedUrl.isEmpty) return false;
      final response = await _client
          .head(Uri.parse(normalizedUrl), headers: ApiConfig.imageHeaders)
          .timeout(const Duration(seconds: 8));
      return response.statusCode == 200;
    } catch (_) {
      return false;
    }
  }
}
