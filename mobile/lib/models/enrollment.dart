import 'course.dart';

class EnrolledCourseItem {
  const EnrolledCourseItem({
    required this.enrollmentId,
    required this.courseId,
    required this.source,
    required this.progress,
    required this.completedLessons,
    required this.nextLesson,
    this.couponCode,
    this.orderNumber,
    this.enrolledAt,
    required this.course,
  });

  final int enrollmentId;
  final String courseId;
  final String source;
  final int progress;
  final int completedLessons;
  final String nextLesson;
  final String? couponCode;
  final String? orderNumber;
  final DateTime? enrolledAt;
  final CourseModel course;

  factory EnrolledCourseItem.fromJson(Map<String, dynamic> json) {
    final enrolledAtStr = json['enrolled_at'] as String?;
    return EnrolledCourseItem(
      enrollmentId: (json['enrollment_id'] as num?)?.toInt() ?? 0,
      courseId: json['course_id'] as String? ?? '',
      source: json['source'] as String? ?? 'payment',
      progress: (json['progress'] as num?)?.toInt() ?? 0,
      completedLessons: (json['completed_lessons'] as num?)?.toInt() ?? 0,
      nextLesson: json['next_lesson'] as String? ?? '',
      couponCode: json['coupon_code'] as String?,
      orderNumber: json['order_number'] as String?,
      enrolledAt: enrolledAtStr != null ? DateTime.tryParse(enrolledAtStr) : null,
      course: CourseModel.fromJson(
        json['course'] as Map<String, dynamic>? ?? const <String, dynamic>{},
      ),
    );
  }
}
