import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:flutter_absensi/screens/auth/login_screen.dart';
import 'package:flutter_absensi/screens/auth/role_select_screen.dart';
import 'package:flutter_absensi/screens/auth/splash_screen.dart';
import 'package:flutter_absensi/theme/app_theme.dart';
import 'package:flutter_absensi/widgets/app_logo_badge.dart';

void main() {
  setUp(() {
    SharedPreferences.setMockInitialValues({});
  });

  testWidgets('SplashScreen displays animated SMKN 11 logo, branding, and routes cleanly', (WidgetTester tester) async {
    await tester.pumpWidget(
      MaterialApp(
        theme: AppTheme.lightTheme,
        home: SplashScreen(
          minimumDisplayDuration: Duration.zero,
          transitionDuration: const Duration(milliseconds: 120),
          destinationResolver: () async {
            await Future<void>.delayed(const Duration(milliseconds: 40));
            return const RoleSelectScreen();
          },
        ),
      ),
    );

    expect(find.byType(AppLogoBadge), findsOneWidget);
    expect(find.text('e-Absen Sebelas'), findsOneWidget);
    expect(find.text('SMK NEGERI 11 BANDUNG'), findsOneWidget);

    await tester.pump(const Duration(milliseconds: 120));
    await tester.pump(const Duration(milliseconds: 250));
    await tester.pump(const Duration(milliseconds: 250));

    expect(find.text('Pilih peran login untuk melanjutkan'), findsOneWidget);
  });

  testWidgets('SplashScreen respects reduced-motion MediaQuery setting without errors', (WidgetTester tester) async {
    await tester.pumpWidget(
      MediaQuery(
        data: const MediaQueryData(disableAnimations: true),
        child: MaterialApp(
          theme: AppTheme.darkTheme,
          home: SplashScreen(
            minimumDisplayDuration: Duration.zero,
            destinationResolver: () async => const RoleSelectScreen(),
          ),
        ),
      ),
    );

    await tester.pump();
    await tester.pump(const Duration(milliseconds: 50));
    expect(find.text('Pilih peran login untuk melanjutkan'), findsOneWidget);
  });

  testWidgets('RoleSelectScreen displays logo, role cards, and server settings action', (WidgetTester tester) async {
    await tester.pumpWidget(
      MaterialApp(
        theme: AppTheme.lightTheme,
        home: const RoleSelectScreen(),
      ),
    );
    await tester.pumpAndSettle();

    expect(find.byType(AppLogoBadge), findsOneWidget);
    expect(find.text('e-Absen Sebelas'), findsOneWidget);
    expect(find.text('Murid'), findsOneWidget);
    expect(find.text('Guru'), findsOneWidget);
    expect(find.text('Wali Kelas'), findsOneWidget);
    expect(find.byIcon(Icons.settings), findsOneWidget);
  });

  testWidgets('LoginScreen starts with empty credentials (no hardcoded passwords)', (WidgetTester tester) async {
    await tester.pumpWidget(
      MaterialApp(
        theme: AppTheme.lightTheme,
        home: const LoginScreen(initialIsMurid: false),
      ),
    );
    await tester.pumpAndSettle();

    expect(find.byType(AppLogoBadge), findsOneWidget);
    final fields = tester.widgetList<TextFormField>(find.byType(TextFormField)).toList();
    expect(fields.length, 2);
    expect(fields[0].controller?.text, isEmpty);
    expect(fields[1].controller?.text, isEmpty);
  });
}
