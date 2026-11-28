import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:flutter_absensi/config/api_config.dart';

void main() {
  setUp(() async {
    SharedPreferences.setMockInitialValues({});
    await ApiConfig.resetToDefault();
  });

  group('ApiConfig normalization & persistence', () {
    test('normalizes bare ngrok domain to https + /api', () {
      final pair = ApiConfig.normalizeBaseUrls('abc123.ngrok-free.dev');
      expect(pair.baseUrl, 'https://abc123.ngrok-free.dev/api');
      expect(pair.imageBaseUrl, 'https://abc123.ngrok-free.dev');
    });

    test('normalizes bare local/IP host to http + /api and strips trailing /api', () {
      final emulator = ApiConfig.normalizeBaseUrls('10.0.2.2:8000');
      expect(emulator.baseUrl, 'http://10.0.2.2:8000/api');
      expect(emulator.imageBaseUrl, 'http://10.0.2.2:8000');

      final lan = ApiConfig.normalizeBaseUrls('http://192.168.1.50:8000/api/');
      expect(lan.baseUrl, 'http://192.168.1.50:8000/api');
      expect(lan.imageBaseUrl, 'http://192.168.1.50:8000');
    });

    test('rejects invalid empty url', () {
      expect(
        () => ApiConfig.normalizeBaseUrls('   '),
        throwsArgumentError,
      );
    });

    test('rewrites localhost, 127.0.0.1, 10.0.2.2, and stale ngrok domains in image URLs', () {
      ApiConfig.updateNgrokUrl('https://fresh-host.ngrok-free.dev');

      expect(
        ApiConfig.getImageUrl('upload/bukti/foto.jpg'),
        'https://fresh-host.ngrok-free.dev/upload/bukti/foto.jpg',
      );
      expect(
        ApiConfig.getImageUrl('http://localhost:8000/upload/bukti/foto.jpg'),
        'https://fresh-host.ngrok-free.dev/upload/bukti/foto.jpg',
      );
      expect(
        ApiConfig.getImageUrl('http://127.0.0.1/upload/bukti/foto.jpg'),
        'https://fresh-host.ngrok-free.dev/upload/bukti/foto.jpg',
      );
      expect(
        ApiConfig.getImageUrl('https://old-tunnel.ngrok-free.app/upload/bukti/foto.jpg'),
        'https://fresh-host.ngrok-free.dev/upload/bukti/foto.jpg',
      );
      expect(
        ApiConfig.getImageUrl('https://stale.ngrok-free.dev/upload/bukti/foto.jpg'),
        'https://fresh-host.ngrok-free.dev/upload/bukti/foto.jpg',
      );
      expect(ApiConfig.getImageUrl(null), '');
    });

    test('migrates legacy ngrok_url key cleanly on loadSavedBaseUrl', () async {
      SharedPreferences.setMockInitialValues({
        'ngrok_url': 'legacy-tunnel.ngrok-free.app',
      });

      await ApiConfig.loadSavedBaseUrl();
      expect(ApiConfig.baseUrl, 'https://legacy-tunnel.ngrok-free.app/api');
      expect(ApiConfig.imageBaseUrl, 'https://legacy-tunnel.ngrok-free.app');
    });
  });
}
