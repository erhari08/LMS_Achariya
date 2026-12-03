import 'package:flutter_secure_storage/flutter_secure_storage.dart';

abstract class TokenStore {
  Future<String?> readToken();
  Future<void> writeToken(String token);
  Future<void> deleteToken();
  Future<String?> readBaseUrl();
  Future<void> writeBaseUrl(String baseUrl);
}

class SecureTokenStore implements TokenStore {
  SecureTokenStore([FlutterSecureStorage? storage])
      : _storage = storage ?? const FlutterSecureStorage();

  final FlutterSecureStorage _storage;

  static const String _tokenKey = 'acharya_sanctum_token';
  static const String _baseUrlKey = 'acharya_api_base_url';

  @override
  Future<String?> readToken() => _storage.read(key: _tokenKey);

  @override
  Future<void> writeToken(String token) => _storage.write(key: _tokenKey, value: token);

  @override
  Future<void> deleteToken() => _storage.delete(key: _tokenKey);

  @override
  Future<String?> readBaseUrl() => _storage.read(key: _baseUrlKey);

  @override
  Future<void> writeBaseUrl(String baseUrl) => _storage.write(key: _baseUrlKey, value: baseUrl);
}

class MemoryTokenStore implements TokenStore {
  String? _token;
  String? _baseUrl;

  @override
  Future<String?> readToken() async => _token;

  @override
  Future<void> writeToken(String token) async {
    _token = token;
  }

  @override
  Future<void> deleteToken() async {
    _token = null;
  }

  @override
  Future<String?> readBaseUrl() async => _baseUrl;

  @override
  Future<void> writeBaseUrl(String baseUrl) async {
    _baseUrl = baseUrl;
  }
}
