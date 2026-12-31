import 'package:flutter/material.dart';

/// The same unmodified logo asset used in the website header.
class NbcLogo extends StatelessWidget {
  const NbcLogo({super.key, this.width = 100, this.height = 58});
  final double width;
  final double height;

  @override
  Widget build(BuildContext context) => Image.asset(
    'assets/branding/nbc-logo.webp',
    width: width,
    height: height,
    fit: BoxFit.contain,
    semanticLabel: "NBC - Nature's Beauty Creations",
  );
}
