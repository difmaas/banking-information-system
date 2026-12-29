import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/api/api_providers.dart';
import 'profile_repository.dart';

final profileRepositoryProvider = Provider<ProfileRepository>((ref) {
  return ProfileRepository(ref.watch(apiClientProvider));
});

final profileProvider = FutureProvider((ref) {
  return ref.watch(profileRepositoryProvider).getProfile();
});

final documentsProvider = FutureProvider((ref) {
  return ref.watch(profileRepositoryProvider).getDocuments();
});

final requiredDocumentsProvider = FutureProvider<List<String>>((ref) {
  return ref.watch(profileRepositoryProvider).getRequiredDocuments();
});

final creditHistoryProvider = FutureProvider((ref) {
  return ref.watch(profileRepositoryProvider).getCreditHistory();
});

final notificationsProvider = FutureProvider((ref) {
  return ref.watch(profileRepositoryProvider).getNotifications();
});
