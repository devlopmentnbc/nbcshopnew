import 'package:flutter_test/flutter_test.dart';
import 'package:nbcshop_mobile/shop.dart';

class FakeShop extends Shop {
  String? opened;
  Json? submitted;
  Json? added;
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
              'slug': 'face-wash',
              'pricing': {'price_formatted': 'LKR 500', 'has_sale': false},
            },
          ],
        };
      case '/cart/add':
        added = data;
        return {'cart_data': cart};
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
