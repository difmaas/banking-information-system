import 'package:flutter_riverpod/flutter_riverpod.dart';

import 'secure_storage.dart';
import 'token_store.dart';

/// Riverpod provider that exposes the shared [TokenStore].
final tokenStoreProvider = Provider<TokenStore>((ref) {
  return SecureStorage();
});
