import 'package:flutter/material.dart';
import 'dart:async';
import 'package:intl/intl.dart';
import 'package:flutter_absensi/pages/home_page.dart';
import 'package:flutter_absensi/pages/profile_guru_page.dart';
import 'package:flutter_absensi/services/api_service.dart';
import 'login_page.dart';

class DashboardGuruPage extends StatefulWidget {
  const DashboardGuruPage({Key? key}) : super(key: key);

  @override
  State<DashboardGuruPage> createState() => _DashboardGuruPageState();
}

class _DashboardGuruPageState extends State<DashboardGuruPage> {
  int _selectedIndex = 0;
  String _currentTime = '';
  Timer? _clockTimer;
  String? _userType;

  // Daftar halaman yang akan ditampilkan
  List<Widget> _pages = <Widget>[
    const HomePage(),
    const ProfilGuruPage(),
  ];

  void _onItemTapped(int index) {
    setState(() {
      _selectedIndex = index;
    });
  }

  @override
  void initState() {
    super.initState();
    _startClock();
    _checkUserType();
  }

  void _checkUserType() async {
    final userType = await ApiService().getUserType();
    setState(() {
      _userType = userType;
    });
  }

  void _startClock() {
    void tick() {
      final now = DateTime.now();
      final fmt = DateFormat('HH:mm:ss');
      if (!mounted) return;
      setState(() {
        _currentTime = fmt.format(now);
      });
    }
    tick();
    _clockTimer?.cancel();
    _clockTimer = Timer.periodic(const Duration(seconds: 1), (_) => tick());
  }

  @override
  void dispose() {
    _clockTimer?.cancel();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('e-Absen Sebelas'),
        backgroundColor: const Color(0xFF508eeb),
        automaticallyImplyLeading: false,
        bottom: PreferredSize(
          preferredSize: const Size.fromHeight(34),
          child: Container(
            width: double.infinity,
            padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
            decoration: BoxDecoration(
              gradient: LinearGradient(
                colors: [
                  Colors.white.withOpacity(0.08),
                  Colors.white.withOpacity(0.02),
                ],
                begin: Alignment.topLeft,
                end: Alignment.bottomRight,
              ),
            ),
            child: const Text(
              'Semoga harimu menyenangkan 😊',
              style: TextStyle(color: Colors.white, fontSize: 12),
            ),
          ),
        ),
      ),
      body: IndexedStack(
        index: _selectedIndex,
        children: _pages,
      ),
      bottomNavigationBar: NavigationBar(
        selectedIndex: _selectedIndex,
        onDestinationSelected: _onItemTapped,
        indicatorColor: const Color(0xFF508eeb).withOpacity(0.2),
        backgroundColor: Colors.white,
        elevation: 10,
        destinations: const [
          NavigationDestination(
            icon: Icon(Icons.home_outlined),
            selectedIcon: Icon(Icons.home, color: Color(0xFF508eeb)),
            label: 'Beranda',
          ),
          NavigationDestination(
            icon: Icon(Icons.person_outline),
            selectedIcon: Icon(Icons.person, color: Color(0xFF508eeb)),
            label: 'Profil',
          ),
        ],
      ),
    );
  }
}