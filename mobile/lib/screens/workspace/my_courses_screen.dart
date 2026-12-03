import 'package:flutter/material.dart';

import '../../core/network/api_exception.dart';
import '../../core/theme/app_theme.dart';
import '../../models/enrollment.dart';
import '../../state/app_scope.dart';
import '../auth/login_screen.dart';
import '../player/course_player_screen.dart';
import 'redeem_coupon_screen.dart';

class MyCoursesScreen extends StatefulWidget {
  const MyCoursesScreen({super.key});

  @override
  State<MyCoursesScreen> createState() => _MyCoursesScreenState();
}

class _MyCoursesScreenState extends State<MyCoursesScreen> {
  bool _loading = false;
  bool _wasAuthenticated = false;
  String? _error;
  List<EnrolledCourseItem> _items = const <EnrolledCourseItem>[];

  @override
  void didChangeDependencies() {
    super.didChangeDependencies();
    final isAuth = AppScope.of(context).isAuthenticated;
    if (isAuth && !_wasAuthenticated) {
      _wasAuthenticated = true;
      _loadMyCourses();
    } else if (!isAuth && _wasAuthenticated) {
      _wasAuthenticated = false;
      setState(() {
        _items = const <EnrolledCourseItem>[];
        _error = null;
      });
    }
  }

  Future<void> _loadMyCourses() async {
    final state = AppScope.of(context);
    if (!state.isAuthenticated) {
      return;
    }

    setState(() {
      _loading = true;
      _error = null;
    });

    try {
      final list = await state.workspaceService.fetchMyCourses();
      if (mounted) {
        setState(() => _items = list);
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

    return Scaffold(
      appBar: AppBar(
        title: const Text('My Courses', style: TextStyle(fontWeight: FontWeight.w900)),
        actions: [
          if (state.isAuthenticated)
            IconButton(
              tooltip: 'Redeem Coupon',
              onPressed: () async {
                final redeemed = await Navigator.of(context).push<bool>(
                  MaterialPageRoute<bool>(builder: (_) => const RedeemCouponScreen()),
                );
                if (redeemed == true) {
                  _loadMyCourses();
                }
              },
              icon: const Icon(Icons.confirmation_number_outlined),
            ),
        ],
      ),
      body: !state.isAuthenticated
          ? Center(
              child: Padding(
                padding: const EdgeInsets.all(24),
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    const Icon(Icons.school_outlined, size: 56, color: AppTheme.brand600),
                    const SizedBox(height: 14),
                    const Text(
                      'Sign in to view your enrolled courses',
                      style: TextStyle(fontSize: 18, fontWeight: FontWeight.w800),
                      textAlign: TextAlign.center,
                    ),
                    const SizedBox(height: 8),
                    const Text(
                      'Your purchased courses, coupon unlocks, and video progress sync across web and mobile.',
                      textAlign: TextAlign.center,
                      style: TextStyle(color: AppTheme.slate600),
                    ),
                    const SizedBox(height: 18),
                    ElevatedButton(
                      onPressed: () {
                        Navigator.of(context).push(
                          MaterialPageRoute<bool>(
                            builder: (_) => const LoginScreen(popOnSuccess: true),
                          ),
                        );
                      },
                      child: const Text('Sign In'),
                    ),
                  ],
                ),
              ),
            )
          : RefreshIndicator(
              onRefresh: _loadMyCourses,
              child: _loading && _items.isEmpty
                  ? const Center(child: CircularProgressIndicator())
                  : _error != null
                      ? ListView(
                          padding: const EdgeInsets.all(24),
                          children: [
                            Text(_error!, textAlign: TextAlign.center),
                            const SizedBox(height: 12),
                            ElevatedButton(
                              onPressed: _loadMyCourses,
                              child: const Text('Retry'),
                            ),
                          ],
                        )
                      : _items.isEmpty
                          ? ListView(
                              padding: const EdgeInsets.all(24),
                              children: [
                                const SizedBox(height: 60),
                                const Icon(Icons.menu_book_rounded, size: 52, color: AppTheme.slate600),
                                const SizedBox(height: 12),
                                const Text(
                                  'No enrolled courses in your account yet',
                                  textAlign: TextAlign.center,
                                  style: TextStyle(fontSize: 17, fontWeight: FontWeight.w800),
                                ),
                                const SizedBox(height: 8),
                                const Text(
                                  'Explore courses or redeem a scholarship/voucher code to unlock instant access.',
                                  textAlign: TextAlign.center,
                                  style: TextStyle(color: AppTheme.slate600),
                                ),
                                const SizedBox(height: 18),
                                ElevatedButton.icon(
                                  onPressed: () async {
                                    final redeemed = await Navigator.of(context).push<bool>(
                                      MaterialPageRoute<bool>(
                                        builder: (_) => const RedeemCouponScreen(),
                                      ),
                                    );
                                    if (redeemed == true) {
                                      _loadMyCourses();
                                    }
                                  },
                                  icon: const Icon(Icons.confirmation_number_rounded),
                                  label: const Text('Redeem a Coupon Code'),
                                ),
                              ],
                            )
                          : ListView.separated(
                              padding: const EdgeInsets.fromLTRB(16, 16, 16, 96),
                              itemCount: _items.length,
                              separatorBuilder: (_, __) => const SizedBox(height: 12),
                              itemBuilder: (context, index) {
                                final item = _items[index];
                                return Card(
                                  child: Padding(
                                    padding: const EdgeInsets.all(16),
                                    child: Column(
                                      crossAxisAlignment: CrossAxisAlignment.start,
                                      children: [
                                        Row(
                                          children: [
                                            Expanded(
                                              child: Text(
                                                item.course.categoryLabel,
                                                style: const TextStyle(
                                                  fontSize: 11,
                                                  fontWeight: FontWeight.w800,
                                                  color: AppTheme.brand600,
                                                ),
                                              ),
                                            ),
                                            Container(
                                              padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                                              decoration: BoxDecoration(
                                                color: item.progress >= 100
                                                    ? const Color(0xFFD1FAE5)
                                                    : const Color(0xFFEDE9FE),
                                                borderRadius: BorderRadius.circular(999),
                                              ),
                                              child: Text(
                                                '${item.progress}%',
                                                style: TextStyle(
                                                  fontSize: 11,
                                                  fontWeight: FontWeight.w800,
                                                  color: item.progress >= 100
                                                      ? const Color(0xFF065F46)
                                                      : AppTheme.brand900,
                                                ),
                                              ),
                                            ),
                                          ],
                                        ),
                                        const SizedBox(height: 6),
                                        Text(
                                          item.course.title,
                                          style: const TextStyle(
                                            fontSize: 16,
                                            fontWeight: FontWeight.w800,
                                          ),
                                        ),
                                        const SizedBox(height: 6),
                                        Text(
                                          'Next: ${item.nextLesson}',
                                          style: const TextStyle(
                                            fontSize: 12,
                                            color: AppTheme.slate600,
                                          ),
                                        ),
                                        const SizedBox(height: 12),
                                        ClipRRect(
                                          borderRadius: BorderRadius.circular(999),
                                          child: LinearProgressIndicator(
                                            value: (item.progress.clamp(0, 100)) / 100.0,
                                            minHeight: 8,
                                            backgroundColor: AppTheme.slate200,
                                            color: AppTheme.emerald600,
                                          ),
                                        ),
                                        const SizedBox(height: 12),
                                        Row(
                                          children: [
                                            if (item.couponCode != null)
                                              Text(
                                                'Coupon: ${item.couponCode}',
                                                style: const TextStyle(
                                                  fontSize: 11,
                                                  fontWeight: FontWeight.w700,
                                                  color: AppTheme.slate600,
                                                ),
                                              )
                                            else if (item.orderNumber != null)
                                              Text(
                                                'Order: ${item.orderNumber}',
                                                style: const TextStyle(
                                                  fontSize: 11,
                                                  fontWeight: FontWeight.w700,
                                                  color: AppTheme.slate600,
                                                ),
                                              ),
                                            const Spacer(),
                                            ElevatedButton.icon(
                                              onPressed: () async {
                                                await Navigator.of(context).push<void>(
                                                  MaterialPageRoute<void>(
                                                    builder: (_) => CoursePlayerScreen(
                                                      courseSlug: item.courseId,
                                                    ),
                                                  ),
                                                );
                                                if (mounted) {
                                                  _loadMyCourses();
                                                }
                                              },
                                              icon: const Icon(Icons.play_arrow_rounded, size: 18),
                                              label: Text(item.progress > 0 ? 'Resume' : 'Start Learning'),
                                            ),
                                          ],
                                        ),
                                      ],
                                    ),
                                  ),
                                );
                              },
                            ),
            ),
    );
  }
}
