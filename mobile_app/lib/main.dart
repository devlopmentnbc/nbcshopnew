import 'package:flutter/material.dart';

import 'shop.dart';
import 'screens/home/home_screen.dart';
import 'theme/app_theme.dart';

void main() => runApp(NbcApp(shop: Shop()));

class NbcApp extends StatelessWidget {
  const NbcApp({super.key, required this.shop});
  final Shop shop;
  @override
  Widget build(BuildContext context) => MaterialApp(
    debugShowCheckedModeBanner: false,
    title: 'NBC Shop',
    theme: shopTheme(),
    home: Storefront(shop: shop),
  );
}
