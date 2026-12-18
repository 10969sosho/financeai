import 'package:material_ui/material_ui.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'config/theme.dart';
import 'services/auth_service.dart';
import 'screens/auth/login_screen.dart';
import 'screens/chat/chat_list_screen.dart';
import 'screens/home_screen.dart';

void main() {
  runApp(
    const ProviderScope(
      child: FinanceAIApp(),
    ),
  );
}

class FinanceAIApp extends ConsumerWidget {
  const FinanceAIApp({super.key, this.theme});

  final ThemeData? theme;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final authStatus = ref.watch(authStateProvider);

    // Invalidate sessions saat login baru
    ref.listen<AuthStatus>(authStateProvider, (prev, next) {
      if (next == AuthStatus.authenticated) {
        ref.invalidate(sessionsProvider);
      }
    });

    return MaterialApp(
      title: 'FinanceAI',
      theme: theme ?? AppTheme.light,
      debugShowCheckedModeBanner: false,
      home: authStatus == AuthStatus.unknown
          ? const Scaffold(
              body: Center(
                child: CircularProgressIndicator(),
              ),
            )
          : authStatus == AuthStatus.authenticated
              ? const HomeScreen()
              : const LoginScreen(),
    );
  }
}
