import 'package:chewie/chewie.dart';
import 'package:flutter/material.dart';
import 'package:video_player/video_player.dart';

import '../../core/network/api_exception.dart';
import '../../core/theme/app_theme.dart';
import '../../models/course.dart';
import '../../state/app_scope.dart';
import '../auth/login_screen.dart';

class CoursePlayerScreen extends StatefulWidget {
  const CoursePlayerScreen({
    super.key,
    required this.courseSlug,
    this.initialLessonId,
  });

  final String courseSlug;
  final int? initialLessonId;

  @override
  State<CoursePlayerScreen> createState() => _CoursePlayerScreenState();
}

class _CoursePlayerScreenState extends State<CoursePlayerScreen> {
  bool _initialized = false;
  bool _loading = true;
  bool _togglingCompletion = false;
  bool _requiresEnrollment = false;
  String? _error;
  CoursePlayerData? _playerData;

  VideoPlayerController? _videoController;
  ChewieController? _chewieController;
  String? _videoError;

  @override
  void didChangeDependencies() {
    super.didChangeDependencies();
    if (!_initialized) {
      _initialized = true;
      _loadLesson(widget.initialLessonId);
    }
  }

  @override
  void dispose() {
    _disposeVideoControllers();
    super.dispose();
  }

  Future<void> _disposeVideoControllers() async {
    _chewieController?.dispose();
    _chewieController = null;
    final oldVideo = _videoController;
    _videoController = null;
    if (oldVideo != null) {
      await oldVideo.dispose();
    }
  }

  Future<void> _loadLesson(int? lessonId) async {
    final state = AppScope.of(context);
    if (!state.isAuthenticated) {
      setState(() {
        _loading = false;
        _error = 'Please sign in to access the course player.';
      });
      return;
    }

    setState(() {
      _loading = true;
      _error = null;
      _videoError = null;
      _requiresEnrollment = false;
    });

    try {
      final data = await state.workspaceService.loadCoursePlayer(
        widget.courseSlug,
        lessonId: lessonId,
      );
      if (!mounted) {
        return;
      }

      setState(() {
        _playerData = data;
        _loading = false;
      });

      await _initVideoPlayer(data.playback);
    } on ApiException catch (error) {
      if (mounted) {
        setState(() {
          _loading = false;
          _requiresEnrollment = error.statusCode == 403 &&
              (error.data?['requires_enrollment'] == true);
          _error = error.displayMessage;
        });
      }
    }
  }

  Future<void> _initVideoPlayer(PlaybackInfoModel playback) async {
    await _disposeVideoControllers();

    if (!playback.hasStream || playback.streamUrl == null) {
      if (mounted) {
        setState(() {
          _videoError = 'No video attached to this lesson yet.';
        });
      }
      return;
    }

    final state = AppScope.of(context);
    final headers = <String, String>{};
    if (playback.requiresAuthHeader && state.bearerToken != null) {
      headers['Authorization'] = 'Bearer ${state.bearerToken!}';
    }

    try {
      final controller = VideoPlayerController.networkUrl(
        Uri.parse(playback.streamUrl!),
        httpHeaders: headers,
      );
      await controller.initialize();
      if (!mounted) {
        await controller.dispose();
        return;
      }

      final chewie = ChewieController(
        videoPlayerController: controller,
        autoPlay: true,
        looping: false,
        allowFullScreen: true,
        allowPlaybackSpeedChanging: true,
        playbackSpeeds: const <double>[0.75, 1, 1.25, 1.5, 2],
        aspectRatio: controller.value.aspectRatio > 0
            ? controller.value.aspectRatio
            : 16 / 9,
      );

      setState(() {
        _videoController = controller;
        _chewieController = chewie;
        _videoError = null;
      });
    } catch (error) {
      if (mounted) {
        setState(() {
          _videoError = 'Unable to initialize video stream ($error).';
        });
      }
    }
  }

  Future<void> _toggleCompletion() async {
    final data = _playerData;
    final activeLesson = data?.activeLesson;
    if (data == null || activeLesson == null) {
      return;
    }

    final state = AppScope.of(context);
    setState(() => _togglingCompletion = true);

    try {
      final result = await state.workspaceService.setLessonCompletion(
        widget.courseSlug,
        activeLesson.id,
        completed: !activeLesson.isCompleted,
      );
      if (!mounted) {
        return;
      }
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(result.message)),
      );
      await _loadLesson(activeLesson.id);
    } on ApiException catch (error) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text(error.displayMessage)),
        );
      }
    } finally {
      if (mounted) {
        setState(() => _togglingCompletion = false);
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final state = AppScope.of(context);
    final data = _playerData;
    final activeLesson = data?.activeLesson;

    return Scaffold(
      appBar: AppBar(
        title: Text(
          data?.courseTitle ?? 'Course Player',
          maxLines: 1,
          overflow: TextOverflow.ellipsis,
        ),
      ),
      body: !state.isAuthenticated
          ? Center(
              child: ElevatedButton(
                onPressed: () async {
                  final ok = await Navigator.of(context).push<bool>(
                    MaterialPageRoute<bool>(
                      builder: (_) => const LoginScreen(popOnSuccess: true),
                    ),
                  );
                  if (ok == true && mounted) {
                    _loadLesson(widget.initialLessonId);
                  }
                },
                child: const Text('Sign In to Watch'),
              ),
            )
          : _loading && data == null
              ? const Center(child: CircularProgressIndicator())
              : _error != null && data == null
                  ? Center(
                      child: Padding(
                        padding: const EdgeInsets.all(24),
                        child: Column(
                          mainAxisSize: MainAxisSize.min,
                          children: [
                            Icon(
                              _requiresEnrollment
                                  ? Icons.lock_outline_rounded
                                  : Icons.error_outline_rounded,
                              size: 52,
                              color: AppTheme.brand600,
                            ),
                            const SizedBox(height: 12),
                            Text(_error!, textAlign: TextAlign.center),
                            const SizedBox(height: 16),
                            ElevatedButton(
                              onPressed: () => Navigator.of(context).pop(),
                              child: const Text('Back to Course'),
                            ),
                          ],
                        ),
                      ),
                    )
                  : Column(
                      children: [
                        AspectRatio(
                          aspectRatio: 16 / 9,
                          child: Container(
                            color: Colors.black,
                            child: _loading
                                ? const Center(
                                    child: CircularProgressIndicator(color: Colors.white),
                                  )
                                : _chewieController != null
                                    ? Chewie(controller: _chewieController!)
                                    : Center(
                                        child: Padding(
                                          padding: const EdgeInsets.all(20),
                                          child: Text(
                                            _videoError ?? 'Loading video stream...',
                                            textAlign: TextAlign.center,
                                            style: const TextStyle(color: Colors.white70),
                                          ),
                                        ),
                                      ),
                          ),
                        ),
                        if (data != null) ...[
                          Container(
                            padding: const EdgeInsets.fromLTRB(16, 12, 16, 12),
                            color: AppTheme.brand950,
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Row(
                                  children: [
                                    Expanded(
                                      child: Text(
                                        activeLesson?.title ?? data.courseTitle,
                                        style: const TextStyle(
                                          color: Colors.white,
                                          fontWeight: FontWeight.w800,
                                          fontSize: 15,
                                        ),
                                      ),
                                    ),
                                    Container(
                                      padding: const EdgeInsets.symmetric(
                                        horizontal: 10,
                                        vertical: 4,
                                      ),
                                      decoration: BoxDecoration(
                                        color: Colors.white.withAlpha(36),
                                        borderRadius: BorderRadius.circular(999),
                                      ),
                                      child: Text(
                                        '${data.progress.progressPercent}%',
                                        style: const TextStyle(
                                          color: Color(0xFF6EE7B7),
                                          fontWeight: FontWeight.w800,
                                          fontSize: 12,
                                        ),
                                      ),
                                    ),
                                  ],
                                ),
                                const SizedBox(height: 8),
                                ClipRRect(
                                  borderRadius: BorderRadius.circular(999),
                                  child: LinearProgressIndicator(
                                    value: (data.progress.progressPercent.clamp(0, 100)) / 100.0,
                                    minHeight: 6,
                                    backgroundColor: Colors.white24,
                                    color: AppTheme.accent500,
                                  ),
                                ),
                                const SizedBox(height: 10),
                                Row(
                                  children: [
                                    OutlinedButton(
                                      onPressed: data.previousLessonId == null
                                          ? null
                                          : () => _loadLesson(data.previousLessonId),
                                      style: OutlinedButton.styleFrom(
                                        foregroundColor: Colors.white,
                                        side: const BorderSide(color: Colors.white24),
                                      ),
                                      child: const Text('Prev'),
                                    ),
                                    const SizedBox(width: 8),
                                    if (activeLesson != null && (data.isEnrolled || data.isAdmin))
                                      Expanded(
                                        child: ElevatedButton(
                                          onPressed: _togglingCompletion ? null : _toggleCompletion,
                                          style: ElevatedButton.styleFrom(
                                            backgroundColor: activeLesson.isCompleted
                                                ? AppTheme.emerald600
                                                : AppTheme.accent500,
                                            foregroundColor: activeLesson.isCompleted
                                                ? Colors.white
                                                : AppTheme.slate900,
                                          ),
                                          child: Text(
                                            activeLesson.isCompleted
                                                ? 'Completed ✓'
                                                : 'Mark Complete',
                                          ),
                                        ),
                                      )
                                    else
                                      const Spacer(),
                                    const SizedBox(width: 8),
                                    OutlinedButton(
                                      onPressed: data.nextLessonId == null
                                          ? null
                                          : () => _loadLesson(data.nextLessonId),
                                      style: OutlinedButton.styleFrom(
                                        foregroundColor: Colors.white,
                                        side: const BorderSide(color: Colors.white24),
                                      ),
                                      child: const Text('Next'),
                                    ),
                                  ],
                                ),
                              ],
                            ),
                          ),
                          Expanded(
                            child: ListView(
                              padding: const EdgeInsets.all(16),
                              children: [
                                if (activeLesson?.description != null &&
                                    activeLesson!.description!.trim().isNotEmpty) ...[
                                  const Text(
                                    'Lesson Overview',
                                    style: TextStyle(fontSize: 15, fontWeight: FontWeight.w900),
                                  ),
                                  const SizedBox(height: 6),
                                  Text(
                                    activeLesson.description!,
                                    style: const TextStyle(
                                      fontSize: 13,
                                      color: AppTheme.slate600,
                                      height: 1.45,
                                    ),
                                  ),
                                  const SizedBox(height: 16),
                                ],
                                const Text(
                                  'Curriculum Units',
                                  style: TextStyle(fontSize: 15, fontWeight: FontWeight.w900),
                                ),
                                const SizedBox(height: 8),
                                ...data.units.map((unit) {
                                  return Card(
                                    margin: const EdgeInsets.only(bottom: 10),
                                    child: ExpansionTile(
                                      initiallyExpanded: unit.lessons
                                          .any((l) => l.id == activeLesson?.id),
                                      title: Text(
                                        unit.title,
                                        style: const TextStyle(
                                          fontWeight: FontWeight.w800,
                                          fontSize: 14,
                                        ),
                                      ),
                                      children: unit.lessons.map((lesson) {
                                        final isActive = lesson.id == activeLesson?.id;
                                        return ListTile(
                                          selected: isActive,
                                          selectedTileColor: AppTheme.brand600.withAlpha(20),
                                          leading: Icon(
                                            lesson.isCompleted
                                                ? Icons.check_circle_rounded
                                                : (lesson.canWatch
                                                    ? Icons.play_circle_outline_rounded
                                                    : Icons.lock_outline_rounded),
                                            color: lesson.isCompleted
                                                ? AppTheme.emerald600
                                                : (lesson.canWatch
                                                    ? AppTheme.brand600
                                                    : AppTheme.slate600),
                                          ),
                                          title: Text(
                                            lesson.title,
                                            style: TextStyle(
                                              fontSize: 13,
                                              fontWeight: isActive
                                                  ? FontWeight.w800
                                                  : FontWeight.w600,
                                            ),
                                          ),
                                          subtitle: Text(
                                            lesson.duration,
                                            style: const TextStyle(fontSize: 11),
                                          ),
                                          onTap: lesson.canWatch
                                              ? () => _loadLesson(lesson.id)
                                              : null,
                                        );
                                      }).toList(),
                                    ),
                                  );
                                }),
                              ],
                            ),
                          ),
                        ],
                      ],
                    ),
    );
  }
}
