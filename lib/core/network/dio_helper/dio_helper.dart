import 'package:dio/dio.dart';

import '../../constant/app_constant.dart';

class DioHelper {
  static Dio? dio;
  static void init() {
    dio = Dio(BaseOptions(
      baseUrl: AppConstant.baseUrl,
      receiveDataWhenStatusError: true,
      connectTimeout: const Duration(seconds: 10),
      sendTimeout: const Duration(seconds: 20),
      receiveTimeout: const Duration(seconds: 20),
      headers: const {'Accept': 'application/json'},
    ));
  }

  static Options _options(
      {String? token, String? lang, bool multipart = false}) {
    final headers = <String, dynamic>{
      'Accept': 'application/json',
      'lang': lang ?? AppConstant.currentLanguage,
    };
    if (token != null && token.isNotEmpty) {
      headers['Authorization'] = 'Bearer $token';
    }
    if (!multipart) headers['Content-Type'] = 'application/json';
    return Options(headers: headers);
  }

  static Future<Response> getData({
    required String url,
    Map<String, dynamic>? query,
    Map<String, dynamic>? body,
    String? lang,
    String? token,
  }) async {
    return dio!.get(
      url,
      queryParameters: query,
      data: body,
      options: _options(token: token, lang: lang),
    );
  }

  static Future<Response> getDataWithoutToken({
    required String url,
    Map<String, dynamic>? query,
    String? lang,
    String? token,
  }) async {
    return dio!.get(
      url,
      queryParameters: query,
      options: _options(lang: lang),
    );
  }

  static Future<Response> postData({
    required String url,
    Map<String, dynamic>? query,
    required Object data,
    String? lang,
    String? token,
    bool isMultipart = false,
  }) async {
    return dio!.post(
      url,
      queryParameters: query,
      data: data,
      options:
          _options(token: token, lang: lang, multipart: isMultipart).copyWith(
        validateStatus: (status) => status != null,
      ),
    );
  }

  static Future<Response> patchData({
    required String url,
    Map<String, dynamic>? query,
    required Object data,
    String? lang,
    String? token,
  }) async {
    return await dio!.patch(
      url,
      queryParameters: query,
      data: data,
      options: _options(token: token, lang: lang),
    );
  }

  static Future<Response> deleteData({
    required String url,
    Map<String, dynamic>? query,
    String? lang,
    String? token,
  }) async {
    return await dio!.delete(
      url,
      queryParameters: query,
      options: _options(token: token, lang: lang),
    );
  }

  static Future<Response> postDataWithoutToken({
    required String url,
    Map<String, dynamic>? query,
    required Object data,
    String? lang,
    String? token,
  }) async {
    return await dio!.post(
      url,
      queryParameters: query,
      data: data,
      options: _options(token: token, lang: lang),
    );
  }

  static Future<Response> putData({
    required String url,
    Map<String, dynamic>? query,
    required Map<String, dynamic> data,
    String? lang,
    String? token,
  }) async {
    return await dio!.put(
      url,
      queryParameters: query,
      data: data,
      options: _options(token: token, lang: lang),
    );
  }
}
