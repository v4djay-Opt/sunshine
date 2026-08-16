import '../../../core/network/api_client.dart';

class CampaignPage {
  const CampaignPage({
    required this.dateFrom,
    required this.dateTo,
    required this.campaigns,
    required this.pagination,
  });

  factory CampaignPage.fromEnvelope(ApiEnvelope envelope) {
    if (envelope.data is! Map) {
      throw const FormatException('Campaign response data is missing.');
    }

    final data = Map<String, dynamic>.from(envelope.data as Map);
    final rawCampaigns = data['campaigns'];
    final rawPagination = envelope.meta['pagination'];

    return CampaignPage(
      dateFrom: DateTime.parse(data['date_from'] as String),
      dateTo: DateTime.parse(data['date_to'] as String),
      campaigns: rawCampaigns is List
          ? rawCampaigns
                .whereType<Map>()
                .map(
                  (item) =>
                      CampaignSummary.fromJson(Map<String, dynamic>.from(item)),
                )
                .toList(growable: false)
          : const [],
      pagination: rawPagination is Map
          ? CampaignPagination.fromJson(
              Map<String, dynamic>.from(rawPagination),
            )
          : const CampaignPagination.empty(),
    );
  }

  final DateTime dateFrom;
  final DateTime dateTo;
  final List<CampaignSummary> campaigns;
  final CampaignPagination pagination;
}

class CampaignPagination {
  const CampaignPagination({
    required this.currentPage,
    required this.perPage,
    required this.lastPage,
    required this.total,
  });

  const CampaignPagination.empty()
    : currentPage = 1,
      perPage = 20,
      lastPage = 1,
      total = 0;

  factory CampaignPagination.fromJson(Map<String, dynamic> json) {
    return CampaignPagination(
      currentPage: _integer(json['current_page']),
      perPage: _integer(json['per_page']),
      lastPage: _integer(json['last_page']),
      total: _integer(json['total']),
    );
  }

  final int currentPage;
  final int perPage;
  final int lastPage;
  final int total;

  bool get hasMore => currentPage < lastPage;
}

class CampaignSummary {
  const CampaignSummary({
    required this.id,
    required this.name,
    required this.status,
    required this.projectName,
    required this.accountName,
    required this.metrics,
    required this.billing,
    this.lastSyncedAt,
  });

  factory CampaignSummary.fromJson(Map<String, dynamic> json) {
    final project = _map(json['project']);
    final account = _map(json['meta_ad_account']);

    return CampaignSummary(
      id: _integer(json['id']),
      name: json['name']?.toString() ?? 'Untitled campaign',
      status: json['status']?.toString() ?? 'UNKNOWN',
      projectName: project['name']?.toString() ?? 'Unknown project',
      accountName: account['name']?.toString() ?? 'Unknown account',
      metrics: CampaignMetrics.fromJson(_map(json['metrics'])),
      billing: CampaignBilling.fromJson(_map(json['billing'])),
      lastSyncedAt: DateTime.tryParse(json['last_synced_at']?.toString() ?? ''),
    );
  }

  final int id;
  final String name;
  final String status;
  final String projectName;
  final String accountName;
  final CampaignMetrics metrics;
  final CampaignBilling billing;
  final DateTime? lastSyncedAt;
}

class CampaignMetrics {
  const CampaignMetrics({
    required this.spend,
    required this.leads,
    required this.actualCpl,
    required this.impressions,
    required this.reach,
    required this.clicks,
    required this.cpc,
    required this.cpm,
    required this.ctr,
  });

  factory CampaignMetrics.fromJson(Map<String, dynamic> json) {
    return CampaignMetrics(
      spend: _decimal(json['spend']),
      leads: _integer(json['leads']),
      actualCpl: _decimal(json['actual_cpl']),
      impressions: _integer(json['impressions']),
      reach: _integer(json['reach']),
      clicks: _integer(json['clicks']),
      cpc: _decimal(json['cpc']),
      cpm: _decimal(json['cpm']),
      ctr: _decimal(json['ctr']),
    );
  }

  final double spend;
  final int leads;
  final double actualCpl;
  final int impressions;
  final int reach;
  final int clicks;
  final double cpc;
  final double cpm;
  final double ctr;
}

class CampaignBilling {
  const CampaignBilling({
    required this.fixedBillingCpl,
    required this.baseBilling,
    required this.gstAmount,
    required this.totalPayable,
    required this.amountReceived,
    required this.balance,
  });

  factory CampaignBilling.fromJson(Map<String, dynamic> json) {
    return CampaignBilling(
      fixedBillingCpl: _decimal(json['fixed_billing_cpl']),
      baseBilling: _decimal(json['base_billing']),
      gstAmount: _decimal(json['gst_amount']),
      totalPayable: _decimal(json['total_payable']),
      amountReceived: _decimal(json['amount_received']),
      balance: _decimal(json['balance']),
    );
  }

  final double fixedBillingCpl;
  final double baseBilling;
  final double gstAmount;
  final double totalPayable;
  final double amountReceived;
  final double balance;
}

Map<String, dynamic> _map(dynamic value) {
  return value is Map ? Map<String, dynamic>.from(value) : const {};
}

double _decimal(dynamic value) {
  if (value is num) {
    return value.toDouble();
  }
  return double.tryParse(value?.toString() ?? '') ?? 0;
}

int _integer(dynamic value) {
  if (value is num) {
    return value.toInt();
  }
  return int.tryParse(value?.toString() ?? '') ?? 0;
}
