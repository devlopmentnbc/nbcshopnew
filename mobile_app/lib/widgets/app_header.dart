import 'package:flutter/material.dart';

import '../shop.dart';
import '../theme/app_theme.dart';

class AppHeader extends StatelessWidget {
  const AppHeader({
    super.key,
    required this.announcement,
    required this.open,
    required this.search,
    required this.checkout,
    required this.count,
    required this.busy,
  });
  final Json? announcement;
  final ValueChanged<String> open;
  final VoidCallback? search, checkout;
  final int count;
  final bool busy;
  @override
  Widget build(BuildContext context) {
    final ad = announcement;
    return Material(
      color: green,
      child: SafeArea(
        bottom: false,
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            if (ad != null)
              GestureDetector(
                onTap: () => open(ad['link']),
                child: Container(
                  width: double.infinity,
                  padding: const EdgeInsets.symmetric(
                    horizontal: 10,
                    vertical: 7,
                  ),
                  decoration: BoxDecoration(
                    gradient: LinearGradient(
                      colors: [
                        bannerColor(ad['color_start'], lightGreen),
                        bannerColor(ad['color_end'], green),
                      ],
                    ),
                  ),
                  child: Text.rich(
                    TextSpan(
                      text: ad['text'],
                      children: [
                        TextSpan(
                          text: "   ${ad['button_text']}",
                          style: const TextStyle(
                            fontWeight: FontWeight.w800,
                            decoration: TextDecoration.underline,
                          ),
                        ),
                      ],
                    ),
                    textAlign: TextAlign.center,
                    style: TextStyle(
                      fontSize: 12,
                      color: bannerColor(ad['text_color'], Colors.white),
                    ),
                  ),
                ),
              ),
            IconTheme(
              data: const IconThemeData(color: Colors.white),
              child: SizedBox(
                height: 65,
                child: Stack(
                  alignment: Alignment.center,
                  children: [
                    Image.asset(
                      'assets/branding/nbc-logo.webp',
                      height: 42,
                      semanticLabel: 'NBC Shop',
                      color: const Color(0xffa8d65b),
                      colorBlendMode: BlendMode.srcIn,
                    ),
                    Row(
                      children: [
                        IconButton(
                          tooltip: 'Menu',
                          icon: const Icon(Icons.menu),
                          onPressed: () => Scaffold.of(context).openDrawer(),
                        ),
                        const Spacer(),
                        IconButton(
                          tooltip: 'Search',
                          icon: const Icon(Icons.search),
                          onPressed: search,
                        ),
                        IconButton(
                          tooltip: 'Shopping bag',
                          onPressed: checkout,
                          icon: Badge(
                            backgroundColor: lightGreen,
                            label: Text('$count'),
                            child: const Icon(Icons.shopping_bag_outlined),
                          ),
                        ),
                        const SizedBox(width: 8),
                      ],
                    ),
                  ],
                ),
              ),
            ),
            if (busy)
              const LinearProgressIndicator(color: lightGreen, minHeight: 2),
          ],
        ),
      ),
    );
  }
}

class ShopNavigation extends StatelessWidget {
  const ShopNavigation({
    super.key,
    required this.select,
    required this.saved,
    required this.selected,
  });
  final int selected;
  final ValueChanged<int> select;
  final int saved;
  @override
  Widget build(BuildContext context) => NavigationBar(
    backgroundColor: Colors.white,
    indicatorColor: pale,
    height: 68,
    selectedIndex: selected,
    onDestinationSelected: select,
    destinations: [
      const NavigationDestination(
        icon: Icon(Icons.home_outlined),
        label: 'Home',
      ),
      NavigationDestination(
        icon: Badge.count(
          count: saved,
          isLabelVisible: saved > 0,
          child: const Icon(Icons.favorite_border),
        ),
        label: 'Wishlist',
      ),
      const NavigationDestination(
        icon: Icon(Icons.person_outline),
        label: 'Account',
      ),
      const NavigationDestination(
        icon: Icon(Icons.local_shipping_outlined),
        label: 'Tracking',
      ),
    ],
  );
}
