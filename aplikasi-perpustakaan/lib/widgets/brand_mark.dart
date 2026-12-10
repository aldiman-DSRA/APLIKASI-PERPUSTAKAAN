import 'package:flutter/material.dart';

import '../theme/app_theme.dart';

class BrandMark extends StatelessWidget {
  const BrandMark({super.key, this.size = 46});

  final double size;

  @override
  Widget build(BuildContext context) {
    return Container(
      width: size,
      height: size,
      decoration: BoxDecoration(
        gradient: const LinearGradient(
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
          colors: <Color>[AppColors.primary, AppColors.primaryDark],
        ),
        borderRadius: BorderRadius.circular(size * 0.3),
        boxShadow: <BoxShadow>[
          BoxShadow(
            color: AppColors.primary.withValues(alpha: 0.3),
            blurRadius: 16,
            offset: const Offset(0, 8),
          ),
        ],
      ),
      child: SizedBox.expand(
        child: Stack(
          children: <Widget>[
            Center(
              child: Icon(
                Icons.menu_book_rounded,
                color: Colors.white,
                size: size * 0.55,
              ),
            ),
            Positioned(
              top: size * 0.17,
              right: size * 0.17,
              child: Container(
                width: size * 0.13,
                height: size * 0.22,
                decoration: BoxDecoration(
                  color: AppColors.accent,
                  borderRadius: BorderRadius.circular(size * 0.04),
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }
}
