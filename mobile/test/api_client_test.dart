import 'dart:typed_data';

import 'package:bis_mobile/core/api/api_client.dart';
import 'package:bis_mobile/core/error/api_exception.dart';
import 'package:bis_mobile/core/storage/token_store.dart';
import 'package:dio/dio.dart';
import 'package:flutter_test/flutter_test.dart';

typedef _Handler = ResponseBody Function(RequestOptions options);

class _FakeAdapter implements HttpClientAdapter {
  _FakeAdapter(this._handler);

  final _Handler _handler;
  RequestOptions? lastOptions;

  @override
  Future<ResponseBody> fetch(
    RequestOptions options,
    Stream<Uint8List>? requestStream,
    Future<void>? cancelFuture,
  ) async {
    lastOptions = options;
    return _handler(options);
  }

  @override
  void close({bool force = false}) {}
}

ResponseBody _jsonResponse(String body, {int statusCode = 200}) {
  return ResponseBody.fromString(
    body,
    statusCode,
    headers: <String, List<String>>{
      Headers.contentTypeHeader: <String>[Headers.jsonContentType],
    },
  );
}

ApiClient _apiWith(_FakeAdapter adapter, TokenStore tokenStore) {
  final dio = Dio();
  dio.httpClientAdapter = adapter;
  return ApiClient(dio: dio, tokenStore: tokenStore);
}

void main() {
  late InMemoryTokenStore tokenStore;

  setUp(() async {
    tokenStore = InMemoryTokenStore();
    await tokenStore.saveToken('test-token');
  });

  test('unwraps the message/data envelope and sends the bearer token', () async {
    final adapter = _FakeAdapter(
      (_) => _jsonResponse('{"message":"OK","data":{"id":1}}'),
    );
    final api = _apiWith(adapter, tokenStore);

    final result = await api.getMap('/me/profile');

    expect(result['id'], 1);
    expect(adapter.lastOptions?.headers['Authorization'], 'Bearer test-token');
    expect(adapter.lastOptions?.headers['Accept'], 'application/json');
  });

  test('maps validation errors into field errors', () async {
    final adapter = _FakeAdapter(
      (_) => _jsonResponse(
        '{"message":"The given data was invalid.","errors":{"nik":["NIK sudah terdaftar."]}}',
        statusCode: 422,
      ),
    );
    final api = _apiWith(adapter, tokenStore);

    expect(
      () => api.postMap('/auth/register', data: const <String, dynamic>{}),
      throwsA(
        isA<ApiException>()
            .having((error) => error.statusCode, 'statusCode', 422)
            .having((error) => error.firstError, 'firstError', 'NIK sudah terdaftar.'),
      ),
    );
  });

  test('maps 404 responses to a friendly not-found message', () async {
    final adapter = _FakeAdapter(
      (_) => _jsonResponse(
        '{"message":"Core request failed: 404","errors":{"message":"Data tidak ditemukan."}}',
        statusCode: 404,
      ),
    );
    final api = _apiWith(adapter, tokenStore);

    expect(
      () => api.getMap('/me/profile'),
      throwsA(
        isA<ApiException>()
            .having((error) => error.statusCode, 'statusCode', 404)
            .having(
              (error) => error.message,
              'message',
              'Data tidak ditemukan atau belum tersedia.',
            ),
      ),
    );
  });

  test('adds an idempotency key to write requests', () async {
    final adapter = _FakeAdapter((_) => _jsonResponse('{"message":"OK","data":null}'));
    final api = _apiWith(adapter, tokenStore);

    await api.postMap('/auth/logout');

    expect(
      adapter.lastOptions?.headers['Idempotency-Key'],
      isA<String>().having((key) => key.isNotEmpty, 'not empty', true),
    );
  });
}
