import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/network/api_client.dart';
import '../../../core/network/api_exception.dart';
import '../../../core/storage/token_storage.dart';
import '../domain/app_user.dart';

final authRepositoryProvider = Provider<AuthRepository>((ref) {
  return ApiAuthRepository(
    ref.watch(apiClientProvider),
    ref.watch(tokenStorageProvider),
  );
});

abstract interface class AuthRepository {
  Stream<void> get sessionExpired;

  Future<AuthSession> login({required String email, required String password});

  Future<AuthSession?> restoreSession();

  Future<void> logout();
}

class ApiAuthRepository implements AuthRepository {
  const ApiAuthRepository(this._apiClient, this._tokenStorage);

  final ApiClient _apiClient;
  final TokenStorage _tokenStorage;

  @override
  Stream<void> get sessionExpired => _apiClient.sessionExpired;

  @override
  Future<AuthSession> login({
    required String email,
    required String password,
  }) async {
    final data = await _apiClient.post(
      '/login',
      data: {
        'email': email.trim(),
        'password': password,
        'device_name': 'meta-ads-billing-android',
      },
    );

    if (data is! Map) {
      throw const ApiException('The login response was invalid.');
    }

    final payload = Map<String, dynamic>.from(data);
    final token = payload['token'];
    final userData = payload['user'];
    if (token is! String || token.isEmpty || userData is! Map) {
      throw const ApiException('The login response was incomplete.');
    }

    final user = AppUser.fromJson(Map<String, dynamic>.from(userData));
    await _tokenStorage.writeToken(token);
    return AuthSession(token: token, user: user);
  }

  @override
  Future<AuthSession?> restoreSession() async {
    final token = await _tokenStorage.readToken();
    if (token == null || token.isEmpty) {
      return null;
    }

    try {
      final data = await _apiClient.get('/user');
      if (data is! Map) {
        throw const ApiException('The profile response was invalid.');
      }

      return AuthSession(
        token: token,
        user: AppUser.fromJson(Map<String, dynamic>.from(data)),
      );
    } on ApiException catch (error) {
      if (error.statusCode == 401) {
        await _tokenStorage.deleteToken();
        return null;
      }
      rethrow;
    }
  }

  @override
  Future<void> logout() async {
    try {
      await _apiClient.post('/logout');
    } finally {
      await _tokenStorage.deleteToken();
    }
  }
}
