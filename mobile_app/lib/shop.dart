import 'dart:convert';

import 'services/shop_config.dart';

import 'dart:io';
import 'dart:math';

import 'package:flutter/foundation.dart';
import 'package:url_launcher/url_launcher.dart';

typedef Json = Map<String, dynamic>;

class ShopError implements Exception {
  final String message;
  ShopError(this.message);
  @override
  String toString() => message;
}

class Shop {
  final base = ShopConfig.base;
  String? Function()? accountToken;
  final _client = HttpClient()..connectionTimeout = const Duration(seconds: 10);
  final _cookies = <String, Cookie>{};
  String? _token;

  Future<Json> request(String path, [Json? data]) async {
    try {
      return await _send(path, data).timeout(const Duration(seconds: 30));
    } on ShopError {
      rethrow;
    } catch (_) {
      throw ShopError(
        'Could not reach NBC Shop. Check your connection and try again.',
      );
    }
  }

  Future<Json> _send(String path, Json? data) async {
    final uri = base.resolve(path);
    if (uri.origin != base.origin || (!kDebugMode && uri.scheme != 'https')) {
      throw ShopError('Invalid shop address.');
    }
    final req = await _client.openUrl(data == null ? 'GET' : 'POST', uri);
    req.followRedirects = false;
    req.cookies.addAll(_cookies.values);
    req.headers.set('Accept', 'application/json');
    if (path == '/mobile/v1/checkout' &&
        Uri.parse(ShopConfig.api).origin == base.origin) {
      final token = accountToken?.call();
      if (token != null) req.headers.set('Authorization', 'Bearer $token');
    }
    if (data != null) {
      req.headers.contentType = ContentType.json;
      req.headers.set('X-CSRF-TOKEN', _token ?? '');
      req.add(utf8.encode(jsonEncode(data)));
    }
    final res = await req.close();
    for (final cookie in res.cookies) {
      _cookies[cookie.name] = cookie;
    }
    final body = await utf8.decoder.bind(res).join();
    if (res.statusCode == 419) {
      throw ShopError('Session expired. Refresh the home page.');
    }
    if (res.statusCode >= 500 || res.statusCode == 404 || res.isRedirect) {
      throw ShopError('Shop service unavailable. Please try again later.');
    }
    final result = jsonDecode(body) as Json;
    if (res.statusCode >= 400) {
      throw ShopError(result['message'] ?? 'Please check your details.');
    }
    if (path == '/mobile/v1/home') _token = result['csrf'];
    return result;
  }

  Future<void> open(String link, {bool payment = false}) async {
    final uri = base.resolve(link);
    if ((uri.scheme != 'https' &&
            !(kDebugMode &&
                uri.scheme == 'http' &&
                uri.origin == base.origin)) ||
        (payment && uri.origin != base.origin) ||
        !await launchUrl(uri, mode: LaunchMode.externalApplication)) {
      throw ShopError('Unable to open this page.');
    }
  }

  void close() => _client.close(force: true);
}

String newAttempt() {
  final rng = Random.secure();
  return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replaceAllMapped(
    RegExp('[xy]'),
    (m) =>
        (m[0] == 'y' ? 8 + rng.nextInt(4) : rng.nextInt(16)).toRadixString(16),
  );
}

String errorText(Object e) =>
    e is ShopError ? e.message : 'Something went wrong. Please try again.';
