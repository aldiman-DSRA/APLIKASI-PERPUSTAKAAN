import 'package:flutter/material.dart';

class AppBackdrop extends StatelessWidget {
  const AppBackdrop({super.key});

  @override
  Widget build(BuildContext context) {
    return Positioned.fill(
      child: IgnorePointer(
        child: DecoratedBox(
          decoration: const BoxDecoration(
            gradient: LinearGradient(
              begin: Alignment.topLeft,
              end: Alignment.bottomRight,
              colors: <Color>[
                Color(0xFFE9F4F0),
                Color(0xFFF7FBF9),
                Color(0xFFFDFBF3),
              ],
            ),
          ),
          child: const Stack(
            children: <Widget>[
              Positioned(
                top: -120,
                right: -80,
                child: _Blob(size: 320, color: Color(0x1A0F6E5C)),
              ),
              Positioned(
                bottom: -150,
                left: -110,
                child: _Blob(size: 380, color: Color(0x24F2B441)),
              ),
              Positioned(
                top: 150,
                left: -70,
                child: _Blob(size: 170, color: Color(0x120F6E5C)),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _Blob extends StatelessWidget {
  const _Blob({required this.size, required this.color});

  final double size;
  final Color color;

  @override
  Widget build(BuildContext context) {
    return Container(
      width: size,
      height: size,
      decoration: BoxDecoration(color: color, shape: BoxShape.circle),
    );
  }
}
