import 'package:flutter/material.dart';

import 'shop.dart';

class Checkout extends StatefulWidget {
  const Checkout({super.key, required this.shop, required this.cart});
  final Shop shop;
  final Json cart;
  @override
  State<Checkout> createState() => _CheckoutState();
}

class _CheckoutState extends State<Checkout> with WidgetsBindingObserver {
  late Json cart = widget.cart;
  final form = GlobalKey<FormState>();
  final fields = <String, String>{};
  Json? quote, order;
  String? method, error;
  bool busy = false;
  String attempt = newAttempt();
  Shop get shop => widget.shop;
  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addObserver(this);
  }

  @override
  void dispose() {
    WidgetsBinding.instance.removeObserver(this);
    super.dispose();
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    if (state == AppLifecycleState.resumed && order?['status'] == 'pending') {
      check();
    }
  }

  Future<void> run(Future<void> Function() action) async {
    if (busy) return;
    setState(() {
      busy = true;
      error = null;
    });
    try {
      await action();
    } catch (e) {
      error = errorText(e);
    } finally {
      if (mounted) setState(() => busy = false);
    }
  }

  void change(Json item, int quantity) => run(() async {
    final response = await shop.request(
      quantity == 0 ? '/cart/remove' : '/cart/update',
      {'cart_key': item['key'], 'quantity': quantity},
    );
    cart = response['cart_data'];
    quote = null;
    method = null;
  });

  void review() {
    if (!form.currentState!.validate()) return;
    run(() async {
      final result = await shop.request('/checkout/calculate-shipping', {
        'country': 'Sri Lanka',
        'city': fields['billing_city'],
        'postal_code': fields['billing_postal_code'] ?? '',
      });
      if (result['total_items'] == 0 || result['currency'] != 'LKR') {
        throw ShopError('Refresh your shopping bag before checkout.');
      }
      quote = result;
      method = null;
    });
  }

  void submit() => run(() async {
    order = await shop.request('/mobile/v1/checkout', {
      ...fields,
      'billing_country': 'Sri Lanka',
      'delivery_same_as_billing': 1,
      'payment_method': method,
      'expected_total': quote!['total'],
      'attempt': attempt,
    });
    if (order!['payment_path'] != null) await pay();
  });
  Future<void> pay() => shop.open(order!['payment_path'], payment: true);
  void check() => run(() async {
    order = await shop.request("/mobile/v1/orders/${order!['number']}");
  });

  Widget field(
    String key,
    String name, {
    TextInputType? type,
    bool optional = false,
  }) => Padding(
    padding: const EdgeInsets.only(bottom: 12),
    child: TextFormField(
      initialValue: fields[key],
      keyboardType: type,
      decoration: InputDecoration(labelText: name),
      onChanged: (v) {
        fields[key] = v.trim();
        if (quote != null) {
          setState(() {
            quote = null;
            method = null;
          });
        }
      },
      validator: (v) {
        if (!optional && (v ?? '').trim().isEmpty) {
          return 'Enter ${name.toLowerCase()}';
        }
        if (key == 'email' &&
            !RegExp(r'^[^@\s]+@[^@\s]+\.[^@\s]+$').hasMatch(v!.trim())) {
          return 'Enter a valid email';
        }
        return null;
      },
    ),
  );

  Widget amount(String label, String value) => Padding(
    padding: const EdgeInsets.symmetric(vertical: 5),
    child: Row(
      children: [
        Expanded(child: Text(label)),
        Text(value, style: const TextStyle(fontWeight: FontWeight.bold)),
      ],
    ),
  );
  Widget heading(String text) => Padding(
    padding: const EdgeInsets.symmetric(vertical: 16),
    child: Text(text, style: Theme.of(context).textTheme.titleLarge),
  );

  List<Widget> confirmation(Json result) {
    final status = result['status'];
    return [
      heading(switch (status) {
        'placed' => 'Order placed · Cash on delivery',
        'paid' => 'Payment confirmed',
        'failed' => 'Payment failed',
        _ => 'Awaiting payment confirmation',
      }),
      SelectableText("Order ${result['number']}"),
      const SizedBox(height: 20),
      if (status == 'pending') ...[
        const Text(
          'Complete payment in your browser, then return here to check the result.',
        ),
        if (result['payment_path'] != null)
          OutlinedButton(
            onPressed: () => run(pay),
            child: const Text('Open hosted payment'),
          ),
        FilledButton(
          onPressed: check,
          child: const Text('Check payment status'),
        ),
      ] else if (status == 'failed')
        FilledButton(
          onPressed: () => setState(() {
            order = null;
            attempt = newAttempt();
            quote = null;
            method = null;
          }),
          child: const Text('Return to checkout'),
        )
      else
        FilledButton(
          onPressed: () => Navigator.pop(context),
          child: const Text('Continue shopping'),
        ),
    ];
  }

  @override
  Widget build(BuildContext context) {
    final q = quote;
    return PopScope(
      canPop: !busy,
      child: Scaffold(
        appBar: AppBar(title: const Text('Checkout')),
        body: SafeArea(
          child: Column(
            children: [
              if (busy) const LinearProgressIndicator(),
              if (error != null)
                Padding(
                  padding: const EdgeInsets.all(12),
                  child: Text(
                    error!,
                    style: TextStyle(
                      color: Theme.of(context).colorScheme.error,
                    ),
                  ),
                ),
              Expanded(
                child: AbsorbPointer(
                  absorbing: busy,
                  child: Form(
                    key: form,
                    child: SingleChildScrollView(
                      padding: const EdgeInsets.all(18),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.stretch,
                        children: [
                          if (order != null)
                            ...confirmation(order!)
                          else if (cart['cart'].isEmpty)
                            const Center(child: Text('Your bag is empty'))
                          else ...[
                            heading('Your bag'),
                            for (final item in cart['cart']) ...[
                              Text(
                                item['name'],
                                style: const TextStyle(
                                  fontWeight: FontWeight.w600,
                                ),
                              ),
                              Row(
                                children: [
                                  Expanded(
                                    child: Text(item['formatted_price_lkr']),
                                  ),
                                  IconButton(
                                    onPressed: () =>
                                        change(item, item['quantity'] - 1),
                                    icon: Icon(
                                      item['quantity'] == 1
                                          ? Icons.delete_outline
                                          : Icons.remove,
                                    ),
                                  ),
                                  Text("${item['quantity']}"),
                                  IconButton(
                                    onPressed: () =>
                                        change(item, item['quantity'] + 1),
                                    icon: const Icon(Icons.add),
                                  ),
                                ],
                              ),
                            ],
                            amount('Subtotal', cart['formatted_subtotal_lkr']),
                            heading('Contact details'),
                            field('name', 'Full name'),
                            field(
                              'email',
                              'Email',
                              type: TextInputType.emailAddress,
                            ),
                            field('phone', 'Phone', type: TextInputType.phone),
                            heading('Billing & delivery · Sri Lanka'),
                            field('billing_address_line1', 'Street address'),
                            field('billing_city', 'City'),
                            field(
                              'billing_postal_code',
                              'Postal code (optional)',
                              optional: true,
                            ),
                            field(
                              'notes',
                              'Order notes (optional)',
                              optional: true,
                            ),
                            if (q == null)
                              FilledButton(
                                onPressed: review,
                                child: const Text('Review order'),
                              )
                            else ...[
                              amount('Shipping', q['formatted_shipping']),
                              amount('Total', q['formatted_total']),
                              heading('Payment method'),
                              RadioGroup<String>(
                                groupValue: method,
                                onChanged: (v) => setState(() => method = v),
                                child: Column(
                                  children: [
                                    if (q['cod_available'])
                                      const RadioListTile(
                                        value: 'cash_on_delivery',
                                        title: Text('Cash on delivery'),
                                      ),
                                    if (q['card_available'])
                                      const RadioListTile(
                                        value: 'pay_online',
                                        title: Text(
                                          'Pay by card · CyberSource',
                                        ),
                                      ),
                                  ],
                                ),
                              ),
                              if (!q['cod_available'] && !q['card_available'])
                                const Text(
                                  'No payment methods available for this order.',
                                ),
                              FilledButton(
                                onPressed: method == null ? null : submit,
                                child: Text(
                                  method == 'pay_online'
                                      ? 'Continue to payment'
                                      : 'Place order',
                                ),
                              ),
                            ],
                          ],
                        ],
                      ),
                    ),
                  ),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}
