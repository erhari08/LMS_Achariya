class CourseCurriculumSummary {
  const CourseCurriculumSummary({
    required this.title,
    this.description,
    this.meta,
  });

  final String title;
  final String? description;
  final String? meta;

  factory CourseCurriculumSummary.fromJson(Map<String, dynamic> json) {
    return CourseCurriculumSummary(
      title: json['title'] as String? ?? '',
      description: json['description'] as String?,
      meta: json['meta'] as String?,
    );
  }
}

class CourseLessonModel {
  const CourseLessonModel({
    required this.id,
    required this.title,
    this.description,
    required this.duration,
    required this.isFreePreview,
    required this.canWatch,
    required this.isCompleted,
    required this.hasVideo,
  });

  final int id;
  final String title;
  final String? description;
  final String duration;
  final bool isFreePreview;
  final bool canWatch;
  final bool isCompleted;
  final bool hasVideo;

  CourseLessonModel copyWith({
    bool? isCompleted,
    bool? canWatch,
  }) {
    return CourseLessonModel(
      id: id,
      title: title,
      description: description,
      duration: duration,
      isFreePreview: isFreePreview,
      canWatch: canWatch ?? this.canWatch,
      isCompleted: isCompleted ?? this.isCompleted,
      hasVideo: hasVideo,
    );
  }

  factory CourseLessonModel.fromJson(Map<String, dynamic> json) {
    return CourseLessonModel(
      id: (json['id'] as num?)?.toInt() ?? 0,
      title: json['title'] as String? ?? '',
      description: json['description'] as String?,
      duration: json['duration'] as String? ?? '',
      isFreePreview: json['is_free_preview'] as bool? ?? false,
      canWatch: json['can_watch'] as bool? ?? false,
      isCompleted: json['is_completed'] as bool? ?? false,
      hasVideo: json['has_video'] as bool? ?? false,
    );
  }
}

class CourseUnitModel {
  const CourseUnitModel({
    required this.id,
    required this.title,
    this.description,
    required this.lessons,
  });

  final int id;
  final String title;
  final String? description;
  final List<CourseLessonModel> lessons;

  factory CourseUnitModel.fromJson(Map<String, dynamic> json) {
    final rawLessons = json['lessons'] as List<dynamic>? ?? const <dynamic>[];
    return CourseUnitModel(
      id: (json['id'] as num?)?.toInt() ?? 0,
      title: json['title'] as String? ?? '',
      description: json['description'] as String?,
      lessons: rawLessons
          .whereType<Map<String, dynamic>>()
          .map(CourseLessonModel.fromJson)
          .toList(),
    );
  }
}

class CourseModel {
  const CourseModel({
    required this.id,
    this.dbId,
    required this.title,
    required this.subtitle,
    required this.category,
    required this.categoryLabel,
    required this.level,
    required this.instructor,
    required this.instructorRole,
    required this.rating,
    required this.reviews,
    required this.students,
    required this.duration,
    required this.lessonsCount,
    required this.unitsCount,
    required this.price,
    required this.originalPrice,
    this.badge,
    this.badgeTone,
    required this.accent,
    required this.illustration,
    required this.outcomes,
    required this.curriculum,
    required this.isPublished,
    required this.isEnrolled,
    this.units = const <CourseUnitModel>[],
  });

  final String id;
  final int? dbId;
  final String title;
  final String subtitle;
  final String category;
  final String categoryLabel;
  final String level;
  final String instructor;
  final String instructorRole;
  final double rating;
  final int reviews;
  final String students;
  final String duration;
  final int lessonsCount;
  final int unitsCount;
  final double price;
  final double originalPrice;
  final String? badge;
  final String? badgeTone;
  final String accent;
  final String illustration;
  final List<String> outcomes;
  final List<CourseCurriculumSummary> curriculum;
  final bool isPublished;
  final bool isEnrolled;
  final List<CourseUnitModel> units;

  int get discountPercent {
    if (originalPrice <= 0 || price >= originalPrice) {
      return 0;
    }
    return (((originalPrice - price) / originalPrice) * 100).round();
  }

  factory CourseModel.fromJson(Map<String, dynamic> json) {
    final rawOutcomes = json['outcomes'] as List<dynamic>? ?? const <dynamic>[];
    final rawCurriculum = json['curriculum'] as List<dynamic>? ?? const <dynamic>[];
    final rawUnits = json['units'] as List<dynamic>? ?? const <dynamic>[];

    return CourseModel(
      id: json['id'] as String? ?? '',
      dbId: (json['db_id'] as num?)?.toInt(),
      title: json['title'] as String? ?? '',
      subtitle: json['subtitle'] as String? ?? '',
      category: json['category'] as String? ?? '',
      categoryLabel: json['category_label'] as String? ?? '',
      level: json['level'] as String? ?? '',
      instructor: json['instructor'] as String? ?? '',
      instructorRole: json['instructor_role'] as String? ?? '',
      rating: (json['rating'] as num?)?.toDouble() ?? 4.8,
      reviews: (json['reviews'] as num?)?.toInt() ?? 0,
      students: json['students'] as String? ?? '0',
      duration: json['duration'] as String? ?? '',
      lessonsCount: (json['lessons_count'] as num?)?.toInt() ?? 0,
      unitsCount: (json['units_count'] as num?)?.toInt() ?? 0,
      price: (json['price'] as num?)?.toDouble() ?? 0.0,
      originalPrice: (json['original_price'] as num?)?.toDouble() ?? 0.0,
      badge: json['badge'] as String?,
      badgeTone: json['badge_tone'] as String?,
      accent: json['accent'] as String? ?? '#818CF8',
      illustration: json['illustration'] as String? ?? 'code',
      outcomes: rawOutcomes.map((e) => e.toString()).toList(),
      curriculum: rawCurriculum
          .whereType<Map<String, dynamic>>()
          .map(CourseCurriculumSummary.fromJson)
          .toList(),
      isPublished: json['is_published'] as bool? ?? true,
      isEnrolled: json['is_enrolled'] as bool? ?? false,
      units: rawUnits
          .whereType<Map<String, dynamic>>()
          .map(CourseUnitModel.fromJson)
          .toList(),
    );
  }
}

class CourseProgressModel {
  const CourseProgressModel({
    required this.completedCount,
    required this.totalLessons,
    required this.progressPercent,
    required this.completedLessonIds,
  });

  final int completedCount;
  final int totalLessons;
  final int progressPercent;
  final List<int> completedLessonIds;

  factory CourseProgressModel.fromJson(Map<String, dynamic> json) {
    final rawIds = json['completed_lesson_ids'] as List<dynamic>? ?? const <dynamic>[];
    return CourseProgressModel(
      completedCount: (json['completed_count'] as num?)?.toInt() ?? 0,
      totalLessons: (json['total_lessons'] as num?)?.toInt() ?? 0,
      progressPercent: (json['progress_percent'] as num?)?.toInt() ?? 0,
      completedLessonIds: rawIds.map((e) => (e as num).toInt()).toList(),
    );
  }
}

class PlaybackInfoModel {
  const PlaybackInfoModel({
    required this.mode,
    this.streamUrl,
    this.videoSlug,
    required this.requiresAuthHeader,
  });

  final String mode;
  final String? streamUrl;
  final String? videoSlug;
  final bool requiresAuthHeader;

  bool get hasStream => mode != 'missing' && streamUrl != null && streamUrl!.isNotEmpty;

  factory PlaybackInfoModel.fromJson(Map<String, dynamic> json) {
    return PlaybackInfoModel(
      mode: json['mode'] as String? ?? 'missing',
      streamUrl: json['stream_url'] as String?,
      videoSlug: json['video_slug'] as String?,
      requiresAuthHeader: json['requires_auth_header'] as bool? ?? false,
    );
  }
}

class CoursePlayerData {
  const CoursePlayerData({
    required this.courseTitle,
    required this.courseSlug,
    required this.categoryLabel,
    required this.instructor,
    required this.outcomes,
    required this.isEnrolled,
    required this.isAdmin,
    required this.units,
    this.activeUnitTitle,
    this.activeUnitDescription,
    this.activeLesson,
    this.previousLessonId,
    this.nextLessonId,
    required this.progress,
    required this.playback,
  });

  final String courseTitle;
  final String courseSlug;
  final String categoryLabel;
  final String instructor;
  final List<String> outcomes;
  final bool isEnrolled;
  final bool isAdmin;
  final List<CourseUnitModel> units;
  final String? activeUnitTitle;
  final String? activeUnitDescription;
  final CourseLessonModel? activeLesson;
  final int? previousLessonId;
  final int? nextLessonId;
  final CourseProgressModel progress;
  final PlaybackInfoModel playback;

  factory CoursePlayerData.fromJson(Map<String, dynamic> json) {
    final courseMap = json['course'] as Map<String, dynamic>? ?? const <String, dynamic>{};
    final activeUnitMap = json['active_unit'] as Map<String, dynamic>?;
    final activeLessonMap = json['active_lesson'] as Map<String, dynamic>?;
    final rawUnits = json['units'] as List<dynamic>? ?? const <dynamic>[];
    final rawOutcomes = courseMap['outcomes'] as List<dynamic>? ?? const <dynamic>[];

    CourseLessonModel? parsedActiveLesson;
    if (activeLessonMap != null) {
      parsedActiveLesson = CourseLessonModel(
        id: (activeLessonMap['id'] as num?)?.toInt() ?? 0,
        title: activeLessonMap['title'] as String? ?? '',
        description: activeLessonMap['description'] as String?,
        duration: activeLessonMap['duration'] as String? ?? '',
        isFreePreview: activeLessonMap['is_free_preview'] as bool? ?? false,
        canWatch: true,
        isCompleted: activeLessonMap['is_completed'] as bool? ?? false,
        hasVideo: true,
      );
    }

    return CoursePlayerData(
      courseTitle: courseMap['title'] as String? ?? '',
      courseSlug: courseMap['id'] as String? ?? '',
      categoryLabel: courseMap['category_label'] as String? ?? '',
      instructor: courseMap['instructor'] as String? ?? '',
      outcomes: rawOutcomes.map((e) => e.toString()).toList(),
      isEnrolled: json['is_enrolled'] as bool? ?? false,
      isAdmin: json['is_admin'] as bool? ?? false,
      units: rawUnits
          .whereType<Map<String, dynamic>>()
          .map(CourseUnitModel.fromJson)
          .toList(),
      activeUnitTitle: activeUnitMap?['title'] as String?,
      activeUnitDescription: activeUnitMap?['description'] as String?,
      activeLesson: parsedActiveLesson,
      previousLessonId: (json['previous_lesson_id'] as num?)?.toInt(),
      nextLessonId: (json['next_lesson_id'] as num?)?.toInt(),
      progress: CourseProgressModel.fromJson(
        json['progress'] as Map<String, dynamic>? ?? const <String, dynamic>{},
      ),
      playback: PlaybackInfoModel.fromJson(
        json['playback'] as Map<String, dynamic>? ?? const <String, dynamic>{},
      ),
    );
  }
}
