import 'package:flutter_test/flutter_test.dart';
import 'package:meta_ads_billing/features/dashboard/domain/campaign_detail.dart';

void main() {
  test('campaign detail parses settings, calculation, payments, and sync', () {
    final detail = CampaignDetail.fromJson(_detailJson);

    expect(detail.projectId, 7);
    expect(detail.billingSettings.fixedBillingCpl, 135.05);
    expect(detail.calculation.totalPayable, 24860);
    expect(detail.payments.single.amount, 10000);
    expect(detail.lastSync?.metricsSynced, 14);
  });
}

const _detailJson = {
  'id': 10,
  'name': 'Palm Street Campaign',
  'status': 'ACTIVE',
  'project': {'id': 7, 'name': 'Palm Street'},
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
  'date_from': '2026-08-01',
  'date_to': '2026-08-06',
  'billing_settings': {
    'id': 4,
    'fixed_billing_cpl': '135.05',
    'gst_percentage': '18.00',
    'previous_balance': '5000.00',
    'additional_charges': '0.00',
    'discount': '500.00',
    'internal_notes': 'Agreed terms',
    'effective_from': '2026-08-01',
  },
  'calculation': {
    'total_spend': '16886.02',
    'total_leads': 156,
    'actual_cpl': '108.2437',
    'fixed_billing_cpl': '135.05',
    'base_billing': '21067.80',
    'gst_percentage': '18.00',
    'gst_amount': '3792.20',
    'previous_balance': '5000.00',
    'additional_charges': '0.00',
    'discount': '500.00',
    'subtotal': '24360.00',
    'total_payable': '24860.00',
    'amount_received': '10000.00',
    'balance': '14860.00',
  },
  'payments': [
    {
      'id': 2,
      'scope': 'campaign',
      'amount': '10000.00',
      'payment_date': '2026-08-05',
      'payment_mode': 'bank_transfer',
      'reference_number': 'UTR-001',
      'notes': null,
      'status': 'active',
    },
  ],
  'last_meta_sync': {
    'status': 'success',
    'campaigns_synced': 3,
    'metrics_synced': 14,
    'finished_at': '2026-08-06T08:00:00Z',
    'error_message': null,
  },
  'last_synced_at': '2026-08-06T08:00:00Z',
};
