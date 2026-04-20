import 'dart:convert';
import 'dart:io';
import 'dart:async';
import 'package:http/http.dart' as http;
import 'package:shared_preferences/shared_preferences.dart';
import '../config/api_config.dart';
import '../utils/error_handler.dart';
import 'package:path/path.dart' as path;

class ApiService {
  static final ApiService _instance = ApiService._internal();

  factory ApiService() {
    return _instance;
  }

  ApiService._internal();

  static const _tokenKey = 'auth_token';
  static const _userTypeKey = 'user_type'; // 'guru' or 'murid'

  // ===========================================================================
  // TOKEN MANAGEMENT
  // ===========================================================================

  Future<String?> getToken() async {
    final prefs = await SharedPreferences.getInstance();
    return prefs.getString(_tokenKey);
  }

  Uri _buildUrl(String endpoint) {
    try {
      final normalized = endpoint.startsWith('/') ? endpoint : '/$endpoint';
      final base = ApiConfig.baseUrl.endsWith('/')
          ? ApiConfig.baseUrl.substring(0, ApiConfig.baseUrl.length - 1)
          : ApiConfig.baseUrl;
      final uri = Uri.parse('$base$normalized');
      final qp = Map<String, String>.from(uri.queryParameters);
      qp['ngrok-skip-browser-warning'] = 'true';
      return uri.replace(queryParameters: qp);
    } catch (e) {
      print('Error building URL for endpoint $endpoint: $e');
      // Fallback to a basic URL construction
      final baseUrl = ApiConfig.baseUrl.endsWith('/')
          ? ApiConfig.baseUrl.substring(0, ApiConfig.baseUrl.length - 1)
          : ApiConfig.baseUrl;
      final normalizedEndpoint =
          endpoint.startsWith('/') ? endpoint : '/$endpoint';
      return Uri.parse('$baseUrl$normalizedEndpoint');
    }
  }

  Future<void> _saveToken(String token) async {
    final prefs = await SharedPreferences.getInstance();
    await prefs.setString(_tokenKey, token);
    print('Token saved to SharedPreferences: ${token.substring(0, 20)}...');
  }

  Future<void> saveToken(String token) async {
    await _saveToken(token);
    // Verify token was saved
    final savedToken = await getToken();
    print(
        'Token verification - saved: ${savedToken?.substring(0, 20) ?? 'null'}...');
  }

  Future<void> clearToken() async {
    final prefs = await SharedPreferences.getInstance();
    await prefs.remove(_tokenKey);
    await prefs.remove(_userTypeKey);
  }

  /// Clear all app data including tokens and cache
  Future<void> clearAllData() async {
    final prefs = await SharedPreferences.getInstance();
    await prefs.clear();
    if (ApiConfig.enableDebugLogs) {
      print('🧺 All app data cleared');
    }
  }

  Future<void> saveUserType(String userType) async {
    final prefs = await SharedPreferences.getInstance();
    await prefs.setString(_userTypeKey, userType);
  }

  Future<String?> getUserType() async {
    final prefs = await SharedPreferences.getInstance();
    return prefs.getString(_userTypeKey);
  }

  // ===========================================================================
  // HEADER MANAGEMENT
  // ===========================================================================

  Future<Map<String, String>> _getHeaders() async {
    final token = await getToken();
    final headers = {
      'Content-Type': 'application/json',
      'Accept': 'application/json',
      // Bypass ngrok browser interstitial page
      'ngrok-skip-browser-warning': 'true',
      // Some ngrok setups behave better with a common CLI UA
      'User-Agent': 'curl/8.0'
    };

    if (token != null && token.isNotEmpty) {
      headers['Authorization'] = 'Bearer $token';
      if (ApiConfig.enableDebugLogs) {
        print(
            'Adding Authorization header with token: ${token.substring(0, 20)}...');
      }
    } else {
      if (ApiConfig.enableDebugLogs) {
        print('No token found for Authorization header');
      }
    }

    return headers;
  }

  // ===========================================================================
  // REQUEST HANDLING
  // ===========================================================================

  Future<void> init() async {
    // Initialization code if needed
    return;
  }

  Future<Map<String, dynamic>> _handleRequest(
      Future<http.Response> Function() requestFunction) async {
    int retryCount = 0;
    while (retryCount < ApiConfig.maxRetries) {
      try {
        final response = await requestFunction();
        return _processResponse(response);
      } catch (e) {
        if (e is SocketException ||
            e is HttpException ||
            e is TimeoutException) {
          // Network-related errors, can retry
          retryCount++;
          if (retryCount >= ApiConfig.maxRetries) {
            print('Network error after multiple retries: ${e.toString()}');
            return {
              'success': false,
              'message':
                  'Gagal terhubung ke server. Periksa koneksi internet Anda.',
            };
          }
          await Future.delayed(Duration(milliseconds: ApiConfig.retryDelay));
        } else {
          // Other errors, don't retry
          print('API error: ${e.toString()}');
          return {
            'success': false,
            'message': 'Terjadi kesalahan. Silakan coba lagi nanti.',
          };
        }
      }
    }

    return {
      'success': false,
      'message': 'Failed after multiple retries',
    };
  }

  Map<String, dynamic> _processResponse(http.Response response) {
    bool looksLikeJson = false;

    try {
      if (ApiConfig.enableDebugLogs) {
        print('Response status: ${response.statusCode}');
        print('Response headers: ${response.headers}');
        print(
            'Response body (first 300 chars): ${response.body.substring(0, response.body.length > 300 ? 300 : response.body.length)}');
      }

      // Detect JSON by content-type header or by first non-whitespace character
      final contentType = response.headers['content-type'] ?? '';
      final trimmedBody = response.body.trimLeft();
      looksLikeJson = contentType.contains('application/json') ||
          contentType.contains('json') ||
          (trimmedBody.isNotEmpty &&
              (trimmedBody.startsWith('{') || trimmedBody.startsWith('[')));
    } catch (e) {
      print('Error in _processResponse logging: $e');
    }

    if (looksLikeJson) {
      try {
        final dynamic decoded = json.decode(response.body);
        // Normalize to map
        final Map<String, dynamic> responseData =
            decoded is Map<String, dynamic>
                ? decoded
                : <String, dynamic>{'data': decoded};

        if (ApiConfig.enableDebugLogs) {
          print('Decoded JSON: $responseData');
        }

        if (response.statusCode >= 200 && response.statusCode < 300) {
          // Return the original response data directly for successful requests
          return responseData;
        } else {
          // Include validation errors if present so UI can display them
          return {
            'success': false,
            'message':
                responseData['message'] ?? 'Error: ${response.statusCode}',
            'error': responseData['error'],
            'errors': responseData['errors'] ?? null,
            'statusCode': response.statusCode,
          };
        }
      } catch (e) {
        print('Error parsing JSON response: ${e.toString()}');
        print('Response body: ${response.body}');
        return {
          'success': false,
          'message': 'Gagal memproses respons dari server.',
          'statusCode': response.statusCode,
        };
      }
    } else {
      // Non-JSON response
      String errorMessage = 'Server returned non-JSON response';
      if (response.statusCode >= 500) {
        errorMessage =
            'Server error (${response.statusCode}). Server might be down or undergoing maintenance.';
      } else if (response.statusCode == 404) {
        errorMessage = 'API endpoint not found (404). Check if URL is correct.';
      } else if (response.statusCode == 401) {
        errorMessage = 'Authentication failed (401). Please login again.';
      } else if (response.statusCode == 403) {
        errorMessage =
            'Access forbidden (403). You do not have permission for this action.';
      }

      if (ApiConfig.enableDebugLogs) {
        print('🚨 Non-JSON response received:');
        print('🚨 Status code: ${response.statusCode}');
        print(
            '🚨 Response body: ${response.body.length > 500 ? response.body.substring(0, 500) + "..." : response.body}');
      }

      return {
        'success': false,
        'message': errorMessage,
        'statusCode': response.statusCode,
        'rawResponse': response.body.length > 100
            ? '${response.body.substring(0, 100)}...'
            : response.body,
      };
    }
  }

  // ===========================================================================
  // HTTP REQUEST METHODS
  // ===========================================================================

  Future<Map<String, dynamic>> _get(String endpoint,
      {Map<String, String>? queryParams}) async {
    final headers = await _getHeaders();
    final url = _buildUrl(endpoint);
    final Uri finalUrl = queryParams != null && queryParams.isNotEmpty
        ? url.replace(queryParameters: {...url.queryParameters, ...queryParams})
        : url;

    if (ApiConfig.enableDebugLogs) {
      print('GET request to: ${finalUrl.toString()}');
      print('Headers: $headers');
    }

    return _handleRequest(() async {
      final response = await http
          .get(finalUrl, headers: headers)
          .timeout(Duration(seconds: ApiConfig.timeoutDuration));
      return response;
    });
  }

  Future<Map<String, dynamic>> _post(String endpoint,
      {Map<String, dynamic>? body}) async {
    final headers = await _getHeaders();
    final url = _buildUrl(endpoint);

    if (ApiConfig.enableDebugLogs) {
      print('POST request to: ${url.toString()}');
      print('Headers: $headers');
      print('Body: $body');
    }

    return _handleRequest(() async {
      final response = await http
          .post(
            url,
            headers: headers,
            body: body != null ? json.encode(body) : null,
          )
          .timeout(Duration(seconds: ApiConfig.timeoutDuration));
      return response;
    });
  }

  Future<Map<String, dynamic>> _postMultipart(String endpoint,
      {required Map<String, dynamic> fields,
      required Map<String, File> files}) async {
    final baseHeaders = await _getHeaders();
    // Remove content-type as it will be set by the multipart request
    baseHeaders.remove('Content-Type');

    final url = _buildUrl(endpoint);

    if (ApiConfig.enableDebugLogs) {
      print('POST Multipart request to: ${url.toString()}');
      print('Headers: $baseHeaders');
      print('Fields: $fields');
      print('Files: ${files.keys}');
    }

    return _handleRequest(() async {
      final request = http.MultipartRequest('POST', url);

      // Add headers
      request.headers.addAll(baseHeaders);

      // Add text fields
      fields.forEach((key, value) {
        request.fields[key] = value.toString();
      });

      // Add files
      for (var entry in files.entries) {
        final file = entry.value;
        final stream = http.ByteStream(file.openRead());
        final length = await file.length();

        final multipartFile = http.MultipartFile(
          entry.key,
          stream,
          length,
          filename: file.path.split('/').last,
        );

        request.files.add(multipartFile);
      }

      final streamedResponse = await request
          .send()
          .timeout(Duration(seconds: ApiConfig.timeoutDuration));
      final response = await http.Response.fromStream(streamedResponse);
      return response;
    });
  }

  Future<Map<String, dynamic>> _put(String endpoint,
      {Map<String, dynamic>? body}) async {
    final headers = await _getHeaders();
    final url = _buildUrl(endpoint);

    if (ApiConfig.enableDebugLogs) {
      print('PUT request to: ${url.toString()}');
      print('Headers: $headers');
      print('Body: $body');
    }

    return _handleRequest(() async {
      final response = await http
          .put(
            url,
            headers: headers,
            body: body != null ? json.encode(body) : null,
          )
          .timeout(Duration(seconds: ApiConfig.timeoutDuration));
      return response;
    });
  }

  Future<Map<String, dynamic>> _delete(String endpoint) async {
    final headers = await _getHeaders();
    final url = _buildUrl(endpoint);

    if (ApiConfig.enableDebugLogs) {
      print('DELETE request to: ${url.toString()}');
      print('Headers: $headers');
    }

    return _handleRequest(() async {
      final response = await http
          .delete(
            url,
            headers: headers,
          )
          .timeout(Duration(seconds: ApiConfig.timeoutDuration));
      return response;
    });
  }

  // ===========================================================================
  // API ENDPOINTS - AUTH
  // ===========================================================================

  Future<Map<String, dynamic>> login(String nipOrNis, String password,
      {bool? isMurid}) async {
    String endpoint;
    Map<String, dynamic> loginData;

    if (isMurid == true) {
      endpoint = '/murid/login';
      loginData = {
        'nis': nipOrNis,
        'password': password,
      };
    } else {
      endpoint = '/auth/login';
      loginData = {
        'nip': nipOrNis,
        'password': password,
      };
    }

    final response = await _post(endpoint, body: loginData);

    if (response['success'] != false) {
      if (response['token'] != null) {
        await _saveToken(response['token']);
        await saveUserType(isMurid == true ? 'murid' : 'guru');
      }
    }

    return response;
  }

  Future<Map<String, dynamic>> logout() async {
    final response = await _post('/auth/logout');
    await clearToken();
    return response;
  }

  Future<Map<String, dynamic>> getAuthenticatedUser() async {
    return await _get('/auth/user');
  }

  // ===========================================================================
  // API ENDPOINTS - STUDENTS
  // ===========================================================================

  Future<Map<String, dynamic>> getStudents() async {
    return await _get('/students');
  }

  Future<Map<String, dynamic>> getStudentById(int id) async {
    return await _get('/students/$id');
  }

  // ===========================================================================
  // API ENDPOINTS - ATTENDANCE
  // ===========================================================================

  Future<Map<String, dynamic>> getDailyAttendance() async {
    return await _get('/attendance/daily');
  }

  Future<Map<String, dynamic>> getAttendanceHistory(
      {String? month, String? year}) async {
    final Map<String, String> params = {};
    if (month != null) params['month'] = month;
    if (year != null) params['year'] = year;

    return await _get('/attendance/history', queryParams: params);
  }

  Future<Map<String, dynamic>> recordAttendance(String qrCode) async {
    return await _post('/attendance/record', body: {
      'qr_code': qrCode,
    });
  }

  Future<Map<String, dynamic>> getAttendanceStats(
      {String? month, int? year}) async {
    final Map<String, String> params = {};
    if (month != null) params['month'] = month;
    if (year != null) params['year'] = year.toString();

    return await _get('/attendance/stats', queryParams: params);
  }

  Future<Map<String, dynamic>> getMonthlyStats({int? tahun, int? bulan}) async {
    final Map<String, String> params = {};
    if (bulan != null) params['bulan'] = bulan.toString();
    if (tahun != null) params['tahun'] = tahun.toString();

    return await _get('/attendance/stats/monthly', queryParams: params);
  }

  // ===========================================================================
  // API ENDPOINTS - DOCUMENTS
  // ===========================================================================

  Future<Map<String, dynamic>> getUploadedDocuments() async {
    return await _get('/documents');
  }

  Future<Map<String, dynamic>> uploadDocument(
      File file, String title, String description) async {
    return await _postMultipart(
      '/documents/upload',
      fields: {
        'title': title,
        'description': description,
      },
      files: {
        'document': file,
      },
    );
  }

  // ===========================================================================
  // API ENDPOINTS - STUDENT AUTH
  // ===========================================================================

  Future<Map<String, dynamic>> studentLogin(String nis, String password) async {
    final response = await _post('/student/login', body: {
      'nis': nis,
      'password': password,
    });

    if (response['success'] != false) {
      if (response['token'] != null) {
        await _saveToken(response['token']);
        await saveUserType('murid');
      }
    }

    return response;
  }

  Future<Map<String, dynamic>> studentLogout() async {
    final response = await _post('/student/logout');
    await clearToken();
    return response;
  }

  Future<Map<String, dynamic>> getStudentUser() async {
    return await _get('/student/user');
  }

  // ===========================================================================
  // API ENDPOINTS - STUDENT FEATURES
  // ===========================================================================

  Future<Map<String, dynamic>> getStudentAttendance() async {
    return await _get('/student/attendance');
  }

  Future<Map<String, dynamic>> getStudentAttendanceHistory(
      {String? month, String? year}) async {
    final Map<String, String> params = {};
    if (month != null) params['month'] = month;
    if (year != null) params['year'] = year;

    return await _get('/student/attendance/history', queryParams: params);
  }

  Future<Map<String, dynamic>> getStudentDocuments() async {
    return await _get('/student/documents');
  }

  // ===========================================================================
  // API ENDPOINTS - WALIKELAS AUTH
  // ===========================================================================

  Future<Map<String, dynamic>> walikelasLogin(
      String nipOrEmail, String password) async {
    // Accept either NIP or email for flexibility
    final response = await _post('/walikelas/login', body: {
      'nip': nipOrEmail, // Send as NIP
      'email': nipOrEmail, // Also send as email for backend flexibility
      'password': password,
    });

    if (ApiConfig.enableDebugLogs) {
      print('🔑 Walikelas login attempt with: $nipOrEmail');
      print('🔑 Response: $response');
    }

    if (response['success'] != false) {
      if (response['token'] != null) {
        await _saveToken(response['token']);
        await saveUserType('walikelas');
        print('Walikelas login successful');
      }
    }

    return response;
  }

  Future<Map<String, dynamic>> walikelasLogout() async {
    final response = await _post('/walikelas/logout');
    await clearToken();
    return response;
  }

  Future<Map<String, dynamic>> getWalikelasUser() async {
    return await _get('/walikelas/user');
  }

  // ===========================================================================
  // API ENDPOINTS - WALIKELAS FEATURES
  // ===========================================================================

  Future<Map<String, dynamic>> getWalikelasAuthenticatedUser() async {
    return await _get('/walikelas/user');
  }

  Future<Map<String, dynamic>> getWalikelasStudents() async {
    return await _get('/walikelas/students');
  }

  Future<Map<String, dynamic>> getWalikelasDailyAttendance(
      {String? tanggal}) async {
    final Map<String, String> params = {};
    if (tanggal != null) params['tanggal'] = tanggal;

    return await _get('/walikelas/attendance/daily',
        queryParams: params.isNotEmpty ? params : null);
  }

  Future<Map<String, dynamic>> getWalikelasAttendanceHistory(
      {String? month, String? year}) async {
    final Map<String, String> params = {};
    if (month != null) params['month'] = month;
    if (year != null) params['year'] = year;

    return await _get('/walikelas/attendance/history', queryParams: params);
  }

  Future<Map<String, dynamic>> getWalikelasUploadedDocuments({String? tanggal}) async {
    final Map<String, String> queryParams = {};
    if (tanggal != null) queryParams['tanggal'] = tanggal;
    return await _get('/walikelas/documents', queryParams: queryParams.isNotEmpty ? queryParams : null);
  }

  Future<Map<String, dynamic>> getWalikelasMonthlyStats(
      {int? tahun, int? bulan}) async {
    final Map<String, String> params = {};
    if (bulan != null) params['bulan'] = bulan.toString();
    if (tahun != null) params['tahun'] = tahun.toString();

    return await _get('/walikelas/stats/monthly', queryParams: params);
  }

  // Add this new method for changing password
  Future<Map<String, dynamic>> changePassword(
      String currentPassword, String newPassword) async {
    return await _put('/auth/change-password', body: {
      'current_password': currentPassword,
      'new_password': newPassword,
      'new_password_confirmation': newPassword,
    });
  }

  // ===========================================================================
  // API ENDPOINTS - KELAS
  // ===========================================================================

  Future<Map<String, dynamic>> getKelas() async {
    return await _get('/kelas');
  }

  Future<Map<String, dynamic>> getAbsensiByKelas(
      {String? tanggal, required dynamic idKelas}) async {
    final Map<String, String> params = {
      'id_kelas': idKelas.toString(),
    };
    if (tanggal != null) params['tanggal'] = tanggal;

    return await _get('/walikelas/absensi/kelas', queryParams: params);
  }

  // ===========================================================================
  // UTILITY METHODS
  // ===========================================================================

  Future<Map<String, dynamic>> testConnection() async {
    try {
      final response = await http.get(
        _buildUrl(ApiConfig.testEndpoint),
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          'ngrok-skip-browser-warning': 'true',
        },
      ).timeout(Duration(seconds: ApiConfig.timeoutDuration));

      try {
        final decoded = json.decode(response.body);
        return {
          'success': true,
          'message': decoded['message'] ?? 'Connection successful',
          'data': decoded,
        };
      } catch (e) {
        return {
          'success': false,
          'message': 'Failed to parse response: ${e.toString()}',
        };
      }
    } catch (e) {
      return {
        'success': false,
        'message': 'Connection failed: ${e.toString()}',
      };
    }
  }

  /// Test debug configuration endpoint
  Future<Map<String, dynamic>> testDebugConfig() async {
    try {
      final response = await http.get(
        _buildUrl('/debug-config'),
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          'ngrok-skip-browser-warning': 'true',
        },
      ).timeout(Duration(seconds: ApiConfig.timeoutDuration));

      if (response.statusCode == 200) {
        final decoded = json.decode(response.body);
        return {
          'success': true,
          'data': decoded,
        };
      } else {
        return {
          'success': false,
          'message': 'HTTP ${response.statusCode}: ${response.body}',
        };
      }
    } catch (e) {
      return {
        'success': false,
        'message': 'Debug config test failed: ${e.toString()}',
      };
    }
  }

  Future<bool> isLoggedIn() async {
    final token = await getToken();
    return token != null && token.isNotEmpty;
  }

  // ===========================================================================
  // ADDITIONAL WALIKELAS METHODS
  // ===========================================================================

  Future<Map<String, dynamic>> getWalikelasData() async {
    return await _get('/walikelas/user');
  }

  Future<Map<String, dynamic>> getMuridAuthenticatedUser() async {
    return await _get('/murid/user');
  }

  Future<Map<String, dynamic>> getMuridRiwayat(
      {int? bulan, int? tahun, int? perPage, int? page}) async {
    try {
      final Map<String, String> params = {};
      if (bulan != null) params['bulan'] = bulan.toString();
      if (tahun != null) params['tahun'] = tahun.toString();
      if (perPage != null) params['per_page'] = perPage.toString();
      if (page != null) params['page'] = page.toString();

      if (ApiConfig.enableDebugLogs) {
        print('🔍 Fetching murid riwayat with params: $params');
      }

      final response = await _get('/murid/riwayat', queryParams: params);

      if (ApiConfig.enableDebugLogs) {
        print('📝 Murid riwayat response: $response');
      }

      return response;
    } catch (e) {
      if (ApiConfig.enableDebugLogs) {
        print('❌ Error fetching murid riwayat: ${e.toString()}');
      }
      return {
        'success': false,
        'message': 'Gagal memuat riwayat: ${e.toString()}'
      };
    }
  }

  Future<Map<String, dynamic>> uploadBuktiIzinSakit(
      {String? muridId,
      required String jenis,
      required String filePath,
      String? keterangan}) async {
    final Map<String, dynamic> fields = {
      'jenis': jenis,
    };
    if (muridId != null) fields['murid_id'] = muridId;
    if (keterangan != null) fields['keterangan'] = keterangan;

    final Map<String, File> files = {
      'foto': File(filePath),
    };

    return await _postMultipart('/absensi/upload-bukti',
        fields: fields, files: files);
  }

  Future<Map<String, dynamic>> getMuridTodayStatus() async {
    try {
      if (ApiConfig.enableDebugLogs) {
        print('🔍 Fetching murid today status');
      }

      final response = await _get('/murid/today-status');

      if (ApiConfig.enableDebugLogs) {
        print('📝 Murid today status response: $response');
      }

      // Ensure we have a proper response structure
      if (response['success'] == true) {
        // Make sure we have the required fields
        final data = response['data'] is Map ? response['data'] : {};
        response['is_absen'] =
            data.containsKey('status') && data['status'] != null;
        response['status'] = data['status']?.toString() ?? 'belum_absen';
      } else {
        // If the request failed, default to not attended
        response['is_absen'] = false;
        response['status'] = 'belum_absen';
      }

      return response;
    } catch (e) {
      if (ApiConfig.enableDebugLogs) {
        print('❌ Error fetching murid today status: ${e.toString()}');
      }
      return {
        'success': false,
        'is_absen': false,
        'status': 'belum_absen',
        'message': 'Gagal memuat status hari ini: ${e.toString()}'
      };
    }
  }

  Future<Map<String, dynamic>> updateAbsensi(
      int idAbsensi, Map<String, dynamic> data) async {
    return await _put('/absensi/$idAbsensi', body: data);
  }

  Future<Map<String, dynamic>> scanAbsensi(String nis) async {
    try {
      if (ApiConfig.enableDebugLogs) {
        print('🔍 Scanning QR Code with NIS: $nis');
      }

      final response = await _post('/absensi/scan', body: {'nis': nis});

      if (ApiConfig.enableDebugLogs) {
        print('📝 Scan response: $response');
      }

      return response;
    } catch (e) {
      if (ApiConfig.enableDebugLogs) {
        print('❌ Error scanning QR code: ${e.toString()}');
      }
      return {
        'success': false,
        'message': 'Gagal memproses kode QR: ${e.toString()}'
      };
    }
  }

  // ===========================================================================
  // IMAGE UTILITIES
  // ===========================================================================

  Future<Map<String, dynamic>> checkImageUrl(String imageUrl) async {
    try {
      if (ApiConfig.enableDebugLogs) {
        print('🖼️ Checking image URL: $imageUrl');
      }

      // First, check if this is the ngrok URL we're currently using
      // If it contains the wrong ngrok URL, try to replace it with the current one
      if (imageUrl.contains('ngrok-free.app')) {
        final currentNgrokDomain = Uri.parse(ApiConfig.imageBaseUrl).host;
        final imageUri = Uri.parse(imageUrl);

        if (imageUri.host != currentNgrokDomain) {
          // This image URL is using a different ngrok domain than our current config
          // Let's try to update it
          final path = imageUri.path;
          final newImageUrl = '${ApiConfig.imageBaseUrl}$path';

          if (ApiConfig.enableDebugLogs) {
            print('🖼️ Updating image URL from old ngrok to new:');
            print('🖼️ Old: $imageUrl');
            print('🖼️ New: $newImageUrl');
          }

          // Continue checking with the new URL
          imageUrl = newImageUrl;
        }
      }

      // Create a GET request to check if the image URL is accessible
      final client = http.Client();
      final request = http.Request('HEAD', Uri.parse(imageUrl));
      request.headers['ngrok-skip-browser-warning'] = 'true';
      request.headers['User-Agent'] = 'curl/8.0';

      final streamedResponse =
          await client.send(request).timeout(const Duration(seconds: 10));

      if (ApiConfig.enableDebugLogs) {
        print('🖼️ Image URL check - Status: ${streamedResponse.statusCode}');
        print('🖼️ Image URL check - Headers: ${streamedResponse.headers}');
      }

      return {
        'success': streamedResponse.statusCode >= 200 &&
            streamedResponse.statusCode < 300,
        'status': streamedResponse.statusCode,
        'message': streamedResponse.statusCode >= 200 &&
                streamedResponse.statusCode < 300
            ? 'Image URL accessible'
            : 'Image URL not accessible (Status ${streamedResponse.statusCode})',
        'url': imageUrl, // Return the possibly updated URL
      };
    } catch (e) {
      if (ApiConfig.enableDebugLogs) {
        print('🖼️ Error checking image URL: $e');
      }

      return {
        'success': false,
        'message': 'Error checking image URL: ${e.toString()}',
      };
    }
  }

  // ===========================================================================
  // NGROK URL DISCOVERY
  // ===========================================================================

  /// Try to discover or validate the ngrok URL
  Future<bool> discoverNgrokUrl(String suggestedUrl) async {
    if (ApiConfig.enableDebugLogs) {
      print('🔎 Attempting to discover or validate ngrok URL: $suggestedUrl');
    }

    // If URL is empty, don't do anything
    if (suggestedUrl.isEmpty) {
      return false;
    }

    // Format URL properly
    String formattedUrl = suggestedUrl;
    if (formattedUrl.endsWith('/')) {
      formattedUrl = formattedUrl.substring(0, formattedUrl.length - 1);
    }

    if (!formattedUrl.startsWith('http://') &&
        !formattedUrl.startsWith('https://')) {
      formattedUrl = 'https://$formattedUrl';
    }

    try {
      // Try multiple endpoints to see if any of them respond
      final endpoints = [
        '/api/ping', // Test endpoint
        '/api/auth/user', // User info endpoint
        '/api' // API root
      ];

      bool success = false;
      String errorMessage = '';

      for (var endpoint in endpoints) {
        try {
          final testUrl = '$formattedUrl$endpoint';
          if (ApiConfig.enableDebugLogs) {
            print('🔍 Testing URL: $testUrl');
          }

          final response = await http.get(
            Uri.parse(testUrl),
            headers: {
              'Content-Type': 'application/json',
              'Accept': 'application/json',
              'ngrok-skip-browser-warning': 'true',
              'User-Agent': 'curl/8.0'
            },
          ).timeout(const Duration(seconds: 3));

          // If we get any 2xx response, consider it successful
          if (response.statusCode >= 200 && response.statusCode < 300) {
            success = true;
            break;
          } else {
            errorMessage = 'Status ${response.statusCode} on $endpoint';
          }
        } catch (e) {
          errorMessage = e.toString();
          // Continue to next endpoint
          continue;
        }
      }

      if (success) {
        // If successful, update the global configuration
        ApiConfig.updateNgrokUrl(formattedUrl);

        if (ApiConfig.enableDebugLogs) {
          print('🔓 Ngrok URL validation successful: $formattedUrl');
        }

        return true;
      } else {
        if (ApiConfig.enableDebugLogs) {
          print('❌ Ngrok URL validation failed: $errorMessage');
        }
        return false;
      }
    } catch (e) {
      if (ApiConfig.enableDebugLogs) {
        print('❌ Ngrok URL validation error: ${e.toString()}');
      }
      return false;
    }
  }
}
