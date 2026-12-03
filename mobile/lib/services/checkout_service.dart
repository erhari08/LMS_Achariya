import '../core/network/api_client.dart';
import '../models/course.dart';
import '../models/order.dart';

class CheckoutSummaryData {
  const CheckoutSummaryData({
    required this.subtotal,
    required this.discount,
    required this.total,
    required this.freeUnlock,
    required this.courses,
    required this.alreadyEnrolledCourseIds,
    this.bundleTitle,
    this.bundleId,
  });

  final double subtotal;
  final double discount;
  final double total;
  final bool freeUnlock;
  final List<CourseModel> courses;
  final List<String> alreadyEnrolledCourseIds;
  final String? bundleTitle;
  final int? bundleId;

  factory CheckoutSummaryData.fromJson(Map<String, dynamic> json) {
    final rawCourses = json['courses'] as List<dynamic>? ?? const <dynamic>[];
    final rawEnrolled =
        json['already_enrolled_course_ids'] as List<dynamic>? ?? const <dynamic>[];
    final bundleMap = json['bundle'] as Map<String, dynamic>?;

    return CheckoutSummaryData(
      subtotal: (json['subtotal'] as num?)?.toDouble() ?? 0.0,
      discount: (json['discount'] as num?)?.toDouble() ?? 0.0,
      total: (json['total'] as num?)?.toDouble() ?? 0.0,
      freeUnlock: json['free_unlock'] as bool? ?? false,
      courses: rawCourses
          .whereType<Map<String, dynamic>>()
          .map(CourseModel.fromJson)
          .toList(),
      alreadyEnrolledCourseIds: rawEnrolled.map((e) => e.toString()).toList(),
      bundleTitle: bundleMap?['title'] as String?,
      bundleId: (bundleMap?['id'] as num?)?.toInt(),
    );
  }
}

class CheckoutOutcome {
  const CheckoutOutcome({
    required this.message,
    required this.order,
  });

  final String message;
  final OrderModel order;
}

class CheckoutService {
  CheckoutService(this._client);

  final ApiClient _client;

  Future<CouponPreviewModel> validateCoupon(
    String code, {
    List<String> courseIds = const <String>[],
  }) async {
    final json = await _client.post('/coupons/validate', body: <String, dynamic>{
      'code': code.trim(),
      'course_ids': courseIds,
    });
    return CouponPreviewModel.fromJson(json);
  }

  Future<CheckoutOutcome> redeemFreeCoupon(
    String couponCode, {
    String? courseId,
  }) async {
    final body = <String, dynamic>{
      'coupon_code': couponCode.trim(),
    };
    if (courseId != null && courseId.trim().isNotEmpty) {
      body['course_id'] = courseId.trim();
    }

    final json = await _client.post('/coupons/redeem', body: body);
    return CheckoutOutcome(
      message: json['message'] as String? ?? 'Coupon redeemed!',
      order: OrderModel.fromJson(
        json['order'] as Map<String, dynamic>? ?? const <String, dynamic>{},
      ),
    );
  }

  Future<CheckoutSummaryData> fetchSummary({
    List<String> courseIds = const <String>[],
    int? bundleId,
    String? couponCode,
  }) async {
    final body = _buildSelectionBody(
      courseIds: courseIds,
      bundleId: bundleId,
      couponCode: couponCode,
    );
    final json = await _client.post('/checkout/summary', body: body);
    return CheckoutSummaryData.fromJson(json);
  }

  Future<CheckoutOutcome> processCheckout({
    List<String> courseIds = const <String>[],
    int? bundleId,
    required String paymentMethod,
    String? couponCode,
    Map<String, String> paymentPayload = const <String, String>{},
  }) async {
    final body = <String, dynamic>{
      ..._buildSelectionBody(
        courseIds: courseIds,
        bundleId: bundleId,
        couponCode: couponCode,
      ),
      'payment_method': paymentMethod,
      ...paymentPayload,
    };

    final json = await _client.post('/checkout', body: body);
    return CheckoutOutcome(
      message: json['message'] as String? ?? 'Enrollment confirmed!',
      order: OrderModel.fromJson(
        json['order'] as Map<String, dynamic>? ?? const <String, dynamic>{},
      ),
    );
  }

  Future<RazorpayOrderPayload> createRazorpayOrder({
    List<String> courseIds = const <String>[],
    int? bundleId,
    String? couponCode,
  }) async {
    final body = _buildSelectionBody(
      courseIds: courseIds,
      bundleId: bundleId,
      couponCode: couponCode,
    );
    final json = await _client.post('/razorpay/order', body: body);
    return RazorpayOrderPayload.fromJson(json);
  }

  Future<CheckoutOutcome> verifyRazorpayPayment({
    required String razorpayOrderId,
    required String razorpayPaymentId,
    required String razorpaySignature,
    List<String> courseIds = const <String>[],
    int? bundleId,
    String? couponCode,
  }) async {
    final body = <String, dynamic>{
      ..._buildSelectionBody(
        courseIds: courseIds,
        bundleId: bundleId,
        couponCode: couponCode,
      ),
      'razorpay_order_id': razorpayOrderId,
      'razorpay_payment_id': razorpayPaymentId,
      'razorpay_signature': razorpaySignature,
    };

    final json = await _client.post('/razorpay/verify', body: body);
    return CheckoutOutcome(
      message: json['message'] as String? ?? 'Payment verified and enrolled!',
      order: OrderModel.fromJson(
        json['order'] as Map<String, dynamic>? ?? const <String, dynamic>{},
      ),
    );
  }

  Map<String, dynamic> _buildSelectionBody({
    List<String> courseIds = const <String>[],
    int? bundleId,
    String? couponCode,
  }) {
    final body = <String, dynamic>{};
    if (bundleId != null) {
      body['bundle_id'] = bundleId;
    } else {
      body['course_ids'] = courseIds;
    }
    if (couponCode != null && couponCode.trim().isNotEmpty) {
      body['coupon_code'] = couponCode.trim();
    }
    return body;
  }
}
