import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:meta_ads_billing/app/app.dart';
import 'package:meta_ads_billing/features/auth/data/auth_repository.dart';
import 'package:meta_ads_billing/features/auth/domain/app_user.dart';

void main() {
  testWidgets('shows the login form when there is no saved session', (
    tester,
  ) async {
    final repository = WidgetTestAuthRepository();

    await tester.pumpWidget(
      ProviderScope(
        overrides: [authRepositoryProvider.overrideWithValue(repository)],
        child: const MetaAdsBillingApp(),
      ),
    );
    await tester.pumpAndSettle();

    expect(find.text('Meta Ads Billing'), findsOneWidget);
    expect(find.widgetWithText(TextFormField, 'Email'), findsOneWidget);
    expect(find.widgetWithText(TextFormField, 'Password'), findsOneWidget);
    expect(find.widgetWithText(FilledButton, 'Sign in'), findsOneWidget);
  });
}

class WidgetTestAuthRepository implements AuthRepository {
  final _expiredController = StreamController<void>.broadcast();

  @override
  Stream<void> get sessionExpired => _expiredController.stream;

  @override
  Future<AuthSession> login({
    required String email,
    required String password,
  }) async {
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
  Future<AuthSession?> restoreSession() async => null;
}
