import 'package:intl/intl.dart';

abstract final class DashboardFormatters {
  static final _money = NumberFormat.currency(
    locale: 'en_IN',
    symbol: 'INR ',
    decimalDigits: 2,
  );
  static final _whole = NumberFormat.decimalPattern('en_IN');
  static final _compact = NumberFormat.compact(locale: 'en_IN');
  static final _shortDate = DateFormat('d MMM');
  static final _fullDate = DateFormat('d MMM yyyy');
  static final _syncDate = DateFormat('d MMM, h:mm a');

  static String money(double value) => _money.format(value);

  static String whole(int value) => _whole.format(value);

  static String compact(int value) => _compact.format(value);

  static String percent(double value) => '${value.toStringAsFixed(2)}%';

  static String dateRange(DateTime from, DateTime to) {
    if (from.year == to.year) {
      return '${_shortDate.format(from)} - ${_fullDate.format(to)}';
    }
    return '${_fullDate.format(from)} - ${_fullDate.format(to)}';
  }

  static String lastSynced(DateTime? value) {
    return value == null ? 'Not synced yet' : _syncDate.format(value.toLocal());
  }

  static String statusLabel(String value) {
    return value
        .toLowerCase()
        .split('_')
        .where((part) => part.isNotEmpty)
        .map((part) => '${part[0].toUpperCase()}${part.substring(1)}')
        .join(' ');
  }
}
