import 'dart:typed_data';

import 'package:bis_mobile/core/api/api_client.dart';
import 'package:bis_mobile/core/storage/token_store.dart';
import 'package:dio/dio.dart';

typedef TestHandler = ResponseBody Function(RequestOptions options);

class TestFakeAdapter implements HttpClientAdapter {
  TestFakeAdapter(this._handler);

  final TestHandler _handler;
  final List<RequestOptions> requests = <RequestOptions>[];

  RequestOptions? get lastOptions =>
      requests.isEmpty ? null : requests.last;

  @override
  Future<ResponseBody> fetch(
    RequestOptions options,
    Stream<Uint8List>? requestStream,
    Future<void>? cancelFuture,
  ) async {
    requests.add(options);
    return _handler(options);
  }

  @override
  void close({bool force = false}) {}
}

ResponseBody jsonResponse(String body, {int statusCode = 200}) {
  return ResponseBody.fromString(
    body,
    statusCode,
    headers: <String, List<String>>{
      Headers.contentTypeHeader: <String>[Headers.jsonContentType],
    },
  );
}

TestFakeAdapter fakeAdapter(TestHandler handler) => TestFakeAdapter(handler);

Future<ApiClient> testApi(TestFakeAdapter adapter) async {
  final tokenStore = InMemoryTokenStore();
  await tokenStore.saveToken('test-token');
  final dio = Dio();
  dio.httpClientAdapter = adapter;
  return ApiClient(dio: dio, tokenStore: tokenStore);
}
