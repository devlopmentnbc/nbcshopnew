import 'package:flutter/material.dart';

const green = Color(0xFF0C302C);
const lightGreen = Color(0xFF67AF1F);
const cream = Color(0xFFFAF6F1);
const pale = Color(0xfff6faf1);
const heading = TextStyle(
  color: green,
  fontWeight: FontWeight.w700,
  fontSize: 21,
  letterSpacing: -.6,
);

ThemeData shopTheme() => ThemeData(
  colorScheme: ColorScheme.fromSeed(seedColor: green, primary: green).copyWith(
    secondary: lightGreen,
    primaryContainer: const Color(0xffedf6e3),
    surface: cream,
  ),
  useMaterial3: true,
  scaffoldBackgroundColor: Colors.white,
  appBarTheme: const AppBarTheme(backgroundColor: Colors.white),
  inputDecorationTheme: const InputDecorationTheme(
    border: OutlineInputBorder(),
  ),
);

Color bannerColor(String? hex, Color fallback) {
  if (hex == null || !RegExp(r'^#[a-fA-F0-9]{6}$').hasMatch(hex)) {
    return fallback;
  }
  return Color(int.parse('ff${hex.substring(1)}', radix: 16));
}
