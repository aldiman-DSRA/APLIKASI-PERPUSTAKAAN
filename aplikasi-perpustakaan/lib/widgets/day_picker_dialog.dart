import 'package:flutter/material.dart';

import '../theme/app_theme.dart';

Future<int?> showDayPickerDialog({
  required BuildContext context,
  required String title,
  required String message,
  required String confirmLabel,
  int initial = 7,
  int min = 1,
  int max = 7,
  String Function(int days)? preview,
}) {
  int days = initial.clamp(min, max);

  return showDialog<int>(
    context: context,
    builder: (BuildContext context) => StatefulBuilder(
      builder: (BuildContext context, StateSetter setDialogState) =>
          AlertDialog(
            shape: RoundedRectangleBorder(
              borderRadius: BorderRadius.circular(22),
            ),
            title: Text(title),
            content: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.start,
              children: <Widget>[
                Text(message, style: const TextStyle(height: 1.5)),
                const SizedBox(height: 10),
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 4),
                  decoration: BoxDecoration(
                    color: AppColors.field,
                    borderRadius: BorderRadius.circular(12),
                    border: Border.all(color: AppColors.line),
                  ),
                  child: Row(
                    children: <Widget>[
                      IconButton(
                        tooltip: 'Kurangi',
                        onPressed: days > min
                            ? () => setDialogState(() => days--)
                            : null,
                        icon: const Icon(
                          Icons.remove_circle_outline_rounded,
                          color: AppColors.primary,
                        ),
                      ),
                      Expanded(
                        child: Text(
                          '$days hari',
                          textAlign: TextAlign.center,
                          style: const TextStyle(
                            fontSize: 16,
                            fontWeight: FontWeight.w900,
                            color: AppColors.ink,
                          ),
                        ),
                      ),
                      IconButton(
                        tooltip: 'Tambah',
                        onPressed: days < max
                            ? () => setDialogState(() => days++)
                            : null,
                        icon: const Icon(
                          Icons.add_circle_outline_rounded,
                          color: AppColors.primary,
                        ),
                      ),
                    ],
                  ),
                ),
                const SizedBox(height: 6),
                Text(
                  'Pilih $min–$max hari.',
                  style: const TextStyle(fontSize: 11, color: AppColors.muted),
                ),
                if (preview != null) ...<Widget>[
                  const SizedBox(height: 6),
                  Text(
                    preview(days),
                    style: const TextStyle(
                      fontSize: 12,
                      fontWeight: FontWeight.w700,
                      color: AppColors.primaryDark,
                    ),
                  ),
                ],
              ],
            ),
            actions: <Widget>[
              TextButton(
                onPressed: () => Navigator.pop(context),
                child: const Text('Batal'),
              ),
              FilledButton(
                onPressed: () => Navigator.pop(context, days),
                style: FilledButton.styleFrom(
                  backgroundColor: AppColors.primary,
                ),
                child: Text(confirmLabel),
              ),
            ],
          ),
    ),
  );
}
