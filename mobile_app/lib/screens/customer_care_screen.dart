import 'package:flutter/material.dart';

import '../services/website_links.dart';
import '../widgets/nbc_logo.dart';

class CustomerCareScreen extends StatelessWidget {
  const CustomerCareScreen({super.key});

  Widget _contact(
    BuildContext context,
    IconData icon,
    String title,
    String value,
    String uri,
  ) => ListTile(
    leading: Icon(icon),
    title: Text(title),
    subtitle: Text(value),
    onTap: () => WebsiteLinks.open(context, Uri.parse(uri)),
  );

  @override
  Widget build(BuildContext context) => Scaffold(
    appBar: AppBar(title: const Text('Customer care')),
    body: SafeArea(
      child: ListView(
        padding: const EdgeInsets.all(20),
        children: [
          const Center(child: NbcLogo(width: 150, height: 86)),
          const SizedBox(height: 20),
          Text(
            "Nature's Beauty Creations",
            style: Theme.of(context).textTheme.headlineSmall,
            textAlign: TextAlign.center,
          ),
          const SizedBox(height: 24),
          Card(
            child: Column(
              children: [
                _contact(
                  context,
                  Icons.call_outlined,
                  'Customer care',
                  '+94 342 261 100',
                  'tel:+94342261100',
                ),
                _contact(
                  context,
                  Icons.local_shipping_outlined,
                  'Online order inquiries',
                  '+94 777 630 419',
                  'tel:+94777630419',
                ),
                _contact(
                  context,
                  Icons.email_outlined,
                  'Customer care email',
                  'customercare@nbc.lk',
                  'mailto:customercare@nbc.lk',
                ),
                _contact(
                  context,
                  Icons.info_outline,
                  'General inquiries',
                  'info@nbc.lk',
                  'mailto:info@nbc.lk',
                ),
                const ListTile(
                  leading: Icon(Icons.location_on_outlined),
                  title: Text('Address'),
                  subtitle: SelectableText(
                    'P.O. Box 1, Millewa, Horana, Sri Lanka.',
                  ),
                ),
              ],
            ),
          ),
          const SizedBox(height: 20),
          Text('Information', style: Theme.of(context).textTheme.titleLarge),
          for (final entry in {
            'Contact us': '/contact',
            'Delivery': '/delivery',
            'Privacy policies': '/privacy-policies',
            'Copyright & legal': '/copyright-legal',
            'Careers': '/about/careers',
          }.entries)
            ListTile(
              title: Text(entry.key),
              trailing: const Icon(Icons.open_in_new, size: 18),
              subtitle: const Text('Opens the website'),
              onTap: () =>
                  WebsiteLinks.open(context, WebsiteLinks.page(entry.value)),
            ),
          const Divider(),
          const ListTile(
            title: Text("Nature's Secrets Airport Showroom"),
            subtitle: SelectableText(
              'Shop No. 41D, Departure-transit Area, Bandaranaike International Airport, Katunayake, Sri Lanka.',
            ),
          ),
          _contact(
            context,
            Icons.call_outlined,
            'Showroom inquiries',
            '+94 11 225 3344',
            'tel:+94112253344',
          ),
          const SizedBox(height: 16),
          Text('Follow us', style: Theme.of(context).textTheme.titleLarge),
          Wrap(
            spacing: 8,
            children: [
              for (final entry in {
                'Facebook': 'https://www.facebook.com/NaturesSecretsHC/',
                'Instagram': 'https://www.instagram.com/naturessecretssl/',
                'TikTok': 'https://www.tiktok.com/@naturessecretssl',
                'LinkedIn': 'https://www.linkedin.com/company/natures-beauty-creations-ltd/',
              }.entries)
                TextButton(
                  onPressed: () =>
                      WebsiteLinks.open(context, Uri.parse(entry.value)),
                  child: Text(entry.key),
                ),
            ],
          ),
        ],
      ),
    ),
  );
}
