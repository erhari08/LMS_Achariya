import '../core/network/api_client.dart';
import '../models/course.dart';
import '../models/enrollment.dart';
import '../models/order.dart';

class LessonToggleResult {
  const LessonToggleResult({
    required this.completed,
    required this.message,
    required this.progress,
  });

  final bool completed;
  final String message;
  final CourseProgressModel progress;
}

class WorkspaceService {
  WorkspaceService(this._client);

  final ApiClient _client;

  Future<List<EnrolledCourseItem>> fetchMyCourses() async {
    final json = await _client.get('/my-courses');
    final list = json['data'] as List<dynamic>? ?? const <dynamic>[];
    return list
        .whereType<Map<String, dynamic>>()
        .map(EnrolledCourseItem.fromJson)
        .toList();
  }

  Future<List<OrderModel>> fetchOrders({int page = 1}) async {
    final json = await _client.get(
      '/orders',
      query: <String, String>{'page': '$page'},
    );
    final list = json['data'] as List<dynamic>? ?? const <dynamic>[];
    return list
        .whereType<Map<String, dynamic>>()
        .map(OrderModel.fromJson)
        .toList();
  }

  Future<OrderModel> fetchOrderDetail(String orderNumber) async {
    final json = await _client.get('/orders/$orderNumber');
    final data = json['data'] as Map<String, dynamic>? ?? json;
    return OrderModel.fromJson(data);
  }

  Future<CoursePlayerData> loadCoursePlayer(
    String courseSlug, {
    int? lessonId,
  }) async {
    final query = <String, String>{};
    if (lessonId != null && lessonId > 0) {
      query['lesson'] = '$lessonId';
    }
    final json = await _client.get('/courses/$courseSlug/learn', query: query);
    return CoursePlayerData.fromJson(json);
  }

  Future<LessonToggleResult> setLessonCompletion(
    String courseSlug,
    int lessonId, {
    bool? completed,
  }) async {
    final body = <String, dynamic>{};
    if (completed != null) {
      body['completed'] = completed;
    }

    final json = await _client.post(
      '/courses/$courseSlug/lessons/$lessonId/complete',
      body: body,
    );

    return LessonToggleResult(
      completed: json['completed'] as bool? ?? false,
      message: json['message'] as String? ?? 'Progress updated.',
      progress: CourseProgressModel.fromJson(
        json['progress'] as Map<String, dynamic>? ?? const <String, dynamic>{},
      ),
    );
  }
}
