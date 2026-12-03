class OrderCourseSummary {
  const OrderCourseSummary({
    required this.id,
    required this.title,
    required this.categoryLabel,
    required this.instructor,
  });

  final String id;
  final String title;
  final String categoryLabel;
  final String instructor;

  factory OrderCourseSummary.fromJson(Map<String, dynamic> json) {
    return OrderCourseSummary(
      id: json['id'] as String? ?? '',
      title: json['title'] as String? ?? '',
      categoryLabel: json['category_label'] as String? ?? '',
      instructor: json['instructor'] as String? ?? '',
    );
  }
}

class OrderModel {
  const OrderModel({
    required this.id,
    required this.orderNumber,
    this.buyerName,
    this.buyerEmail,
    this.couponCode,
    this.bundleId,
    this.redeemCode,
    required this.paymentMethod,
    required this.paymentMethodLabel,
    required this.paymentStatus,
    this.paymentReference,
    required this.subtotal,
    required this.discountAmount,
    required this.totalAmount,
    required this.currency,
    required this.courseIds,
    this.courses = const <OrderCourseSummary>[],
    this.paidAt,
  });

  final int id;
  final String orderNumber;
  final String? buyerName;
  final String? buyerEmail;
  final String? couponCode;
  final int? bundleId;
  final String? redeemCode;
  final String paymentMethod;
  final String paymentMethodLabel;
  final String paymentStatus;
  final String? paymentReference;
  final double subtotal;
  final double discountAmount;
  final double totalAmount;
  final String currency;
  final List<String> courseIds;
  final List<OrderCourseSummary> courses;
  final DateTime? paidAt;

  factory OrderModel.fromJson(Map<String, dynamic> json) {
    final rawIds = json['course_ids'] as List<dynamic>? ?? const <dynamic>[];
    final rawCourses = json['courses'] as List<dynamic>? ?? const <dynamic>[];
    final paidAtStr = json['paid_at'] as String?;

    return OrderModel(
      id: (json['id'] as num?)?.toInt() ?? 0,
      orderNumber: json['order_number'] as String? ?? '',
      buyerName: json['buyer_name'] as String?,
      buyerEmail: json['buyer_email'] as String?,
      couponCode: json['coupon_code'] as String?,
      bundleId: (json['bundle_id'] as num?)?.toInt(),
      redeemCode: json['redeem_code'] as String?,
      paymentMethod: json['payment_method'] as String? ?? '',
      paymentMethodLabel: json['payment_method_label'] as String? ?? '',
      paymentStatus: json['payment_status'] as String? ?? 'paid',
      paymentReference: json['payment_reference'] as String?,
      subtotal: (json['subtotal'] as num?)?.toDouble() ?? 0.0,
      discountAmount: (json['discount_amount'] as num?)?.toDouble() ?? 0.0,
      totalAmount: (json['total_amount'] as num?)?.toDouble() ?? 0.0,
      currency: json['currency'] as String? ?? 'USD',
      courseIds: rawIds.map((e) => e.toString()).toList(),
      courses: rawCourses
          .whereType<Map<String, dynamic>>()
          .map(OrderCourseSummary.fromJson)
          .toList(),
      paidAt: paidAtStr != null ? DateTime.tryParse(paidAtStr) : null,
    );
  }
}

class CouponPreviewModel {
  const CouponPreviewModel({
    required this.valid,
    required this.message,
    this.code,
    this.type,
    this.benefitLabel,
    this.targetCourseId,
    this.targetCourseTitle,
    required this.subtotal,
    required this.discount,
    required this.total,
    required this.freeUnlock,
  });

  final bool valid;
  final String message;
  final String? code;
  final String? type;
  final String? benefitLabel;
  final String? targetCourseId;
  final String? targetCourseTitle;
  final double subtotal;
  final double discount;
  final double total;
  final bool freeUnlock;

  factory CouponPreviewModel.fromJson(Map<String, dynamic> json) {
    return CouponPreviewModel(
      valid: json['valid'] as bool? ?? false,
      message: json['message'] as String? ?? '',
      code: json['code'] as String?,
      type: json['type'] as String?,
      benefitLabel: json['benefit_label'] as String?,
      targetCourseId: json['target_course_id'] as String?,
      targetCourseTitle: json['target_course_title'] as String?,
      subtotal: (json['subtotal'] as num?)?.toDouble() ?? 0.0,
      discount: (json['discount'] as num?)?.toDouble() ?? 0.0,
      total: (json['total'] as num?)?.toDouble() ?? 0.0,
      freeUnlock: json['free_unlock'] as bool? ?? false,
    );
  }
}

class RazorpayOrderPayload {
  const RazorpayOrderPayload({
    required this.configured,
    required this.freeUnlock,
    this.message,
    this.keyId,
    this.orderId,
    this.amount,
    this.currency,
    this.name,
    this.description,
    this.prefill = const <String, dynamic>{},
  });

  final bool configured;
  final bool freeUnlock;
  final String? message;
  final String? keyId;
  final String? orderId;
  final int? amount;
  final String? currency;
  final String? name;
  final String? description;
  final Map<String, dynamic> prefill;

  factory RazorpayOrderPayload.fromJson(Map<String, dynamic> json) {
    return RazorpayOrderPayload(
      configured: json['configured'] as bool? ?? true,
      freeUnlock: json['free_unlock'] as bool? ?? false,
      message: json['message'] as String?,
      keyId: json['key_id'] as String?,
      orderId: json['order_id'] as String?,
      amount: (json['amount'] as num?)?.toInt(),
      currency: json['currency'] as String?,
      name: json['name'] as String?,
      description: json['description'] as String?,
      prefill: json['prefill'] as Map<String, dynamic>? ?? const <String, dynamic>{},
    );
  }
}
