import 'package:flutter/material.dart';

import 'core/theme/app_theme.dart';
import 'screens/home/main_shell_screen.dart';
import 'state/app_scope.dart';
import 'state/app_state.dart';

void main() {
  WidgetsFlutterBinding.ensureInitialized();
  final appState = AppState()..initialize();
  runApp(AcharyaLmsApp(appState: appState));
}

class AcharyaLmsApp extends StatelessWidget {
  const AcharyaLmsApp({
    super.key,
    required this.appState,
  });

  final AppState appState;

  @override
  Widget build(BuildContext context) {
    return AppScope(
      notifier: appState,
      child: AnimatedBuilder(
        animation: appState,
        builder: (context, _) {
          return MaterialApp(
            title: 'Acharya LMS',
            debugShowCheckedModeBanner: false,
            theme: AppTheme.light(),
            home: appState.isRestoringSession
                ? const _SplashView()
                : const MainShellScreen(),
          );
        },
      ),
    );
  }
}

class _SplashView extends StatelessWidget {
  const _SplashView();

  @override
  Widget build(BuildContext context) {
    return const Scaffold(
      backgroundColor: AppTheme.brand950,
      body: Center(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Icon(Icons.school_rounded, size: 56, color: AppTheme.accent500),
            SizedBox(height: 14),
            Text(
              'Acharya LMS',
              style: TextStyle(
                color: Colors.white,
                fontSize: 24,
                fontWeight: FontWeight.w900,
              ),
            ),
            SizedBox(height: 18),
            CircularProgressIndicator(color: AppTheme.accent500),
          ],
        ),
      ),
    );
  }
}
