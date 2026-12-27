import 'package:dio/dio.dart';

import '../config/app_config.dart';
import '../error/api_exception.dart';
import '../storage/token_store.dart';
import 'auth_interceptor.dart';

/// HTTP client wrapper around Dio that unwraps the channel API envelope.
class ApiClient {
  ApiClient({Dio? dio, required TokenStore tokenStore})
    : _tokenStore = tokenStore,
      _dio =
          dio ??
          Dio(
            BaseOptions(
              baseUrl: AppConfig.apiBaseUrl,
              connectTimeout: const Duration(seconds: 15),
              receiveTimeout: const Duration(seconds: 15),
            ),
          ) {
    _dio.interceptors.add(AuthInterceptor(tokenStore));
  }

  final Dio _dio;
  final TokenStore _tokenStore;

  Dio get dio => _dio;

  TokenStore get tokenStore => _tokenStore;

  Future<Map<String, dynamic>> getMap(
    String path, {
    Map<String, dynamic>? queryParameters,
  }) async {
    final data = await _request('GET', path, queryParameters: queryParameters);
    return _asMap(data);
  }

  Future<List<Map<String, dynamic>>> getList(
    String path, {
    Map<String, dynamic>? queryParameters,
  }) async {
    final data = await _request('GET', path, queryParameters: queryParameters);
    return _asList(data);
  }

  Future<List<String>> getStringList(String path) async {
    final data = await _request('GET', path);
    if (data is! List) return const <String>[];
    return data.map((item) => item.toString()).toList();
  }

  Future<Map<String, dynamic>> postMap(
    String path, {
    Object? data,
    String? idempotencyKey,
  }) async {
    final result = await _request(
      'POST',
      path,
      data: data,
      idempotencyKey: idempotencyKey,
    );
    return _asMap(result);
  }

  Future<Map<String, dynamic>> putMap(
    String path, {
    Object? data,
    String? idempotencyKey,
  }) async {
    final result = await _request(
      'PUT',
      path,
      data: data,
      idempotencyKey: idempotencyKey,
    );
    return _asMap(result);
  }

  Future<Map<String, dynamic>> postMultipart(
    String path, {
    required FormData form,
    String? idempotencyKey,
  }) async {
    final result = await _request(
      'POST',
      path,
      data: form,
      idempotencyKey: idempotencyKey,
    );
    return _asMap(result);
  }

  Future<dynamic> _request(
    String method,
    String path, {
    Object? data,
    Map<String, dynamic>? queryParameters,
    String? idempotencyKey,
  }) async {
    try {
      final response = await _dio.request<dynamic>(
        path,
        data: data,
        queryParameters: queryParameters,
        options: Options(
          method: method,
          extra: idempotencyKey == null
              ? const <String, dynamic>{}
              : <String, dynamic>{'idempotencyKey': idempotencyKey},
        ),
      );

      final body = response.data;
      if (body is Map<String, dynamic>) return body['data'];
      return body;
    } on DioException catch (error) {
      throw _mapError(error);
    }
  }

  Map<String, dynamic> _asMap(dynamic data) =>
      data is Map<String, dynamic> ? data : <String, dynamic>{};

  List<Map<String, dynamic>> _asList(dynamic data) {
    if (data is! List) return const <Map<String, dynamic>>[];
    return data
        .whereType<Map>()
        .map((item) => Map<String, dynamic>.from(item))
        .toList();
  }

  ApiException _mapError(DioException error) {
    final statusCode = error.response?.statusCode;
    final body = error.response?.data;

    if (body is Map) {
      final message = body['message']?.toString() ?? 'Permintaan gagal.';
      final fieldErrors = <String, List<String>>{};
      final rawErrors = body['errors'];
      if (rawErrors is Map) {
        rawErrors.forEach((key, value) {
          if (value is List) {
            fieldErrors[key.toString()] = value
                .map((item) => item.toString())
                .toList();
          } else if (value != null) {
            fieldErrors[key.toString()] = <String>[value.toString()];
          }
        });
      }
      return ApiException(
        message: _friendlyMessage(statusCode, message),
        statusCode: statusCode,
        fieldErrors: fieldErrors,
      );
    }

    final isConnectionError =
        error.type == DioExceptionType.connectionTimeout ||
        error.type == DioExceptionType.sendTimeout ||
        error.type == DioExceptionType.receiveTimeout ||
        error.type == DioExceptionType.connectionError;

    return ApiException(
      message: isConnectionError
          ? 'Tidak dapat terhubung ke server. Periksa koneksi Anda.'
          : error.message ?? 'Terjadi kesalahan. Silakan coba lagi.',
      statusCode: statusCode,
    );
  }

  String _friendlyMessage(int? statusCode, String serverMessage) {
    if (statusCode == 404) {
      return 'Data tidak ditemukan atau belum tersedia.';
    }
    return serverMessage;
  }
}
