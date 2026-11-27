import 'package:flutter/material.dart';
import 'package:flutter_absensi/services/api_service.dart';
import 'package:flutter_absensi/utils/error_handler.dart';
import 'login_page.dart';

class ProfilePage extends StatefulWidget {
  const ProfilePage({Key? key}) : super(key: key);

  @override
  State<ProfilePage> createState() => _ProfilePageState();
}

class _ProfilePageState extends State<ProfilePage> {
  String _userName = 'Memuat...';
  String _userNis = 'Memuat...';
  String _kelasName = 'Memuat...';
  String _programKeahlian = 'Memuat...';
  String _tahunMasuk = 'Memuat...';
  String _alamat = 'Memuat...';
  String _tempatTanggalLahir = 'Memuat...';
  bool _isLoading = true;
  String? _errorMessage;

  @override
  void initState() {
    super.initState();
    _fetchUserData();
  }

  Future<void> _fetchUserData() async {
    setState(() {
      _isLoading = true;
      _errorMessage = null;
    });

    try {
      final response = await ApiService().getMuridAuthenticatedUser();

      if (mounted) {
        if (response['success'] == true) {
          // Handle both direct data and nested data structures
          final muridData = response['murid'] ?? response['data'];
          final userData = response['user'] ?? {};
          
          setState(() {
            // Fetch real data from the response
            _userName = muridData['nama'] ?? userData['name'] ?? 'Tidak ada data';
            _userNis = muridData['nis'] ?? userData['nip'] ?? 'Tidak ada data';
            
            // Handle kelas data structure
            final kelasData = muridData['kelas'];
            if (kelasData is Map) {
              _kelasName = kelasData['nama_kelas'] ?? kelasData['nama'] ?? 'Tidak ada data';
            } else if (kelasData is String) {
              _kelasName = kelasData;
            } else {
              _kelasName = 'Tidak ada data';
            }
            
            // Fetch real program keahlian from response
            _programKeahlian = muridData['program_keahlian'] ?? 
                              (kelasData is Map ? kelasData['program_keahlian'] : null) ?? 
                              'Tidak ada data';
            
            // Fetch real tahun masuk from response
            _tahunMasuk = muridData['tahun_masuk']?.toString() ?? 'Tidak ada data';
            
            // Fetch real alamat from response
            _alamat = muridData['alamat'] ?? 'Tidak ada data';
            
            // Fetch real tempat tanggal lahir from response
            _tempatTanggalLahir = muridData['tempat_tanggal_lahir'] ?? 
                                 muridData['tanggal_lahir'] ?? 
                                 'Tidak ada data';
            
            _isLoading = false;
          });
        } else {
          setState(() {
            _errorMessage = response['message'] ?? 'Gagal memuat data profil';
            _isLoading = false;
          });
        }
      }
    } catch (e) {
      if (mounted) {
        setState(() {
          _errorMessage = ErrorHandler.handleApiError(e);
          _isLoading = false;
        });
      }
    }
  }

  Future<void> _logout() async {
    try {
      await ApiService().logout();
      if (!mounted) return;
      Navigator.of(context).pushAndRemoveUntil(
        MaterialPageRoute(builder: (context) => const LoginPage()),
        (route) => false,
      );
    } catch (e) {
      if (!mounted) return;
      ErrorHandler.showErrorSnackBar(context, 'Gagal logout: ${e.toString()}');
    }
  }

  @override
  Widget build(BuildContext context) {
    return RefreshIndicator(
      onRefresh: _fetchUserData,
      child: SingleChildScrollView(
        physics: const AlwaysScrollableScrollPhysics(),
        padding: const EdgeInsets.all(16.0),
        child: _isLoading
            ? const Center(child: CircularProgressIndicator())
            : _errorMessage != null
                ? _buildErrorWidget()
                : _buildProfileContent(),
      ),
    );
  }

  Widget _buildErrorWidget() {
    return Center(
      child: Column(
        mainAxisAlignment: MainAxisAlignment.center,
        children: [
          const Icon(Icons.error_outline, size: 48, color: Colors.red),
          const SizedBox(height: 16),
          Text(
            'Terjadi kesalahan: $_errorMessage',
            textAlign: TextAlign.center,
            style: const TextStyle(color: Colors.red),
          ),
          const SizedBox(height: 16),
          ElevatedButton(
            onPressed: _fetchUserData,
            child: const Text('Coba Lagi'),
          ),
        ],
      ),
    );
  }

  Widget _buildProfileContent() {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        _buildProfileHeader(),
        const SizedBox(height: 24),
        _buildProfileDetails(),
        const SizedBox(height: 24),
        _buildLogoutButton(),
      ],
    );
  }

  Widget _buildProfileHeader() {
    return Center(
      child: Column(
        children: [
          CircleAvatar(
            radius: 50,
            backgroundColor: Colors.blue.shade100,
            child: Icon(
              Icons.person,
              size: 60,
              color: Colors.blue.shade700,
            ),
          ),
          const SizedBox(height: 16),
          Text(
            _userName,
            style: const TextStyle(fontSize: 24, fontWeight: FontWeight.bold),
          ),
          Text(
            'NIS: $_userNis',
            style: const TextStyle(fontSize: 16, color: Colors.grey),
          ),
          Text(
            'Kelas: $_kelasName',
            style: const TextStyle(fontSize: 16, color: Colors.grey),
          ),
        ],
      ),
    );
  }

  Widget _buildProfileDetails() {
    return Card(
      elevation: 4,
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
      child: Padding(
        padding: const EdgeInsets.all(16.0),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            const Text(
              'Informasi Pribadi',
              style: TextStyle(fontSize: 18, fontWeight: FontWeight.bold),
            ),
            const SizedBox(height: 16),
            _buildInfoRow('Program Keahlian', _programKeahlian),
            _buildInfoRow('Tahun Masuk', _tahunMasuk),
            _buildInfoRow('Tempat, Tanggal Lahir', _tempatTanggalLahir),
            _buildInfoRow('Alamat', _alamat),
          ],
        ),
      ),
    );
  }

  Widget _buildInfoRow(String label, String value) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 12.0),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            label,
            style: const TextStyle(fontSize: 14, color: Colors.grey),
          ),
          const SizedBox(height: 4),
          Text(
            value,
            style: const TextStyle(fontSize: 16),
          ),
          const Divider(),
        ],
      ),
    );
  }

  Widget _buildLogoutButton() {
    return SizedBox(
      width: double.infinity,
      child: ElevatedButton.icon(
        onPressed: _logout,
        icon: const Icon(Icons.logout),
        label: const Text('Logout'),
        style: ElevatedButton.styleFrom(
          backgroundColor: Colors.red,
          foregroundColor: Colors.white,
          padding: const EdgeInsets.symmetric(vertical: 12),
        ),
      ),
    );
  }
}