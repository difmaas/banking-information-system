import '../../../core/api/api_client.dart';
import '../../../core/api/api_endpoints.dart';
import '../../../core/models/models.dart';
import '../../../core/storage/token_store.dart';

class AuthRepository {
  const AuthRepository(this._api, this._tokenStore);

  final ApiClient _api;
  final TokenStore _tokenStore;

  Future<AppUser> login({
    required String identifier,
    required String password,
  }) async {
    final data = await _api.postMap(
      ApiEndpoints.login,
      data: <String, dynamic>{'email': identifier, 'password': password},
    );
    return _storeAndParse(data);
  }

  Future<AppUser> register({
    required String name,
    required String nik,
    required String phone,
    required String email,
    required String password,
    required String passwordConfirmation,
    required bool terms,
  }) async {
    final data = await _api.postMap(
      ApiEndpoints.register,
      data: <String, dynamic>{
        'name': name,
        'nik': nik,
        'phone': phone,
        'email': email,
        'password': password,
        'password_confirmation': passwordConfirmation,
        'terms': terms ? '1' : '',
      },
    );
    return _storeAndParse(data);
  }

  Future<AppUser> me() async {
    final data = await _api.getMap(ApiEndpoints.me);
    return AppUser.fromJson(Map<String, dynamic>.from(data['user'] ?? data));
  }

  Future<bool> hasToken() async {
    final token = await _tokenStore.readToken();
    return token != null && token.isNotEmpty;
  }

  Future<void> logout() async {
    try {
      await _api.postMap(ApiEndpoints.logout);
    } finally {
      await _tokenStore.clear();
    }
  }

  Future<AppUser> _storeAndParse(Map<String, dynamic> data) async {
    final token = data['token']?.toString() ?? '';
    if (token.isNotEmpty) await _tokenStore.saveToken(token);
    return AppUser.fromJson(
      Map<String, dynamic>.from(data['user'] ?? <String, dynamic>{}),
    );
  }
}
