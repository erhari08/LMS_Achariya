import '../core/network/api_client.dart';
import '../models/user.dart';

class AuthResult {
  const AuthResult({
    required this.token,
    required this.user,
  });

  final String token;
  final UserModel user;
}

class AuthService {
  AuthService(this._client);

  final ApiClient _client;

  Future<AuthResult> login({
    required String email,
    required String password,
    String deviceName = 'Acharya Flutter App',
  }) async {
    final json = await _client.post('/auth/login', body: <String, dynamic>{
      'email': email.trim(),
      'password': password,
      'device_name': deviceName,
    });

    return AuthResult(
      token: json['token'] as String? ?? '',
      user: UserModel.fromJson(
        json['user'] as Map<String, dynamic>? ?? const <String, dynamic>{},
      ),
    );
  }

  Future<AuthResult> register({
    required String name,
    required String email,
    required String password,
    required String passwordConfirmation,
    String deviceName = 'Acharya Flutter App',
  }) async {
    final json = await _client.post('/auth/register', body: <String, dynamic>{
      'name': name.trim(),
      'email': email.trim(),
      'password': password,
      'password_confirmation': passwordConfirmation,
      'device_name': deviceName,
    });

    return AuthResult(
      token: json['token'] as String? ?? '',
      user: UserModel.fromJson(
        json['user'] as Map<String, dynamic>? ?? const <String, dynamic>{},
      ),
    );
  }

  Future<UserModel> me() async {
    final json = await _client.get('/auth/me');
    return UserModel.fromJson(
      json['user'] as Map<String, dynamic>? ?? const <String, dynamic>{},
    );
  }

  Future<void> logout() async {
    await _client.post('/auth/logout');
  }
}
