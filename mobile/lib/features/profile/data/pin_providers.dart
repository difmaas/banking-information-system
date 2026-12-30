import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/api/api_providers.dart';
import '../../../core/models/models.dart';
import 'pin_repository.dart';

final pinRepositoryProvider = Provider<PinRepository>((ref) {
  return PinRepository(ref.watch(apiClientProvider));
});

final pinStatusProvider = FutureProvider<PinStatus>((ref) {
  return ref.watch(pinRepositoryProvider).getStatus();
});
