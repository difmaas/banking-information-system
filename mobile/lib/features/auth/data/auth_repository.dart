import '../../../core/api/api_client.dart';
import '../../../core/api/api_endpoints.dart';
import '../../../core/models/models.dart';
import '../../../core/storage/token_store.dart';

class AuthRepository {
  const AuthRepository(this._api, this._tokenStore);

  final ApiClient _api;
  final TokenStore _tokenStore;

  Future<OtpChallenge> login({
    required String identifier,
    required String password,
  }) async {
    final data = await _api.postMap(
      ApiEndpoints.login,
      data: <String, dynamic>{'email': identifier, 'password': password},
    );
    return OtpChallenge.fromJson(data);
  }

  Future<AppUser> verifyLoginOtp({
    required String challengeId,
    required String otpCode,
  }) async {
    final data = await _api.postMap(
      ApiEndpoints.verifyLoginOtp,
      data: <String, dynamic>{'challenge_id': challengeId, 'otp_code': otpCode},
    );
    return _storeAndParse(data);
  }

  Future<OtpChallenge> resendLoginOtp(String challengeId) async {
    final data = await _api.postMap(
      ApiEndpoints.resendLoginOtp,
      data: <String, dynamic>{'challenge_id': challengeId},
    );
    return OtpChallenge.fromJson(data);
  }

  Future<void> forgotPassword(String email) async {
    await _api.postMap(
      ApiEndpoints.forgotPassword,
      data: <String, dynamic>{'email': email},
    );
  }

  Future<void> resetPassword({
    required String email,
    required String otpCode,
    required String password,
    required String passwordConfirmation,
  }) async {
    await _api.postMap(
      ApiEndpoints.resetPassword,
      data: <String, dynamic>{
        'email': email,
        'otp_code': otpCode,
        'password': password,
        'password_confirmation': passwordConfirmation,
      },
    );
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
