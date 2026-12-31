import 'package:flutter/material.dart';

import '../services/account_session.dart';
import 'account_screen.dart';
import 'product_details_screen.dart';
import 'tracking_screen.dart';

class ShopShell extends StatefulWidget {
  const ShopShell({super.key});
  @override
  State<ShopShell> createState() => _ShopShellState();
}

class _ShopShellState extends State<ShopShell> {
  final _session = AccountSession();
  int _index = 0;
  @override
  void initState() {
    super.initState();
    _session.restore();
  }

  @override
  void dispose() {
    _session.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) => Scaffold(
    body: IndexedStack(
      index: _index,
      children: [
        const ProductDetailsScreen(),
        AccountScreen(
          session: _session,
          onOrders: () => setState(() => _index = 2),
        ),
        TrackingScreen(session: _session),
      ],
    ),
    bottomNavigationBar: NavigationBar(
      selectedIndex: _index,
      onDestinationSelected: (index) => setState(() => _index = index),
      destinations: const [
        NavigationDestination(
          icon: Icon(Icons.shopping_bag_outlined),
          label: 'Product',
        ),
        NavigationDestination(
          icon: Icon(Icons.person_outline),
          label: 'Account',
        ),
        NavigationDestination(
          icon: Icon(Icons.local_shipping_outlined),
          label: 'Tracking',
        ),
      ],
    ),
  );
}
