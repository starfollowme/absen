import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:flutter_absensi/utils/attendance_ui_utils.dart';
import 'package:flutter_absensi/utils/validation_utils.dart';
import 'package:flutter_absensi/utils/wib_time_utils.dart';

void main() {
  group('WibTimeUtils', () {
    test('converts UTC ISO string to WIB HH:mm regardless of device timezone', () {
      expect(WibTimeUtils.formatJam('2026-11-28T00:15:00.000000Z'), '07:15');
      expect(WibTimeUtils.formatJam('2026-11-28T07:30:00Z'), '14:30');
    });

    test('preserves explicit +07:00 offset as WIB without double shift', () {
      expect(WibTimeUtils.formatJam('2026-11-28T06:45:00+07:00'), '06:45');
    });

    test('keeps bare H:i:s and H:i strings as WIB without shifting +7h', () {
      expect(WibTimeUtils.formatJam('06:25:10'), '06:25');
      expect(WibTimeUtils.formatJam('14:05'), '14:05');
    });

    test('keeps naive datetime string from Laravel WIB column as WIB', () {
      expect(WibTimeUtils.formatJam('2026-11-28 08:20:00'), '08:20');
    });

    test('returns dash for empty or null input', () {
      expect(WibTimeUtils.formatJam(null), '-');
      expect(WibTimeUtils.formatJam(''), '-');
      expect(WibTimeUtils.formatJam('null'), '-');
    });

    test('resolveEffectiveStatus distinguishes Belum Absen vs Alpha by 10:00 WIB', () {
      final morningWib = DateTime(2026, 11, 28, 7, 30);
      final lateMorningWib = DateTime(2026, 11, 28, 10, 0);
      final today = DateTime(2026, 11, 28);
      final yesterday = DateTime(2026, 11, 27);
      final tomorrow = DateTime(2026, 11, 29);

      expect(
        WibTimeUtils.resolveEffectiveStatus(
          rawStatus: null,
          selectedDate: today,
          wibNow: morningWib,
        ),
        'Belum Absen',
      );
      expect(
        WibTimeUtils.resolveEffectiveStatus(
          rawStatus: null,
          selectedDate: today,
          wibNow: lateMorningWib,
        ),
        'Alpha',
      );
      expect(
        WibTimeUtils.resolveEffectiveStatus(
          rawStatus: null,
          selectedDate: yesterday,
          wibNow: morningWib,
        ),
        'Alpha',
      );
      expect(
        WibTimeUtils.resolveEffectiveStatus(
          rawStatus: null,
          selectedDate: tomorrow,
          wibNow: lateMorningWib,
        ),
        'Belum Absen',
      );
      expect(
        WibTimeUtils.resolveEffectiveStatus(
          rawStatus: 'terlambat',
          selectedDate: today,
          wibNow: morningWib,
        ),
        'terlambat',
      );
    });
  });

  group('AttendanceUiUtils', () {
    test('normalizes labels consistently', () {
      expect(AttendanceUiUtils.normalizeLabel('hadir'), 'Hadir');
      expect(AttendanceUiUtils.normalizeLabel('TERLAMBAT'), 'Terlambat');
      expect(AttendanceUiUtils.normalizeLabel('belum_absen'), 'Belum Absen');
      expect(AttendanceUiUtils.normalizeLabel(null), 'Belum Absen');
    });

    test('maps short codes cleanly', () {
      expect(AttendanceUiUtils.shortCode('Hadir'), 'H');
      expect(AttendanceUiUtils.shortCode('belum_absen'), 'B');
      expect(AttendanceUiUtils.shortCode('alpha'), 'A');
      expect(AttendanceUiUtils.statusColor('hadir'), isA<Color>());
    });
  });

  group('ValidationUtils', () {
    test('accepts standard and longer modern TLDs', () {
      expect(ValidationUtils.validateEmail('guru@smkn11.sch.id'), isNull);
      expect(ValidationUtils.validateEmail('admin@kampus.school'), isNull);
      expect(ValidationUtils.validateEmail('bad-email'), isNotNull);
    });

    test('validates Indonesian phone numbers cleanly', () {
      expect(ValidationUtils.validatePhone('081234567890'), isNull);
      expect(ValidationUtils.validatePhone('+6281234567890'), isNull);
      expect(ValidationUtils.validatePhone('08123'), isNotNull);
      expect(ValidationUtils.validatePhone('0211234567'), isNotNull);
    });

    test('validates confirm password cleanly', () {
      expect(
        ValidationUtils.validateConfirmPassword('secret1', 'secret1'),
        isNull,
      );
      expect(
        ValidationUtils.validateConfirmPassword('secret1', 'secret2'),
        isNotNull,
      );
    });
  });
}
