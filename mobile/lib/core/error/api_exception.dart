/// Thrown when the API returns a non-success response or cannot be reached.
class ApiException implements Exception {
  const ApiException({
    required this.message,
    this.statusCode,
    this.fieldErrors = const <String, List<String>>{},
  });

  final String message;
  final int? statusCode;
  final Map<String, List<String>> fieldErrors;

  /// First validation message, if the server sent field-level errors.
  String get firstError {
    for (final entry in fieldErrors.entries) {
      if (entry.value.isNotEmpty) return entry.value.first;
    }
    return message;
  }

  @override
  String toString() => 'ApiException($statusCode): $message';
}
