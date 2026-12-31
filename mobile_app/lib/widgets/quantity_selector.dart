import 'package:flutter/material.dart';

class QuantitySelector extends StatelessWidget {
  const QuantitySelector({
    super.key,
    required this.quantity,
    required this.maxQuantity,
    required this.onChanged,
  });
  final int quantity;
  final int maxQuantity;
  final ValueChanged<int> onChanged;

  @override
  Widget build(BuildContext context) => Row(
    mainAxisSize: MainAxisSize.min,
    children: [
      IconButton.outlined(
        tooltip: 'Decrease quantity',
        onPressed: quantity > 1 ? () => onChanged(quantity - 1) : null,
        icon: const Icon(Icons.remove),
      ),
      Padding(
        padding: const EdgeInsets.symmetric(horizontal: 20),
        child: Semantics(
          liveRegion: true,
          label: 'Quantity',
          child: Text('$quantity'),
        ),
      ),
      IconButton.outlined(
        tooltip: 'Increase quantity',
        onPressed: quantity < maxQuantity
            ? () => onChanged(quantity + 1)
            : null,
        icon: const Icon(Icons.add),
      ),
    ],
  );
}
