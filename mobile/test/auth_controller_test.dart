import 'dart:async';

import 'package:flutter_test/flutter_test.dart';
import 'package:meta_ads_billing/core/network/api_exception.dart';
import 'package:meta_ads_billing/features/auth/data/auth_repository.dart';
import 'package:meta_ads_billing/features/auth/domain/app_user.dart';
import 'package:meta_ads_billing/features/auth/presentation/auth_controller.dart';

void main() {
  const user = AppUser(
    id: 1,
    name: 'Demo Admin',
    email: 'admin@example.com',
    role: 'admin',
    isActive: true,
  );

  test('bootstrap restores an authenticated session', () async {
    final repository = FakeAuthRepository(
      restoredSession: const AuthSession(token: 'token', user: user),
    );
    final controller = AuthController(repository);
    addTearDown(controller.dispose);

    await controller.bootstrap();

    expect(controller.state.status, AuthStatus.authenticated);
    expect(controller.state.user?.email, 'admin@example.com');
  });

  test('login exposes API errors and remains unauthenticated', () async {
    final repository = FakeAuthRepository(
      loginError: const ApiException('The credentials are incorrect.'),
    );
    final controller = AuthController(repository);
    addTearDown(controller.dispose);

    final result = await controller.login(
      email: 'admin@example.com',
      password: 'wrong',
    );

    expect(result, isFalse);
    expect(controller.state.status, AuthStatus.unauthenticated);
    expect(controller.state.errorMessage, 'The credentials are incorrect.');
  });

  test('expired session returns the controller to login state', () async {
    final repository = FakeAuthRepository();
    final controller = AuthController(repository);
    addTearDown(controller.dispose);

    await controller.login(email: user.email, password: 'password');
    repository.expireSession();
    await Future<void>.delayed(Duration.zero);

    expect(controller.state.status, AuthStatus.unauthenticated);
    expect(controller.state.errorMessage, contains('expired'));
  });
}

class FakeAuthRepository implements AuthRepository {
  FakeAuthRepository({this.restoredSession, this.loginError});

  final AuthSession? restoredSession;
  final ApiException? loginError;
  final _expiredController = StreamController<void>.broadcast();

  @override
  Stream<void> get sessionExpired => _expiredController.stream;

  void expireSession() => _expiredController.add(null);

  @override
  Future<AuthSession> login({
    required String email,
    required String password,
  }) async {
    if (loginError != null) {
      throw loginError!;
    }
    return AuthSession(
      token: 'token',
      user: AppUser(
        id: 1,
        name: 'Demo Admin',
        email: email,
        role: 'admin',
        isActive: true,
      ),
    );
  }

  @override
  Future<void> logout() async {}

  @override
  Future<AuthSession?> restoreSession() async => restoredSession;
}
