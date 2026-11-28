import 'package:flutter/material.dart';

import '../utils/attendance_ui_utils.dart';

/// Consistent status badge pill shared across dashboards and history lists.
class StatusBadge extends StatelessWidget {
  final String? status;
  final bool uppercase;
  final double fontSize;

  const StatusBadge({
    super.key,
    required this.status,
    this.uppercase = true,
    this.fontSize = 11,
  });

  @override
  Widget build(BuildContext context) {
    final label = AttendanceUiUtils.normalizeLabel(status);
    final color = AttendanceUiUtils.statusColor(status);

    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
      decoration: BoxDecoration(
        color: color.withValues(alpha: 0.14),
        borderRadius: BorderRadius.circular(999),
        border: Border.all(color: color.withValues(alpha: 0.35)),
      ),
      child: Text(
        uppercase ? label.toUpperCase() : label,
        style: TextStyle(
          color: color,
          fontSize: fontSize,
          fontWeight: FontWeight.w700,
          letterSpacing: 0.3,
        ),
      ),
    );
  }
}

/// Compact vertical KPI metric used in attendance summary bars.
class StatMetricItem extends StatelessWidget {
  final String label;
  final String count;
  final Color color;

  const StatMetricItem({
    super.key,
    required this.label,
    required this.count,
    required this.color,
  });

  @override
  Widget build(BuildContext context) {
    final muted = Theme.of(context).colorScheme.onSurfaceVariant;
    return Column(
      mainAxisSize: MainAxisSize.min,
      children: [
        Text(
          count,
          style: TextStyle(
            fontSize: 18,
            fontWeight: FontWeight.w800,
            color: color,
          ),
        ),
        const SizedBox(height: 2),
        Text(
          label,
          style: TextStyle(
            fontSize: 11,
            fontWeight: FontWeight.w500,
            color: muted,
          ),
        ),
      ],
    );
  }
}
