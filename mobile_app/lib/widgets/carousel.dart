import 'dart:async';

import 'package:flutter/material.dart';

import '../theme/app_theme.dart';

// One controller per carousel so gestures and autoplay never move another section.
class ShopCarousel extends StatefulWidget {
  const ShopCarousel({
    super.key,
    required this.children,
    this.fraction = 1,
    this.interval,
    this.dots = false,
    this.arrows = false,
  });
  final List<Widget> children;
  final double fraction;
  final Duration? interval;
  final bool dots, arrows;
  @override
  State<ShopCarousel> createState() => _ShopCarouselState();
}

class _ShopCarouselState extends State<ShopCarousel> {
  late PageController controller;
  Timer? timer;
  int index = 0;
  @override
  void initState() {
    super.initState();
    reset();
  }

  void reset() {
    index = 0;
    controller = PageController(viewportFraction: widget.fraction);
    if (widget.interval != null && widget.children.length > 1) {
      timer = Timer.periodic(widget.interval!, (_) {
        if (!mounted ||
            !controller.hasClients ||
            controller.position.isScrollingNotifier.value ||
            !TickerMode.valuesOf(context).enabled ||
            MediaQuery.disableAnimationsOf(context) ||
            ModalRoute.of(context)?.isCurrent == false) {
          return;
        }
        slide(1);
      });
    }
  }

  @override
  void didUpdateWidget(ShopCarousel oldWidget) {
    super.didUpdateWidget(oldWidget);
    if (oldWidget.fraction != widget.fraction ||
        oldWidget.children.length != widget.children.length ||
        oldWidget.interval != widget.interval) {
      timer?.cancel();
      controller.dispose();
      reset();
    }
  }

  void slide(int delta) {
    final position = controller.position;
    if (position.maxScrollExtent <= 0) return;
    if (delta > 0 && position.extentAfter < 1) {
      controller.jumpToPage(0);
      return;
    }
    if (delta < 0 && position.extentBefore < 1) {
      controller.jumpTo(position.maxScrollExtent);
      return;
    }
    controller.animateToPage(
      index + delta,
      duration: const Duration(milliseconds: 420),
      curve: Curves.easeOut,
    );
  }

  @override
  void dispose() {
    timer?.cancel();
    controller.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) => Stack(
    children: [
      PageView(
        controller: controller,
        padEnds: false,
        onPageChanged: (v) => setState(() => index = v),
        children: widget.children,
      ),
      if (widget.arrows && widget.children.length * widget.fraction > 1)
        Positioned(
          left: 0,
          right: 0,
          top: 0,
          bottom: 0,
          child: Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              for (final d in [-1, 1])
                IconButton.filledTonal(
                  tooltip: d < 0 ? 'Previous' : 'Next',
                  style: IconButton.styleFrom(
                    backgroundColor: Colors.white,
                    elevation: 2,
                    shadowColor: Colors.black26,
                  ),
                  onPressed: () => slide(d),
                  icon: Icon(
                    d < 0 ? Icons.arrow_back : Icons.arrow_forward,
                    size: 17,
                  ),
                ),
            ],
          ),
        ),
      if (widget.dots && widget.children.length > 1)
        Positioned(
          bottom: 12,
          left: 0,
          right: 0,
          child: IgnorePointer(
            child: Row(
              mainAxisAlignment: MainAxisAlignment.center,
              children: [
                for (int i = 0; i < widget.children.length; i++)
                  Container(
                    height: 4,
                    width: i == index ? 27 : 14,
                    margin: const EdgeInsets.symmetric(horizontal: 3),
                    decoration: BoxDecoration(
                      color: i == index ? green : Colors.black26,
                      borderRadius: BorderRadius.circular(8),
                    ),
                  ),
              ],
            ),
          ),
        ),
    ],
  );
}

Widget photo(String? url, {BoxFit fit = BoxFit.contain, Widget? fallback}) {
  final placeholder =
      fallback ??
      const Center(
        child: Icon(Icons.local_florist_outlined, color: green, size: 34),
      );
  if (url == null || url.isEmpty) return placeholder;
  return Image.network(url, fit: fit, errorBuilder: (_, e, s) => placeholder);
}
