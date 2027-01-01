import 'package:bis_mobile/core/api/api_client.dart';
import 'package:bis_mobile/core/storage/token_store.dart';
import 'package:bis_mobile/features/auth/data/auth_providers.dart';
import 'package:bis_mobile/features/auth/data/auth_repository.dart';
import 'package:dio/dio.dart';
import 'package:flutter_test/flutter_test.dart';

import 'test_http.dart';

const String _challengeJson =
    '{"message":"Kode OTP telah dikirim ke email Anda.","data":{"challenge_id":"11111111-1111-1111-1111-111111111111","masked_email":"na***@example.com","expires_at":"2030-01-01T00:05:00Z","resend_after_seconds":60}}';

Future<ApiClient> _emptyApi(TestFakeAdapter adapter) async {
  final tokenStore = InMemoryTokenStore();
  final dio = Dio();
  dio.httpClientAdapter = adapter;
  return ApiClient(dio: dio, tokenStore: tokenStore);
}

void main() {
  test('auth repository handles login OTP, resend, forgot, and reset', () async {
    final adapter = fakeAdapter((options) {
      if (options.path == '/auth/login') {
        return jsonResponse(_challengeJson);
      }
      if (options.path == '/auth/login/otp/verify') {
        return jsonResponse(
          '{"message":"Login berhasil.","data":{"token":"new-token","user":{"id":7,"name":"Nasabah","email":"nasabah@example.com","phone":"08123456789","nik_masked":"3201**********","roles":["Nasabah"]}}}',
        );
      }
      if (options.path == '/auth/login/otp/resend') {
        return jsonResponse(
          '{"message":"Kode OTP baru telah dikirim ke email Anda.","data":{"challenge_id":"22222222-2222-2222-2222-222222222222","masked_email":"na***@example.com","expires_at":"2030-01-01T00:05:00Z","resend_after_seconds":60}}',
        );
      }
      if (options.path == '/auth/password/forgot') {
        return jsonResponse(
          '{"message":"Jika email terdaftar, kode OTP telah dikirim.","data":null}',
        );
      }
      if (options.path == '/auth/password/reset') {
        return jsonResponse(
          '{"message":"Kata sandi berhasil diubah.","data":null}',
        );
      }
      return jsonResponse('{"message":"Not found"}', statusCode: 404);
    });
    final api = await _emptyApi(adapter);
    final repository = AuthRepository(api, api.tokenStore);

    final challenge = await repository.login(
      identifier: '08123456789',
      password: 'password',
    );
    expect(challenge.challengeId, '11111111-1111-1111-1111-111111111111');
    expect(challenge.maskedEmail, 'na***@example.com');
    expect(adapter.requests.first.data, <String, dynamic>{
      'email': '08123456789',
      'password': 'password',
    });
    expect(await repository.hasToken(), isFalse);

    final next = await repository.resendLoginOtp(challenge.challengeId);
    expect(next.challengeId, '22222222-2222-2222-2222-222222222222');

    final user = await repository.verifyLoginOtp(
      challengeId: next.challengeId,
      otpCode: '123456',
    );
    expect(user.email, 'nasabah@example.com');
    expect(await repository.hasToken(), isTrue);
    expect(await api.tokenStore.readToken(), 'new-token');

    final verifyRequest = adapter.requests.firstWhere(
      (request) => request.path == '/auth/login/otp/verify',
    );
    expect(verifyRequest.data['challenge_id'], next.challengeId);
    expect(verifyRequest.data['otp_code'], '123456');

    await repository.forgotPassword('nasabah@example.com');
    final forgotRequest = adapter.requests.firstWhere(
      (request) => request.path == '/auth/password/forgot',
    );
    expect(forgotRequest.data['email'], 'nasabah@example.com');

    await repository.resetPassword(
      email: 'nasabah@example.com',
      otpCode: '654321',
      password: 'newpassword',
      passwordConfirmation: 'newpassword',
    );
    final resetRequest = adapter.requests.firstWhere(
      (request) => request.path == '/auth/password/reset',
    );
    expect(resetRequest.data, <String, dynamic>{
      'email': 'nasabah@example.com',
      'otp_code': '654321',
      'password': 'newpassword',
      'password_confirmation': 'newpassword',
    });
  });

  test('auth controller only authenticates after OTP verification', () async {
    final adapter = fakeAdapter((options) {
      if (options.path == '/auth/login') {
        return jsonResponse(_challengeJson);
      }
      if (options.path == '/auth/login/otp/verify') {
        final data = Map<String, dynamic>.from(options.data as Map);
        if (data['otp_code'] != '123456') {
          return jsonResponse(
            '{"message":"Kode OTP tidak valid.","errors":{"otp_code":["Kode OTP tidak valid atau sudah kedaluwarsa."]}}',
            statusCode: 422,
          );
        }
        return jsonResponse(
          '{"message":"Login berhasil.","data":{"token":"new-token","user":{"id":7,"name":"Nasabah","email":"nasabah@example.com","phone":"08123456789","nik_masked":"3201**********","roles":["Nasabah"]}}}',
        );
      }
      return jsonResponse('{"message":"Not found"}', statusCode: 404);
    });
    final api = await _emptyApi(adapter);
    final controller = AuthController(AuthRepository(api, api.tokenStore));
    await controller.restore();
    expect(controller.state.status, AuthStatus.guest);

    final challenge = await controller.login(
      identifier: 'nasabah@example.com',
      password: 'password',
    );
    expect(challenge, isNotNull);
    expect(controller.state.isAuthenticated, isFalse);

    final failed = await controller.verifyLoginOtp(
      challengeId: challenge!.challengeId,
      otpCode: '000000',
    );
    expect(failed, isFalse);
    expect(controller.state.isAuthenticated, isFalse);
    expect(
      controller.state.errorFor('otp_code'),
      'Kode OTP tidak valid atau sudah kedaluwarsa.',
    );

    final success = await controller.verifyLoginOtp(
      challengeId: challenge.challengeId,
      otpCode: '123456',
    );
    expect(success, isTrue);
    expect(controller.state.isAuthenticated, isTrue);
    expect(controller.state.user?.email, 'nasabah@example.com');
    expect(await api.tokenStore.readToken(), 'new-token');

    expect(await controller.forgotPassword('nasabah@example.com'), isFalse);
    expect(controller.state.error, isNotNull);

    controller.dispose();
  });
}
