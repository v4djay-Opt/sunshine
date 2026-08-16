import 'package:intl/intl.dart';

enum DashboardDatePreset {
  today,
  yesterday,
  last5Days,
  last7Days,
  thisMonth,
  lifetime,
  custom,
}

extension DashboardDatePresetDetails on DashboardDatePreset {
  String get apiValue {
    return switch (this) {
      DashboardDatePreset.today => 'today',
      DashboardDatePreset.yesterday => 'yesterday',
      DashboardDatePreset.last5Days => 'last_5_days',
      DashboardDatePreset.last7Days => 'last_7_days',
      DashboardDatePreset.thisMonth => 'this_month',
      DashboardDatePreset.lifetime => 'lifetime',
      DashboardDatePreset.custom => 'custom',
    };
  }

  String get label {
    return switch (this) {
      DashboardDatePreset.today => 'Today',
      DashboardDatePreset.yesterday => 'Yesterday',
      DashboardDatePreset.last5Days => 'Last 5 days',
      DashboardDatePreset.last7Days => 'Last 7 days',
      DashboardDatePreset.thisMonth => 'This month',
      DashboardDatePreset.lifetime => 'Lifetime',
      DashboardDatePreset.custom => 'Custom range',
    };
  }
}

class DashboardDateRange {
  const DashboardDateRange({required this.from, required this.to});

  final DateTime from;
  final DateTime to;
}

class DashboardFilter {
  const DashboardFilter({
    this.preset = DashboardDatePreset.last7Days,
    this.customRange,
  });

  final DashboardDatePreset preset;
  final DashboardDateRange? customRange;

  String get displayLabel {
    final range = customRange;
    if (preset != DashboardDatePreset.custom || range == null) {
      return preset.label;
    }

    final formatter = DateFormat('d MMM');
    return '${formatter.format(range.from)} - ${formatter.format(range.to)}';
  }

  Map<String, dynamic> toQueryParameters() {
    final parameters = <String, dynamic>{'date_filter': preset.apiValue};
    final range = customRange;
    if (preset == DashboardDatePreset.custom && range != null) {
      final formatter = DateFormat('yyyy-MM-dd');
      parameters['date_from'] = formatter.format(range.from);
      parameters['date_to'] = formatter.format(range.to);
    }
    return parameters;
  }
}
