import 'dart:math';

/// Generates a unique idempotency key for write requests.
String newIdempotencyKey([String prefix = '']) {
  final random = Random.secure();
  final suffix = List<int>.generate(
    8,
    (_) => random.nextInt(256),
  ).map((byte) => byte.toRadixString(16).padLeft(2, '0')).join();
  final key = '${DateTime.now().microsecondsSinceEpoch}-$suffix';
  return prefix.isEmpty ? key : '$prefix-$key';
}
