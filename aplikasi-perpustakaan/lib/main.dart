import 'package:flutter/material.dart';

import 'pages/dashboard_page.dart';
import 'pages/login_page.dart';
import 'services/api_service.dart';
import 'theme/app_theme.dart';

void main() {
  runApp(const SiPustakaApp());
}

class SiPustakaApp extends StatelessWidget {
  const SiPustakaApp({super.key});

  @override
  Widget build(BuildContext context) {
    return MaterialApp(
      title: 'SiPustaka - Perpustakaan UPB',
      debugShowCheckedModeBanner: false,
      theme: buildAppTheme(),
      routes: {
        '/': (_) => const _BootPage(),
        '/login': (_) => const LoginPage(),
      },
      initialRoute: '/',
    );
  }
}

class _BootPage extends StatelessWidget {
  const _BootPage();

  @override
  Widget build(BuildContext context) {
    return FutureBuilder(
      future: ApiService.me(),
      builder: (context, snapshot) {
        if (snapshot.connectionState != ConnectionState.done) {
          return const Scaffold(
            body: Center(
              child: CircularProgressIndicator(color: AppColors.primary),
            ),
          );
        }
        final result = snapshot.data;
        if (result != null && result.ok && result.data != null) {
          return DashboardPage(member: result.data!);
        }
        return const LoginPage();
      },
    );
  }
}
