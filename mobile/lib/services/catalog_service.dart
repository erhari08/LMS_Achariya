import '../core/network/api_client.dart';
import '../models/bundle.dart';
import '../models/category.dart';
import '../models/course.dart';

class CatalogService {
  CatalogService(this._client);

  final ApiClient _client;

  Future<List<CategoryModel>> fetchCategories() async {
    final json = await _client.get('/categories');
    final list = json['data'] as List<dynamic>? ?? const <dynamic>[];
    return list
        .whereType<Map<String, dynamic>>()
        .map(CategoryModel.fromJson)
        .toList();
  }

  Future<List<CourseModel>> fetchCourses({
    String? category,
    String? level,
    String? search,
  }) async {
    final query = <String, String>{};
    if (category != null && category.isNotEmpty && category != 'all') {
      query['category'] = category;
    }
    if (level != null && level.isNotEmpty && level != 'all') {
      query['level'] = level;
    }
    if (search != null && search.trim().isNotEmpty) {
      query['search'] = search.trim();
    }

    final json = await _client.get('/courses', query: query);
    final list = json['data'] as List<dynamic>? ?? const <dynamic>[];
    return list
        .whereType<Map<String, dynamic>>()
        .map(CourseModel.fromJson)
        .toList();
  }

  Future<CourseModel> fetchCourseDetail(String courseSlug) async {
    final json = await _client.get('/courses/$courseSlug');
    final data = json['data'] as Map<String, dynamic>? ?? json;
    return CourseModel.fromJson(data);
  }

  Future<List<CourseBundleModel>> fetchBundles() async {
    final json = await _client.get('/bundles');
    final list = json['data'] as List<dynamic>? ?? const <dynamic>[];
    return list
        .whereType<Map<String, dynamic>>()
        .map(CourseBundleModel.fromJson)
        .toList();
  }
}
