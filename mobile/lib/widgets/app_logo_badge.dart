import 'package:flutter/material.dart';

/// Displays the official SMKN 11 Bandung emblem inside a polished badge frame.
class AppLogoBadge extends StatelessWidget {
  final double size;
  final double padding;
  final double borderRadius;

  const AppLogoBadge({
    super.key,
    this.size = 84,
    this.padding = 12,
    this.borderRadius = 24,
  });

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    return Container(
      width: size,
      height: size,
      padding: EdgeInsets.all(padding),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(borderRadius),
        border: Border.all(
          color: isDark
              ? Colors.white.withValues(alpha: 0.16)
              : const Color(0xFFE2E8F0),
        ),
        boxShadow: [
          BoxShadow(
            color: const Color(0xFF1D4ED8).withValues(alpha: isDark ? 0.28 : 0.12),
            blurRadius: 20,
            offset: const Offset(0, 8),
          ),
        ],
      ),
      child: Image.asset(
        'assets/logo11.png',
        fit: BoxFit.contain,
        errorBuilder: (_, __, ___) => Icon(
          Icons.school_rounded,
          size: size * 0.55,
          color: const Color(0xFF1D4ED8),
        ),
      ),
    );
  }
}
