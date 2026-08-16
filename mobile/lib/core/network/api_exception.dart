import 'package:dio/dio.dart';

class ApiException implements Exception {
  const ApiException(
    this.message, {
    this.statusCode,
    this.fieldErrors = const {},
  });

  factory ApiException.fromDio(DioException exception) {
    final response = exception.response;
    final body = response?.data;
    final fieldErrors = <String, List<String>>{};
    String? responseMessage;

    if (body is Map) {
      final rawMessage = body['message'];
      if (rawMessage is String && rawMessage.trim().isNotEmpty) {
        responseMessage = rawMessage.trim();
      }

      final rawErrors = body['errors'];
      if (rawErrors is Map) {
        for (final entry in rawErrors.entries) {
          final value = entry.value;
          if (value is List) {
            fieldErrors[entry.key.toString()] = value
                .whereType<String>()
                .where((message) => message.trim().isNotEmpty)
                .toList(growable: false);
          }
        }
      }
    }

    final firstFieldMessage = fieldErrors.values
        .expand((messages) => messages)
        .firstOrNull;

    return ApiException(
      firstFieldMessage ?? responseMessage ?? _networkMessage(exception),
      statusCode: response?.statusCode,
      fieldErrors: fieldErrors,
    );
  }

  final String message;
  final int? statusCode;
  final Map<String, List<String>> fieldErrors;

  static String _networkMessage(DioException exception) {
    return switch (exception.type) {
      DioExceptionType.connectionTimeout ||
      DioExceptionType.sendTimeout ||
      DioExceptionType.receiveTimeout => 'The server took too long to respond.',
      DioExceptionType.connectionError =>
        'Could not reach the server. Check the API address and connection.',
      DioExceptionType.cancel => 'The request was cancelled.',
      _ => 'Something went wrong while contacting the server.',
    };
  }

  @override
  String toString() => message;
}

extension<T> on Iterable<T> {
  T? get firstOrNull {
    final iterator = this.iterator;
    return iterator.moveNext() ? iterator.current : null;
  }
}
