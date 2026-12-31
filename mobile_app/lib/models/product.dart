class ProductVariant {
  const ProductVariant({
    required this.label,
    required this.priceLkr,
    required this.stock,
  });
  final String label;
  final double priceLkr;
  final int stock;
}

class Product {
  const Product({
    required this.name,
    required this.description,
    required this.variants,
    this.images = const [],
  });
  final String name;
  final String description;
  final List<ProductVariant> variants;
  final List<String> images;

  factory Product.fromJson(Map<String, dynamic> json) => Product(
    name: json['name'] as String,
    description: json['description'] as String? ?? '',
    images: (json['images'] as List? ?? []).cast<String>(),
    variants: (json['variants'] as List)
        .map(
          (item) => ProductVariant(
            label: item['label'] as String,
            priceLkr: (item['price_lkr'] as num).toDouble(),
            stock: item['stock'] as int,
          ),
        )
        .toList(),
  );
}
