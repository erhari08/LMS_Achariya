class ApiException implements Exception {
  ApiException({
    required this.message,
    this.statusCode,
    this.errors = const <String, List<String>>{},
    this.data,
  });

  final String message;
  final int? statusCode;
  final Map<String, List<String>> errors;
  final Map<String, dynamic>? data;

  String? firstFieldError(String field) {
    final list = errors[field];
    if (list == null || list.isEmpty) {
      return null;
    }
    return list.first;
  }

  String get displayMessage {
    if (errors.isNotEmpty) {
      final firstList = errors.values.first;
      if (firstList.isNotEmpty) {
        return firstList.first;
      }
    }
    return message;
  }

  @override
  String toString() => 'ApiException($statusCode): $displayMessage';
}
