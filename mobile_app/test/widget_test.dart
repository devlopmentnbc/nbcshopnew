import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:nbcshop_mobile/checkout.dart';

import 'fake_shop.dart';

import 'package:nbcshop_mobile/main.dart';

void main() {
  setUp(() => FlutterSecureStorage.setMockInitialValues({}));
  testWidgets(
    'Product details send the selected variant and quantity to the home cart',
    (tester) async {
      final shop = FakeShop();
      await http.runWithClient(
        () async {
          await tester.pumpWidget(NBCShopApp(shop: shop));
          await tester.pumpAndSettle();
          final image = find.byIcon(Icons.local_florist_outlined).first;
          await tester.drag(find.byType(ListView).first, const Offset(0, -370));
          await tester.pumpAndSettle();
          await tester.tap(image);
          await tester.pumpAndSettle();
          final plus = find.byTooltip('Increase quantity');
          await tester.ensureVisible(plus);
          await tester.pumpAndSettle();
          await tester.tap(plus);
          await tester.pump();
          final add = find.text('Add To Cart');
          await tester.ensureVisible(add);
          await tester.pumpAndSettle();
          await tester.tap(add);
          await tester.pumpAndSettle();
          expect(shop.added, {
            'product_id': 5,
            'attribute_value_id': 33,
            'quantity': 2,
          });
        },
        () => MockClient((request) async {
          expect(request.url.path, '/api/mobile/products/face-wash');
          return http.Response(
            '{"product":{"name":"Face wash","variants":[{"id":33,"label":"100 ml","stock":5,"price_lkr":500}]}}',
            200,
          );
        }),
      );
    },
  );

  testWidgets('Phone layout, wishlist and home navigation', (tester) async {
    tester.view.physicalSize = const Size(360, 740);
    tester.view.devicePixelRatio = 1;
    addTearDown(tester.view.resetPhysicalSize);
    addTearDown(tester.view.resetDevicePixelRatio);
    await tester.pumpWidget(NBCShopApp(shop: FakeShop()));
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
    await tester.pumpWidget(NBCShopApp(shop: FakeShop()));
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
