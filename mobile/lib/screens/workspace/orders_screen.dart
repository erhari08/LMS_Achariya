import 'package:flutter/material.dart';

import '../../core/network/api_exception.dart';
import '../../core/theme/app_theme.dart';
import '../../models/order.dart';
import '../../state/app_scope.dart';
import '../auth/login_screen.dart';

class OrdersScreen extends StatefulWidget {
  const OrdersScreen({super.key});

  @override
  State<OrdersScreen> createState() => _OrdersScreenState();
}

class _OrdersScreenState extends State<OrdersScreen> {
  bool _loading = false;
  bool _wasAuthenticated = false;
  String? _error;
  List<OrderModel> _orders = const <OrderModel>[];

  @override
  void didChangeDependencies() {
    super.didChangeDependencies();
    final isAuth = AppScope.of(context).isAuthenticated;
    if (isAuth && !_wasAuthenticated) {
      _wasAuthenticated = true;
      _loadOrders();
    } else if (!isAuth && _wasAuthenticated) {
      _wasAuthenticated = false;
      setState(() {
        _orders = const <OrderModel>[];
        _error = null;
      });
    }
  }

  Future<void> _loadOrders() async {
    final state = AppScope.of(context);
    if (!state.isAuthenticated) {
      return;
    }

    setState(() {
      _loading = true;
      _error = null;
    });

    try {
      final list = await state.workspaceService.fetchOrders();
      if (mounted) {
        setState(() => _orders = list);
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
        title: const Text('Orders & Receipts', style: TextStyle(fontWeight: FontWeight.w900)),
      ),
      body: !state.isAuthenticated
          ? Center(
              child: Padding(
                padding: const EdgeInsets.all(24),
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    const Icon(Icons.receipt_long_rounded, size: 52, color: AppTheme.brand600),
                    const SizedBox(height: 14),
                    const Text(
                      'Sign in to view your payment receipts',
                      style: TextStyle(fontSize: 18, fontWeight: FontWeight.w800),
                      textAlign: TextAlign.center,
                    ),
                    const SizedBox(height: 16),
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
              onRefresh: _loadOrders,
              child: _loading && _orders.isEmpty
                  ? const Center(child: CircularProgressIndicator())
                  : _error != null
                      ? ListView(
                          padding: const EdgeInsets.all(24),
                          children: [
                            Text(_error!, textAlign: TextAlign.center),
                            const SizedBox(height: 12),
                            ElevatedButton(
                              onPressed: _loadOrders,
                              child: const Text('Retry'),
                            ),
                          ],
                        )
                      : _orders.isEmpty
                          ? ListView(
                              padding: const EdgeInsets.all(24),
                              children: const [
                                SizedBox(height: 60),
                                Icon(Icons.receipt_outlined, size: 52, color: AppTheme.slate600),
                                SizedBox(height: 12),
                                Text(
                                  'No orders or coupon redemptions yet',
                                  textAlign: TextAlign.center,
                                  style: TextStyle(fontSize: 17, fontWeight: FontWeight.w800),
                                ),
                              ],
                            )
                          : ListView.separated(
                              padding: const EdgeInsets.fromLTRB(16, 16, 16, 96),
                              itemCount: _orders.length,
                              separatorBuilder: (_, __) => const SizedBox(height: 12),
                              itemBuilder: (context, index) {
                                final order = _orders[index];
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
                                                order.orderNumber,
                                                style: const TextStyle(
                                                  fontWeight: FontWeight.w900,
                                                  fontSize: 15,
                                                ),
                                              ),
                                            ),
                                            Container(
                                              padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                                              decoration: BoxDecoration(
                                                color: const Color(0xFFD1FAE5),
                                                borderRadius: BorderRadius.circular(999),
                                              ),
                                              child: Text(
                                                order.paymentStatus.toUpperCase(),
                                                style: const TextStyle(
                                                  color: Color(0xFF065F46),
                                                  fontSize: 11,
                                                  fontWeight: FontWeight.w800,
                                                ),
                                              ),
                                            ),
                                          ],
                                        ),
                                        const SizedBox(height: 6),
                                        Text(
                                          '${order.paymentMethodLabel} • ${order.courseIds.length} course(s)',
                                          style: const TextStyle(fontSize: 12, color: AppTheme.slate600),
                                        ),
                                        if (order.courses.isNotEmpty) ...[
                                          const SizedBox(height: 8),
                                          ...order.courses.map((course) => Padding(
                                                padding: const EdgeInsets.only(bottom: 2),
                                                child: Text(
                                                  '• ${course.title}',
                                                  style: const TextStyle(
                                                    fontSize: 13,
                                                    fontWeight: FontWeight.w600,
                                                  ),
                                                ),
                                              )),
                                        ],
                                        const Divider(height: 20),
                                        Row(
                                          children: [
                                            if (order.couponCode != null)
                                              Text(
                                                'Coupon: ${order.couponCode}',
                                                style: const TextStyle(
                                                  fontSize: 12,
                                                  fontWeight: FontWeight.w700,
                                                  color: AppTheme.brand600,
                                                ),
                                              ),
                                            const Spacer(),
                                            Text(
                                              order.totalAmount <= 0
                                                  ? 'FREE'
                                                  : '\$${order.totalAmount.toStringAsFixed(2)}',
                                              style: const TextStyle(
                                                fontSize: 18,
                                                fontWeight: FontWeight.w900,
                                              ),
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
