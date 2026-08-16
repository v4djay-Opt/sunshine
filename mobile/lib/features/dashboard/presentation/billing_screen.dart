import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:intl/intl.dart';

import '../../../core/network/api_client.dart';
import '../../../core/network/api_exception.dart';
import 'dashboard_controllers.dart';
import 'dashboard_formatters.dart';
import 'widgets/date_filter_menu.dart';

final clientWalletProvider = FutureProvider.autoDispose<ClientWallet>((
  ref,
) async {
  final filter = ref.watch(dashboardFilterProvider);
  final data = await ref
      .watch(apiClientProvider)
      .get('/client/wallet', queryParameters: filter.toQueryParameters());
  if (data is! Map) {
    throw const ApiException('The wallet response was invalid.');
  }
  return ClientWallet.fromJson(Map<String, dynamic>.from(data));
});

class ClientWallet {
  const ClientWallet({
    required this.totalRecharged,
    required this.totalDeducted,
    required this.availableBalance,
    required this.dailyDeductions,
    required this.rechargeHistory,
    this.lastRechargeAmount,
    this.lastRechargeDate,
  });
  factory ClientWallet.fromJson(Map<String, dynamic> json) => ClientWallet(
    totalRecharged:
        double.tryParse(json['total_recharged']?.toString() ?? '') ?? 0,
    totalDeducted:
        double.tryParse(json['total_deducted']?.toString() ?? '') ?? 0,
    availableBalance:
        double.tryParse(json['available_balance']?.toString() ?? '') ?? 0,
    lastRechargeAmount: double.tryParse(
      (json['last_recharge'] as Map?)?['amount']?.toString() ?? '',
    ),
    lastRechargeDate: DateTime.tryParse(
      (json['last_recharge'] as Map?)?['date']?.toString() ?? '',
    ),
    dailyDeductions: _entries(json['daily_deductions']),
    rechargeHistory: _entries(json['recharge_history']),
  );
  final double totalRecharged;
  final double totalDeducted;
  final double availableBalance;
  final double? lastRechargeAmount;
  final DateTime? lastRechargeDate;
  final List<WalletEntry> dailyDeductions;
  final List<WalletEntry> rechargeHistory;
}

class WalletEntry {
  const WalletEntry({required this.date, required this.amount, this.status});
  final DateTime date;
  final double amount;
  final String? status;
}

List<WalletEntry> _entries(dynamic value) => value is List
    ? value
          .whereType<Map>()
          .map((item) {
            final data = Map<String, dynamic>.from(item);
            return WalletEntry(
              date:
                  DateTime.tryParse(data['date']?.toString() ?? '') ??
                  DateTime(2000),
              amount: double.tryParse(data['amount']?.toString() ?? '') ?? 0,
              status: data['status']?.toString(),
            );
          })
          .toList(growable: false)
    : const [];

class BillingScreen extends ConsumerWidget {
  const BillingScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final wallet = ref.watch(clientWalletProvider);
    final filter = ref.watch(dashboardFilterProvider);

    return RefreshIndicator(
      onRefresh: () async => ref.invalidate(clientWalletProvider),
      child: ListView(
        physics: const AlwaysScrollableScrollPhysics(),
        padding: const EdgeInsets.fromLTRB(16, 16, 16, 32),
        children: [
          Row(
            children: [
              Expanded(
                child: Text(
                  'Billing',
                  style: Theme.of(
                    context,
                  ).textTheme.titleLarge?.copyWith(fontWeight: FontWeight.w800),
                ),
              ),
              const DateFilterMenu(),
            ],
          ),
          const SizedBox(height: 6),
          Text(
            'Shared recharge account',
            style: Theme.of(
              context,
            ).textTheme.bodySmall?.copyWith(color: const Color(0xFF65706E)),
          ),
          const SizedBox(height: 18),
          wallet.when(
            data: (value) {
              return Column(
                children: [
                  Row(
                    children: [
                      Expanded(
                        child: _BillingCard(
                          icon: Icons.wallet_outlined,
                          label: 'Available balance',
                          value: DashboardFormatters.money(
                            value.availableBalance,
                          ),
                          accent: value.availableBalance < 0
                              ? Theme.of(context).colorScheme.error
                              : Theme.of(context).colorScheme.primary,
                          prominent: true,
                        ),
                      ),
                      const SizedBox(width: 10),
                      Expanded(
                        child: _BillingCard(
                          icon: Icons.history_rounded,
                          label: 'Last recharge',
                          value: value.lastRechargeAmount == null
                              ? 'No recharge yet'
                              : DashboardFormatters.money(
                                  value.lastRechargeAmount!,
                                ),
                          subtitle: value.lastRechargeDate == null
                              ? null
                              : DateFormat(
                                  'd MMM y',
                                ).format(value.lastRechargeDate!),
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 26),
                  _WalletTable(
                    title: 'Daily deductions',
                    icon: Icons.remove_circle_outline,
                    amountLabel: 'Deduction',
                    entries: value.dailyDeductions,
                    periodLabel: filter.displayLabel,
                  ),
                  const SizedBox(height: 22),
                  _WalletTable(
                    title: 'Recharge history',
                    icon: Icons.add_card_outlined,
                    amountLabel: 'Recharge',
                    entries: value.rechargeHistory,
                    showStatus: true,
                    periodLabel: filter.displayLabel,
                  ),
                ],
              );
            },
            loading: () => const Center(
              child: Padding(
                padding: EdgeInsets.all(32),
                child: CircularProgressIndicator(),
              ),
            ),
            error: (_, _) => const Center(
              child: Padding(
                padding: EdgeInsets.all(32),
                child: Text('Billing could not be loaded. Pull to refresh.'),
              ),
            ),
          ),
        ],
      ),
    );
  }
}

class _WalletTable extends StatelessWidget {
  const _WalletTable({
    required this.title,
    required this.icon,
    required this.amountLabel,
    required this.entries,
    required this.periodLabel,
    this.showStatus = false,
  });
  final String title;
  final IconData icon;
  final String amountLabel;
  final List<WalletEntry> entries;
  final String periodLabel;
  final bool showStatus;

  @override
  Widget build(BuildContext context) => Column(
    crossAxisAlignment: CrossAxisAlignment.start,
    children: [
      Row(
        children: [
          Icon(icon, size: 20, color: Theme.of(context).colorScheme.primary),
          const SizedBox(width: 8),
          Text(
            title,
            style: Theme.of(
              context,
            ).textTheme.titleMedium?.copyWith(fontWeight: FontWeight.w800),
          ),
          const Spacer(),
          Text(
            periodLabel,
            style: Theme.of(context).textTheme.labelSmall?.copyWith(
              color: const Color(0xFF65706E),
              fontWeight: FontWeight.w700,
            ),
          ),
        ],
      ),
      const SizedBox(height: 10),
      Container(
        width: double.infinity,
        decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.circular(8),
          border: Border.all(color: Theme.of(context).colorScheme.outline),
        ),
        child: entries.isEmpty
            ? const Padding(
                padding: EdgeInsets.all(22),
                child: Center(child: Text('No entries yet.')),
              )
            : Table(
                border: TableBorder(
                  horizontalInside: BorderSide(
                    color: Theme.of(context).colorScheme.outline,
                  ),
                ),
                columnWidths: showStatus
                    ? const {
                        0: FlexColumnWidth(1.25),
                        1: FlexColumnWidth(1.25),
                        2: FlexColumnWidth(1),
                      }
                    : const {0: FlexColumnWidth(1), 1: FlexColumnWidth(1)},
                children: [
                  TableRow(
                    decoration: const BoxDecoration(color: Color(0xFFFAFCFB)),
                    children: [
                      _TableCell(label: 'DATE', header: true),
                      _TableCell(
                        label: amountLabel.toUpperCase(),
                        header: true,
                      ),
                      if (showStatus) _TableCell(label: 'STATUS', header: true),
                    ],
                  ),
                  for (final entry in entries)
                    TableRow(
                      children: [
                        _TableCell(
                          label: DateFormat('d MMM y').format(entry.date),
                        ),
                        _TableCell(
                          label: DashboardFormatters.money(entry.amount),
                          emphasized: true,
                        ),
                        if (showStatus)
                          _TableCell(
                            label: (entry.status ?? 'active').toUpperCase(),
                          ),
                      ],
                    ),
                ],
              ),
      ),
    ],
  );
}

class _TableCell extends StatelessWidget {
  const _TableCell({
    required this.label,
    this.header = false,
    this.emphasized = false,
  });
  final String label;
  final bool header;
  final bool emphasized;

  @override
  Widget build(BuildContext context) => Padding(
    padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 15),
    child: Text(
      label,
      maxLines: 1,
      overflow: TextOverflow.ellipsis,
      style: TextStyle(
        color: header ? const Color(0xFF65706E) : null,
        fontSize: header ? 12 : null,
        fontWeight: header || emphasized ? FontWeight.w800 : FontWeight.w500,
      ),
    ),
  );
}

class _BillingCard extends StatelessWidget {
  const _BillingCard({
    required this.icon,
    required this.label,
    required this.value,
    this.accent,
    this.prominent = false,
    this.subtitle,
  });
  final IconData icon;
  final String label;
  final String value;
  final Color? accent;
  final bool prominent;
  final String? subtitle;

  @override
  Widget build(BuildContext context) {
    final color = accent ?? Theme.of(context).colorScheme.primary;
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: prominent ? color.withValues(alpha: .08) : Colors.white,
        borderRadius: BorderRadius.circular(8),
        border: Border.all(
          color: prominent
              ? color.withValues(alpha: .45)
              : Theme.of(context).colorScheme.outline,
        ),
      ),
      child: Row(
        children: [
          Container(
            width: 40,
            height: 40,
            decoration: BoxDecoration(
              color: color.withValues(alpha: .14),
              borderRadius: BorderRadius.circular(7),
            ),
            child: Icon(icon, color: color),
          ),
          const SizedBox(width: 13),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  label,
                  style: const TextStyle(fontWeight: FontWeight.w700),
                ),
                if (subtitle != null) ...[
                  const SizedBox(height: 3),
                  Text(
                    subtitle!,
                    style: Theme.of(context).textTheme.bodySmall?.copyWith(
                      color: const Color(0xFF65706E),
                    ),
                  ),
                ],
              ],
            ),
          ),
          const SizedBox(width: 12),
          Flexible(
            child: FittedBox(
              fit: BoxFit.scaleDown,
              alignment: Alignment.centerRight,
              child: Text(
                value,
                style: TextStyle(
                  color: color,
                  fontSize: 19,
                  fontWeight: FontWeight.w800,
                ),
              ),
            ),
          ),
        ],
      ),
    );
  }
}
