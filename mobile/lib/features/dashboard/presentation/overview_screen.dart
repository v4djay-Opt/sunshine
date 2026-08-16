import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/network/api_exception.dart';
import '../domain/dashboard_summary.dart';
import 'dashboard_controllers.dart';
import 'dashboard_formatters.dart';
import 'widgets/date_filter_menu.dart';

class OverviewScreen extends ConsumerWidget {
  const OverviewScreen({super.key});

  Future<void> _refresh(WidgetRef ref) async {
    ref.invalidate(dashboardSummaryProvider);
    try {
      await ref.read(dashboardSummaryProvider.future);
    } catch (_) {}
  }

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final summary = ref.watch(dashboardSummaryProvider);

    return RefreshIndicator(
      onRefresh: () => _refresh(ref),
      child: ListView(
        physics: const AlwaysScrollableScrollPhysics(),
        padding: const EdgeInsets.fromLTRB(16, 16, 16, 32),
        children: [
          const _PeriodHeader(),
          const SizedBox(height: 18),
          summary.when(
            data: (value) => _SummaryContent(summary: value),
            loading: () => const _OverviewLoading(),
            error: (error, stackTrace) => _DashboardError(
              message: _errorMessage(error),
              onRetry: () => ref.invalidate(dashboardSummaryProvider),
            ),
          ),
        ],
      ),
    );
  }
}

String _errorMessage(Object error) {
  return error is ApiException
      ? error.message
      : 'Dashboard totals could not be loaded.';
}

class _PeriodHeader extends StatelessWidget {
  const _PeriodHeader();

  @override
  Widget build(BuildContext context) {
    return Row(
      children: [
        Expanded(
          child: Text(
            'Reporting period',
            style: Theme.of(
              context,
            ).textTheme.titleSmall?.copyWith(fontWeight: FontWeight.w700),
          ),
        ),
        const DateFilterMenu(),
      ],
    );
  }
}

class _SummaryContent extends StatelessWidget {
  const _SummaryContent({required this.summary});

  final DashboardSummary summary;

  @override
  Widget build(BuildContext context) {
    final totals = summary.totals;
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          DashboardFormatters.dateRange(summary.dateFrom, summary.dateTo),
          style: Theme.of(
            context,
          ).textTheme.bodySmall?.copyWith(color: const Color(0xFF65706E)),
        ),
        const SizedBox(height: 12),
        GridView.count(
          crossAxisCount: 2,
          shrinkWrap: true,
          physics: const NeverScrollableScrollPhysics(),
          mainAxisSpacing: 10,
          crossAxisSpacing: 10,
          childAspectRatio: 1.38,
          children: [
            _MetricCard(
              label: 'Ad spend',
              value: DashboardFormatters.money(totals.spend),
              icon: Icons.payments_outlined,
              accent: Theme.of(context).colorScheme.primary,
            ),
            _MetricCard(
              label: 'Leads',
              value: DashboardFormatters.whole(totals.leads),
              icon: Icons.group_add_outlined,
              accent: Theme.of(context).colorScheme.secondary,
            ),
            _MetricCard(
              label: 'Period billing',
              value: DashboardFormatters.money(totals.totalPayable),
              icon: Icons.receipt_long_outlined,
              accent: Theme.of(context).colorScheme.tertiary,
            ),
            _MetricCard(
              label: 'Balance due',
              value: DashboardFormatters.money(totals.balance),
              icon: Icons.account_balance_wallet_outlined,
              accent: totals.balance > 0
                  ? Theme.of(context).colorScheme.error
                  : Theme.of(context).colorScheme.primary,
            ),
          ],
        ),
        const SizedBox(height: 26),
        Text(
          'Account summary',
          style: Theme.of(
            context,
          ).textTheme.titleMedium?.copyWith(fontWeight: FontWeight.w800),
        ),
        const SizedBox(height: 10),
        Container(
          decoration: BoxDecoration(
            color: Colors.white,
            borderRadius: BorderRadius.circular(8),
            border: Border.all(color: Theme.of(context).colorScheme.outline),
          ),
          child: Column(
            children: [
              _BillingRow(
                label: 'Total payable',
                value: DashboardFormatters.money(totals.totalPayable),
                emphasized: true,
              ),
              _BillingRow(
                label: 'Amount received',
                value: DashboardFormatters.money(totals.amountReceived),
                valueColor: Theme.of(context).colorScheme.primary,
                emphasized: true,
              ),
              _BillingRow(
                label: 'Balance due',
                value: DashboardFormatters.money(totals.balance),
                valueColor: totals.balance > 0
                    ? Theme.of(context).colorScheme.error
                    : Theme.of(context).colorScheme.primary,
                emphasized: true,
                showDivider: false,
              ),
            ],
          ),
        ),
      ],
    );
  }
}

class _MetricCard extends StatelessWidget {
  const _MetricCard({
    required this.label,
    required this.value,
    required this.icon,
    required this.accent,
  });

  final String label;
  final String value;
  final IconData icon;
  final Color accent;

  @override
  Widget build(BuildContext context) {
    return Semantics(
      label: '$label: $value',
      child: Container(
        padding: const EdgeInsets.all(14),
        decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.circular(8),
          border: Border.all(color: Theme.of(context).colorScheme.outline),
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Icon(icon, color: accent, size: 22),
            const Spacer(),
            Text(
              label,
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
              style: Theme.of(context).textTheme.bodySmall?.copyWith(
                color: const Color(0xFF65706E),
                fontWeight: FontWeight.w600,
              ),
            ),
            const SizedBox(height: 4),
            SizedBox(
              height: 27,
              width: double.infinity,
              child: FittedBox(
                fit: BoxFit.scaleDown,
                alignment: Alignment.centerLeft,
                child: Text(
                  value,
                  style: Theme.of(
                    context,
                  ).textTheme.titleLarge?.copyWith(fontWeight: FontWeight.w800),
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class _BillingRow extends StatelessWidget {
  const _BillingRow({
    required this.label,
    required this.value,
    this.valueColor,
    this.emphasized = false,
    this.showDivider = true,
  });

  final String label;
  final String value;
  final Color? valueColor;
  final bool emphasized;
  final bool showDivider;

  @override
  Widget build(BuildContext context) {
    return Column(
      children: [
        Padding(
          padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 13),
          child: Row(
            children: [
              Expanded(
                child: Text(
                  label,
                  style: TextStyle(
                    color: emphasized ? null : const Color(0xFF65706E),
                    fontWeight: emphasized ? FontWeight.w700 : FontWeight.w500,
                  ),
                ),
              ),
              const SizedBox(width: 12),
              Text(
                value,
                style: TextStyle(
                  color: valueColor,
                  fontWeight: emphasized ? FontWeight.w800 : FontWeight.w700,
                ),
              ),
            ],
          ),
        ),
        if (showDivider) const Divider(height: 1, indent: 14, endIndent: 14),
      ],
    );
  }
}

class _OverviewLoading extends StatelessWidget {
  const _OverviewLoading();

  @override
  Widget build(BuildContext context) {
    final color = Theme.of(context).colorScheme.outlineVariant;
    return Column(
      children: [
        GridView.count(
          crossAxisCount: 2,
          shrinkWrap: true,
          physics: const NeverScrollableScrollPhysics(),
          mainAxisSpacing: 10,
          crossAxisSpacing: 10,
          childAspectRatio: 1.38,
          children: List.generate(4, (_) => _Skeleton(color: color)),
        ),
        const SizedBox(height: 26),
        _Skeleton(color: color, height: 300),
      ],
    );
  }
}

class _Skeleton extends StatelessWidget {
  const _Skeleton({required this.color, this.height});

  final Color color;
  final double? height;

  @override
  Widget build(BuildContext context) {
    return Container(
      height: height,
      decoration: BoxDecoration(
        color: color,
        borderRadius: BorderRadius.circular(8),
      ),
    );
  }
}

class _DashboardError extends StatelessWidget {
  const _DashboardError({required this.message, required this.onRetry});

  final String message;
  final VoidCallback onRetry;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: 24, vertical: 48),
      child: Column(
        children: [
          Icon(
            Icons.cloud_off_outlined,
            size: 44,
            color: Theme.of(context).colorScheme.error,
          ),
          const SizedBox(height: 14),
          Text(
            message,
            textAlign: TextAlign.center,
            style: Theme.of(
              context,
            ).textTheme.titleSmall?.copyWith(fontWeight: FontWeight.w700),
          ),
          const SizedBox(height: 16),
          OutlinedButton.icon(
            onPressed: onRetry,
            icon: const Icon(Icons.refresh_rounded),
            label: const Text('Retry'),
          ),
        ],
      ),
    );
  }
}
