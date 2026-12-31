import 'package:flutter_secure_storage/flutter_secure_storage.dart';

import 'fake_shop.dart';

import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:nbcshop_mobile/main.dart';
import 'package:nbcshop_mobile/screens/tracking_screen.dart';
import 'package:nbcshop_mobile/services/account_session.dart';
import 'package:nbcshop_mobile/services/api_client.dart';

class TrackingApi extends ApiClient {
  final paths = <String>[];
  @override
  Future<Map<String, dynamic>> request(
    String path, {
    Map<String, dynamic>? body,
  }) async {
    paths.add(path);
    if (path.startsWith('orders?')) return {'orders': [], 'next_page': null};
    return {
      'order': {
        'order_number': 'NBC-123',
        'status': 'processing',
        'citypak_tracking_number': 'CP-123',
        'citypak_status': 'Dispatched',
        'history': [
          {'status': 'Dispatched', 'action_datetime': '31-12-2026 10:00'},
        ],
      },
    };
  }
}

void main() {
  setUp(() => FlutterSecureStorage.setMockInitialValues({}));
  testWidgets('Account navigation opens validated registration form', (
    tester,
  ) async {
    await tester.pumpWidget(NBCShopApp(shop: FakeShop()));
    await tester.tap(find.text('Account'));
    await tester.pumpAndSettle();
    await tester.tap(find.widgetWithText(OutlinedButton, 'Create account'));
    await tester.pumpAndSettle();
    expect(find.text('Mobile number'), findsOneWidget);
    expect(find.text('Email'), findsOneWidget);
    final submit = find.widgetWithText(FilledButton, 'Create account');
    await tester.ensureVisible(submit);
    await tester.pumpAndSettle();
    await tester.tap(submit);
    await tester.pumpAndSettle();
    expect(find.text('Enter a valid email address'), findsOneWidget);
    expect(find.text('Use at least 8 characters'), findsOneWidget);
    expect(tester.takeException(), isNull);
  });

  testWidgets('Tracking requires login and does not show fabricated orders', (
    tester,
  ) async {
    await tester.pumpWidget(NBCShopApp(shop: FakeShop()));
    await tester.tap(find.text('Tracking'));
    await tester.pumpAndSettle();
    expect(find.text('Sign in to track orders'), findsOneWidget);
    expect(find.text('My orders'), findsNothing);
  });

  testWidgets('Tracking shows backend events and clears them on logout', (
    tester,
  ) async {
    final api = TrackingApi();
    final session = AccountSession(client: api)..user = {'id': 1};
    await tester.pumpWidget(
      MaterialApp(home: TrackingScreen(session: session)),
    );
    await tester.pumpAndSettle();
    expect(find.text('No orders linked to your account yet.'), findsOneWidget);
    await tester.enterText(find.byType(TextField), 'NBC-123');
    await tester.tap(find.widgetWithText(FilledButton, 'Track order'));
    await tester.pumpAndSettle();
    expect(api.paths, contains('orders/NBC-123/tracking'));
    expect(find.text('Citypak tracking: CP-123'), findsOneWidget);
    expect(find.text('Dispatched'), findsOneWidget);
    session.api.onUnauthorized!();
    await tester.pumpAndSettle();
    expect(find.text('Citypak tracking: CP-123'), findsNothing);
    expect(find.text('Sign in to track orders'), findsOneWidget);
    await tester.pumpWidget(const SizedBox());
    session.dispose();
  });
}
