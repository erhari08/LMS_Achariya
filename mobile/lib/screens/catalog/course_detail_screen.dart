import 'package:flutter/material.dart';

import '../../core/network/api_exception.dart';
import '../../core/theme/app_theme.dart';
import '../../models/course.dart';
import '../../state/app_scope.dart';
import '../checkout/checkout_screen.dart';
import '../player/course_player_screen.dart';

class CourseDetailScreen extends StatefulWidget {
  const CourseDetailScreen({
    super.key,
    required this.courseSlug,
  });

  final String courseSlug;

  @override
  State<CourseDetailScreen> createState() => _CourseDetailScreenState();
}

class _CourseDetailScreenState extends State<CourseDetailScreen> {
  bool _loading = true;
  bool _initialized = false;
  String? _error;
  CourseModel? _course;

  @override
  void didChangeDependencies() {
    super.didChangeDependencies();
    if (!_initialized) {
      _initialized = true;
      _loadDetail();
    }
  }

  Future<void> _loadDetail() async {
    final state = AppScope.of(context);
    setState(() {
      _loading = true;
      _error = null;
    });

    try {
      final course = await state.catalogService.fetchCourseDetail(widget.courseSlug);
      if (mounted) {
        setState(() => _course = course);
      }
    } on ApiException catch (error) {
      if (mounted) {
        setState(() => _error = error.displayMessage);
      }
    } finally {
      if (mounted) {
        setState(() => _loading = false);
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final state = AppScope.of(context);
    final course = _course;
    final isEnrolled = course != null &&
        (course.isEnrolled || state.isCourseEnrolled(course.id));

    return Scaffold(
      appBar: AppBar(title: Text(course?.title ?? 'Course Details')),
      body: _loading
          ? const Center(child: CircularProgressIndicator())
          : _error != null || course == null
              ? Center(
                  child: Padding(
                    padding: const EdgeInsets.all(24),
                    child: Column(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        Text(_error ?? 'Course unavailable'),
                        const SizedBox(height: 12),
                        ElevatedButton(
                          onPressed: _loadDetail,
                          child: const Text('Retry'),
                        ),
                      ],
                    ),
                  ),
                )
              : ListView(
                  padding: const EdgeInsets.all(16),
                  children: [
                    Container(
                      padding: const EdgeInsets.all(20),
                      decoration: BoxDecoration(
                        gradient: const LinearGradient(
                          colors: [AppTheme.brand950, AppTheme.brand800],
                          begin: Alignment.topLeft,
                          end: Alignment.bottomRight,
                        ),
                        borderRadius: BorderRadius.circular(22),
                      ),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            '${course.categoryLabel} • ${course.level}',
                            style: const TextStyle(
                              color: Color(0xFFFDE68A),
                              fontWeight: FontWeight.w700,
                              fontSize: 12,
                            ),
                          ),
                          const SizedBox(height: 8),
                          Text(
                            course.title,
                            style: const TextStyle(
                              color: Colors.white,
                              fontSize: 22,
                              fontWeight: FontWeight.w900,
                              height: 1.25,
                            ),
                          ),
                          const SizedBox(height: 8),
                          Text(
                            course.subtitle,
                            style: TextStyle(
                              color: Colors.white.withAlpha(224),
                              fontSize: 13,
                              height: 1.45,
                            ),
                          ),
                          const SizedBox(height: 14),
                          Wrap(
                            spacing: 12,
                            runSpacing: 8,
                            children: [
                              _MetaPill(icon: Icons.star_rounded, text: '${course.rating} (${course.students})'),
                              _MetaPill(icon: Icons.schedule_rounded, text: course.duration),
                              _MetaPill(icon: Icons.menu_book_rounded, text: '${course.lessonsCount} lessons'),
                            ],
                          ),
                          const SizedBox(height: 12),
                          Text(
                            'Instructor: ${course.instructor} (${course.instructorRole})',
                            style: const TextStyle(
                              color: Colors.white,
                              fontSize: 12,
                              fontWeight: FontWeight.w600,
                            ),
                          ),
                        ],
                      ),
                    ),
                    const SizedBox(height: 18),
                    if (course.outcomes.isNotEmpty) ...[
                      const Text(
                        'What You Will Learn',
                        style: TextStyle(fontSize: 16, fontWeight: FontWeight.w900),
                      ),
                      const SizedBox(height: 10),
                      Card(
                        child: Padding(
                          padding: const EdgeInsets.all(14),
                          child: Column(
                            children: course.outcomes.map((item) {
                              return Padding(
                                padding: const EdgeInsets.symmetric(vertical: 5),
                                child: Row(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    const Icon(
                                      Icons.check_circle_rounded,
                                      size: 18,
                                      color: AppTheme.emerald600,
                                    ),
                                    const SizedBox(width: 10),
                                    Expanded(
                                      child: Text(
                                        item,
                                        style: const TextStyle(fontSize: 13, height: 1.4),
                                      ),
                                    ),
                                  ],
                                ),
                              );
                            }).toList(),
                          ),
                        ),
                      ),
                      const SizedBox(height: 18),
                    ],
                    const Text(
                      'Course Syllabus',
                      style: TextStyle(fontSize: 16, fontWeight: FontWeight.w900),
                    ),
                    const SizedBox(height: 10),
                    if (course.units.isNotEmpty)
                      ...course.units.map((unit) {
                        return Card(
                          margin: const EdgeInsets.only(bottom: 10),
                          child: ExpansionTile(
                            title: Text(
                              unit.title,
                              style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 14),
                            ),
                            subtitle: Text('${unit.lessons.length} lessons'),
                            children: unit.lessons.map((lesson) {
                              return ListTile(
                                leading: Icon(
                                  lesson.isCompleted
                                      ? Icons.check_circle_rounded
                                      : (lesson.canWatch
                                          ? Icons.play_circle_fill_rounded
                                          : Icons.lock_outline_rounded),
                                  color: lesson.isCompleted
                                      ? AppTheme.emerald600
                                      : (lesson.canWatch ? AppTheme.brand600 : AppTheme.slate600),
                                ),
                                title: Text(
                                  lesson.title,
                                  style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w600),
                                ),
                                subtitle: Text(
                                  lesson.isFreePreview ? '${lesson.duration} • Free Preview' : lesson.duration,
                                  style: const TextStyle(fontSize: 11),
                                ),
                                onTap: lesson.canWatch
                                    ? () {
                                        Navigator.of(context).push(
                                          MaterialPageRoute<void>(
                                            builder: (_) => CoursePlayerScreen(
                                              courseSlug: course.id,
                                              initialLessonId: lesson.id,
                                            ),
                                          ),
                                        );
                                      }
                                    : null,
                              );
                            }).toList(),
                          ),
                        );
                      })
                    else
                      ...course.curriculum.map((module) {
                        return Card(
                          margin: const EdgeInsets.only(bottom: 10),
                          child: ListTile(
                            leading: const Icon(Icons.layers_rounded, color: AppTheme.brand600),
                            title: Text(module.title, style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 14)),
                            subtitle: module.meta != null ? Text(module.meta!) : null,
                          ),
                        );
                      }),
                    const SizedBox(height: 80),
                  ],
                ),
      bottomNavigationBar: course == null
          ? null
          : SafeArea(
              child: Container(
                padding: const EdgeInsets.fromLTRB(16, 12, 16, 12),
                decoration: const BoxDecoration(
                  color: Colors.white,
                  border: Border(top: BorderSide(color: AppTheme.slate200)),
                ),
                child: Row(
                  children: [
                    if (!isEnrolled) ...[
                      Column(
                        mainAxisSize: MainAxisSize.min,
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            '\$${course.price.toStringAsFixed(0)}',
                            style: const TextStyle(fontSize: 22, fontWeight: FontWeight.w900),
                          ),
                          if (course.originalPrice > course.price)
                            Text(
                              '\$${course.originalPrice.toStringAsFixed(0)}',
                              style: const TextStyle(
                                fontSize: 12,
                                decoration: TextDecoration.lineThrough,
                                color: AppTheme.slate600,
                              ),
                            ),
                        ],
                      ),
                      const SizedBox(width: 16),
                    ],
                    Expanded(
                      child: ElevatedButton(
                        onPressed: () {
                          if (isEnrolled) {
                            Navigator.of(context).push(
                              MaterialPageRoute<void>(
                                builder: (_) => CoursePlayerScreen(courseSlug: course.id),
                              ),
                            );
                            return;
                          }
                          state.addCourseToCart(course);
                          Navigator.of(context).push(
                            MaterialPageRoute<void>(
                              builder: (_) => const CheckoutScreen(),
                            ),
                          );
                        },
                        style: ElevatedButton.styleFrom(
                          backgroundColor: isEnrolled ? AppTheme.emerald600 : AppTheme.brand600,
                        ),
                        child: Text(isEnrolled ? 'Continue Learning' : 'Enroll Now'),
                      ),
                    ),
                  ],
                ),
              ),
            ),
    );
  }
}

class _MetaPill extends StatelessWidget {
  const _MetaPill({
    required this.icon,
    required this.text,
  });

  final IconData icon;
  final String text;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
      decoration: BoxDecoration(
        color: Colors.white.withAlpha(36),
        borderRadius: BorderRadius.circular(999),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          Icon(icon, size: 14, color: AppTheme.accent500),
          const SizedBox(width: 5),
          Text(
            text,
            style: const TextStyle(
              color: Colors.white,
              fontSize: 11,
              fontWeight: FontWeight.w700,
            ),
          ),
        ],
      ),
    );
  }
}
