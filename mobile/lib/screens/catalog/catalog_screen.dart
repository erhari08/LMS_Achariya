import 'package:flutter/material.dart';

import '../../core/network/api_exception.dart';
import '../../core/theme/app_theme.dart';
import '../../models/bundle.dart';
import '../../models/category.dart';
import '../../models/course.dart';
import '../../state/app_scope.dart';
import '../../widgets/bundle_card.dart';
import '../../widgets/course_card.dart';
import '../checkout/checkout_screen.dart';
import '../player/course_player_screen.dart';
import 'course_detail_screen.dart';

class CatalogScreen extends StatefulWidget {
  const CatalogScreen({super.key});

  @override
  State<CatalogScreen> createState() => _CatalogScreenState();
}

class _CatalogScreenState extends State<CatalogScreen> {
  final _searchController = TextEditingController();
  bool _loading = true;
  bool _initialized = false;
  String? _error;
  String _selectedCategory = 'all';

  List<CategoryModel> _categories = const <CategoryModel>[];
  List<CourseModel> _courses = const <CourseModel>[];
  List<CourseBundleModel> _bundles = const <CourseBundleModel>[];

  @override
  void didChangeDependencies() {
    super.didChangeDependencies();
    if (!_initialized) {
      _initialized = true;
      _loadCatalog();
    }
  }

  @override
  void dispose() {
    _searchController.dispose();
    super.dispose();
  }

  Future<void> _loadCatalog() async {
    final state = AppScope.of(context);
    setState(() {
      _loading = true;
      _error = null;
    });

    try {
      final results = await Future.wait<dynamic>([
        state.catalogService.fetchCategories(),
        state.catalogService.fetchCourses(
          category: _selectedCategory,
          search: _searchController.text,
        ),
        state.catalogService.fetchBundles(),
      ]);

      if (mounted) {
        setState(() {
          _categories = results[0] as List<CategoryModel>;
          _courses = results[1] as List<CourseModel>;
          _bundles = results[2] as List<CourseBundleModel>;
        });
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

  Future<void> _loadCoursesOnly() async {
    final state = AppScope.of(context);
    setState(() {
      _loading = true;
      _error = null;
    });

    try {
      final courses = await state.catalogService.fetchCourses(
        category: _selectedCategory,
        search: _searchController.text,
      );
      if (mounted) {
        setState(() => _courses = courses);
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
        title: const Text(
          'Acharya LMS',
          style: TextStyle(fontWeight: FontWeight.w900),
        ),
        actions: [
          IconButton(
            tooltip: 'Shopping Bag',
            onPressed: () {
              Navigator.of(context).push(
                MaterialPageRoute<void>(builder: (_) => const CheckoutScreen()),
              );
            },
            icon: Badge(
              isLabelVisible: state.hasCartItems,
              label: Text('${state.cartItemCount}'),
              child: const Icon(Icons.shopping_bag_outlined),
            ),
          ),
        ],
      ),
      body: RefreshIndicator(
        onRefresh: _loadCatalog,
        child: CustomScrollView(
          slivers: [
            SliverToBoxAdapter(
              child: Padding(
                padding: const EdgeInsets.fromLTRB(16, 16, 16, 8),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    TextField(
                      controller: _searchController,
                      textInputAction: TextInputAction.search,
                      onSubmitted: (_) => _loadCoursesOnly(),
                      decoration: InputDecoration(
                        hintText: 'Search courses, AI, Physics, SQL...',
                        prefixIcon: const Icon(Icons.search_rounded),
                        suffixIcon: _searchController.text.isNotEmpty
                            ? IconButton(
                                onPressed: () {
                                  _searchController.clear();
                                  _loadCoursesOnly();
                                },
                                icon: const Icon(Icons.clear_rounded),
                              )
                            : null,
                      ),
                    ),
                    const SizedBox(height: 14),
                    if (_categories.isNotEmpty)
                      SizedBox(
                        height: 40,
                        child: ListView.separated(
                          scrollDirection: Axis.horizontal,
                          itemCount: _categories.length,
                          separatorBuilder: (_, __) => const SizedBox(width: 8),
                          itemBuilder: (context, index) {
                            final category = _categories[index];
                            final selected = category.id == _selectedCategory;
                            return ChoiceChip(
                              selected: selected,
                              label: Text('${category.label} (${category.count})'),
                              onSelected: (_) {
                                setState(() => _selectedCategory = category.id);
                                _loadCoursesOnly();
                              },
                            );
                          },
                        ),
                      ),
                  ],
                ),
              ),
            ),
            if (_bundles.isNotEmpty)
              SliverToBoxAdapter(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    const Padding(
                      padding: EdgeInsets.fromLTRB(16, 12, 16, 10),
                      child: Text(
                        'Value Bundles',
                        style: TextStyle(
                          fontSize: 18,
                          fontWeight: FontWeight.w900,
                          color: AppTheme.slate900,
                        ),
                      ),
                    ),
                    SizedBox(
                      height: 184,
                      child: ListView.separated(
                        padding: const EdgeInsets.symmetric(horizontal: 16),
                        scrollDirection: Axis.horizontal,
                        itemCount: _bundles.length,
                        separatorBuilder: (_, __) => const SizedBox(width: 12),
                        itemBuilder: (context, index) {
                          final bundle = _bundles[index];
                          return BundleCard(
                            bundle: bundle,
                            onBuyBundle: () {
                              state.selectBundleForCheckout(bundle);
                              Navigator.of(context).push(
                                MaterialPageRoute<void>(
                                  builder: (_) => const CheckoutScreen(),
                                ),
                              );
                            },
                          );
                        },
                      ),
                    ),
                  ],
                ),
              ),
            const SliverToBoxAdapter(
              child: Padding(
                padding: EdgeInsets.fromLTRB(16, 18, 16, 8),
                child: Text(
                  'Courses',
                  style: TextStyle(
                    fontSize: 18,
                    fontWeight: FontWeight.w900,
                    color: AppTheme.slate900,
                  ),
                ),
              ),
            ),
            if (_loading)
              const SliverFillRemaining(
                hasScrollBody: false,
                child: Center(child: CircularProgressIndicator()),
              )
            else if (_error != null)
              SliverFillRemaining(
                hasScrollBody: false,
                child: Center(
                  child: Padding(
                    padding: const EdgeInsets.all(24),
                    child: Column(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        Text(_error!, textAlign: TextAlign.center),
                        const SizedBox(height: 12),
                        ElevatedButton(
                          onPressed: _loadCatalog,
                          child: const Text('Retry'),
                        ),
                      ],
                    ),
                  ),
                ),
              )
            else if (_courses.isEmpty)
              const SliverFillRemaining(
                hasScrollBody: false,
                child: Center(
                  child: Text('No courses match your filters.'),
                ),
              )
            else
              SliverPadding(
                padding: const EdgeInsets.fromLTRB(16, 4, 16, 96),
                sliver: SliverList.separated(
                  itemCount: _courses.length,
                  separatorBuilder: (_, __) => const SizedBox(height: 14),
                  itemBuilder: (context, index) {
                    final course = _courses[index];
                    final isEnrolled = course.isEnrolled || state.isCourseEnrolled(course.id);
                    final isInCart = state.isCourseInCart(course.id);

                    return CourseCard(
                      course: course,
                      isEnrolled: isEnrolled,
                      isInCart: isInCart,
                      onTap: () {
                        Navigator.of(context).push(
                          MaterialPageRoute<void>(
                            builder: (_) => CourseDetailScreen(courseSlug: course.id),
                          ),
                        );
                      },
                      onActionTap: () {
                        if (isEnrolled) {
                          Navigator.of(context).push(
                            MaterialPageRoute<void>(
                              builder: (_) => CoursePlayerScreen(courseSlug: course.id),
                            ),
                          );
                          return;
                        }
                        if (isInCart) {
                          Navigator.of(context).push(
                            MaterialPageRoute<void>(
                              builder: (_) => const CheckoutScreen(),
                            ),
                          );
                          return;
                        }
                        state.addCourseToCart(course);
                        ScaffoldMessenger.of(context).showSnackBar(
                          SnackBar(
                            content: Text('Added "${course.title}" to checkout bag'),
                          ),
                        );
                      },
                    );
                  },
                ),
              ),
          ],
        ),
      ),
    );
  }
}
