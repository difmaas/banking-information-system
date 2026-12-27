/// Abstraction over token persistence so tests can use an in-memory store.
abstract class TokenStore {
  Future<String?> readToken();

  Future<void> saveToken(String token);

  Future<void> clear();
}

class InMemoryTokenStore implements TokenStore {
  String? _token;

  @override
  Future<String?> readToken() async => _token;

  @override
  Future<void> saveToken(String token) async => _token = token;

  @override
  Future<void> clear() async => _token = null;
}
