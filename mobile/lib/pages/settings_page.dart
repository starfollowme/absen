import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_absensi/services/api_service.dart';
import 'package:flutter_absensi/config/api_config.dart';
import 'package:flutter_absensi/utils/error_handler.dart';
import 'package:shared_preferences/shared_preferences.dart';

class SettingsPage extends StatefulWidget {
  const SettingsPage({Key? key}) : super(key: key);

  @override
  _SettingsPageState createState() => _SettingsPageState();
}

class _SettingsPageState extends State<SettingsPage> {
  final _ngrokUrlController = TextEditingController();
  bool _isLoading = false;
  String? _savedNgrokUrl;
  bool _testingConnection = false;
  String? _connectionStatus;
  bool _connectionSuccess = false;

  @override
  void initState() {
    super.initState();
    _loadSettings();
  }

  @override
  void dispose() {
    _ngrokUrlController.dispose();
    super.dispose();
  }

  Future<void> _loadSettings() async {
    setState(() {
      _isLoading = true;
    });

    try {
      final prefs = await SharedPreferences.getInstance();
      final ngrokUrl = prefs.getString('ngrok_url');
      
      setState(() {
        _savedNgrokUrl = ngrokUrl;
        if (ngrokUrl != null && ngrokUrl.isNotEmpty) {
          _ngrokUrlController.text = ngrokUrl;
        }
      });
    } catch (e) {
      if (mounted) {
        ErrorHandler.showErrorSnackBar(
          context,
          'Error loading settings: ${e.toString()}',
        );
      }
    } finally {
      if (mounted) {
        setState(() {
          _isLoading = false;
        });
      }
    }
  }

  Future<void> _saveNgrokUrl() async {
    final ngrokUrl = _ngrokUrlController.text.trim();
    if (ngrokUrl.isEmpty) {
      ErrorHandler.showErrorSnackBar(
        context,
        'Please enter a valid ngrok URL',
      );
      return;
    }

    setState(() {
      _testingConnection = true;
      _connectionStatus = 'Testing connection...';
      _connectionSuccess = false;
    });

    try {
      // Test the connection
      final success = await ApiService().discoverNgrokUrl(ngrokUrl);
      
      if (success) {
        // Save to shared preferences
        final prefs = await SharedPreferences.getInstance();
        await prefs.setString('ngrok_url', ngrokUrl);
        
        setState(() {
          _savedNgrokUrl = ngrokUrl;
          _connectionStatus = 'Connection successful! URL updated.';
          _connectionSuccess = true;
        });
        
        // Show success message
        if (mounted) {
          ScaffoldMessenger.of(context).showSnackBar(
            const SnackBar(
              content: Text('ngrok URL updated successfully!'),
              backgroundColor: Colors.green,
            ),
          );
        }
      } else {
        setState(() {
          _connectionStatus = 'Connection failed. Please check the URL.';
          _connectionSuccess = false;
        });
      }
    } catch (e) {
      setState(() {
        _connectionStatus = 'Error: ${e.toString()}';
        _connectionSuccess = false;
      });
      
      if (mounted) {
        ErrorHandler.showErrorSnackBar(
          context,
          'Error saving settings: ${e.toString()}',
        );
      }
    } finally {
      if (mounted) {
        setState(() {
          _testingConnection = false;
        });
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('Settings'),
        backgroundColor: const Color(0xFF508eeb),
      ),
      body: _isLoading
          ? const Center(child: CircularProgressIndicator())
          : SingleChildScrollView(
              padding: const EdgeInsets.all(16.0),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Card(
                    elevation: 4,
                    shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(12),
                    ),
                    child: Padding(
                      padding: const EdgeInsets.all(16.0),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Row(
                            children: [
                              const Icon(
                                Icons.link,
                                color: Color(0xFF508eeb),
                              ),
                              const SizedBox(width: 8),
                              const Text(
                                'ngrok URL Configuration',
                                style: TextStyle(
                                  fontSize: 18,
                                  fontWeight: FontWeight.bold,
                                ),
                              ),
                              const Spacer(),
                              IconButton(
                                icon: const Icon(Icons.help_outline),
                                onPressed: () {
                                  showDialog(
                                    context: context,
                                    builder: (context) => AlertDialog(
                                      title: const Text('ngrok URL Help'),
                                      content: const Text(
                                        'The ngrok URL is used to access your local server from the internet.\n\n'
                                        'When ngrok is restarted, the URL changes. Enter the new URL here to update the app configuration.\n\n'
                                        'Format: yourdomain.ngrok-free.app\n'
                                        'Example: 6e71e94ffd11.ngrok-free.app',
                                      ),
                                      actions: [
                                        TextButton(
                                          onPressed: () => Navigator.pop(context),
                                          child: const Text('OK'),
                                        ),
                                      ],
                                    ),
                                  );
                                },
                              ),
                            ],
                          ),
                          const SizedBox(height: 8),
                          const Text(
                            'Update this URL whenever your ngrok URL changes to ensure the app can connect to your server.',
                            style: TextStyle(
                              color: Colors.grey,
                            ),
                          ),
                          const SizedBox(height: 16),
                          // Current URL display
                          if (_savedNgrokUrl != null) ...[
                            Container(
                              padding: const EdgeInsets.all(8),
                              decoration: BoxDecoration(
                                color: Colors.grey[100],
                                borderRadius: BorderRadius.circular(8),
                              ),
                              child: Row(
                                children: [
                                  const Icon(
                                    Icons.info_outline,
                                    color: Colors.grey,
                                    size: 16,
                                  ),
                                  const SizedBox(width: 8),
                                  Expanded(
                                    child: Text(
                                      'Current URL: $_savedNgrokUrl',
                                      style: TextStyle(
                                        color: Colors.grey[700],
                                        fontStyle: FontStyle.italic,
                                      ),
                                    ),
                                  ),
                                  IconButton(
                                    icon: const Icon(Icons.copy, size: 16),
                                    onPressed: () {
                                      Clipboard.setData(ClipboardData(text: _savedNgrokUrl!));
                                      ScaffoldMessenger.of(context).showSnackBar(
                                        const SnackBar(
                                          content: Text('URL copied to clipboard'),
                                          duration: Duration(seconds: 1),
                                        ),
                                      );
                                    },
                                  ),
                                ],
                              ),
                            ),
                            const SizedBox(height: 16),
                          ],
                          // URL input field
                          TextField(
                            controller: _ngrokUrlController,
                            decoration: InputDecoration(
                              labelText: 'New ngrok URL',
                              hintText: 'e.g., 6e71e94ffd11.ngrok-free.app',
                              prefixIcon: const Icon(Icons.link),
                              border: OutlineInputBorder(
                                borderRadius: BorderRadius.circular(8),
                              ),
                              suffixIcon: IconButton(
                                icon: const Icon(Icons.clear),
                                onPressed: () {
                                  _ngrokUrlController.clear();
                                },
                              ),
                            ),
                          ),
                          const SizedBox(height: 16),
                          // Connection status
                          if (_connectionStatus != null) ...[
                            Container(
                              padding: const EdgeInsets.all(8),
                              decoration: BoxDecoration(
                                color: _connectionSuccess ? Colors.green[50] : Colors.red[50],
                                borderRadius: BorderRadius.circular(8),
                                border: Border.all(
                                  color: _connectionSuccess ? Colors.green : Colors.red,
                                ),
                              ),
                              child: Row(
                                children: [
                                  Icon(
                                    _connectionSuccess ? Icons.check_circle : Icons.error,
                                    color: _connectionSuccess ? Colors.green : Colors.red,
                                    size: 16,
                                  ),
                                  const SizedBox(width: 8),
                                  Expanded(
                                    child: Text(
                                      _connectionStatus!,
                                      style: TextStyle(
                                        color: _connectionSuccess ? Colors.green[700] : Colors.red[700],
                                      ),
                                    ),
                                  ),
                                ],
                              ),
                            ),
                            const SizedBox(height: 16),
                          ],
                          // Update button
                          SizedBox(
                            width: double.infinity,
                            child: ElevatedButton(
                              onPressed: _testingConnection ? null : _saveNgrokUrl,
                              style: ElevatedButton.styleFrom(
                                backgroundColor: const Color(0xFF508eeb),
                                foregroundColor: Colors.white,
                                padding: const EdgeInsets.symmetric(vertical: 12),
                                shape: RoundedRectangleBorder(
                                  borderRadius: BorderRadius.circular(8),
                                ),
                              ),
                              child: _testingConnection
                                  ? const Row(
                                      mainAxisAlignment: MainAxisAlignment.center,
                                      children: [
                                        SizedBox(
                                          height: 16,
                                          width: 16,
                                          child: CircularProgressIndicator(
                                            strokeWidth: 2,
                                            valueColor: AlwaysStoppedAnimation<Color>(Colors.white),
                                          ),
                                        ),
                                        SizedBox(width: 8),
                                        Text('Testing Connection...'),
                                      ],
                                    )
                                  : const Text('Update ngrok URL'),
                            ),
                          ),
                        ],
                      ),
                    ),
                  ),
                  const SizedBox(height: 20),
                  Card(
                    elevation: 4,
                    shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(12),
                    ),
                    child: Padding(
                      padding: const EdgeInsets.all(16.0),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Row(
                            children: [
                              const Icon(
                                Icons.info_outline,
                                color: Color(0xFF508eeb),
                              ),
                              const SizedBox(width: 8),
                              const Text(
                                'Current Configuration',
                                style: TextStyle(
                                  fontSize: 18,
                                  fontWeight: FontWeight.bold,
                                ),
                              ),
                            ],
                          ),
                          const SizedBox(height: 16),
                          // Display current API URL and Image URL
                          Container(
                            padding: const EdgeInsets.all(12),
                            decoration: BoxDecoration(
                              color: Colors.grey[100],
                              borderRadius: BorderRadius.circular(8),
                            ),
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Row(
                                  children: [
                                    const Text(
                                      'API URL: ',
                                      style: TextStyle(
                                        fontWeight: FontWeight.bold,
                                      ),
                                    ),
                                    Expanded(
                                      child: Text(
                                        ApiConfig.baseUrl,
                                        style: const TextStyle(
                                          fontFamily: 'monospace',
                                        ),
                                      ),
                                    ),
                                    IconButton(
                                      icon: const Icon(Icons.copy, size: 16),
                                      padding: EdgeInsets.zero,
                                      constraints: const BoxConstraints(),
                                      onPressed: () {
                                        Clipboard.setData(ClipboardData(text: ApiConfig.baseUrl));
                                        ScaffoldMessenger.of(context).showSnackBar(
                                          const SnackBar(
                                            content: Text('API URL copied to clipboard'),
                                            duration: Duration(seconds: 1),
                                          ),
                                        );
                                      },
                                    ),
                                  ],
                                ),
                                const SizedBox(height: 8),
                                Row(
                                  children: [
                                    const Text(
                                      'Image URL: ',
                                      style: TextStyle(
                                        fontWeight: FontWeight.bold,
                                      ),
                                    ),
                                    Expanded(
                                      child: Text(
                                        ApiConfig.imageBaseUrl,
                                        style: const TextStyle(
                                          fontFamily: 'monospace',
                                        ),
                                      ),
                                    ),
                                    IconButton(
                                      icon: const Icon(Icons.copy, size: 16),
                                      padding: EdgeInsets.zero,
                                      constraints: const BoxConstraints(),
                                      onPressed: () {
                                        Clipboard.setData(ClipboardData(text: ApiConfig.imageBaseUrl));
                                        ScaffoldMessenger.of(context).showSnackBar(
                                          const SnackBar(
                                            content: Text('Image URL copied to clipboard'),
                                            duration: Duration(seconds: 1),
                                          ),
                                        );
                                      },
                                    ),
                                  ],
                                ),
                              ],
                            ),
                          ),
                        ],
                      ),
                    ),
                  ),
                ],
              ),
            ),
    );
  }
}