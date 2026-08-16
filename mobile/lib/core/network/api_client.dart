import 'dart:async';

import 'package:dio/dio.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../config/app_config.dart';
import '../storage/token_storage.dart';
import 'api_exception.dart';

final tokenStorageProvider = Provider<TokenStorage>((ref) {
  return const SecureTokenStorage();
});

final apiClientProvider = Provider<ApiClient>((ref) {
  final client = ApiClient(ref.watch(tokenStorageProvider));
  ref.onDispose(client.dispose);
  return client;
});

class ApiClient {
  ApiClient(this._tokenStorage, {Dio? dio})
    : _dio =
          dio ??
          Dio(
            BaseOptions(
              baseUrl: AppConfig.normalizedApiBaseUrl,
              connectTimeout: AppConfig.requestTimeout,
              sendTimeout: AppConfig.requestTimeout,
              receiveTimeout: AppConfig.requestTimeout,
              headers: const {'Accept': 'application/json'},
            ),
          ) {
    _dio.interceptors.add(
      InterceptorsWrapper(
        onRequest: (options, handler) async {
          final token = await _tokenStorage.readToken();
          if (token != null && token.isNotEmpty) {
            options.headers['Authorization'] = 'Bearer $token';
          }
          handler.next(options);
        },
        onError: (error, handler) async {
          if (error.response?.statusCode == 401 &&
              !error.requestOptions.path.endsWith('/login')) {
            await _tokenStorage.deleteToken();
            _sessionExpiredController.add(null);
          }
          handler.next(error);
        },
      ),
    );
  }

  final TokenStorage _tokenStorage;
  final Dio _dio;
  final _sessionExpiredController = StreamController<void>.broadcast();

  Stream<void> get sessionExpired => _sessionExpiredController.stream;

  Future<dynamic> get(
    String path, {
    Map<String, dynamic>? queryParameters,
  }) async {
    final envelope = await getEnvelope(path, queryParameters: queryParameters);
    return envelope.data;
  }

  Future<ApiEnvelope> getEnvelope(
    String path, {
    Map<String, dynamic>? queryParameters,
  }) async {
    try {
      final response = await _dio.get<dynamic>(
        _relativePath(path),
        queryParameters: queryParameters,
      );
      return _unwrap(response.data);
    } on DioException catch (error) {
      throw ApiException.fromDio(error);
    }
  }

  Future<dynamic> post(String path, {Map<String, dynamic>? data}) async {
    try {
      final response = await _dio.post<dynamic>(
        _relativePath(path),
        data: data,
      );
      return _unwrap(response.data).data;
    } on DioException catch (error) {
      throw ApiException.fromDio(error);
    }
  }

  ApiEnvelope _unwrap(dynamic body) {
    if (body is! Map) {
      throw const ApiException('The server returned an invalid response.');
    }

    final envelope = Map<String, dynamic>.from(body);
    if (envelope['success'] != true) {
      final message = envelope['message'];
      throw ApiException(
        message is String && message.isNotEmpty
            ? message
            : 'The request could not be completed.',
      );
    }

    final rawMeta = envelope['meta'];
    return ApiEnvelope(
      data: envelope['data'],
      meta: rawMeta is Map ? Map<String, dynamic>.from(rawMeta) : const {},
    );
  }

  String _relativePath(String path) {
    return path.startsWith('/') ? path.substring(1) : path;
  }

  Future<void> dispose() async {
    _dio.close(force: true);
    await _sessionExpiredController.close();
  }
}

class ApiEnvelope {
  const ApiEnvelope({required this.data, required this.meta});

  final dynamic data;
  final Map<String, dynamic> meta;
}
