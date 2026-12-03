import 'package:flutter/material.dart';

class AppColors {
  AppColors._();

  static const Color primary = Color(0xFF0F6E5C);
  static const Color primaryDark = Color(0xFF0A4E41);
  static const Color accent = Color(0xFFF2B441);
  static const Color ink = Color(0xFF13231F);
  static const Color muted = Color(0xFF61736D);
  static const Color line = Color(0xFFE2ECE8);
  static const Color field = Color(0xFFF4F9F7);
  static const Color background = Color(0xFFF3F8F6);
  static const Color success = Color(0xFF16A34A);
  static const Color danger = Color(0xFFDC2626);
}

ThemeData buildAppTheme() {
  final ColorScheme scheme = ColorScheme.fromSeed(
    seedColor: AppColors.primary,
    primary: AppColors.primary,
    secondary: AppColors.accent,
  );

  return ThemeData(
    useMaterial3: true,
    colorScheme: scheme,
    scaffoldBackgroundColor: AppColors.background,
    textSelectionTheme: const TextSelectionThemeData(
      cursorColor: AppColors.primary,
      selectionColor: Color(0x330F6E5C),
      selectionHandleColor: AppColors.primary,
    ),
    snackBarTheme: const SnackBarThemeData(behavior: SnackBarBehavior.floating),
  );
}
