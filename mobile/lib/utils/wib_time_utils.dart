import 'package:intl/intl.dart';

/// Shared Asia/Jakarta (WIB, UTC+7) date/time formatting and status helpers.
class WibTimeUtils {
  static const Duration wibOffset = Duration(hours: 7);
  static final RegExp _hasTimezoneRegExp =
      RegExp(r'(Z|[+-]\d{2}:?\d{2})$', caseSensitive: false);
  static final RegExp _timeOnlyRegExp = RegExp(r'^(\d{1,2}):(\d{2})(?::(\d{2}))?');

  /// Returns wall-clock components in Asia/Jakarta (UTC+7) regardless of device TZ.
  static DateTime nowWib({DateTime? utcNow}) {
    final wib = (utcNow ?? DateTime.now()).toUtc().add(wibOffset);
    return DateTime(
      wib.year,
      wib.month,
      wib.day,
      wib.hour,
      wib.minute,
      wib.second,
    );
  }

  /// Parses an API timestamp into WIB wall-clock [DateTime].
  ///
  /// - ISO strings with `Z` or `+HH:MM` are shifted into UTC+7.
  /// - Bare `HH:mm[:ss]` or naive `YYYY-MM-DD HH:mm:ss` strings from Laravel WIB
  ///   endpoints are kept verbatim without double-shifting +7h.
  static DateTime? parseToWibWallClock(dynamic raw) {
    if (raw == null) return null;
    final text = raw.toString().trim();
    if (text.isEmpty || text.toLowerCase() == 'null') return null;

    final timeMatch = _timeOnlyRegExp.firstMatch(text);
    if (timeMatch != null && !text.contains('-')) {
      final hh = int.tryParse(timeMatch.group(1)!) ?? 0;
      final mm = int.tryParse(timeMatch.group(2)!) ?? 0;
      final ss = int.tryParse(timeMatch.group(3) ?? '0') ?? 0;
      final ref = nowWib();
      return DateTime(ref.year, ref.month, ref.day, hh, mm, ss);
    }

    final parsed = DateTime.tryParse(text);
    if (parsed == null) return null;

    if (parsed.isUtc || _hasTimezoneRegExp.hasMatch(text)) {
      final wib = parsed.toUtc().add(wibOffset);
      return DateTime(
        wib.year,
        wib.month,
        wib.day,
        wib.hour,
        wib.minute,
        wib.second,
      );
    }

    return DateTime(
      parsed.year,
      parsed.month,
      parsed.day,
      parsed.hour,
      parsed.minute,
      parsed.second,
    );
  }

  /// Formats any supported API timestamp/time string into WIB `HH:mm`.
  static String formatJam(dynamic raw) {
    final dt = parseToWibWallClock(raw);
    if (dt == null) return '-';
    return DateFormat('HH:mm').format(dt);
  }

  /// Formats any supported API timestamp/time string into WIB `HH:mm:ss`.
  static String formatJamDetik(dynamic raw) {
    final dt = parseToWibWallClock(raw);
    if (dt == null) return '-';
    return DateFormat('HH:mm:ss').format(dt);
  }

  /// Formats an ISO/date string using Indonesian locale formatting.
  static String formatTanggal(
    dynamic raw, {
    String pattern = 'dd MMMM yyyy',
  }) {
    if (raw == null) return '-';
    final text = raw.toString().trim();
    if (text.isEmpty || text.toLowerCase() == 'null') return '-';
    final dt = DateTime.tryParse(text);
    if (dt == null) return text;
    try {
      return DateFormat(pattern, 'id_ID').format(dt);
    } catch (_) {
      return DateFormat(pattern).format(dt);
    }
  }

  /// Applies Laravel's exact attendance display rule when a record has null status:
  /// future date or today before 10:00 WIB => `Belum Absen`; otherwise `Alpha`.
  static String resolveEffectiveStatus({
    String? rawStatus,
    required DateTime selectedDate,
    DateTime? wibNow,
  }) {
    final clean = rawStatus?.trim();
    if (clean != null && clean.isNotEmpty && clean.toLowerCase() != 'null') {
      return clean;
    }

    final now = wibNow ?? nowWib();
    final todayDay = DateTime(now.year, now.month, now.day);
    final selectedDay =
        DateTime(selectedDate.year, selectedDate.month, selectedDate.day);

    if (selectedDay.isAfter(todayDay)) {
      return 'Belum Absen';
    }
    if (selectedDay.isBefore(todayDay)) {
      return 'Alpha';
    }
    return now.hour < 10 ? 'Belum Absen' : 'Alpha';
  }
}
