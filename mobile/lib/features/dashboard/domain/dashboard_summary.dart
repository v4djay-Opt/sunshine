class DashboardSummary {
  const DashboardSummary({
    required this.dateFrom,
    required this.dateTo,
    required this.totals,
  });

  factory DashboardSummary.fromJson(Map<String, dynamic> json) {
    final rawTotals = json['totals'];
    if (rawTotals is! Map) {
      throw const FormatException('Dashboard totals are missing.');
    }

    return DashboardSummary(
      dateFrom: DateTime.parse(json['date_from'] as String),
      dateTo: DateTime.parse(json['date_to'] as String),
      totals: DashboardTotals.fromJson(Map<String, dynamic>.from(rawTotals)),
    );
  }

  final DateTime dateFrom;
  final DateTime dateTo;
  final DashboardTotals totals;
}

class DashboardTotals {
  const DashboardTotals({
    required this.spend,
    required this.leads,
    required this.actualCpl,
    required this.baseBilling,
    required this.gstAmount,
    required this.previousBalance,
    required this.additionalCharges,
    required this.discount,
    required this.totalPayable,
    required this.amountReceived,
    required this.balance,
  });

  factory DashboardTotals.fromJson(Map<String, dynamic> json) {
    return DashboardTotals(
      spend: _decimal(json['spend']),
      leads: _integer(json['leads']),
      actualCpl: _decimal(json['actual_cpl']),
      baseBilling: _decimal(json['base_billing']),
      gstAmount: _decimal(json['gst_amount']),
      previousBalance: _decimal(json['previous_balance']),
      additionalCharges: _decimal(json['additional_charges']),
      discount: _decimal(json['discount']),
      totalPayable: _decimal(json['total_payable']),
      amountReceived: _decimal(json['amount_received']),
      balance: _decimal(json['balance']),
    );
  }

  final double spend;
  final int leads;
  final double actualCpl;
  final double baseBilling;
  final double gstAmount;
  final double previousBalance;
  final double additionalCharges;
  final double discount;
  final double totalPayable;
  final double amountReceived;
  final double balance;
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
