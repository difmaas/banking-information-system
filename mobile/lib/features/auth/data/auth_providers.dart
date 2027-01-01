import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/api/api_providers.dart';
import '../../../core/error/api_exception.dart';
import '../../../core/models/models.dart';
import '../../../core/storage/secure_storage_provider.dart';
import 'auth_repository.dart';

enum AuthStatus { checking, authenticated, guest }

class AuthState {
  const AuthState({
    required this.status,
    this.user,
    this.error,
    this.fieldErrors = const <String, List<String>>{},
  });

  final AuthStatus status;
  final AppUser? user;
  final String? error;
  final Map<String, List<String>> fieldErrors;

  bool get isAuthenticated => status == AuthStatus.authenticated;

  String? errorFor(String field) {
    final messages = fieldErrors[field];
    return messages == null || messages.isEmpty ? null : messages.first;
  }

  static const checking = AuthState(status: AuthStatus.checking);
  static const guest = AuthState(status: AuthStatus.guest);
}

final authRepositoryProvider = Provider<AuthRepository>((ref) {
  return AuthRepository(
    ref.watch(apiClientProvider),
    ref.watch(tokenStoreProvider),
  );
});

final authControllerProvider = StateNotifierProvider<AuthController, AuthState>(
  (ref) {
    return AuthController(ref.read(authRepositoryProvider));
  },
);

class AuthController extends StateNotifier<AuthState> {
  AuthController(this._repository) : super(AuthState.checking) {
    restore();
  }

  final AuthRepository _repository;

  Future<void> restore() async {
    try {
      if (!await _repository.hasToken()) {
        state = AuthState.guest;
        return;
      }
      final user = await _repository.me();
      state = AuthState(status: AuthStatus.authenticated, user: user);
    } on Object {
      state = AuthState.guest;
    }
  }

  Future<OtpChallenge?> login({
    required String identifier,
    required String password,
  }) async {
    state = AuthState(status: state.status, user: state.user);
    try {
      final challenge = await _repository.login(
        identifier: identifier,
        password: password,
      );
      state = AuthState(status: state.status, user: state.user);
      return challenge;
    } on ApiException catch (error) {
      state = AuthState(
        status: state.status,
        user: state.user,
        error: error.message,
        fieldErrors: error.fieldErrors,
      );
      return null;
    }
  }

  Future<bool> verifyLoginOtp({
    required String challengeId,
    required String otpCode,
  }) async {
    state = AuthState(status: state.status, user: state.user);
    try {
      final user = await _repository.verifyLoginOtp(
        challengeId: challengeId,
        otpCode: otpCode,
      );
      state = AuthState(status: AuthStatus.authenticated, user: user);
      return true;
    } on ApiException catch (error) {
      state = AuthState(
        status: state.status,
        user: state.user,
        error: error.message,
        fieldErrors: error.fieldErrors,
      );
      return false;
    }
  }

  Future<OtpChallenge?> resendLoginOtp(String challengeId) async {
    state = AuthState(status: state.status, user: state.user);
    try {
      return await _repository.resendLoginOtp(challengeId);
    } on ApiException catch (error) {
      state = AuthState(
        status: state.status,
        user: state.user,
        error: error.message,
        fieldErrors: error.fieldErrors,
      );
      return null;
    }
  }

  Future<bool> forgotPassword(String email) async {
    state = AuthState(status: state.status, user: state.user);
    try {
      await _repository.forgotPassword(email);
      return true;
    } on ApiException catch (error) {
      state = AuthState(
        status: state.status,
        user: state.user,
        error: error.message,
        fieldErrors: error.fieldErrors,
      );
      return false;
    }
  }

  Future<bool> resetPassword({
    required String email,
    required String otpCode,
    required String password,
    required String passwordConfirmation,
  }) async {
    state = AuthState(status: state.status, user: state.user);
    try {
      await _repository.resetPassword(
        email: email,
        otpCode: otpCode,
        password: password,
        passwordConfirmation: passwordConfirmation,
      );
      return true;
    } on ApiException catch (error) {
      state = AuthState(
        status: state.status,
        user: state.user,
        error: error.message,
        fieldErrors: error.fieldErrors,
      );
      return false;
    }
  }

  Future<bool> register({
    required String name,
    required String nik,
    required String phone,
    required String email,
    required String password,
    required String passwordConfirmation,
    required bool terms,
  }) async {
    try {
      final user = await _repository.register(
        name: name,
        nik: nik,
        phone: phone,
        email: email,
        password: password,
        passwordConfirmation: passwordConfirmation,
        terms: terms,
      );
      state = AuthState(status: AuthStatus.authenticated, user: user);
      return true;
    } on ApiException catch (error) {
      state = AuthState(
        status: state.status,
        user: state.user,
        error: error.message,
        fieldErrors: error.fieldErrors,
      );
      return false;
    }
  }

  Future<void> logout() async {
    await _repository.logout();
    state = AuthState.guest;
  }

  void clearError() {
    state = AuthState(status: state.status, user: state.user);
  }
}
