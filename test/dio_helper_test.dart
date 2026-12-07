import 'package:bitvest/core/network/dio_helper/dio_helper.dart';
import 'package:dio/dio.dart';
import 'package:flutter_test/flutter_test.dart';
import 'dart:typed_data';

class _RecordingAdapter implements HttpClientAdapter {
  RequestOptions? lastRequest;

  @override
  Future<ResponseBody> fetch(
    RequestOptions options,
    Stream<Uint8List>? requestStream,
    Future<void>? cancelFuture,
  ) async {
    lastRequest = options;
    return ResponseBody.fromString('{}', 200, headers: {
      Headers.contentTypeHeader: [Headers.jsonContentType],
    });
  }

  @override
  void close({bool force = false}) {}
}

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();

  test('configures timeouts and keeps authorization request-scoped', () async {
    DioHelper.init();
    final dio = DioHelper.dio!;
    final adapter = _RecordingAdapter();
    dio.httpClientAdapter = adapter;

    expect(dio.options.connectTimeout, const Duration(seconds: 10));
    expect(dio.options.receiveTimeout, const Duration(seconds: 20));

    await DioHelper.getData(url: 'users/1', token: 'test-token');
    expect(adapter.lastRequest!.headers['Authorization'], 'Bearer test-token');

    await DioHelper.getDataWithoutToken(url: 'public/market');
    expect(adapter.lastRequest!.headers.containsKey('Authorization'), isFalse);
  });
}
