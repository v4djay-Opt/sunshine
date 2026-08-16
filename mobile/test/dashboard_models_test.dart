import 'package:flutter_test/flutter_test.dart';
import 'package:meta_ads_billing/core/network/api_client.dart';
import 'package:meta_ads_billing/features/dashboard/domain/campaign_summary.dart';
import 'package:meta_ads_billing/features/dashboard/domain/dashboard_filter.dart';
import 'package:meta_ads_billing/features/dashboard/domain/dashboard_summary.dart';

void main() {
  test('custom dashboard filter serializes API dates', () {
    final filter = DashboardFilter(
      preset: DashboardDatePreset.custom,
      customRange: DashboardDateRange(
        from: DateTime(2026, 8, 1),
        to: DateTime(2026, 8, 6),
      ),
    );

    expect(filter.toQueryParameters(), {
      'date_filter': 'custom',
      'date_from': '2026-08-01',
      'date_to': '2026-08-06',
    });
  });

  test('dashboard summary parses decimal strings', () {
    final summary = DashboardSummary.fromJson({
      'date_from': '2026-08-01',
      'date_to': '2026-08-06',
      'totals': {
        'spend': '16886.02',
        'leads': 156,
        'actual_cpl': '108.2437',
        'base_billing': '21067.80',
        'gst_amount': '3792.20',
        'previous_balance': '5000.00',
        'additional_charges': '0.00',
        'discount': '500.00',
        'total_payable': '29360.00',
        'amount_received': '10000.00',
        'balance': '19360.00',
      },
    });

    expect(summary.totals.spend, 16886.02);
    expect(summary.totals.leads, 156);
    expect(summary.totals.balance, 19360);
  });

  test('campaign page reads rows and pagination metadata', () {
    final page = CampaignPage.fromEnvelope(
      ApiEnvelope(
        data: {
          'date_from': '2026-08-01',
          'date_to': '2026-08-06',
          'campaigns': [_campaignJson],
        },
        meta: {
          'pagination': {
            'current_page': 1,
            'per_page': 20,
            'last_page': 2,
            'total': 21,
          },
        },
      ),
    );

    expect(page.campaigns, hasLength(1));
    expect(page.campaigns.single.projectName, 'Palm Street');
    expect(page.campaigns.single.metrics.ctr, 2.4);
    expect(page.pagination.total, 21);
    expect(page.pagination.hasMore, isTrue);
  });
}

const _campaignJson = {
  'id': 10,
  'name': 'Palm Street Campaign',
  'status': 'ACTIVE',
  'project': {'id': 1, 'name': 'Palm Street'},
  'meta_ad_account': {
    'id': 1,
    'name': 'Primary Ad Account',
    'external_id': 'act_123',
  },
  'metrics': {
    'spend': '16886.02',
    'leads': 156,
    'actual_cpl': '108.2437',
    'impressions': 50000,
    'reach': 36000,
    'clicks': 1200,
    'cpc': '14.0717',
    'cpm': '337.7204',
    'ctr': '2.4000',
  },
  'billing': {
    'fixed_billing_cpl': '135.05',
    'base_billing': '21067.80',
    'gst_amount': '3792.20',
    'total_payable': '24860.00',
    'amount_received': '10000.00',
    'balance': '14860.00',
  },
  'last_synced_at': '2026-08-06T08:00:00Z',
};
