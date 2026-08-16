import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../domain/dashboard_filter.dart';
import '../dashboard_controllers.dart';

class DateFilterMenu extends ConsumerWidget {
  const DateFilterMenu({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final filter = ref.watch(dashboardFilterProvider);

    return Semantics(
      button: true,
      label: 'Date range: ${filter.displayLabel}',
      child: PopupMenuButton<DashboardDatePreset>(
        tooltip: 'Change date range',
        onSelected: (preset) async {
          if (preset != DashboardDatePreset.custom) {
            ref.read(dashboardFilterProvider.notifier).selectPreset(preset);
            return;
          }

          final today = DateUtils.dateOnly(DateTime.now());
          final existing = filter.customRange;
          final selected = await showDateRangePicker(
            context: context,
            firstDate: DateTime(2020),
            lastDate: today,
            initialDateRange: DateTimeRange(
              start: existing?.from ?? today.subtract(const Duration(days: 6)),
              end: existing?.to ?? today,
            ),
            helpText: 'Select reporting period',
          );
          if (!context.mounted || selected == null) {
            return;
          }
          ref
              .read(dashboardFilterProvider.notifier)
              .selectCustomRange(
                DashboardDateRange(from: selected.start, to: selected.end),
              );
        },
        itemBuilder: (context) {
          return DashboardDatePreset.values
              .map((preset) {
                return CheckedPopupMenuItem<DashboardDatePreset>(
                  value: preset,
                  checked: filter.preset == preset,
                  child: Text(preset.label),
                );
              })
              .toList(growable: false);
        },
        child: Container(
          height: 42,
          constraints: const BoxConstraints(maxWidth: 190),
          padding: const EdgeInsets.symmetric(horizontal: 12),
          decoration: BoxDecoration(
            color: Colors.white,
            borderRadius: BorderRadius.circular(8),
            border: Border.all(color: Theme.of(context).colorScheme.outline),
          ),
          child: Row(
            mainAxisSize: MainAxisSize.min,
            children: [
              Icon(
                Icons.calendar_today_outlined,
                size: 18,
                color: Theme.of(context).colorScheme.primary,
              ),
              const SizedBox(width: 8),
              Flexible(
                child: Text(
                  filter.displayLabel,
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: const TextStyle(fontWeight: FontWeight.w700),
                ),
              ),
              const SizedBox(width: 6),
              const Icon(Icons.expand_more_rounded, size: 20),
            ],
          ),
        ),
      ),
    );
  }
}
