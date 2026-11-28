import 'dart:async';

import 'package:flutter/material.dart';
import 'package:intl/intl.dart';

import '../utils/wib_time_utils.dart';

/// Isolated 1-second WIB clock badge so parent screens avoid unnecessary rebuilds.
class LiveWibClock extends StatefulWidget {
  final TextStyle? textStyle;
  final Color? iconColor;
  final Color? backgroundColor;
  final BoxBorder? border;
  final double iconSize;

  const LiveWibClock({
    super.key,
    this.textStyle,
    this.iconColor,
    this.backgroundColor,
    this.border,
    this.iconSize = 16,
  });

  @override
  State<LiveWibClock> createState() => _LiveWibClockState();
}

class _LiveWibClockState extends State<LiveWibClock> {
  late String _formattedTime;
  Timer? _timer;

  @override
  void initState() {
    super.initState();
    _formattedTime = _computeNow();
    _timer = Timer.periodic(const Duration(seconds: 1), (_) {
      if (!mounted) return;
      final next = _computeNow();
      if (next != _formattedTime) {
        setState(() => _formattedTime = next);
      }
    });
  }

  String _computeNow() {
    return '${DateFormat('HH:mm:ss').format(WibTimeUtils.nowWib())} WIB';
  }

  @override
  void dispose() {
    _timer?.cancel();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final effectiveColor = widget.iconColor ?? const Color(0xFF508eeb);
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
      decoration: BoxDecoration(
        color: widget.backgroundColor ?? effectiveColor.withValues(alpha: 0.08),
        borderRadius: BorderRadius.circular(20),
        border: widget.border,
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          Icon(Icons.access_time, size: widget.iconSize, color: effectiveColor),
          const SizedBox(width: 6),
          Text(
            _formattedTime,
            style: widget.textStyle ??
                TextStyle(
                  fontSize: 13,
                  fontWeight: FontWeight.w600,
                  color: effectiveColor,
                ),
          ),
        ],
      ),
    );
  }
}
