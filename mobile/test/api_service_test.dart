import 'dart:convert';

import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:flutter_absensi/config/api_config.dart';
import 'package:flutter_absensi/services/api_service.dart';

void main() {
  setUp(() async {
    SharedPreferences.setMockInitialValues({});
    await ApiConfig.resetToDefault();
  });

  group('ApiService HTTP contracts & role-aware behavior', () {
    test('muridLogin stores token securely and sets user_type murid', () async {
      final tokenStore = InMemoryTokenStore();
      late Uri requestedUri;
      late Map<String, dynamic> sentBody;

      final mockClient = MockClient((request) async {
        requestedUri = request.url;
        sentBody = jsonDecode(request.body) as Map<String, dynamic>;
        return http.Response(
          jsonEncode({
            'success': true,
            'message': 'Login berhasil',
            'token': '1|murid-secret-token',
            'role': 'siswa',
            'murid': {
              'id': 42,
              'nis': '2025001',
              'nama': 'Budi Santoso',
              'kelas': {'id': 7, 'nama_kelas': 'X RPL 1'},
            },
          }),
          200,
        );
      });

      final service = ApiService.testable(
        client: mockClient,
        tokenStore: tokenStore,
      );

      final result = await service.muridLogin('2025001', 'password');

      expect(requestedUri.path, endsWith('/api/murid/login'));
      expect(sentBody['nis'], '2025001');
      expect(result['success'], isTrue);
      expect(await service.getToken(), '1|murid-secret-token');
      expect(await service.getUserType(), 'murid');
    });

    test('short tokens never throw RangeError during save or header build', () async {
      final tokenStore = InMemoryTokenStore();
      final mockClient = MockClient((request) async {
        expect(request.headers['Authorization'], 'Bearer short');
        return http.Response(jsonEncode({'success': true}), 200);
      });

      final service = ApiService.testable(
        client: mockClient,
        tokenStore: tokenStore,
      );

      await service.setToken('short');
      final res = await service.getCurrentUser();
      expect(res['success'], isTrue);
    });

    test('logout routes to /murid/logout, /walikelas/logout, or /auth/logout based on user_type', () async {
      Future<String> verifyLogoutRoute(String userType) async {
        SharedPreferences.setMockInitialValues({
          'user_type': userType,
          'server_base_url': 'https://keep.ngrok-free.dev/api',
        });
        final tokenStore = InMemoryTokenStore();
        await tokenStore.writeToken('tok-123');

        late String hitPath;
        final mockClient = MockClient((request) async {
          hitPath = request.url.path;
          return http.Response(jsonEncode({'success': true}), 200);
        });

        final service = ApiService.testable(
          client: mockClient,
          tokenStore: tokenStore,
        );
        await service.logout();

        expect(await tokenStore.readToken(), isNull);
        final prefs = await SharedPreferences.getInstance();
        expect(prefs.getString('user_type'), isNull);
        expect(prefs.getString('server_base_url'), 'https://keep.ngrok-free.dev/api');
        return hitPath;
      }

      expect(await verifyLogoutRoute('murid'), endsWith('/api/murid/logout'));
      expect(await verifyLogoutRoute('walikelas'), endsWith('/api/walikelas/logout'));
      expect(await verifyLogoutRoute('guru'), endsWith('/api/auth/logout'));
    });

    test('walikelas history & stats send bulan/tahun query params matching Laravel', () async {
      final tokenStore = InMemoryTokenStore();
      await tokenStore.writeToken('tok-wk');
      final seenQueries = <String, Map<String, String>>{};

      final mockClient = MockClient((request) async {
        seenQueries[request.url.path] = request.url.queryParameters;
        return http.Response(jsonEncode({'success': true, 'data': []}), 200);
      });

      final service = ApiService.testable(
        client: mockClient,
        tokenStore: tokenStore,
      );

      await service.getWalikelasAttendanceHistory(month: 11, year: 2026);
      await service.getWalikelasMonthlyStats(month: 11, year: 2026);
      await service.getAttendanceStats(month: 11, year: 2026);

      expect(seenQueries['/api/walikelas/attendance/history']?['bulan'], '11');
      expect(seenQueries['/api/walikelas/attendance/history']?['tahun'], '2026');
      expect(seenQueries['/api/walikelas/attendance/history']?.containsKey('month'), isFalse);

      expect(seenQueries['/api/walikelas/stats/monthly']?['bulan'], '11');
      expect(seenQueries['/api/walikelas/stats/monthly']?['tahun'], '2026');

      expect(seenQueries['/api/absensi/stats']?['bulan'], '11');
      expect(seenQueries['/api/absensi/stats']?['tahun'], '2026');
    });

    test('getMuridTodayStatus preserves belum_absen when data is null', () async {
      final tokenStore = InMemoryTokenStore();
      await tokenStore.writeToken('tok-m');
      final mockClient = MockClient((request) async {
        return http.Response(
          jsonEncode({
            'success': true,
            'is_absen': false,
            'data': null,
            'status': 'belum_absen',
            'message': 'Belum absen',
            'tanggal': '2026-11-28',
          }),
          200,
        );
      });

      final service = ApiService.testable(
        client: mockClient,
        tokenStore: tokenStore,
      );
      final res = await service.getMuridTodayStatus();

      expect(res['success'], isTrue);
      expect(res['is_absen'], isFalse);
      expect(res['status'], 'belum_absen');
    });

    test('401 response clears token and invokes onUnauthorized callback', () async {
      final tokenStore = InMemoryTokenStore();
      await tokenStore.writeToken('expired-token');
      bool unauthorizedCalled = false;

      final mockClient = MockClient((request) async {
        return http.Response(
          jsonEncode({'success': false, 'message': 'Unauthenticated'}),
          401,
        );
      });

      final service = ApiService.testable(
        client: mockClient,
        tokenStore: tokenStore,
        onUnauthorized: () => unauthorizedCalled = true,
      );

      final res = await service.getCurrentUser();
      expect(res['success'], isFalse);
      expect(res['status_code'], 401);
      expect(unauthorizedCalled, isTrue);
      expect(await service.getToken(), isNull);
    });
  });
}
