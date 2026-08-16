import 'campaign_summary.dart';

class CampaignDetail {
  const CampaignDetail({
    required this.campaign,
    required this.projectId,
    required this.dateFrom,
    required this.dateTo,
    required this.billingSettings,
    required this.calculation,
    required this.payments,
    this.lastSync,
  });

  factory CampaignDetail.fromJson(Map<String, dynamic> json) {
    final project = _map(json['project']);
    final rawPayments = json['payments'];

    return CampaignDetail(
      campaign: CampaignSummary.fromJson(json),
      projectId: _integer(project['id']),
      dateFrom: DateTime.parse(json['date_from'] as String),
      dateTo: DateTime.parse(json['date_to'] as String),
      billingSettings: BillingSettings.fromJson(_map(json['billing_settings'])),
      calculation: BillingCalculation.fromJson(_map(json['calculation'])),
      payments: rawPayments is List
          ? rawPayments
                .whereType<Map>()
                .map(
                  (payment) => PaymentRecord.fromJson(
                    Map<String, dynamic>.from(payment),
                  ),
                )
                .toList(growable: false)
          : const [],
      lastSync: json['last_meta_sync'] is Map
          ? MetaSyncSummary.fromJson(_map(json['last_meta_sync']))
          : null,
    );
  }

  final CampaignSummary campaign;
  final int projectId;
  final DateTime dateFrom;
  final DateTime dateTo;
  final BillingSettings billingSettings;
  final BillingCalculation calculation;
  final List<PaymentRecord> payments;
  final MetaSyncSummary? lastSync;
}

class BillingSettings {
  const BillingSettings({
    this.id,
    required this.fixedBillingCpl,
    required this.gstPercentage,
    required this.customAmountPerLead,
    required this.previousBalance,
    required this.additionalCharges,
    required this.discount,
    this.internalNotes,
    this.effectiveFrom,
  });

  factory BillingSettings.fromJson(Map<String, dynamic> json) {
    return BillingSettings(
      id: json['id'] == null ? null : _integer(json['id']),
      fixedBillingCpl: _decimal(json['fixed_billing_cpl']),
      gstPercentage: _decimal(json['gst_percentage']),
      customAmountPerLead: _decimal(json['custom_amount_per_lead']),
      previousBalance: _decimal(json['previous_balance']),
      additionalCharges: _decimal(json['additional_charges']),
      discount: _decimal(json['discount']),
      internalNotes: json['internal_notes']?.toString(),
      effectiveFrom: DateTime.tryParse(
        json['effective_from']?.toString() ?? '',
      ),
    );
  }

  final int? id;
  final double fixedBillingCpl;
  final double gstPercentage;
  final double customAmountPerLead;
  final double previousBalance;
  final double additionalCharges;
  final double discount;
  final String? internalNotes;
  final DateTime? effectiveFrom;
}

class BillingCalculation {
  const BillingCalculation({
    required this.totalSpend,
    required this.totalLeads,
    required this.actualCpl,
    required this.fixedBillingCpl,
    required this.baseBilling,
    required this.gstPercentage,
    required this.gstAmount,
    required this.customAmountPerLead,
    required this.previousBalance,
    required this.additionalCharges,
    required this.discount,
    required this.subtotal,
    required this.totalPayable,
    required this.amountReceived,
    required this.balance,
  });

  factory BillingCalculation.fromJson(Map<String, dynamic> json) {
    return BillingCalculation(
      totalSpend: _decimal(json['total_spend']),
      totalLeads: _integer(json['total_leads']),
      actualCpl: _decimal(json['actual_cpl']),
      fixedBillingCpl: _decimal(json['fixed_billing_cpl']),
      baseBilling: _decimal(json['base_billing']),
      gstPercentage: _decimal(json['gst_percentage']),
      gstAmount: _decimal(json['gst_amount']),
      customAmountPerLead: _decimal(json['custom_amount_per_lead']),
      previousBalance: _decimal(json['previous_balance']),
      additionalCharges: _decimal(json['additional_charges']),
      discount: _decimal(json['discount']),
      subtotal: _decimal(json['subtotal']),
      totalPayable: _decimal(json['total_payable']),
      amountReceived: _decimal(json['amount_received']),
      balance: _decimal(json['balance']),
    );
  }

  final double totalSpend;
  final int totalLeads;
  final double actualCpl;
  final double fixedBillingCpl;
  final double baseBilling;
  final double gstPercentage;
  final double gstAmount;
  final double customAmountPerLead;
  final double previousBalance;
  final double additionalCharges;
  final double discount;
  final double subtotal;
  final double totalPayable;
  final double amountReceived;
  final double balance;
}

class PaymentRecord {
  const PaymentRecord({
    required this.id,
    required this.scope,
    required this.amount,
    required this.paymentDate,
    required this.status,
    this.paymentMode,
    this.referenceNumber,
    this.notes,
  });

  factory PaymentRecord.fromJson(Map<String, dynamic> json) {
    return PaymentRecord(
      id: _integer(json['id']),
      scope: json['scope']?.toString() ?? 'campaign',
      amount: _decimal(json['amount']),
      paymentDate: DateTime.parse(json['payment_date'] as String),
      status: json['status']?.toString() ?? 'active',
      paymentMode: json['payment_mode']?.toString(),
      referenceNumber: json['reference_number']?.toString(),
      notes: json['notes']?.toString(),
    );
  }

  final int id;
  final String scope;
  final double amount;
  final DateTime paymentDate;
  final String status;
  final String? paymentMode;
  final String? referenceNumber;
  final String? notes;
}

class MetaSyncSummary {
  const MetaSyncSummary({
    required this.status,
    required this.campaignsSynced,
    required this.metricsSynced,
    this.finishedAt,
    this.errorMessage,
  });

  factory MetaSyncSummary.fromJson(Map<String, dynamic> json) {
    return MetaSyncSummary(
      status: json['status']?.toString() ?? 'unknown',
      campaignsSynced: _integer(json['campaigns_synced']),
      metricsSynced: _integer(json['metrics_synced']),
      finishedAt: DateTime.tryParse(json['finished_at']?.toString() ?? ''),
      errorMessage: json['error_message']?.toString(),
    );
  }

  final String status;
  final int campaignsSynced;
  final int metricsSynced;
  final DateTime? finishedAt;
  final String? errorMessage;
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
