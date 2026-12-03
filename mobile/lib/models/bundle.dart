import 'course.dart';

class CourseBundleModel {
  const CourseBundleModel({
    required this.id,
    required this.slug,
    required this.title,
    this.subtitle,
    this.badge,
    required this.courseIds,
    required this.bundlePrice,
    required this.originalPrice,
    required this.isFullyEnrolled,
    required this.courses,
  });

  final int id;
  final String slug;
  final String title;
  final String? subtitle;
  final String? badge;
  final List<String> courseIds;
  final double bundlePrice;
  final double originalPrice;
  final bool isFullyEnrolled;
  final List<CourseModel> courses;

  factory CourseBundleModel.fromJson(Map<String, dynamic> json) {
    final rawIds = json['course_ids'] as List<dynamic>? ?? const <dynamic>[];
    final rawCourses = json['courses'] as List<dynamic>? ?? const <dynamic>[];

    return CourseBundleModel(
      id: (json['id'] as num?)?.toInt() ?? 0,
      slug: json['slug'] as String? ?? '',
      title: json['title'] as String? ?? '',
      subtitle: json['subtitle'] as String?,
      badge: json['badge'] as String?,
      courseIds: rawIds.map((e) => e.toString()).toList(),
      bundlePrice: (json['bundle_price'] as num?)?.toDouble() ?? 0.0,
      originalPrice: (json['original_price'] as num?)?.toDouble() ?? 0.0,
      isFullyEnrolled: json['is_fully_enrolled'] as bool? ?? false,
      courses: rawCourses
          .whereType<Map<String, dynamic>>()
          .map(CourseModel.fromJson)
          .toList(),
    );
  }
}
