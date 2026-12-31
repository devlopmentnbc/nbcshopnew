import 'dart:async';

import 'shop_config.dart';

import 'dart:convert';

import 'package:http/http.dart' as http;

class ApiException implements Exception {
  const ApiException(this.message, [this.status = 0]);
  final String message;
  final int status;
  @override
  String toString() => message;
}

class ApiClient {
  ApiClient({http.Client? client}) : _client = client ?? http.Client();
  static final baseUrl = ShopConfig.api;
  final http.Client _client;
  String? token;
  void Function()? onUnauthorized;

  Future<Map<String, dynamic>> request(
    String path, {
    Map<String, dynamic>? body,
  }) async {
    if (baseUrl.isEmpty) {
      throw const ApiException(
        'The shop connection is not configured yet. Please contact the app developer.',
      );
    }
    try {
      final uri = Uri.parse(
        '${baseUrl.replaceFirst(RegExp(r'/+$'), '')}/$path',
      );
      final headers = {
        'Accept': 'application/json',
        'Content-Type': 'application/json',
        if (token != null) 'Authorization': 'Bearer $token',
      };
      final response =
          await (body == null
                  ? _client.get(uri, headers: headers)
                  : _client.post(uri, headers: headers, body: jsonEncode(body)))
              .timeout(const Duration(seconds: 20));
      if (response.statusCode == 401) {
        token = null;
        onUnauthorized?.call();
        throw const ApiException(
          'Your session has expired. Please sign in again.',
          401,
        );
      }
      Map<String, dynamic> data;
      try {
        data = jsonDecode(response.body) as Map<String, dynamic>;
      } catch (_) {
        throw const ApiException(
          'The shop returned an unexpected response. Please try again.',
        );
      }
      if (response.statusCode >= 400) {
        final errors = data['errors'];
        final message = errors is Map && errors.isNotEmpty
            ? (errors.values.first as List).first.toString()
            : response.statusCode == 404
            ? 'This product or order could not be found for your account.'
            : response.statusCode >= 500
            ? 'The shop is temporarily unavailable. Please try again later.'
            : data['message']?.toString() ??
                  'The request could not be completed.';
        throw ApiException(message, response.statusCode);
      }
      return data;
    } on TimeoutException {
      throw const ApiException('The connection timed out. Please try again.');
    } on http.ClientException {
      throw const ApiException(
        'Cannot reach the shop. Check your connection and try again.',
      );
    }
  }

  void close() => _client.close();
}
