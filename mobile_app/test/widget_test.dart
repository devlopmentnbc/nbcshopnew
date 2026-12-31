import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:nbcshop_mobile/checkout.dart';
import 'package:nbcshop_mobile/shop.dart';
import 'package:nbcshop_mobile/main.dart';

class FakeShop extends Shop {
  String? opened;
  Json? submitted;
  final cart = {
    'cart': [
      {'name': 'Face wash', 'quantity': 1, 'formatted_price_lkr': 'LKR 500'},
    ],
    'total_items': 1,
    'formatted_subtotal_lkr': 'LKR 500',
  };

  @override
  Future<void> open(String link, {bool payment = false}) async {
    expect(payment, isTrue);
    opened = link;
  }

  @override
  Future<Json> request(String path, [Json? data]) async {
    switch (path) {
      case '/mobile/v1/home':
        return {
          'brands': [],
          'banners': [],
          'announcement': {
            'text': 'NBC offers',
            'button_text': 'Shop Now',
            'link': '/shop',
          },
          'stories': {
            '1': {'title': 'First story'},
            '2': {'title': 'Second story'},
          },
          'categories': [
            {'name': 'Bath & Body', 'link': '/shop'},
          ],
          'sale': [],
          'best': [],
          'new': [
            {
              'name': 'Face wash',
              'id': 5,
              'pricing': {'price_formatted': 'LKR 500', 'has_sale': false},
            },
          ],
        };
      case '/cart/items':
        return cart;
      case '/checkout/calculate-shipping':
        return {
          'total_items': 1,
          'currency': 'LKR',
          'formatted_shipping': 'LKR 100',
          'formatted_total': 'LKR 600',
          'total': 600,
          'card_available': true,
          'cod_available': true,
        };
      case '/mobile/v1/checkout':
        submitted = data;
        return data!['payment_method'] == 'pay_online'
            ? {'status': 'pending', 'number': 'A', 'payment_path': '/pay'}
            : {'status': 'placed', 'number': 'A'};
      case '/mobile/v1/orders/A':
        return {'status': 'paid', 'number': 'A'};
      default:
        throw StateError(path);
    }
  }
}

void main() {
  testWidgets('Phone layout, wishlist and home navigation', (tester) async {
    tester.view.physicalSize = const Size(360, 740);
    tester.view.devicePixelRatio = 1;
    addTearDown(tester.view.resetPhysicalSize);
    addTearDown(tester.view.resetDevicePixelRatio);
    await tester.pumpWidget(NbcApp(shop: FakeShop()));
    await tester.pumpAndSettle();
    expect(find.textContaining('NBC offers'), findsOneWidget);
    await tester.tap(find.byTooltip('Save to wishlist'));
    await tester.pumpAndSettle();
    await tester.tap(find.text('Wishlist'));
    await tester.pumpAndSettle();
    expect(find.text('Your wishlist'), findsOneWidget);
    await tester.tap(find.text('Home'));
    await tester.pumpAndSettle();
    await tester.drag(find.byType(ListView).first, const Offset(0, -550));
    await tester.pumpAndSettle();
    expect(find.text('First story'), findsOneWidget);
    expect(find.text('Bath & Body'), findsOneWidget);
    expect(tester.takeException(), isNull);
  });
  testWidgets('Featured products are searchable', (tester) async {
    await tester.pumpWidget(NbcApp(shop: FakeShop()));
    await tester.pumpAndSettle();
    expect(find.text('Face wash'), findsOneWidget);
    await tester.tap(find.byTooltip('Search'));
    await tester.pumpAndSettle();
    await tester.enterText(find.byType(TextField), 'shampoo');
    await tester.pumpAndSettle();
    expect(find.text('No featured products found.'), findsOneWidget);
  });
  for (final card in [false, true]) {
    testWidgets(
      card
          ? 'Browser return requires server confirmation'
          : 'COD uses reviewed total',
      (tester) async {
        final shop = FakeShop();
        await tester.pumpWidget(
          MaterialApp(
            home: Checkout(shop: shop, cart: shop.cart),
          ),
        );
        Future<void> tap(String label) async {
          final target = find.text(label);
          await tester.ensureVisible(target);
          await tester.pumpAndSettle();
          await tester.tap(target);
          await tester.pumpAndSettle();
        }

        await tap('Review order');
        expect(find.text('Enter full name'), findsOneWidget);
        var i = 0;
        for (final value in [
          'Test',
          'test@example.com',
          '0710000000',
          '1 Lake Road',
          'Colombo',
        ]) {
          await tester.enterText(find.byType(TextFormField).at(i++), value);
        }
        await tap('Review order');
        await tap(card ? 'Pay by card · CyberSource' : 'Cash on delivery');
        await tap(card ? 'Continue to payment' : 'Place order');
        expect(shop.submitted?['expected_total'], 600);
        if (card) {
          expect(shop.opened, '/pay');
          expect(find.text('Payment confirmed'), findsNothing);
          await tap('Check payment status');
          expect(find.text('Payment confirmed'), findsOneWidget);
        } else {
          expect(shop.opened, isNull);
          expect(find.textContaining('Order placed'), findsOneWidget);
        }
      },
    );
  }
}
