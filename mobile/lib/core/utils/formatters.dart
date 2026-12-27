import 'package:intl/intl.dart';

/// Formatting helpers shared across features.
class Formatters {
  const Formatters._();

  static final NumberFormat _number = NumberFormat.decimalPattern('id_ID');
  static final DateFormat _date = DateFormat('d MMM y', 'id_ID');
  static final DateFormat _dateTime = DateFormat('d MMM y, HH:mm', 'id_ID');

  static String currency(num value) => 'Rp ${_number.format(value.round())}';

  static String date(String? raw) {
    final parsed = _parse(raw);
    return parsed == null ? '-' : _date.format(parsed);
  }

  static String dateTime(String? raw) {
    final parsed = _parse(raw);
    return parsed == null ? '-' : _dateTime.format(parsed);
  }

  static DateTime? _parse(String? raw) {
    if (raw == null || raw.isEmpty) return null;
    return DateTime.tryParse(raw);
  }

  static String initial(String name) =>
      name.trim().isEmpty ? '?' : name.trim()[0].toUpperCase();
}
