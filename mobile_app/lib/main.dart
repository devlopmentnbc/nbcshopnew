import 'package:flutter/material.dart';

import 'screens/shop_shell.dart';

void main() => runApp(const NBCShopApp());

class NBCShopApp extends StatelessWidget {
  const NBCShopApp({super.key});

  @override
  Widget build(BuildContext context) => MaterialApp(
    title: 'NBC Shop',
    debugShowCheckedModeBanner: false,
    theme: ThemeData(
      colorScheme: ColorScheme.fromSeed(seedColor: const Color(0xFF0C302C))
          .copyWith(
            primary: const Color(0xFF0C302C),
            secondary: const Color(0xFF67AF1F),
            primaryContainer: const Color(0xFFEDF6E3),
            surface: const Color(0xFFFAF6F1),
          ),
      useMaterial3: true,
      scaffoldBackgroundColor: const Color(0xFFFAF6F1),
      appBarTheme: const AppBarTheme(
        backgroundColor: Colors.white,
        foregroundColor: Color(0xFF0C302C),
        surfaceTintColor: Colors.transparent,
      ),
      navigationBarTheme: const NavigationBarThemeData(
        backgroundColor: Colors.white,
        indicatorColor: Color(0xFFEDF6E3),
      ),
    ),
    home: const ShopShell(),
  );
}
