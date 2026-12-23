import 'package:flutter/material.dart';

import 'models/models.dart';
import 'pages/dashboard_page.dart';
import 'pages/login_page.dart';
import 'services/api_service.dart';
import 'theme/app_theme.dart';

final GlobalKey<NavigatorState> navigatorKey = GlobalKey<NavigatorState>();
final _RouteObserver _routeObserver = _RouteObserver();

/// Memantau route aktif tanpa mengakses API Navigator yang private.
class _RouteObserver extends NavigatorObserver {
  String? currentName;

  @override
  void didPush(Route<dynamic> route, Route<dynamic>? previousRoute) {
    currentName = route.settings.name;
  }

  @override
  void didPop(Route<dynamic> route, Route<dynamic>? previousRoute) {
    currentName = previousRoute?.settings.name;
  }

  @override
  void didRemove(Route<dynamic> route, Route<dynamic>? previousRoute) {
    if (route.settings.name == currentName) {
      currentName = previousRoute?.settings.name;
    }
  }

  @override
  void didReplace({Route<dynamic>? newRoute, Route<dynamic>? oldRoute}) {
    currentName = newRoute?.settings.name;
  }
}

void main() {
  ApiService.onUnauthorized = _goToLogin;
  runApp(const SiPustakaApp());
}

void _goToLogin() {
  final NavigatorState? navigator = navigatorKey.currentState;
  if (navigator == null) return;
  if (_routeObserver.currentName == '/login') return;
  navigator.pushNamedAndRemoveUntil(
    '/login',
    (Route<dynamic> route) => false,
  );
}

class SiPustakaApp extends StatelessWidget {
  const SiPustakaApp({super.key});

  @override
  Widget build(BuildContext context) {
    return MaterialApp(
      navigatorKey: navigatorKey,
      navigatorObservers: <NavigatorObserver>[_routeObserver],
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

class _BootPage extends StatefulWidget {
  const _BootPage();

  @override
  State<_BootPage> createState() => _BootPageState();
}

class _BootPageState extends State<_BootPage> {
  late final Future<ApiResult<Member>> _sessionCheck;

  @override
  void initState() {
    super.initState();
    _sessionCheck = _restoreSession();
  }

  Future<ApiResult<Member>> _restoreSession() async {
    final String? token = await ApiService.getToken();
    if (token == null || token.isEmpty) {
      return const ApiResult<Member>.fail('');
    }
    // Boot sudah menampilkan LoginPage sendiri bila sesi tidak valid.
    // Menyalakan handler di sini akan menambah navigasi dan memicu loop.
    return ApiService.me(notifyUnauthorized: false);
  }

  @override
  Widget build(BuildContext context) {
    return FutureBuilder<ApiResult<Member>>(
      future: _sessionCheck,
      builder: (BuildContext context, AsyncSnapshot<ApiResult<Member>> snapshot) {
        if (snapshot.connectionState != ConnectionState.done) {
          return const Scaffold(
            body: Center(
              child: CircularProgressIndicator(color: AppColors.primary),
            ),
          );
        }
        final ApiResult<Member>? result = snapshot.data;
        if (result != null && result.ok && result.data != null) {
          return DashboardPage(member: result.data!);
        }
        return const LoginPage();
      },
    );
  }
}
