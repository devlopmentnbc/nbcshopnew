import 'package:flutter/material.dart';

import '../services/sample_product_service.dart';
import '../services/api_client.dart';
import '../models/product.dart';
import '../widgets/quantity_selector.dart';
import '../widgets/nbc_app_bar.dart';
import '../widgets/nbc_footer.dart';

class ProductDetailsScreen extends StatefulWidget {
  const ProductDetailsScreen({super.key, this.slug});
  final String? slug;

  @override
  State<ProductDetailsScreen> createState() => _ProductDetailsScreenState();
}

class _ProductDetailsScreenState extends State<ProductDetailsScreen> {
  Product _product = SampleProductService.product;
  final _api = ApiClient();
  String get _slug =>
      widget.slug ?? const String.fromEnvironment('PRODUCT_SLUG');
  bool _loading = false;
  String? _error;
  bool get _live => _slug.isNotEmpty;
  int _selectedVariant = 0;
  int _quantity = 1;

  @override
  void initState() {
    super.initState();
    if (_live) _load();
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      if (_slug.isEmpty) {
        throw const ApiException(
          'Choose a product by configuring PRODUCT_SLUG.',
        );
      }
      final result = await _api.request(
        'products/${Uri.encodeComponent(_slug)}',
      );
      if (mounted) {
        setState(() {
          _product = Product.fromJson(
            result['product'] as Map<String, dynamic>,
          );
          _selectedVariant = 0;
          _quantity =
              _product.variants.isNotEmpty && _product.variants.first.stock > 0
              ? 1
              : 0;
        });
      }
    } catch (error) {
      if (mounted) setState(() => _error = error.toString());
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  @override
  void dispose() {
    _api.close();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    if (_loading || _error != null) {
      return Scaffold(
        appBar: const NbcAppBar(title: 'Product details'),
        body: Center(
          child: _loading
              ? const CircularProgressIndicator()
              : Padding(
                  padding: const EdgeInsets.all(24),
                  child: Column(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Text(_error!),
                      const SizedBox(height: 16),
                      FilledButton(
                        onPressed: _load,
                        child: const Text('Try again'),
                      ),
                    ],
                  ),
                ),
        ),
      );
    }
    final variant = _product.variants.isEmpty
        ? const ProductVariant(label: 'Unavailable', priceLkr: 0, stock: 0)
        : _product.variants[_selectedVariant];
    final available = variant.stock > 0;

    return Scaffold(
      appBar: const NbcAppBar(title: 'Product details'),
      body: SafeArea(
        child: SingleChildScrollView(
          padding: const EdgeInsets.all(20),
          child: Center(
            child: ConstrainedBox(
              constraints: const BoxConstraints(maxWidth: 600),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  const Text('PRODUCT DETAILS'),
                  const SizedBox(height: 12),
                  if (!_live)
                    Container(
                      width: double.infinity,
                      padding: const EdgeInsets.all(12),
                      decoration: BoxDecoration(
                        color: theme.colorScheme.secondaryContainer,
                        borderRadius: BorderRadius.circular(12),
                      ),
                      child: const Text(
                        'Sample preview — product data is not connected yet.',
                      ),
                    ),
                  const SizedBox(height: 20),
                  // Offline placeholder until real product images are available.
                  if (_product.images.isNotEmpty)
                    SizedBox(
                      height: 260,
                      child: PageView(
                        children: _product.images
                            .map(
                              (url) => Image.network(
                                url,
                                fit: BoxFit.contain,
                                semanticLabel: _product.name,
                                errorBuilder: (_, error, stack) => const Center(
                                  child: Text('Product image unavailable'),
                                ),
                              ),
                            )
                            .toList(),
                      ),
                    )
                  else
                    Container(
                      height: 240,
                      width: double.infinity,
                      decoration: BoxDecoration(
                        color: const Color(0xFFEAF0E7),
                        borderRadius: BorderRadius.circular(24),
                      ),
                      child: const Column(
                        mainAxisAlignment: MainAxisAlignment.center,
                        children: [
                          Icon(
                            Icons.spa_outlined,
                            size: 88,
                            color: Color(0xFF286345),
                          ),
                          SizedBox(height: 12),
                          Text(
                            'Product image placeholder',
                            textAlign: TextAlign.center,
                          ),
                        ],
                      ),
                    ),
                  const SizedBox(height: 24),
                  Text(_product.name, style: theme.textTheme.headlineSmall),
                  const SizedBox(height: 12),
                  Text(
                    'LKR ${variant.priceLkr.toStringAsFixed(2)}',
                    style: theme.textTheme.headlineSmall?.copyWith(
                      color: theme.colorScheme.primary,
                      fontWeight: FontWeight.bold,
                    ),
                  ),
                  const SizedBox(height: 8),
                  Text(
                    available
                        ? 'In stock • ${variant.stock} available'
                        : 'Out of stock',
                    style: TextStyle(
                      color: available
                          ? theme.colorScheme.primary
                          : theme.colorScheme.error,
                    ),
                  ),
                  const SizedBox(height: 24),
                  Text('Size', style: theme.textTheme.titleMedium),
                  const SizedBox(height: 8),
                  Wrap(
                    spacing: 8,
                    runSpacing: 8,
                    children: List.generate(
                      _product.variants.length,
                      (index) => ChoiceChip(
                        label: Text(_product.variants[index].label),
                        selected: index == _selectedVariant,
                        onSelected: (_) => setState(() {
                          _selectedVariant = index;
                          _quantity = _product.variants[index].stock > 0
                              ? 1
                              : 0;
                        }),
                      ),
                    ),
                  ),
                  const SizedBox(height: 24),
                  Text('Quantity', style: theme.textTheme.titleMedium),
                  const SizedBox(height: 8),
                  QuantitySelector(
                    quantity: _quantity,
                    maxQuantity: variant.stock,
                    onChanged: (value) => setState(() => _quantity = value),
                  ),
                  const SizedBox(height: 20),
                  Text(
                    'Subtotal: LKR ${(variant.priceLkr * _quantity).toStringAsFixed(2)}',
                    style: theme.textTheme.titleMedium,
                  ),
                  const SizedBox(height: 24),
                  if (widget.slug != null && variant.id != null)
                    FilledButton.icon(
                      onPressed:
                          available && _quantity > 0 && variant.priceLkr > 0
                          ? () =>
                                Navigator.pop(context, (variant.id!, _quantity))
                          : null,
                      icon: const Icon(Icons.shopping_bag_outlined),
                      label: const Text('Add To Cart'),
                    ),
                  const Divider(),
                  const SizedBox(height: 12),
                  Text(
                    'About this product',
                    style: theme.textTheme.titleMedium,
                  ),
                  const SizedBox(height: 8),
                  Text(_product.description, style: theme.textTheme.bodyLarge),
                  const NbcFooter(),
                  const SizedBox(height: 24),
                ],
              ),
            ),
          ),
        ),
      ),
    );
  }
}
