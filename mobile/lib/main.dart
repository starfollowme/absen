import 'package:flutter/material.dart';
import 'package:intl/date_symbol_data_local.dart';

import 'pages/dashboard_guru_page.dart';
import 'pages/dashboard_murid_page.dart';
import 'pages/dashboard_walikelas_page.dart';
import 'pages/role_select_page.dart';
import 'services/api_service.dart';
import 'utils/api_test.dart';

final GlobalKey<NavigatorState> rootNavigatorKey = GlobalKey<NavigatorState>();

void main() async {
  WidgetsFlutterBinding.ensureInitialized();
  await initializeDateFormatting('id_ID', null);
  await ApiService().init();
  await ApiTest.printDebugInfo();

  runApp(const MyApp());
}

class MyApp extends StatefulWidget {
  const MyApp({super.key});

  @override
  State<MyApp> createState() => _MyAppState();
}

class _MyAppState extends State<MyApp> {
  @override
  void initState() {
    super.initState();
    ApiService().onUnauthorized = _handleUnauthorized;
  }

  void _handleUnauthorized() {
    final nav = rootNavigatorKey.currentState;
    if (nav == null) return;
    nav.pushAndRemoveUntil(
      MaterialPageRoute(builder: (_) => const RoleSelectPage()),
      (route) => false,
    );
  }

  @override
  Widget build(BuildContext context) {
    return MaterialApp(
      navigatorKey: rootNavigatorKey,
      debugShowCheckedModeBanner: false,
      title: 'e-Absen Sebelas',
      theme: ThemeData(
        primarySwatch: Colors.blue,
        colorScheme: ColorScheme.fromSeed(seedColor: const Color(0xFF508eeb)),
        appBarTheme: const AppBarTheme(
          backgroundColor: Color(0xFF508eeb),
          foregroundColor: Colors.white,
        ),
      ),
      home: const _SessionGatePage(),
    );
  }
}

/// Restores an existing authenticated session on startup or routes to role selection.
class _SessionGatePage extends StatefulWidget {
  const _SessionGatePage();

  @override
  State<_SessionGatePage> createState() => _SessionGatePageState();
}

class _SessionGatePageState extends State<_SessionGatePage> {
  @override
  void initState() {
    super.initState();
    _resolveStartScreen();
  }

  Future<void> _resolveStartScreen() async {
    final api = ApiService();
    final token = await api.getToken();

    Widget destination = const RoleSelectPage();
    if (token != null && token.isNotEmpty) {
      final profileRes = await api.getCurrentUser();
      if (profileRes['success'] == true) {
        final role = (profileRes['role'] ??
                (profileRes['user'] is Map
                    ? profileRes['user']['role']
                    : null) ??
                await api.getUserType() ??
                '')
            .toString()
            .toLowerCase();

        if (role == 'murid' || role == 'siswa') {
          destination = const DashboardMuridPage();
        } else if (role == 'walikelas') {
          destination = const DashboardWalikelasPage();
        } else if (role == 'guru' || role == 'admin') {
          destination = const DashboardGuruPage();
        }
      } else if (profileRes['status_code'] != 401) {
        // Network temporarily unreachable while token still present: resume cached role.
        final cachedRole = (await api.getUserType())?.toLowerCase();
        if (cachedRole == 'murid' || cachedRole == 'siswa') {
          destination = const DashboardMuridPage();
        } else if (cachedRole == 'walikelas') {
          destination = const DashboardWalikelasPage();
        } else if (cachedRole == 'guru' || cachedRole == 'admin') {
          destination = const DashboardGuruPage();
        }
      }
    }

    if (!mounted) return;
    Navigator.of(context).pushReplacement(
      MaterialPageRoute(builder: (_) => destination),
    );
  }

  @override
  Widget build(BuildContext context) {
    return const Scaffold(
      body: Center(
        child: CircularProgressIndicator(
          valueColor: AlwaysStoppedAnimation<Color>(Color(0xFF508eeb)),
        ),
      ),
    );
  }
}
