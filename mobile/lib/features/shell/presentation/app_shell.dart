import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';

import '../../../core/widgets/brand_mark.dart';

class AppShell extends StatelessWidget {
  const AppShell({
    required this.navigationShell,
    required this.routeState,
    super.key,
  });

  final StatefulNavigationShell navigationShell;
  final GoRouterState routeState;

  static const _titles = ['Overview', 'Campaigns', 'Billing', 'Account'];

  @override
  Widget build(BuildContext context) {
    final isCampaignDetail = routeState.pathParameters['campaignId'] != null;

    return Scaffold(
      appBar: AppBar(
        leadingWidth: isCampaignDetail ? null : 58,
        leading: isCampaignDetail
            ? IconButton(
                tooltip: 'Back to campaigns',
                onPressed: context.pop,
                icon: const Icon(Icons.arrow_back_rounded),
              )
            : const Padding(
                padding: EdgeInsets.only(left: 16, top: 10, bottom: 10),
                child: BrandMark(size: 36),
              ),
        title: Text(
          isCampaignDetail
              ? 'Campaign detail'
              : _titles[navigationShell.currentIndex],
        ),
      ),
      body: navigationShell,
      bottomNavigationBar: NavigationBar(
        selectedIndex: navigationShell.currentIndex,
        onDestinationSelected: (index) {
          navigationShell.goBranch(
            index,
            initialLocation: index == navigationShell.currentIndex,
          );
        },
        destinations: const [
          NavigationDestination(
            icon: Icon(Icons.dashboard_outlined),
            selectedIcon: Icon(Icons.dashboard_rounded),
            label: 'Overview',
          ),
          NavigationDestination(
            icon: Icon(Icons.campaign_outlined),
            selectedIcon: Icon(Icons.campaign_rounded),
            label: 'Campaigns',
          ),
          NavigationDestination(
            icon: Icon(Icons.receipt_long_outlined),
            selectedIcon: Icon(Icons.receipt_long_rounded),
            label: 'Billing',
          ),
          NavigationDestination(
            icon: Icon(Icons.person_outline_rounded),
            selectedIcon: Icon(Icons.person_rounded),
            label: 'Account',
          ),
        ],
      ),
    );
  }
}
