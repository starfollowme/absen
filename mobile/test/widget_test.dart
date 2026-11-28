import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:flutter_absensi/pages/login_page.dart';
import 'package:flutter_absensi/pages/role_select_page.dart';

void main() {
  setUp(() {
    SharedPreferences.setMockInitialValues({});
  });

  testWidgets('RoleSelectPage displays role cards and server settings action', (WidgetTester tester) async {
    await tester.pumpWidget(
      const MaterialApp(home: RoleSelectPage()),
    );
    await tester.pumpAndSettle();

    expect(find.text('e-Absen Sebelas'), findsOneWidget);
    expect(find.text('Murid'), findsOneWidget);
    expect(find.text('Guru'), findsOneWidget);
    expect(find.text('Wali Kelas'), findsOneWidget);
    expect(find.byIcon(Icons.settings), findsOneWidget);
  });

  testWidgets('LoginPage starts with empty credentials (no hardcoded passwords)', (WidgetTester tester) async {
    await tester.pumpWidget(
      const MaterialApp(home: LoginPage(initialIsMurid: false)),
    );
    await tester.pumpAndSettle();

    final fields = tester.widgetList<TextFormField>(find.byType(TextFormField)).toList();
    expect(fields.length, 2);
    expect(fields[0].controller?.text, isEmpty);
    expect(fields[1].controller?.text, isEmpty);
  });
}
