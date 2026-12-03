import 'dart:async';
import 'dart:convert';
import 'dart:io';

import 'package:http/http.dart' as http;

import 'api_exception.dart';

class ApiClient {
  ApiClient({
    required String baseUrl,
    http.Client? httpClient,
    this.onUnauthorized,
  })  : _baseUrl = _trimTrailingSlash(baseUrl),
        _http = httpClient ?? http.Client();

  String _baseUrl;
  final http.Client _http;
  final void Function()? onUnauthorized;
  String? _token;

  String get baseUrl => _baseUrl;
  String? get token => _token;

  void updateBaseUrl(String newBaseUrl) {
    _baseUrl = _trimTrailingSlash(newBaseUrl);
  }

  void setToken(String? token) {
    _token = token;
  }

  static String _trimTrailingSlash(String value) {
    final trimmed = value.trim();
    return trimmed.endsWith('/') ? trimmed.substring(0, trimmed.length - 1) : trimmed;
  }

  Uri _buildUri(String path, [Map<String, String>? query]) {
    final normalizedPath = path.startsWith('/') ? path : '/$path';
    final uri = Uri.parse('$_baseUrl$normalizedPath');
    if (query == null || query.isEmpty) {
      return uri;
    }
    final filtered = <String, String>{};
    query.forEach((key, value) {
      if (value.trim().isNotEmpty) {
        filtered[key] = value.trim();
      }
    });
    return filtered.isEmpty ? uri : uri.replace(queryParameters: filtered);
  }

  Map<String, String> _headers({bool includeJsonContentType = false}) {
    final headers = <String, String>{
      'Accept': 'application/json',
    };
    if (includeJsonContentType) {
      headers['Content-Type'] = 'application/json';
    }
    if (_token != null && _token!.isNotEmpty) {
      headers['Authorization'] = 'Bearer $_token';
    }
    return headers;
  }

  Future<Map<String, dynamic>> get(
    String path, {
    Map<String, String>? query,
  }) async {
    return _send(() => _http.get(_buildUri(path, query), headers: _headers()));
  }

  Future<Map<String, dynamic>> post(
    String path, {
    Map<String, dynamic>? body,
  }) async {
    return _send(
      () => _http.post(
        _buildUri(path),
        headers: _headers(includeJsonContentType: true),
        body: jsonEncode(body ?? const <String, dynamic>{}),
      ),
    );
  }

  Future<Map<String, dynamic>> _send(Future<http.Response> Function() requestFn) async {
    try {
      final response = await requestFn().timeout(const Duration(seconds: 25));
      return _decodeResponse(response);
    } on ApiException {
      rethrow;
    } on SocketException {
      throw ApiException(
        message: 'Cannot reach Acharya LMS server at $_baseUrl. Make sure Laravel is running.',
      );
    } on TimeoutException {
      throw ApiException(
        message: 'Request timed out while contacting Acharya LMS.',
      );
    } catch (error) {
      throw ApiException(message: 'Unexpected network error: $error');
    }
  }

  Map<String, dynamic> _decodeResponse(http.Response response) {
    Map<String, dynamic> payload = <String, dynamic>{};
    if (response.body.isNotEmpty) {
      try {
        final decoded = jsonDecode(response.body);
        if (decoded is Map<String, dynamic>) {
          payload = decoded;
        }
      } catch (_) {
        payload = <String, dynamic>{'message': response.body};
      }
    }

    if (response.statusCode >= 200 && response.statusCode < 300) {
      return payload;
    }

    if (response.statusCode == 401) {
      onUnauthorized?.call();
    }

    final parsedErrors = <String, List<String>>{};
    final rawErrors = payload['errors'];
    if (rawErrors is Map<String, dynamic>) {
      rawErrors.forEach((key, value) {
        if (value is List) {
          parsedErrors[key] = value.map((e) => e.toString()).toList();
        } else if (value != null) {
          parsedErrors[key] = <String>[value.toString()];
        }
      });
    }

    final fallbackMsg = switch (response.statusCode) {
      401 => 'Your session has expired. Please sign in again.',
      403 => 'You do not have access to this resource.',
      404 => 'The requested item was not found.',
      422 => 'Please check the submitted fields.',
      _ => 'Server error (${response.statusCode}).',
    };

    throw ApiException(
      message: (payload['message'] as String?)?.trim().isNotEmpty == true
          ? (payload['message'] as String).trim()
          : fallbackMsg,
      statusCode: response.statusCode,
      errors: parsedErrors,
      data: payload,
    );
  }
}
