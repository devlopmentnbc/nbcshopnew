import 'package:flutter/material.dart';

import '../../shop.dart';
import '../../checkout.dart';
import '../product_details_screen.dart';
import '../customer_care_screen.dart';
import '../../widgets/nbc_logo.dart';
import '../../theme/app_theme.dart';
import '../../widgets/app_header.dart';
import '../../widgets/home_sections.dart';
import '../../widgets/product_slider.dart';
import '../../widgets/app_footer.dart';

class Storefront extends StatefulWidget {
  const Storefront({
    super.key,
    required this.shop,
    required this.onHome,
    required this.onSaved,
  });
  final VoidCallback onHome;
  final ValueChanged<int> onSaved;
  final Shop shop;
  @override
  State<Storefront> createState() => StorefrontState();
}

class StorefrontState extends State<Storefront> {
  Shop get shop => widget.shop;
  Json? home;
  Json cart = {};
  String? error;
  bool busy = false;
  String query = '';
  @override
  void initState() {
    super.initState();
    reload();
  }

  Future<void> run(Future<void> Function() action) async {
    if (busy) return;
    setState(() => busy = true);
    try {
      await action();
    } catch (e) {
      if (mounted) {
        if (home == null) {
          error = errorText(e);
        } else {
          ScaffoldMessenger.of(context)
              .showSnackBar(SnackBar(content: Text(errorText(e))));
        }
      }
    } finally {
      if (mounted) setState(() => busy = false);
    }
  }

  Future<void> reload() => run(() async {
    error = null;
    final data = await shop.request('/mobile/v1/home');
    cart = await shop.request('/cart/items');
    home = data;
  });

  Future<void> add(Json product) => run(() async {
    final item = await shop.request('/cart/product/${product["id"]}');
    if (!mounted) return;
    final variants = (item['variants'] as List).cast<Json>();
    final selection = await showModalBottomSheet<Json>(
      context: context,
      showDragHandle: true,
      builder: (ctx) => SafeArea(
        child: ListView(
          shrinkWrap: true,
          children: [
            Padding(
              padding: const EdgeInsets.all(16),
              child: Text(
                item['name'],
                style: Theme.of(ctx).textTheme.titleMedium,
              ),
            ),
            if (variants.isEmpty)
              const ListTile(title: Text('Currently unavailable')),
            for (final variant in variants)
              ListTile(
                enabled: variant['stock'] > 0,
                title: Text(variant['value_name']),
                subtitle: Text(
                  variant['stock'] > 0
                      ? variant['price_formatted']
                      : 'Out of stock',
                ),
                trailing: const Icon(Icons.add_shopping_cart),
                onTap: () => Navigator.pop(ctx, variant),
              ),
          ],
        ),
      ),
    );
    if (selection == null) return;
    await addVariant(item['id'], selection['id'], 1);
  });

  Future<void> addVariant(int productId, int variantId, int quantity) async {
    final result = await shop.request('/cart/add', {
      'product_id': productId,
      'quantity': quantity,
      'attribute_value_id': variantId,
    });
    cart = result['cart_data'];
    if (mounted) {
      ScaffoldMessenger.of(context)
          .showSnackBar(const SnackBar(content: Text('Added to your bag')));
    }
  }

  Future<void> details(Json product) async {
    final String? slug = product['slug'];
    if (slug == null || slug.isEmpty) {
      if (product['link'] != null) open(product['link']);
      return;
    }
    final selection = await Navigator.push<(int, int)>(
      context,
      MaterialPageRoute(builder: (_) => ProductDetailsScreen(slug: slug)),
    );
    if (mounted && selection != null) {
      await run(() => addVariant(product['id'], selection.$1, selection.$2));
    }
  }

  Future<void> checkout() async {
    await Navigator.push(
      context,
      MaterialPageRoute(
        builder: (_) => Checkout(shop: shop, cart: cart),
      ),
    );
    if (mounted) await reload();
  }

  final scroll = ScrollController();
  final saved = <int, Json>{};
  bool searching = false;
  bool wishlist = false;

  @override
  void dispose() {
    scroll.dispose();
    super.dispose();
  }

  void open(String link) => run(() => shop.open(link));
  void showSection({bool search = false, bool favorites = false}) {
    if (!favorites) widget.onHome();
    if (scroll.hasClients) scroll.jumpTo(0);
    setState(() {
      searching = search;
      wishlist = favorites;
      query = '';
    });
  }

  void toggle(Json item) => setState(() {
    final int id = item['id'];
    if (saved.remove(id) == null) saved[id] = item;
    widget.onSaved(saved.length);
  });

  Widget rail(String name, List items) => ProductSlider(
    title: name,
    items: items.cast<Json>(),
    details: details,
    open: open,
    add: busy ? null : add,
    saved: saved.keys.toSet(),
    toggle: toggle,
  );

  List<Widget> sections(Json data) {
    final List categories = data['categories'] ?? [];
    if (wishlist) {
      return [
        if (saved.isEmpty)
          const Padding(
            padding: EdgeInsets.all(36),
            child: Text(
              'Tap the heart on a product to save it here for this visit.',
              textAlign: TextAlign.center,
            ),
          )
        else
          rail('Your wishlist', saved.values.toList()),
        TextButton(
          onPressed: () => showSection(),
          child: const Text('Back to home'),
        ),
      ];
    }
    if (searching) {
      final results = <Object, Json>{};
      for (final p in [...data['new'], ...data['sale'], ...data['best']]) {
        if ("${p['name']} ${p['brand']}".toLowerCase().contains(query)) {
          results[p['id'] ?? p['name']] = p;
        }
      }
      return [
        Padding(
          padding: const EdgeInsets.all(16),
          child: TextField(
            autofocus: true,
            onChanged: (v) => setState(() => query = v.trim().toLowerCase()),
            decoration: InputDecoration(
              prefixIcon: const Icon(Icons.search),
              hintText: 'Search featured products',
              suffixIcon: IconButton(
                tooltip: 'Close search',
                onPressed: () => showSection(),
                icon: const Icon(Icons.close),
              ),
            ),
          ),
        ),
        if (results.isEmpty)
          const Center(child: Text('No featured products found.'))
        else
          rail('Featured products', results.values.toList()),
        TextButton(
          onPressed: () =>
              open('/shop?search=${Uri.encodeQueryComponent(query)}'),
          child: const Text('Search the full shop →'),
        ),
      ];
    }
    return [
      HeroBanner(banners: data['banners'], open: open),
      if (data['brands'].isNotEmpty)
        BrandSlider(
          brands: data['brands'],
          open: open,
          background: data['brands_background'],
        ),
      rail('Shop our New Arrivals', data['new']),
      if (data['promotion'] != null)
        StorySection(story: data['promotion'], open: open),
      rail('Shop products on sale', data['sale']),
      if (data['stories']?['1'] != null)
        StorySection(story: data['stories']['1'], open: open),
      ColoredBox(
        color: pale,
        child: rail('Shop our Best Sellers', data['best']),
      ),
      if (categories.isNotEmpty) CategorySlider(items: categories, open: open),
      if (data['stories']?['2'] != null)
        StorySection(story: data['stories']['2'], open: open),
      AppFooter(open: open),
    ];
  }

  @override
  Widget build(BuildContext context) {
    final data = home;
    return Scaffold(
      drawer: Drawer(
        child: SafeArea(
          child: ListView(
            children: [
              Padding(
                padding: const EdgeInsets.all(22),
                child: const NbcLogo(),
              ),
              ListTile(
                leading: const Icon(Icons.home_outlined),
                title: const Text('Home'),
                onTap: () {
                  Navigator.pop(context);
                  showSection();
                },
              ),
              ListTile(
                leading: const Icon(Icons.storefront),
                title: const Text('Shop all products'),
                onTap: () {
                  Navigator.pop(context);
                  open('/shop');
                },
              ),
              if (data != null)
                for (final c in data['categories'] ?? [])
                  ListTile(
                    title: Text(c['name']),
                    trailing: const Icon(Icons.chevron_right),
                    onTap: () {
                      Navigator.pop(context);
                      open(c['link']);
                    },
                  ),
              const Divider(),
              ListTile(
                title: const Text('Customer care'),
                onTap: () {
                  Navigator.pop(context);
                  Navigator.push(
                    context,
                    MaterialPageRoute(
                      builder: (_) => const CustomerCareScreen(),
                    ),
                  );
                },
              ),
            ],
          ),
        ),
      ),

      body: Column(
        children: [
          AppHeader(
            announcement: data?['announcement'],
            open: open,
            search: data == null ? null : () => showSection(search: !searching),
            checkout: busy || data == null ? null : checkout,
            count: cart['total_items'] ?? 0,
            busy: busy,
          ),
          Expanded(
            child: data == null
                ? Center(
                    child: error == null
                        ? const CircularProgressIndicator()
                        : Column(
                            mainAxisSize: MainAxisSize.min,
                            children: [
                              Text(error!, textAlign: TextAlign.center),
                              FilledButton(
                                onPressed: reload,
                                child: const Text('Retry'),
                              ),
                            ],
                          ),
                  )
                : RefreshIndicator(
                    onRefresh: reload,
                    child: ListView(
                      controller: scroll,
                      physics: const AlwaysScrollableScrollPhysics(),
                      padding: EdgeInsets.zero,
                      children: sections(data),
                    ),
                  ),
          ),
        ],
      ),
    );
  }
}
