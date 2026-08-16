import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:meta_ads_billing/app/app_theme.dart';
import 'package:meta_ads_billing/features/dashboard/domain/campaign_summary.dart';
import 'package:meta_ads_billing/features/dashboard/domain/dashboard_summary.dart';
import 'package:meta_ads_billing/features/dashboard/presentation/campaigns_screen.dart';
import 'package:meta_ads_billing/features/dashboard/presentation/dashboard_controllers.dart';
import 'package:meta_ads_billing/features/dashboard/presentation/overview_screen.dart';

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();

  testWidgets('overview renders live totals on a narrow viewport', (
    tester,
  ) async {
    await _setPhoneViewport(tester);
    await tester.pumpWidget(
      ProviderScope(
        overrides: [
          dashboardSummaryProvider.overrideWith((ref) async => _summary),
        ],
        child: MaterialApp(
          theme: AppTheme.light,
          home: const Scaffold(body: OverviewScreen()),
        ),
      ),
    );
    await tester.pumpAndSettle();

    expect(find.text('Ad spend'), findsOneWidget);
    expect(find.text('Leads'), findsOneWidget);
    expect(find.text('Account summary'), findsOneWidget);
    expect(find.text('Actual CPL'), findsNothing);
    expect(tester.takeException(), isNull);
  });

  testWidgets('campaign card keeps core metrics visible on a narrow viewport', (
    tester,
  ) async {
    await _setPhoneViewport(tester);
    await tester.pumpWidget(
      MaterialApp(
        theme: AppTheme.light,
        home: const Scaffold(
          body: SingleChildScrollView(
            padding: EdgeInsets.all(16),
            child: CampaignCard(campaign: _campaign),
          ),
        ),
      ),
    );
    await tester.pumpAndSettle();

    expect(find.text('City Centre Leads'), findsOneWidget);
    expect(find.text('Amount spent'), findsOneWidget);
    expect(find.text('CPL'), findsOneWidget);
    expect(find.text('Balance'), findsNothing);
    expect(tester.takeException(), isNull);
  });
}

Future<void> _setPhoneViewport(WidgetTester tester) async {
  tester.view.devicePixelRatio = 1;
  tester.view.physicalSize = const Size(360, 800);
  addTearDown(tester.view.resetDevicePixelRatio);
  addTearDown(tester.view.resetPhysicalSize);
}

final _summary = DashboardSummary(
  dateFrom: DateTime(2026, 8, 1),
  dateTo: DateTime(2026, 8, 6),
  totals: const DashboardTotals(
    spend: 16886.02,
    leads: 156,
    actualCpl: 108.2437,
    baseBilling: 21067.80,
    gstAmount: 3792.20,
    previousBalance: 5000,
    additionalCharges: 1200,
    discount: 500,
    totalPayable: 29660,
    amountReceived: 10000,
    balance: 19660,
  ),
);

const _campaign = CampaignSummary(
  id: 1,
  name: 'City Centre Leads',
  status: 'ACTIVE',
  projectName: 'Demo Property Project',
  accountName: 'Primary Ad Account',
  metrics: CampaignMetrics(
    spend: 16886.02,
    leads: 156,
    actualCpl: 108.2437,
    impressions: 50000,
    reach: 36000,
    clicks: 1200,
    cpc: 14.0717,
    cpm: 337.7204,
    ctr: 2.4,
  ),
  billing: CampaignBilling(
    fixedBillingCpl: 135.05,
    baseBilling: 21067.8,
    gstAmount: 3792.2,
    totalPayable: 24860,
    amountReceived: 10000,
    balance: 14860,
  ),
);
