import 'dart:async';

import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/network/api_exception.dart';
import '../data/auth_repository.dart';
import '../domain/app_user.dart';

enum AuthStatus { checking, unauthenticated, authenticated }

class AuthState {
  const AuthState({
    required this.status,
    this.user,
    this.isSubmitting = false,
    this.errorMessage,
  });

  const AuthState.checking() : this(status: AuthStatus.checking);

  const AuthState.unauthenticated({
    bool isSubmitting = false,
    String? errorMessage,
  }) : this(
         status: AuthStatus.unauthenticated,
         isSubmitting: isSubmitting,
         errorMessage: errorMessage,
       );

  const AuthState.authenticated(AppUser user, {bool isSubmitting = false})
    : this(
        status: AuthStatus.authenticated,
        user: user,
        isSubmitting: isSubmitting,
      );

  final AuthStatus status;
  final AppUser? user;
  final bool isSubmitting;
  final String? errorMessage;
}

final authControllerProvider = StateNotifierProvider<AuthController, AuthState>(
  (ref) {
    final controller = AuthController(ref.watch(authRepositoryProvider));
    unawaited(controller.bootstrap());
    return controller;
  },
);

class AuthController extends StateNotifier<AuthState> {
  AuthController(this._repository) : super(const AuthState.checking()) {
    _sessionExpiredSubscription = _repository.sessionExpired.listen((_) {
      if (state.status == AuthStatus.authenticated) {
        state = const AuthState.unauthenticated(
          errorMessage: 'Your session expired. Sign in again.',
        );
      }
    });
  }

  final AuthRepository _repository;
  late final StreamSubscription<void> _sessionExpiredSubscription;

  Future<void> bootstrap() async {
    state = const AuthState.checking();
    try {
      final session = await _repository.restoreSession();
      state = session == null
          ? const AuthState.unauthenticated()
          : AuthState.authenticated(session.user);
    } on ApiException catch (error) {
      state = AuthState.unauthenticated(errorMessage: error.message);
    } catch (_) {
      state = const AuthState.unauthenticated(
        errorMessage: 'The saved session could not be restored.',
      );
    }
  }

  Future<bool> login({required String email, required String password}) async {
    state = const AuthState.unauthenticated(isSubmitting: true);
    try {
      final session = await _repository.login(email: email, password: password);
      state = AuthState.authenticated(session.user);
      return true;
    } on ApiException catch (error) {
      state = AuthState.unauthenticated(errorMessage: error.message);
      return false;
    } catch (_) {
      state = const AuthState.unauthenticated(
        errorMessage: 'Sign in failed. Please try again.',
      );
      return false;
    }
  }

  Future<void> logout() async {
    final currentUser = state.user;
    if (currentUser != null) {
      state = AuthState.authenticated(currentUser, isSubmitting: true);
    }

    try {
      await _repository.logout();
    } finally {
      state = const AuthState.unauthenticated();
    }
  }

  @override
  void dispose() {
    unawaited(_sessionExpiredSubscription.cancel());
    super.dispose();
  }
}
