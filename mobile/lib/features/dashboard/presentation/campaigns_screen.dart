import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../domain/campaign_summary.dart';
import 'dashboard_controllers.dart';
import 'dashboard_formatters.dart';
import 'widgets/date_filter_menu.dart';

class CampaignsScreen extends ConsumerStatefulWidget {
  const CampaignsScreen({super.key});

  @override
  ConsumerState<CampaignsScreen> createState() => _CampaignsScreenState();
}

class _CampaignsScreenState extends ConsumerState<CampaignsScreen> {
  final _searchController = TextEditingController();
  Timer? _searchDebounce;

  @override
  void dispose() {
    _searchDebounce?.cancel();
    _searchController.dispose();
    super.dispose();
  }

  void _search(String value) {
    _searchDebounce?.cancel();
    _searchDebounce = Timer(const Duration(milliseconds: 350), () {
      ref.read(campaignsControllerProvider.notifier).setSearch(value);
    });
  }

  @override
  Widget build(BuildContext context) {
    final state = ref.watch(campaignsControllerProvider);

    return RefreshIndicator(
      onRefresh: () =>
          ref.read(campaignsControllerProvider.notifier).load(refresh: true),
      child: ListView(
        physics: const AlwaysScrollableScrollPhysics(),
        padding: const EdgeInsets.fromLTRB(16, 14, 16, 32),
        children: [
          Row(
            children: [
              const Expanded(child: DateFilterMenu()),
              const SizedBox(width: 8),
              _StatusMenu(
                status: state.status,
                onSelected: (status) => ref
                    .read(campaignsControllerProvider.notifier)
                    .setStatus(status),
              ),
            ],
          ),
          const SizedBox(height: 12),
          TextField(
            controller: _searchController,
            onChanged: _search,
            textInputAction: TextInputAction.search,
            decoration: InputDecoration(
              hintText: 'Search campaigns',
              prefixIcon: const Icon(Icons.search_rounded),
              suffixIcon: _searchController.text.isEmpty
                  ? null
                  : IconButton(
                      tooltip: 'Clear search',
                      onPressed: () {
                        _searchController.clear();
                        setState(() {});
                        ref
                            .read(campaignsControllerProvider.notifier)
                            .setSearch('');
                      },
                      icon: const Icon(Icons.close_rounded),
                    ),
            ),
          ),
          const SizedBox(height: 18),
          if (state.isLoading)
            const _CampaignLoading()
          else if (state.campaigns.isEmpty && state.errorMessage != null)
            _CampaignError(
              message: state.errorMessage!,
              onRetry: () =>
                  ref.read(campaignsControllerProvider.notifier).load(),
            )
          else if (state.campaigns.isEmpty)
            const _CampaignEmpty()
          else ...[
            _ResultsHeader(state: state),
            const SizedBox(height: 10),
            for (final campaign in state.campaigns) ...[
              CampaignCard(
                campaign: campaign,
                onTap: () => context.push('/campaigns/${campaign.id}'),
              ),
              const SizedBox(height: 10),
            ],
            if (state.errorMessage != null) ...[
              _InlineError(message: state.errorMessage!),
              const SizedBox(height: 10),
            ],
            if (state.hasMore || state.isLoadingMore)
              OutlinedButton.icon(
                onPressed: state.isLoadingMore
                    ? null
                    : () => ref
                          .read(campaignsControllerProvider.notifier)
                          .loadMore(),
                icon: state.isLoadingMore
                    ? const SizedBox.square(
                        dimension: 18,
                        child: CircularProgressIndicator(strokeWidth: 2),
                      )
                    : const Icon(Icons.expand_more_rounded),
                label: Text(
                  state.isLoadingMore ? 'Loading campaigns' : 'Load more',
                ),
              ),
          ],
        ],
      ),
    );
  }
}

class _StatusMenu extends StatelessWidget {
  const _StatusMenu({required this.status, required this.onSelected});

  final String? status;
  final ValueChanged<String?> onSelected;

  @override
  Widget build(BuildContext context) {
    final label = status == null
        ? 'All statuses'
        : DashboardFormatters.statusLabel(status!);

    return Semantics(
      button: true,
      label: 'Campaign status: $label',
      child: PopupMenuButton<String>(
        tooltip: 'Filter by status',
        onSelected: (value) => onSelected(value == 'ALL' ? null : value),
        itemBuilder: (context) => const [
          PopupMenuItem(value: 'ALL', child: Text('All statuses')),
          PopupMenuItem(value: 'ACTIVE', child: Text('Active')),
          PopupMenuItem(value: 'PAUSED', child: Text('Paused')),
          PopupMenuItem(value: 'ARCHIVED', child: Text('Archived')),
        ],
        child: Container(
          height: 42,
          constraints: const BoxConstraints(maxWidth: 150),
          padding: const EdgeInsets.symmetric(horizontal: 11),
          decoration: BoxDecoration(
            color: Colors.white,
            borderRadius: BorderRadius.circular(8),
            border: Border.all(color: Theme.of(context).colorScheme.outline),
          ),
          child: Row(
            mainAxisSize: MainAxisSize.min,
            children: [
              const Icon(Icons.filter_list_rounded, size: 19),
              const SizedBox(width: 7),
              Flexible(
                child: Text(
                  label,
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: const TextStyle(fontWeight: FontWeight.w700),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _ResultsHeader extends StatelessWidget {
  const _ResultsHeader({required this.state});

  final CampaignsState state;

  @override
  Widget build(BuildContext context) {
    return Row(
      children: [
        Expanded(
          child: Text(
            '${DashboardFormatters.whole(state.pagination.total)} campaigns',
            style: Theme.of(
              context,
            ).textTheme.titleSmall?.copyWith(fontWeight: FontWeight.w800),
          ),
        ),
        if (state.isRefreshing)
          const SizedBox.square(
            dimension: 18,
            child: CircularProgressIndicator(strokeWidth: 2),
          ),
      ],
    );
  }
}

class CampaignCard extends StatelessWidget {
  const CampaignCard({required this.campaign, this.onTap, super.key});

  final CampaignSummary campaign;
  final VoidCallback? onTap;

  @override
  Widget build(BuildContext context) {
    return Card(
      clipBehavior: Clip.antiAlias,
      child: InkWell(
        onTap: onTap,
        child: Padding(
          padding: const EdgeInsets.all(14),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Expanded(
                    child: Text(
                      campaign.name,
                      maxLines: 2,
                      overflow: TextOverflow.ellipsis,
                      style: Theme.of(context).textTheme.titleSmall?.copyWith(
                        fontWeight: FontWeight.w800,
                        height: 1.25,
                      ),
                    ),
                  ),
                  const SizedBox(width: 10),
                  _StatusBadge(status: campaign.status),
                ],
              ),
              const SizedBox(height: 14),
              const Divider(height: 1),
              const SizedBox(height: 13),
              IntrinsicHeight(
                child: Row(children: [
                  Expanded(child: _CampaignMetric(label: 'Amount spent', value: DashboardFormatters.money(campaign.metrics.spend))),
                  const VerticalDivider(width: 1),
                  Expanded(child: _CampaignMetric(label: 'Leads', value: DashboardFormatters.whole(campaign.metrics.leads))),
                  const VerticalDivider(width: 1),
                  Expanded(child: _CampaignMetric(label: 'CPL', value: campaign.metrics.leads == 0 ? '—' : DashboardFormatters.money(campaign.billing.fixedBillingCpl))),
                ]),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _CampaignMetric extends StatelessWidget {
  const _CampaignMetric({
    required this.label,
    required this.value,
  });

  final String label;
  final String value;

  @override
  Widget build(BuildContext context) {
    return Semantics(
      label: '$label: $value',
      child: Padding(
        padding: const EdgeInsets.symmetric(horizontal: 9),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              label,
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
              style: Theme.of(context).textTheme.labelSmall?.copyWith(
                color: const Color(0xFF65706E),
                fontWeight: FontWeight.w600,
              ),
            ),
            const SizedBox(height: 3),
            SizedBox(
              height: 20,
              width: double.infinity,
              child: FittedBox(
                fit: BoxFit.scaleDown,
                alignment: Alignment.centerLeft,
                child: Text(
                  value,
                  style: const TextStyle(
                    fontWeight: FontWeight.w800,
                    fontSize: 14,
                  ),
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class _StatusBadge extends StatelessWidget {
  const _StatusBadge({required this.status});

  final String status;

  @override
  Widget build(BuildContext context) {
    final isActive = status.toUpperCase() == 'ACTIVE';
    final color = isActive
        ? Theme.of(context).colorScheme.primary
        : const Color(0xFF806000);
    final background = isActive
        ? const Color(0xFFD8EFEC)
        : const Color(0xFFFFF1C2);

    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 4),
      decoration: BoxDecoration(
        color: background,
        borderRadius: BorderRadius.circular(4),
      ),
      child: Text(
        DashboardFormatters.statusLabel(status),
        style: TextStyle(
          color: color,
          fontSize: 11,
          fontWeight: FontWeight.w800,
        ),
      ),
    );
  }
}

class _CampaignLoading extends StatelessWidget {
  const _CampaignLoading();

  @override
  Widget build(BuildContext context) {
    return Column(
      children: List.generate(
        4,
        (index) => Container(
          height: 220,
          margin: const EdgeInsets.only(bottom: 10),
          decoration: BoxDecoration(
            color: Theme.of(context).colorScheme.outlineVariant,
            borderRadius: BorderRadius.circular(8),
          ),
        ),
      ),
    );
  }
}

class _CampaignEmpty extends StatelessWidget {
  const _CampaignEmpty();

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: 24, vertical: 52),
      child: Column(
        children: [
          Icon(
            Icons.campaign_outlined,
            size: 46,
            color: Theme.of(context).colorScheme.secondary,
          ),
          const SizedBox(height: 14),
          Text(
            'No campaigns found',
            style: Theme.of(
              context,
            ).textTheme.titleSmall?.copyWith(fontWeight: FontWeight.w800),
          ),
          const SizedBox(height: 5),
          Text(
            'Try another date range, status, or search term.',
            textAlign: TextAlign.center,
            style: Theme.of(
              context,
            ).textTheme.bodyMedium?.copyWith(color: const Color(0xFF65706E)),
          ),
        ],
      ),
    );
  }
}

class _CampaignError extends StatelessWidget {
  const _CampaignError({required this.message, required this.onRetry});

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
          Text(message, textAlign: TextAlign.center),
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

class _InlineError extends StatelessWidget {
  const _InlineError({required this.message});

  final String message;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(
        color: Theme.of(context).colorScheme.errorContainer,
        borderRadius: BorderRadius.circular(8),
      ),
      child: Row(
        children: [
          Icon(
            Icons.error_outline_rounded,
            color: Theme.of(context).colorScheme.onErrorContainer,
          ),
          const SizedBox(width: 8),
          Expanded(
            child: Text(
              message,
              style: TextStyle(
                color: Theme.of(context).colorScheme.onErrorContainer,
              ),
            ),
          ),
        ],
      ),
    );
  }
}
