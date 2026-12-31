import '../models/product.dart';

/// Demonstration data only, not actual NBC Shop products or prices.
class SampleProductService {
  static const product = Product(
    name: 'Sample botanical body lotion',
    description:
        'A sample product for previewing the product details layout. '
        'Choose a size and quantity to try the controls. '
        'Real descriptions, images, prices and availability will come from '
        'the NBC Shop website when the API is connected.',
    variants: [
      ProductVariant(label: '100 ml', priceLkr: 1250, stock: 8),
      ProductVariant(label: '200 ml', priceLkr: 2200, stock: 3),
      ProductVariant(label: '500 ml', priceLkr: 4800, stock: 0),
    ],
  );
}
