import 'package:flutter/material.dart';

import '../services/account_session.dart';
import '../shop.dart';
import '../widgets/app_header.dart';
import 'account_screen.dart';
import 'home/home_screen.dart';
import 'tracking_screen.dart';

class ShopShell extends StatefulWidget {
  const ShopShell({super.key, this.shop});
  final Shop? shop;
  @override
  State<ShopShell> createState() => _ShopShellState();
}

class _ShopShellState extends State<ShopShell> {
  final _session = AccountSession();
  final _home = GlobalKey<StorefrontState>();
  late final Shop _shop = widget.shop ?? Shop();
  int _tab = 0;
  int _saved = 0;

  @override
  void initState() {
    super.initState();
    _shop.accountToken = () => _session.api.token;
    _session.restore();
  }

  @override
  void dispose() {
    _shop.accountToken = null;
    if (widget.shop == null) _shop.close();
    _session.dispose();
    super.dispose();
  }

  void _select(int tab) {
    if (tab == 0 || tab == 1) {
      _home.currentState?.showSection(favorites: tab == 1);
    }
    setState(() => _tab = tab);
  }

  @override
  Widget build(BuildContext context) => Scaffold(
    body: IndexedStack(
      index: _tab < 2 ? 0 : _tab - 1,
      children: [
        TickerMode(
          enabled: _tab < 2,
          child: Storefront(
            key: _home,
            shop: _shop,
            onSaved: (count) => setState(() => _saved = count),
            onHome: () => setState(() => _tab = 0),
          ),
        ),
        TickerMode(
          enabled: _tab == 2,
          child: AccountScreen(session: _session, onOrders: () => _select(3)),
        ),
        TickerMode(
          enabled: _tab == 3,
          child: TrackingScreen(session: _session),
        ),
      ],
    ),
    bottomNavigationBar: ShopNavigation(
      saved: _saved,
      selected: _tab,
      select: _select,
    ),
  );
}
