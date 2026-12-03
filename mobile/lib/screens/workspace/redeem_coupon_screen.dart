import 'package:flutter/material.dart';

import '../../core/network/api_exception.dart';
import '../../core/theme/app_theme.dart';
import '../../models/course.dart';
import '../../state/app_scope.dart';
import '../checkout/checkout_screen.dart';

class RedeemCouponScreen extends StatefulWidget {
  const RedeemCouponScreen({super.key});

  @override
  State<RedeemCouponScreen> createState() => _RedeemCouponScreenState();
}

class _RedeemCouponScreenState extends State<RedeemCouponScreen> {
  final _codeController = TextEditingController();
  bool _loadingCourses = true;
  bool _submitting = false;
  bool _initialized = false;
  String? _selectedCourseId;
  String? _error;
  List<CourseModel> _courses = const <CourseModel>[];

  @override
  void didChangeDependencies() {
    super.didChangeDependencies();
    if (!_initialized) {
      _initialized = true;
      _loadCourses();
    }
  }

  @override
  void dispose() {
    _codeController.dispose();
    super.dispose();
  }

  Future<void> _loadCourses() async {
    try {
      final courses = await AppScope.of(context).catalogService.fetchCourses();
      if (mounted) {
        setState(() {
          _courses = courses;
          if (_courses.isNotEmpty) {
            _selectedCourseId = _courses.first.id;
          }
        });
      }
    } finally {
      if (mounted) {
        setState(() => _loadingCourses = false);
      }
    }
  }

  Future<void> _redeem() async {
    final code = _codeController.text.trim();
    if (code.isEmpty) {
      setState(() => _error = 'Please enter a coupon or voucher code.');
      return;
    }

    final state = AppScope.of(context);
    setState(() {
      _submitting = true;
      _error = null;
    });

    try {
      final outcome = await state.checkoutService.redeemFreeCoupon(
        code,
        courseId: _selectedCourseId,
      );
      await state.refreshUser();
      if (!mounted) {
        return;
      }
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(outcome.message)),
      );
      Navigator.of(context).pop(true);
    } on ApiException catch (error) {
      if (!mounted) {
        return;
      }

      if (error.data?['requires_payment'] == true) {
        final couponInfo = error.data?['coupon'] as Map<String, dynamic>?;
        final targetId = couponInfo?['target_course_id'] as String? ?? _selectedCourseId;
        CourseModel? targetCourse;
        for (final course in _courses) {
          if (course.id == targetId) {
            targetCourse = course;
            break;
          }
        }
        if (targetCourse != null) {
          state.addCourseToCart(targetCourse);
        }
        Navigator.of(context).pushReplacement(
          MaterialPageRoute<void>(
            builder: (_) => CheckoutScreen(initialCouponCode: code),
          ),
        );
        return;
      }

      setState(() => _error = error.displayMessage);
    } finally {
      if (mounted) {
        setState(() => _submitting = false);
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('Redeem Course Coupon')),
      body: ListView(
        padding: const EdgeInsets.all(20),
        children: [
          const Text(
            'Have a scholarship or purchased voucher code?',
            style: TextStyle(fontSize: 18, fontWeight: FontWeight.w900),
          ),
          const SizedBox(height: 6),
          const Text(
            'Enter codes like FREEFULLSTACK, PHYSICS100, FREEALL, or a purchased ACH-... voucher code.',
            style: TextStyle(fontSize: 13, color: AppTheme.slate600),
          ),
          const SizedBox(height: 18),
          if (_error != null)
            Container(
              margin: const EdgeInsets.only(bottom: 14),
              padding: const EdgeInsets.all(14),
              decoration: BoxDecoration(
                color: const Color(0xFFFEF2F2),
                borderRadius: BorderRadius.circular(14),
                border: Border.all(color: const Color(0xFFFECACA)),
              ),
              child: Text(
                _error!,
                style: const TextStyle(color: Color(0xFF991B1B), fontWeight: FontWeight.w600),
              ),
            ),
          TextField(
            controller: _codeController,
            textCapitalization: TextCapitalization.characters,
            decoration: const InputDecoration(
              labelText: 'Coupon / Redeem Code',
              hintText: 'e.g. FREEFULLSTACK',
              prefixIcon: Icon(Icons.confirmation_number_outlined),
            ),
          ),
          const SizedBox(height: 14),
          if (!_loadingCourses && _courses.isNotEmpty)
            DropdownButtonFormField<String>(
              value: _selectedCourseId,
              isExpanded: true,
              decoration: const InputDecoration(
                labelText: 'Target Course (for global coupons like FREEALL)',
              ),
              items: _courses
                  .map((course) => DropdownMenuItem<String>(
                        value: course.id,
                        child: Text(course.title, overflow: TextOverflow.ellipsis),
                      ))
                  .toList(),
              onChanged: (value) => setState(() => _selectedCourseId = value),
            ),
          const SizedBox(height: 20),
          ElevatedButton(
            onPressed: _submitting ? null : _redeem,
            child: _submitting
                ? const SizedBox(
                    height: 20,
                    width: 20,
                    child: CircularProgressIndicator(strokeWidth: 2.2, color: Colors.white),
                  )
                : const Text('Redeem & Unlock Course'),
          ),
        ],
      ),
    );
  }
}
