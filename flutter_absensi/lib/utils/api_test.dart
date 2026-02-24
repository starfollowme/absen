import 'package:flutter_absensi/services/api_service.dart';
import 'package:flutter_absensi/config/api_config.dart';

class ApiTest {
  /// Print debug information
  static Future<void> printDebugInfo() async {
    print('🔧 Debug Information:');
    print('📍 API Base URL: ${ApiConfig.baseUrl}');
    print('⏱️ Timeout Duration: ${ApiConfig.timeoutDuration}s');
    print('🐛 Debug Logs Enabled: ${ApiConfig.enableDebugLogs}');
    print('🔐 User Logged In: ${await ApiService().isLoggedIn()}');
    print('');
    return;
  }

  /// Test API connection
  static Future<void> testApiConnection() async {
    print('🔍 Testing API Connection...');
    print('📍 API URL: ${ApiConfig.baseUrl}');
    print('');

    try {
      // Test connection endpoint
      print('🔌 Testing connection endpoint...');
      final pingResponse = await ApiService().testConnection();
      print('✅ Connection Response: ${pingResponse['success']}');
      print('');
      
      // Test kelas endpoint
      print('📚 Testing /kelas endpoint...');
      final kelasResponse = await ApiService().getKelas();
      print('✅ Kelas Response: ${kelasResponse['success']}');
      
      if (kelasResponse['success']) {
        final kelasData = kelasResponse['data'];
        if (kelasData is List) {
          print('📊 Jumlah kelas: ${kelasData.length}');
          if (kelasData.isNotEmpty) {
            final firstClass = kelasData.first;
            if (firstClass is Map<String, dynamic>) {
              print('📋 Kelas pertama: $firstClass');
            } else {
              print('📋 Kelas pertama: (format tidak valid)');
            }
          }
        } else {
          print('❌ Error: Data kelas bukan list');
        }
      } else {
        print('❌ Error: ${kelasResponse['message']}');
      }
      print('');

      // Test user endpoint if logged in
      if (await ApiService().isLoggedIn()) {
        print('👤 Testing /user endpoint...');
        final userResponse = await ApiService().getAuthenticatedUser();
        print('✅ User Response: ${userResponse['success']}');
        
        if (userResponse['success']) {
          final userData = userResponse['data'];
          if (userData is Map) {
            print('📋 User data: $userData');
          } else {
            print('❌ Error: Data user bukan map');
          }
        } else {
          print('❌ Error: ${userResponse['message']}');
        }
        print('');
      }

      // Test absensi endpoint
      print('📊 Testing /absensi endpoint...');
      final absensiResponse = await ApiService().getAbsensiByKelas(idKelas: '1');
      print('✅ Absensi Response: ${absensiResponse['success']}');
      
      if (absensiResponse['success']) {
        final absensiData = absensiResponse['data'];
        if (absensiData is Map) {
          final absensiList = absensiData['data'];
          if (absensiList is List) {
            print('📊 Jumlah absensi: ${absensiList.length}');
          } else {
            print('❌ Error: Data absensi bukan list');
          }
        } else {
          print('❌ Error: Data absensi bukan map');
        }
      } else {
        print('❌ Error: ${absensiResponse['message']}');
      }
      print('');

    } catch (e) {
      print('❌ Error during API test: ${e.toString()}');
    }

    print('✅ API Connection test completed!');
  }
}
