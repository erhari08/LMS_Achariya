import 'package:flutter/material.dart';

import '../../core/theme/app_theme.dart';
import '../../state/app_scope.dart';
import '../../widgets/server_settings_dialog.dart';
import '../auth/login_screen.dart';
import 'redeem_coupon_screen.dart';

class ProfileScreen extends StatelessWidget {
  const ProfileScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final state = AppScope.of(context);
    final user = state.currentUser;

    return Scaffold(
      appBar: AppBar(
        title: const Text('Account & Settings', style: TextStyle(fontWeight: FontWeight.w900)),
      ),
      body: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          if (user != null)
            Card(
              child: Padding(
                padding: const EdgeInsets.all(18),
                child: Row(
                  children: [
                    CircleAvatar(
                      radius: 28,
                      backgroundColor: AppTheme.brand950,
                      child: Text(
                        user.initials,
                        style: const TextStyle(
                          color: Colors.white,
                          fontWeight: FontWeight.w900,
                          fontSize: 18,
                        ),
                      ),
                    ),
                    const SizedBox(width: 14),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            user.name,
                            style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w900),
                          ),
                          const SizedBox(height: 2),
                          Text(
                            user.email,
                            style: const TextStyle(fontSize: 13, color: AppTheme.slate600),
                          ),
                          const SizedBox(height: 6),
                          Container(
                            padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 3),
                            decoration: BoxDecoration(
                              color: const Color(0xFFEDE9FE),
                              borderRadius: BorderRadius.circular(999),
                            ),
                            child: Text(
                              '${user.roleLabel} • ${user.enrolledCourseIds.length} enrolled',
                              style: const TextStyle(
                                fontSize: 11,
                                fontWeight: FontWeight.w800,
                                color: AppTheme.brand900,
                              ),
                            ),
                          ),
                        ],
                      ),
                    ),
                  ],
                ),
              ),
            )
          else
            Card(
              child: Padding(
                padding: const EdgeInsets.all(18),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    const Text(
                      'Guest Mode',
                      style: TextStyle(fontSize: 17, fontWeight: FontWeight.w900),
                    ),
                    const SizedBox(height: 4),
                    const Text(
                      'Sign in to save purchases, redeem coupon codes, and watch enrolled lessons.',
                      style: TextStyle(fontSize: 13, color: AppTheme.slate600),
                    ),
                    const SizedBox(height: 14),
                    ElevatedButton(
                      onPressed: () {
                        Navigator.of(context).push(
                          MaterialPageRoute<bool>(
                            builder: (_) => const LoginScreen(popOnSuccess: true),
                          ),
                        );
                      },
                      child: const Text('Sign In / Register'),
                    ),
                  ],
                ),
              ),
            ),
          const SizedBox(height: 14),
          Card(
            child: Column(
              children: [
                if (user != null)
                  ListTile(
                    leading: const Icon(Icons.confirmation_number_outlined, color: AppTheme.brand600),
                    title: const Text('Redeem Course Coupon', style: TextStyle(fontWeight: FontWeight.w700)),
                    subtitle: const Text('Unlock a course with a 100% coupon or scholarship code'),
                    trailing: const Icon(Icons.chevron_right_rounded),
                    onTap: () {
                      Navigator.of(context).push(
                        MaterialPageRoute<bool>(builder: (_) => const RedeemCouponScreen()),
                      );
                    },
                  ),
                ListTile(
                  leading: const Icon(Icons.dns_outlined, color: AppTheme.brand950),
                  title: const Text('API Server Endpoint', style: TextStyle(fontWeight: FontWeight.w700)),
                  subtitle: Text(state.apiBaseUrl),
                  trailing: const Icon(Icons.edit_outlined),
                  onTap: () => showServerSettingsDialog(context),
                ),
                if (user != null)
                  ListTile(
                    leading: const Icon(Icons.logout_rounded, color: Color(0xFFDC2626)),
                    title: const Text(
                      'Sign Out',
                      style: TextStyle(
                        fontWeight: FontWeight.w700,
                        color: Color(0xFFDC2626),
                      ),
                    ),
                    onTap: () async {
                      await state.logout();
                    },
                  ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}
