import 'package:flutter/material.dart';

import '../screens/customer_care_screen.dart';
import 'nbc_logo.dart';

class NbcFooter extends StatelessWidget {
  const NbcFooter({super.key});
  @override
  Widget build(BuildContext context) => Container(
    width: double.infinity,
    margin: const EdgeInsets.only(top: 32),
    padding: const EdgeInsets.all(20),
    decoration: BoxDecoration(
      color: const Color(0xFFEDF6E3),
      borderRadius: BorderRadius.circular(20),
    ),
    child: Column(
      children: [
        const NbcLogo(),
        const SizedBox(height: 12),
        const Text(
          "Nature's Beauty Creations",
          style: TextStyle(fontWeight: FontWeight.w600),
          textAlign: TextAlign.center,
        ),
        const SizedBox(height: 8),
        const Text(
          'P.O. Box 1, Millewa, Horana, Sri Lanka.',
          textAlign: TextAlign.center,
        ),
        TextButton.icon(
          onPressed: () => Navigator.of(context).push(
            MaterialPageRoute<void>(builder: (_) => const CustomerCareScreen()),
          ),
          icon: const Icon(Icons.support_agent),
          label: const Text('Customer care & information'),
        ),
        const Divider(),
        Text(
          'Copyright © ${DateTime.now().year} NBC. All Rights Reserved.',
          textAlign: TextAlign.center,
          style: Theme.of(context).textTheme.bodySmall,
        ),
      ],
    ),
  );
}
