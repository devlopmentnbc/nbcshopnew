import 'package:flutter/material.dart';

import '../services/website_links.dart';
import '../screens/customer_care_screen.dart';
import 'nbc_logo.dart';

class NbcAppBar extends StatelessWidget implements PreferredSizeWidget {
  const NbcAppBar({super.key, required this.title, this.shopActions = true});
  final String title;
  final bool shopActions;

  @override
  Size get preferredSize => const Size.fromHeight(80);

  Future<void> _search(BuildContext context) async {
    String query = '';
    final result = await showDialog<String>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        title: const Text('Search the shop'),
        content: TextField(
          autofocus: true,
          decoration: const InputDecoration(
            labelText: 'Product name',
            helperText: 'Results open on the NBC website',
          ),
          onChanged: (value) => query = value,
          onSubmitted: (value) => Navigator.pop(dialogContext, value),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(dialogContext),
            child: const Text('Cancel'),
          ),
          FilledButton(
            onPressed: () => Navigator.pop(dialogContext, query),
            child: const Text('Search'),
          ),
        ],
      ),
    );
    if (context.mounted && result != null && result.trim().isNotEmpty) {
      await WebsiteLinks.open(
        context,
        WebsiteLinks.page('/shop', {'search': result.trim()}),
      );
    }
  }

  void _menu(BuildContext context) {
    showModalBottomSheet<void>(
      context: context,
      showDragHandle: true,
      isScrollControlled: true,
      builder: (sheetContext) => SafeArea(
        child: SingleChildScrollView(
          child: Padding(
            padding: const EdgeInsets.fromLTRB(16, 0, 16, 24),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                const NbcLogo(width: 130, height: 75),
                const SizedBox(height: 16),
                for (final entry in {
                  'Shop all': '/shop',
                  'Shop by categories': '/categories',
                  'New arrivals': '/shop?sort=newest',
                }.entries)
                  ListTile(
                    title: Text(entry.key),
                    subtitle: const Text('Opens the website'),
                    trailing: const Icon(Icons.open_in_new),
                    onTap: () {
                      Navigator.pop(sheetContext);
                      final path = Uri.parse(entry.value);
                      WebsiteLinks.open(
                        context,
                        WebsiteLinks.page(
                          path.path,
                          path.queryParameters.isEmpty
                              ? null
                              : path.queryParameters,
                        ),
                      );
                    },
                  ),
                const Divider(),
                ListTile(
                  leading: const Icon(Icons.support_agent),
                  title: const Text('Customer care & information'),
                  onTap: () {
                    Navigator.pop(sheetContext);
                    Navigator.of(context).push(
                      MaterialPageRoute<void>(
                        builder: (_) => const CustomerCareScreen(),
                      ),
                    );
                  },
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) => AppBar(
    toolbarHeight: 80,
    titleSpacing: 12,
    title: Semantics(
      label: title,
      child: const NbcLogo(width: 110, height: 64),
    ),
    automaticallyImplyLeading: true,
    actions: [
      if (shopActions) ...[
        IconButton(
          tooltip: 'Search the website',
          onPressed: () => _search(context),
          icon: const Icon(Icons.search),
        ),
        IconButton(
          tooltip: 'Shop menu',
          onPressed: () => _menu(context),
          icon: const Icon(Icons.menu),
        ),
      ] else
        IconButton(
          tooltip: 'Customer care',
          onPressed: () => Navigator.of(context).push(
            MaterialPageRoute<void>(builder: (_) => const CustomerCareScreen()),
          ),
          icon: const Icon(Icons.support_agent),
        ),
      const SizedBox(width: 8),
    ],
  );
}
