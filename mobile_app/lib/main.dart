import 'package:flutter/material.dart';

import 'screens/shop_shell.dart';
import 'shop.dart';
import 'theme/app_theme.dart';

void main() => runApp(const NBCShopApp());

class NBCShopApp extends StatelessWidget {
  const NBCShopApp({super.key, this.shop});
  final Shop? shop;

  @override
  Widget build(BuildContext context) => MaterialApp(
    debugShowCheckedModeBanner: false,
    title: 'NBC Shop',
    theme: shopTheme(),
    home: ShopShell(shop: shop),
  );
}
