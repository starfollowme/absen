import 'package:flutter/material.dart';
import 'package:flutter_absensi/pages/role_select_page.dart';
import 'package:flutter_absensi/services/api_service.dart';
import 'package:flutter_absensi/config/api_config.dart';
import 'package:flutter_absensi/utils/api_test.dart';
import 'package:intl/date_symbol_data_local.dart';

void main() async {
  // Pastikan Flutter binding sudah siap
  WidgetsFlutterBinding.ensureInitialized();

  try {
    // Inisialisasi format tanggal Indonesia
    await initializeDateFormatting('id_ID', null);
    
    // Inisialisasi ApiService untuk memuat token
    await ApiService().init();
    
    // Print debug info
    if (ApiConfig.enableDebugLogs) {
      await ApiTest.printDebugInfo();
    }
  } catch (e) {
    print('Error during initialization: $e');
  }

  runApp(const MyApp());
}

class MyApp extends StatelessWidget {
  const MyApp({Key? key}) : super(key: key);

  @override
  Widget build(BuildContext context) {
    return MaterialApp(
      title: 'e-Absen Sebelas',
      theme: ThemeData(
        primarySwatch: Colors.blue,
        appBarTheme: const AppBarTheme(
          backgroundColor: Color(0xFF508eeb),
          foregroundColor: Colors.white,
          elevation: 1,
        ),
      ),
      debugShowCheckedModeBanner: false,
      // Mulai dengan RoleSelect untuk mengikuti desain screenshot
      home: const RoleSelectPage(),
    );
  }
}
