import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:razorpay_flutter/razorpay_flutter.dart';

import '../../core/network/api_exception.dart';
import '../../core/theme/app_theme.dart';
import '../../services/checkout_service.dart';
import '../../state/app_scope.dart';
import '../auth/login_screen.dart';

class CheckoutScreen extends StatefulWidget {
  const CheckoutScreen({
    super.key,
    this.initialCouponCode,
  });

  final String? initialCouponCode;

  @override
  State<CheckoutScreen> createState() => _CheckoutScreenState();
}

class _CheckoutScreenState extends State<CheckoutScreen> {
  final _couponController = TextEditingController();
  final _cardHolderController = TextEditingController();
  final _cardNumberController = TextEditingController();
  final _cardExpiryController = TextEditingController();
  final _cardCvvController = TextEditingController();
  final _upiController = TextEditingController();
  final _bankController = TextEditingController(text: 'HDFC Bank');
  final _walletController = TextEditingController(text: 'Paytm Wallet');

  late final Razorpay _razorpay;

  bool _initialized = false;
  bool _loadingSummary = false;
  bool _submitting = false;
  String _paymentMethod = 'razorpay';
  String? _appliedCouponCode;
  String? _couponMessage;
  bool _couponValid = false;
  String? _errorMessage;
  CheckoutSummaryData? _summary;

  @override
  void initState() {
    super.initState();
    if (widget.initialCouponCode != null && widget.initialCouponCode!.trim().isNotEmpty) {
      _couponController.text = widget.initialCouponCode!.trim().toUpperCase();
      _appliedCouponCode = _couponController.text;
    }

    _razorpay = Razorpay();
    _razorpay.on(Razorpay.EVENT_PAYMENT_SUCCESS, _handleRazorpaySuccess);
    _razorpay.on(Razorpay.EVENT_PAYMENT_ERROR, _handleRazorpayError);
    _razorpay.on(Razorpay.EVENT_EXTERNAL_WALLET, _handleExternalWallet);
  }

  @override
  void didChangeDependencies() {
    super.didChangeDependencies();
    if (!_initialized) {
      _initialized = true;
      _loadSummary();
    }
  }

  @override
  void dispose() {
    _razorpay.clear();
    _couponController.dispose();
    _cardHolderController.dispose();
    _cardNumberController.dispose();
    _cardExpiryController.dispose();
    _cardCvvController.dispose();
    _upiController.dispose();
    _bankController.dispose();
    _walletController.dispose();
    super.dispose();
  }

  Future<void> _loadSummary() async {
    final state = AppScope.of(context);
    if (!state.isAuthenticated || !state.hasCartItems) {
      return;
    }

    setState(() {
      _loadingSummary = true;
      _errorMessage = null;
    });

    try {
      final summary = await state.checkoutService.fetchSummary(
        courseIds: state.cartCourses.map((c) => c.id).toList(),
        bundleId: state.cartBundle?.id,
        couponCode: _appliedCouponCode,
      );
      if (mounted) {
        setState(() {
          _summary = summary;
        });
      }
    } on ApiException catch (error) {
      if (mounted) {
        setState(() {
          _errorMessage = error.displayMessage;
          if (error.errors.containsKey('coupon_code')) {
            _appliedCouponCode = null;
            _couponValid = false;
            _couponMessage = error.displayMessage;
          }
        });
      }
    } finally {
      if (mounted) {
        setState(() => _loadingSummary = false);
      }
    }
  }

  Future<void> _applyCoupon() async {
    final state = AppScope.of(context);
    final code = _couponController.text.trim().toUpperCase();
    if (code.isEmpty) {
      setState(() {
        _appliedCouponCode = null;
        _couponMessage = null;
        _couponValid = false;
      });
      await _loadSummary();
      return;
    }

    final targetIds = state.cartBundle != null
        ? state.cartBundle!.courseIds
        : state.cartCourses.map((c) => c.id).toList();

    setState(() {
      _loadingSummary = true;
      _errorMessage = null;
    });

    try {
      final preview = await state.checkoutService.validateCoupon(
        code,
        courseIds: targetIds,
      );
      if (mounted) {
        setState(() {
          _appliedCouponCode = preview.code ?? code;
          _couponValid = preview.valid;
          _couponMessage = preview.message;
        });
      }
      await _loadSummary();
    } on ApiException catch (error) {
      if (mounted) {
        setState(() {
          _appliedCouponCode = null;
          _couponValid = false;
          _couponMessage = error.displayMessage;
          _loadingSummary = false;
        });
      }
    }
  }

  Future<void> _submitCheckout() async {
    final state = AppScope.of(context);
    if (!state.isAuthenticated || !state.hasCartItems) {
      return;
    }

    final isFree = _summary?.freeUnlock ?? false;
    if (!isFree && _paymentMethod == 'razorpay') {
      await _startRazorpayCheckout();
      return;
    }

    setState(() {
      _submitting = true;
      _errorMessage = null;
    });

    try {
      final paymentPayload = <String, String>{};
      final effectiveMethod = isFree ? 'coupon_free' : _paymentMethod;

      if (!isFree) {
        switch (_paymentMethod) {
          case 'card':
            paymentPayload.addAll({
              'card_holder': _cardHolderController.text.trim(),
              'card_number': _cardNumberController.text.trim(),
              'card_expiry': _cardExpiryController.text.trim(),
              'card_cvv': _cardCvvController.text.trim(),
            });
            break;
          case 'upi':
            paymentPayload['upi_id'] = _upiController.text.trim();
            break;
          case 'netbanking':
            paymentPayload['bank_name'] = _bankController.text.trim();
            break;
          case 'wallet':
            paymentPayload['wallet_provider'] = _walletController.text.trim();
            break;
        }
      }

      final outcome = await state.checkoutService.processCheckout(
        courseIds: state.cartCourses.map((c) => c.id).toList(),
        bundleId: state.cartBundle?.id,
        paymentMethod: effectiveMethod,
        couponCode: _appliedCouponCode,
        paymentPayload: paymentPayload,
      );

      await _onCheckoutComplete(outcome);
    } on ApiException catch (error) {
      if (mounted) {
        setState(() => _errorMessage = error.displayMessage);
      }
    } finally {
      if (mounted) {
        setState(() => _submitting = false);
      }
    }
  }

  Future<void> _startRazorpayCheckout() async {
    final state = AppScope.of(context);
    setState(() {
      _submitting = true;
      _errorMessage = null;
    });

    try {
      final payload = await state.checkoutService.createRazorpayOrder(
        courseIds: state.cartCourses.map((c) => c.id).toList(),
        bundleId: state.cartBundle?.id,
        couponCode: _appliedCouponCode,
      );

      if (payload.freeUnlock) {
        final outcome = await state.checkoutService.processCheckout(
          courseIds: state.cartCourses.map((c) => c.id).toList(),
          bundleId: state.cartBundle?.id,
          paymentMethod: 'coupon_free',
          couponCode: _appliedCouponCode,
        );
        await _onCheckoutComplete(outcome);
        return;
      }

      if (!payload.configured || payload.orderId == null || payload.keyId == null) {
        setState(() {
          _errorMessage = payload.message ?? 'Razorpay is not configured. Please pick UPI or Card.';
          _submitting = false;
        });
        return;
      }

      final options = <String, dynamic>{
        'key': payload.keyId,
        'amount': payload.amount,
        'name': payload.name ?? 'Acharya LMS',
        'order_id': payload.orderId,
        'description': payload.description ?? 'Course Enrollment',
        'prefill': payload.prefill,
      };

      _razorpay.open(options);
    } on MissingPluginException {
      if (mounted) {
        setState(() {
          _errorMessage = 'Razorpay native checkout is available on Android/iOS devices. '
              'Use Card, UPI, NetBanking, or Wallet here.';
          _submitting = false;
        });
      }
    } on PlatformException catch (error) {
      if (mounted) {
        setState(() {
          _errorMessage = error.message ?? 'Unable to open Razorpay checkout.';
          _submitting = false;
        });
      }
    } on ApiException catch (error) {
      if (mounted) {
        setState(() {
          _errorMessage = error.displayMessage;
          _submitting = false;
        });
      }
    }
  }

  Future<void> _handleRazorpaySuccess(PaymentSuccessResponse response) async {
    final state = AppScope.of(context);
    try {
      final outcome = await state.checkoutService.verifyRazorpayPayment(
        razorpayOrderId: response.orderId ?? '',
        razorpayPaymentId: response.paymentId ?? '',
        razorpaySignature: response.signature ?? '',
        courseIds: state.cartCourses.map((c) => c.id).toList(),
        bundleId: state.cartBundle?.id,
        couponCode: _appliedCouponCode,
      );
      await _onCheckoutComplete(outcome);
    } on ApiException catch (error) {
      if (mounted) {
        setState(() => _errorMessage = error.displayMessage);
      }
    } finally {
      if (mounted) {
        setState(() => _submitting = false);
      }
    }
  }

  void _handleRazorpayError(PaymentFailureResponse response) {
    if (mounted) {
      setState(() {
        _submitting = false;
        _errorMessage = response.message ?? 'Razorpay payment was cancelled.';
      });
    }
  }

  void _handleExternalWallet(ExternalWalletResponse response) {
    if (mounted) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text('Selected external wallet: ${response.walletName ?? ''}')),
      );
    }
  }

  Future<void> _onCheckoutComplete(CheckoutOutcome outcome) async {
    final state = AppScope.of(context);
    state.clearCart();
    await state.refreshUser();

    if (!mounted) {
      return;
    }

    await showDialog<void>(
      context: context,
      barrierDismissible: false,
      builder: (dialogContext) => AlertDialog(
        title: const Text('Enrollment Confirmed!'),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(outcome.message),
            const SizedBox(height: 10),
            Text(
              'Order: ${outcome.order.orderNumber}',
              style: const TextStyle(fontWeight: FontWeight.w800),
            ),
            Text(
              'Total: ${outcome.order.totalAmount <= 0 ? 'FREE' : '\$${outcome.order.totalAmount.toStringAsFixed(2)}'}',
            ),
          ],
        ),
        actions: [
          ElevatedButton(
            onPressed: () => Navigator.of(dialogContext).pop(),
            child: const Text('Continue'),
          ),
        ],
      ),
    );

    if (mounted) {
      Navigator.of(context).popUntil((route) => route.isFirst);
    }
  }

  @override
  Widget build(BuildContext context) {
    final state = AppScope.of(context);
    final bundle = state.cartBundle;
    final courses = state.cartCourses;

    double fallbackSubtotal = 0;
    if (bundle != null) {
      fallbackSubtotal = bundle.bundlePrice;
    } else {
      for (final course in courses) {
        fallbackSubtotal += course.price;
      }
    }

    final subtotal = _summary?.subtotal ?? fallbackSubtotal;
    final discount = _summary?.discount ?? 0.0;
    final total = _summary?.total ?? subtotal;
    final isFree = _summary?.freeUnlock ?? (total <= 0 && state.hasCartItems);

    return Scaffold(
      appBar: AppBar(title: const Text('Checkout')),
      body: !state.hasCartItems
          ? Center(
              child: Padding(
                padding: const EdgeInsets.all(24),
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    const Icon(Icons.shopping_bag_outlined, size: 54, color: AppTheme.slate600),
                    const SizedBox(height: 12),
                    const Text(
                      'Your checkout bag is empty',
                      style: TextStyle(fontSize: 18, fontWeight: FontWeight.w800),
                    ),
                    const SizedBox(height: 8),
                    const Text(
                      'Browse courses or bundles in Explore and add them to enroll.',
                      textAlign: TextAlign.center,
                      style: TextStyle(color: AppTheme.slate600),
                    ),
                    const SizedBox(height: 16),
                    ElevatedButton(
                      onPressed: () => Navigator.of(context).pop(),
                      child: const Text('Browse Courses'),
                    ),
                  ],
                ),
              ),
            )
          : ListView(
              padding: const EdgeInsets.all(16),
              children: [
                Card(
                  child: Padding(
                    padding: const EdgeInsets.all(16),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Row(
                          children: [
                            Text(
                              bundle != null ? 'Selected Bundle' : 'Selected Courses (${courses.length})',
                              style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w900),
                            ),
                            const Spacer(),
                            TextButton(
                              onPressed: state.clearCart,
                              child: const Text('Clear'),
                            ),
                          ],
                        ),
                        const SizedBox(height: 6),
                        if (bundle != null) ...[
                          Text(
                            bundle.title,
                            style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 15),
                          ),
                          const SizedBox(height: 4),
                          ...bundle.courses.map((c) => Text(
                                '• ${c.title}',
                                style: const TextStyle(fontSize: 12, color: AppTheme.slate600),
                              )),
                        ] else
                          ...courses.map((course) => ListTile(
                                contentPadding: EdgeInsets.zero,
                                title: Text(
                                  course.title,
                                  style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w700),
                                ),
                                subtitle: Text('\$${course.price.toStringAsFixed(0)}'),
                                trailing: IconButton(
                                  icon: const Icon(Icons.close_rounded),
                                  onPressed: () {
                                    state.removeCourseFromCart(course.id);
                                    _loadSummary();
                                  },
                                ),
                              )),
                      ],
                    ),
                  ),
                ),
                const SizedBox(height: 14),
                if (!state.isAuthenticated)
                  Card(
                    color: const Color(0xFFFFFBEB),
                    child: Padding(
                      padding: const EdgeInsets.all(16),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          const Text(
                            'Step 1: Sign in to enroll',
                            style: TextStyle(fontWeight: FontWeight.w900, fontSize: 15),
                          ),
                          const SizedBox(height: 4),
                          const Text(
                            'Sign in or create a free student account so courses unlock inside your profile.',
                            style: TextStyle(fontSize: 13, color: AppTheme.slate600),
                          ),
                          const SizedBox(height: 12),
                          ElevatedButton(
                            onPressed: () async {
                              final signedIn = await Navigator.of(context).push<bool>(
                                MaterialPageRoute<bool>(
                                  builder: (_) => const LoginScreen(popOnSuccess: true),
                                ),
                              );
                              if (signedIn == true && mounted) {
                                _loadSummary();
                              }
                            },
                            child: const Text('Sign In / Create Account'),
                          ),
                        ],
                      ),
                    ),
                  )
                else ...[
                  Card(
                    child: Padding(
                      padding: const EdgeInsets.all(16),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          const Text(
                            'Promo / Scholarship Coupon',
                            style: TextStyle(fontSize: 15, fontWeight: FontWeight.w900),
                          ),
                          const SizedBox(height: 10),
                          Row(
                            children: [
                              Expanded(
                                child: TextField(
                                  controller: _couponController,
                                  textCapitalization: TextCapitalization.characters,
                                  decoration: const InputDecoration(
                                    hintText: 'LEARN20 or SAVE10',
                                    isDense: true,
                                  ),
                                ),
                              ),
                              const SizedBox(width: 10),
                              ElevatedButton(
                                onPressed: _loadingSummary ? null : _applyCoupon,
                                style: ElevatedButton.styleFrom(
                                  backgroundColor: AppTheme.brand950,
                                ),
                                child: const Text('Apply'),
                              ),
                            ],
                          ),
                          if (_couponMessage != null) ...[
                            const SizedBox(height: 8),
                            Text(
                              _couponMessage!,
                              style: TextStyle(
                                fontSize: 12,
                                fontWeight: FontWeight.w700,
                                color: _couponValid ? AppTheme.emerald600 : const Color(0xFFDC2626),
                              ),
                            ),
                          ],
                        ],
                      ),
                    ),
                  ),
                  const SizedBox(height: 14),
                  if (!isFree)
                    Card(
                      child: Padding(
                        padding: const EdgeInsets.all(16),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            const Text(
                              'Payment Method',
                              style: TextStyle(fontSize: 15, fontWeight: FontWeight.w900),
                            ),
                            const SizedBox(height: 10),
                            Wrap(
                              spacing: 8,
                              runSpacing: 8,
                              children: [
                                _MethodChip(
                                  label: 'Razorpay',
                                  value: 'razorpay',
                                  groupValue: _paymentMethod,
                                  onSelected: (v) => setState(() => _paymentMethod = v),
                                ),
                                _MethodChip(
                                  label: 'UPI',
                                  value: 'upi',
                                  groupValue: _paymentMethod,
                                  onSelected: (v) => setState(() => _paymentMethod = v),
                                ),
                                _MethodChip(
                                  label: 'Card',
                                  value: 'card',
                                  groupValue: _paymentMethod,
                                  onSelected: (v) => setState(() => _paymentMethod = v),
                                ),
                                _MethodChip(
                                  label: 'NetBanking',
                                  value: 'netbanking',
                                  groupValue: _paymentMethod,
                                  onSelected: (v) => setState(() => _paymentMethod = v),
                                ),
                                _MethodChip(
                                  label: 'Wallet',
                                  value: 'wallet',
                                  groupValue: _paymentMethod,
                                  onSelected: (v) => setState(() => _paymentMethod = v),
                                ),
                              ],
                            ),
                            const SizedBox(height: 14),
                            if (_paymentMethod == 'razorpay')
                              const Text(
                                'Pay securely via Razorpay Checkout (UPI, Cards, NetBanking, Wallets).',
                                style: TextStyle(fontSize: 12, color: AppTheme.slate600),
                              )
                            else if (_paymentMethod == 'upi')
                              TextField(
                                controller: _upiController,
                                decoration: const InputDecoration(
                                  labelText: 'UPI ID',
                                  hintText: 'student@okaxis',
                                ),
                              )
                            else if (_paymentMethod == 'card') ...[
                              TextField(
                                controller: _cardHolderController,
                                decoration: const InputDecoration(labelText: 'Cardholder Name'),
                              ),
                              const SizedBox(height: 10),
                              TextField(
                                controller: _cardNumberController,
                                keyboardType: TextInputType.number,
                                decoration: const InputDecoration(labelText: 'Card Number'),
                              ),
                              const SizedBox(height: 10),
                              Row(
                                children: [
                                  Expanded(
                                    child: TextField(
                                      controller: _cardExpiryController,
                                      decoration: const InputDecoration(
                                        labelText: 'Expiry',
                                        hintText: 'MM/YY',
                                      ),
                                    ),
                                  ),
                                  const SizedBox(width: 10),
                                  Expanded(
                                    child: TextField(
                                      controller: _cardCvvController,
                                      keyboardType: TextInputType.number,
                                      obscureText: true,
                                      decoration: const InputDecoration(labelText: 'CVV'),
                                    ),
                                  ),
                                ],
                              ),
                            ] else if (_paymentMethod == 'netbanking')
                              TextField(
                                controller: _bankController,
                                decoration: const InputDecoration(labelText: 'Bank Name'),
                              )
                            else if (_paymentMethod == 'wallet')
                              TextField(
                                controller: _walletController,
                                decoration: const InputDecoration(labelText: 'Wallet Provider'),
                              ),
                          ],
                        ),
                      ),
                    ),
                  const SizedBox(height: 14),
                  if (_errorMessage != null)
                    Container(
                      margin: const EdgeInsets.only(bottom: 12),
                      padding: const EdgeInsets.all(14),
                      decoration: BoxDecoration(
                        color: const Color(0xFFFEF2F2),
                        borderRadius: BorderRadius.circular(14),
                        border: Border.all(color: const Color(0xFFFECACA)),
                      ),
                      child: Text(
                        _errorMessage!,
                        style: const TextStyle(
                          color: Color(0xFF991B1B),
                          fontWeight: FontWeight.w600,
                        ),
                      ),
                    ),
                  Card(
                    child: Padding(
                      padding: const EdgeInsets.all(16),
                      child: Column(
                        children: [
                          _SummaryRow(label: 'Subtotal', value: '\$${subtotal.toStringAsFixed(2)}'),
                          if (discount > 0) ...[
                            const SizedBox(height: 6),
                            _SummaryRow(
                              label: 'Coupon Discount',
                              value: '-\$${discount.toStringAsFixed(2)}',
                              valueColor: AppTheme.emerald600,
                            ),
                          ],
                          const Divider(height: 22),
                          _SummaryRow(
                            label: 'Total',
                            value: isFree ? 'FREE (\$0.00)' : '\$${total.toStringAsFixed(2)}',
                            bold: true,
                          ),
                          const SizedBox(height: 16),
                          SizedBox(
                            width: double.infinity,
                            child: ElevatedButton(
                              onPressed: (_submitting || _loadingSummary) ? null : _submitCheckout,
                              child: _submitting
                                  ? const SizedBox(
                                      height: 20,
                                      width: 20,
                                      child: CircularProgressIndicator(
                                        strokeWidth: 2.2,
                                        color: Colors.white,
                                      ),
                                    )
                                  : Text(
                                      isFree
                                          ? 'Complete Free Enrollment'
                                          : 'Pay \$${total.toStringAsFixed(2)} & Enroll',
                                    ),
                            ),
                          ),
                        ],
                      ),
                    ),
                  ),
                ],
              ],
            ),
    );
  }
}

class _MethodChip extends StatelessWidget {
  const _MethodChip({
    required this.label,
    required this.value,
    required this.groupValue,
    required this.onSelected,
  });

  final String label;
  final String value;
  final String groupValue;
  final ValueChanged<String> onSelected;

  @override
  Widget build(BuildContext context) {
    final selected = value == groupValue;
    return ChoiceChip(
      label: Text(label),
      selected: selected,
      onSelected: (_) => onSelected(value),
    );
  }
}

class _SummaryRow extends StatelessWidget {
  const _SummaryRow({
    required this.label,
    required this.value,
    this.bold = false,
    this.valueColor,
  });

  final String label;
  final String value;
  final bool bold;
  final Color? valueColor;

  @override
  Widget build(BuildContext context) {
    final style = TextStyle(
      fontSize: bold ? 17 : 14,
      fontWeight: bold ? FontWeight.w900 : FontWeight.w600,
      color: valueColor ?? AppTheme.slate900,
    );
    return Row(
      children: [
        Text(label, style: style),
        const Spacer(),
        Text(value, style: style),
      ],
    );
  }
}
