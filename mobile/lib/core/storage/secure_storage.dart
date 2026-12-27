import 'package:flutter_secure_storage/flutter_secure_storage.dart';

import 'token_store.dart';

/// Secure storage wrapper for sensitive values such as authentication tokens.
class SecureStorage implements TokenStore {
  SecureStorage({FlutterSecureStorage? storage})
    : _storage = storage ?? const FlutterSecureStorage();

  static const String _tokenKey = 'auth_token';

  @override
  Future<void> saveToken(String token) {
    return _storage.write(key: _tokenKey, value: token);
  }

  @override
  Future<String?> readToken() {
    return _storage.read(key: _tokenKey);
  }

  @override
  Future<void> clear() {
    return _storage.deleteAll();
  }

  final FlutterSecureStorage _storage;
}
