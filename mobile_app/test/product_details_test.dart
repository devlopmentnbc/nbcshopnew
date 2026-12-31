import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:nbcshop_mobile/screens/product_details_screen.dart';

void main() {
  testWidgets('Selection respects stock and updates subtotal', (tester) async {
    await tester.pumpWidget(const MaterialApp(home: ProductDetailsScreen()));
    expect(find.text('Sample botanical body lotion'), findsOneWidget);
    final increase = find.byWidgetPredicate(
      (widget) => widget is IconButton && widget.tooltip == 'Increase quantity',
    );
    final decrease = find.byWidgetPredicate(
      (widget) => widget is IconButton && widget.tooltip == 'Decrease quantity',
    );
    await tester.ensureVisible(increase);
    await tester.pumpAndSettle();
    expect(tester.widget<IconButton>(decrease).onPressed, isNull);
    await tester.tap(increase);
    await tester.pump();
    expect(find.text('Subtotal: LKR 2500.00'), findsOneWidget);
    await tester.ensureVisible(find.text('200 ml'));
    await tester.tap(find.text('200 ml'));
    await tester.pump();
    await tester.ensureVisible(increase);
    await tester.pumpAndSettle();
    await tester.tap(increase);
    await tester.pump();
    await tester.tap(increase);
    await tester.pump();
    expect(find.text('Subtotal: LKR 6600.00'), findsOneWidget);
    expect(tester.widget<IconButton>(increase).onPressed, isNull);
    await tester.ensureVisible(find.text('500 ml'));
    await tester.tap(find.text('500 ml'));
    await tester.pump();
    expect(find.text('Out of stock'), findsOneWidget);
    expect(tester.widget<IconButton>(increase).onPressed, isNull);
    expect(tester.widget<IconButton>(decrease).onPressed, isNull);
  });

  testWidgets('Page scrolls on a narrow screen with large text', (
    tester,
  ) async {
    tester.view.physicalSize = const Size(320, 640);
    tester.view.devicePixelRatio = 1;
    tester.platformDispatcher.textScaleFactorTestValue = 2;
    addTearDown(tester.view.resetPhysicalSize);
    addTearDown(tester.view.resetDevicePixelRatio);
    addTearDown(tester.platformDispatcher.clearTextScaleFactorTestValue);
    await tester.pumpWidget(const MaterialApp(home: ProductDetailsScreen()));
    await tester.ensureVisible(find.text('About this product'));
    await tester.pumpAndSettle();
    expect(tester.takeException(), isNull);
  });
}
