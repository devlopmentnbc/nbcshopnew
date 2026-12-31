import 'package:flutter/material.dart';
import 'package:url_launcher/url_launcher.dart';

import 'api_client.dart';

class WebsiteLinks {
  static const _configured = String.fromEnvironment('WEBSITE_URL');

  // The fallback is the website host already used by its footer links.
  static Uri get base {
    if (_configured.isNotEmpty) return Uri.parse(_configured);
    if (ApiClient.baseUrl.isNotEmpty) {
      return Uri.parse(ApiClient.baseUrl)
          .replace(path: '/', query: null, fragment: null);
    }
    return Uri.parse('https://testshop.nbccloud.lk');
  }

  static Uri page(String path, [Map<String, String>? query]) =>
      base.replace(path: path, queryParameters: query);

  static Future<void> open(BuildContext context, Uri uri) async {
    try {
      if (await launchUrl(uri, mode: LaunchMode.externalApplication)) return;
    } catch (_) {
      // Devices without a mail/phone/browser handler still show the destination.
    }
    if (context.mounted) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(
            'Could not open $uri. Please use your browser, phone or email app.',
          ),
        ),
      );
    }
  }
}
