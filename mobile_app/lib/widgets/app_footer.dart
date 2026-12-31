import 'package:flutter/material.dart';

import '../theme/app_theme.dart';

class AppFooter extends StatelessWidget {
  const AppFooter({super.key, required this.open});
  final ValueChanged<String> open;
  static const links = {
    'Contact Us': '/contact',
    'Careers': '/about/careers',
    'Delivery': '/delivery',
    'Copyright, Legal': '/copyright-legal',
    'Privacy Policies': '/privacy-policies',
    'Overseas Distributorship': '/export',
    'Private Label': '/private-label',
    'Hotel Amenities': '/hotel-amenities',
    'Vouchers': '/vouchers',
  };
  static const services = [
    (Icons.local_shipping_outlined, 'Islandwide Delivery'),
    (Icons.headset_mic_outlined, 'Customer Care'),
    (Icons.inventory_2_outlined, 'Authentic Products'),
    (Icons.verified_user_outlined, 'Secure Shopping'),
  ];
  Widget contact(String title, String body) => Padding(
    padding: const EdgeInsets.symmetric(vertical: 10),
    child: Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          title.toUpperCase(),
          style: const TextStyle(
            fontWeight: FontWeight.bold,
            color: Colors.white,
            letterSpacing: 1.2,
            fontSize: 13,
          ),
        ),
        const SizedBox(height: 6),
        SelectableText(
          body,
          style: const TextStyle(height: 1.55, color: Colors.white70),
        ),
      ],
    ),
  );
  @override
  Widget build(BuildContext context) => ColoredBox(
    color: green,
    child: Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        Container(
          color: const Color(0xff163d39),
          padding: const EdgeInsets.all(18),
          child: LayoutBuilder(
            builder: (_, size) => Wrap(
              runSpacing: 18,
              children: [
                for (final service in services)
                  SizedBox(
                    width: size.maxWidth / 2,
                    child: Row(
                      children: [
                        Icon(service.$1, color: Colors.white, size: 21),
                        const SizedBox(width: 8),
                        Expanded(
                          child: Text(
                            service.$2,
                            style: const TextStyle(
                              fontSize: 12,
                              color: Colors.white,
                              fontWeight: FontWeight.bold,
                            ),
                          ),
                        ),
                      ],
                    ),
                  ),
              ],
            ),
          ),
        ),
        Padding(
          padding: const EdgeInsets.all(24),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              contact(
                'General inquiries',
                'info@nbc.lk\nVacancy inquiries  hrm@nbc.lk',
              ),
              contact(
                'Customer care',
                '+94 342 261 100\n+94 342 253 302/9\ncustomercare@nbc.lk',
              ),
              contact('Online order inquiries', '+94 777 630 419'),
              contact('Address', 'P.O. Box 1, Millewa, Horana, Sri Lanka.'),
              contact(
                'Showrooms',
                "Nature's Secrets Airport Showroom\nShop No. 41D, Departure-transit Area, Bandaranaike International Airport, Katunayake, Sri Lanka.\n+94 11 225 3344",
              ),
              const Divider(color: Colors.white24),
              for (final item in links.entries)
                TextButton(
                  style: TextButton.styleFrom(foregroundColor: Colors.white),
                  onPressed: () =>
                      open('https://testshop.nbccloud.lk${item.value}'),
                  child: Text(item.key),
                ),
              const Divider(color: Colors.white24),
              const Text(
                '© Nature’s Beauty Creations Limited',
                style: TextStyle(color: Colors.white70, fontSize: 12),
              ),
            ],
          ),
        ),
      ],
    ),
  );
}
