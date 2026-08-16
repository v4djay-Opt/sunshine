import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import 'app_router.dart';
import 'app_theme.dart';
import '../features/dashboard/presentation/dashboard_controllers.dart';

class MetaAdsBillingApp extends ConsumerStatefulWidget {
  const MetaAdsBillingApp({super.key});

  @override
  ConsumerState<MetaAdsBillingApp> createState() => _MetaAdsBillingAppState();
}

class _MetaAdsBillingAppState extends ConsumerState<MetaAdsBillingApp>
    with WidgetsBindingObserver {
  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addObserver(this);
  }

  @override
  void dispose() {
    WidgetsBinding.instance.removeObserver(this);
    super.dispose();
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    if (state == AppLifecycleState.resumed) {
      ref.invalidate(dashboardSummaryProvider);
      ref.invalidate(campaignsControllerProvider);
    }
  }

  @override
  Widget build(BuildContext context) {
    final router = ref.watch(appRouterProvider);

    return MaterialApp.router(
      title: 'Meta Ads Billing',
      debugShowCheckedModeBanner: false,
      theme: AppTheme.light,
      routerConfig: router,
    );
  }
}
