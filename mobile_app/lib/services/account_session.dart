import 'package:flutter/foundation.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:google_sign_in/google_sign_in.dart';

import 'api_client.dart';

class AccountSession extends ChangeNotifier {
  AccountSession({ApiClient? client}) : api = client ?? ApiClient() {
    api.onUnauthorized = () {
      user = null;
      notifyListeners();
    };
  }
  final ApiClient api;
  final _storage = const FlutterSecureStorage();
  Map<String, dynamic>? user;
  bool restoring = false;
  bool _disposed = false;
  static Future<void>? _googleInitialization;
  static const googleServerId = String.fromEnvironment(
    'GOOGLE_SERVER_CLIENT_ID',
  );
  static const googleIosId = String.fromEnvironment('GOOGLE_IOS_CLIENT_ID');

  Future<void> restore() async {
    if (ApiClient.baseUrl.isEmpty) return;
    restoring = true;
    notifyListeners();
    try {
      api.token = await _storage.read(key: 'nbc_mobile_token');
      if (api.token != null) {
        user = (await api.request('me'))['user'] as Map<String, dynamic>;
      }
    } catch (_) {
      api.token = null;
      user = null;
    } finally {
      restoring = false;
      if (!_disposed) notifyListeners();
    }
  }

  Future<void> authenticate(String endpoint, Map<String, dynamic> body) async {
    final response = await api.request(endpoint, body: body);
    final token = response['token'] as String;
    try {
      await _storage.write(key: 'nbc_mobile_token', value: token);
    } catch (_) {
      throw const ApiException(
        'Could not securely save your session. Please try again.',
      );
    }
    api.token = token;
    user = response['user'] as Map<String, dynamic>;
    notifyListeners();
  }

  Future<void> googleLogin() async {
    if (ApiClient.baseUrl.isEmpty || googleServerId.isEmpty) {
      throw const ApiException(
        'Google sign-in is not configured yet. Please use email sign-in.',
      );
    }
    if (kIsWeb) {
      throw const ApiException(
        'Google sign-in is available in the Android and iOS app. Please use email sign-in in this web preview.',
      );
    }
    try {
      _googleInitialization ??= GoogleSignIn.instance.initialize(
        serverClientId: googleServerId,
        clientId: googleIosId.isEmpty ? null : googleIosId,
      );
      await _googleInitialization;
      final account = await GoogleSignIn.instance.authenticate();
      final token = account.authentication.idToken;
      if (token == null) {
        throw const ApiException('Google did not return a sign-in token.');
      }
      await authenticate('auth/google', {'id_token': token});
    } on GoogleSignInException catch (error) {
      if (error.code == GoogleSignInExceptionCode.canceled) {
        throw const ApiException('Google sign-in was cancelled.');
      }
      throw const ApiException(
        'Google sign-in could not start. Check the app configuration and try again.',
      );
    }
  }

  Future<void> logout() async {
    await api.request('logout', body: {});
    await _storage.delete(key: 'nbc_mobile_token');
    api.token = null;
    user = null;
    notifyListeners();
  }

  @override
  void dispose() {
    _disposed = true;
    api.onUnauthorized = null;
    api.close();
    super.dispose();
  }
}
