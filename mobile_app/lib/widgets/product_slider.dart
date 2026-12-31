import 'package:flutter/material.dart';

import '../shop.dart';
import '../theme/app_theme.dart';
import 'carousel.dart';

class ProductSlider extends StatelessWidget {
  const ProductSlider({
    super.key,
    required this.title,
    required this.open,
    required this.items,
    required this.details,
    required this.add,
    required this.saved,
    required this.toggle,
  });
  final String title;
  final ValueChanged<String> open;
  final List<Json> items;
  final ValueChanged<Json> details;
  final ValueChanged<Json>? add;
  final ValueChanged<Json> toggle;
  final Set<int> saved;
  @override
  Widget build(BuildContext context) {
    if (items.isEmpty) return const SizedBox.shrink();
    final scale = MediaQuery.textScalerOf(context).scale(16) / 16;
    return Padding(
      padding: const EdgeInsets.fromLTRB(18, 26, 0, 16),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(title, style: heading),
          TextButton(
            onPressed: () => open('/shop'),
            child: const Text('View All →'),
          ),
          LayoutBuilder(
            builder: (_, size) {
              final fraction = items.length == 1
                  ? 1.0
                  : size.maxWidth < 558
                  ? 1 / 1.2
                  : size.maxWidth < 974
                  ? 0.5
                  : 1 / 3;
              final imageHeight = (size.maxWidth * fraction * .72).clamp(
                150.0,
                296.0,
              );
              return SizedBox(
                height: imageHeight + 96 + 132 * scale,
                child: ShopCarousel(
                  fraction: fraction,
                  arrows: true,
                  children: [
                    for (final p in items)
                      ProductCard(
                        product: p,
                        height: imageHeight,
                        details: details,
                        add: add,
                        saved: saved.contains(p['id']),
                        toggle: toggle,
                      ),
                  ],
                ),
              );
            },
          ),
        ],
      ),
    );
  }
}

class ProductCard extends StatelessWidget {
  const ProductCard({
    super.key,
    required this.product,
    required this.height,
    required this.details,
    required this.add,
    required this.saved,
    required this.toggle,
  });
  final Json product;
  final double height;
  final ValueChanged<Json> details;
  final ValueChanged<Json>? add;
  final bool saved;
  final ValueChanged<Json> toggle;
  @override
  Widget build(BuildContext context) {
    final p = product;
    final price = p['pricing'];
    final available = price['price_formatted'] != 'N/A';
    return Card(
      margin: const EdgeInsets.only(right: 12, bottom: 10),
      clipBehavior: Clip.antiAlias,
      color: Colors.white,
      shadowColor: Colors.black26,
      elevation: 3,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          InkWell(
            onTap: () => details(p),
            child: Stack(
              children: [
                Container(
                  height: height,
                  color: pale,
                  width: double.infinity,
                  child: photo(p['image']),
                ),
                if (p['id'] != null)
                  Positioned(
                    top: 6,
                    right: 6,
                    child: IconButton.filledTonal(
                      tooltip: saved
                          ? 'Remove from wishlist'
                          : 'Save to wishlist',
                      style: IconButton.styleFrom(
                        backgroundColor: Colors.white,
                      ),
                      onPressed: () => toggle(p),
                      icon: Icon(
                        saved ? Icons.favorite : Icons.favorite_border,
                        color: green,
                      ),
                    ),
                  ),
              ],
            ),
          ),
          Expanded(
            child: Padding(
              padding: const EdgeInsets.fromLTRB(14, 10, 14, 12),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  Text(
                    p['brand'] ?? 'NBC Shop',
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: const TextStyle(color: green, fontSize: 12),
                  ),
                  Text(
                    p['name'],
                    maxLines: 2,
                    overflow: TextOverflow.ellipsis,
                    style: heading.copyWith(fontSize: 16),
                  ),
                  if ((p['reviews'] ?? 0) > 0)
                    Text(
                      "★ ${(p['rating'] as num).toStringAsFixed(1)}  (${p['reviews']})",
                      style: const TextStyle(color: green, fontSize: 12),
                    ),
                  const Spacer(),
                  if (price['has_sale'] == true)
                    Text(
                      price['regular_formatted'] ?? '',
                      style: const TextStyle(
                        decoration: TextDecoration.lineThrough,
                        fontSize: 12,
                      ),
                    ),
                  Row(
                    children: [
                      Expanded(
                        child: Text(
                          available ? price['price_formatted'] : 'Unavailable',
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                          style: const TextStyle(fontWeight: FontWeight.bold),
                        ),
                      ),
                      if (price['has_sale'] == true)
                        Badge(
                          backgroundColor: lightGreen,
                          label: Text("-${price['discount_percent']}%"),
                        ),
                    ],
                  ),
                  const SizedBox(height: 6),
                  OutlinedButton.icon(
                    onPressed: available && add != null ? () => add!(p) : null,
                    icon: const Icon(Icons.shopping_bag_outlined, size: 16),
                    label: const Text('Add To Cart'),
                  ),
                ],
              ),
            ),
          ),
        ],
      ),
    );
  }
}
