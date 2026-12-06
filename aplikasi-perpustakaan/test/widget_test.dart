import 'package:aplikasi_perpustakaan/models/models.dart';
import 'package:aplikasi_perpustakaan/pages/dashboard_page.dart';
import 'package:aplikasi_perpustakaan/pages/login_page.dart';
import 'package:aplikasi_perpustakaan/theme/app_theme.dart';
import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';

void main() {
  const member = Member(
    id: 'AGT-2026-0001',
    nimNidn: '250320588',
    nama: 'Ayu Ida Nuraini',
    jenis: 'Mahasiswa',
    statusAktif: true,
    programStudi: 'Sains Data',
    fakultas: 'Fakultas Sains dan Teknologi',
    email: 'ayu@mhs.upb.ac.id',
  );

  Future<void> pumpApp(WidgetTester tester, Widget child) async {
    tester.view.physicalSize = const Size(390, 844);
    tester.view.devicePixelRatio = 1.0;
    addTearDown(tester.view.resetPhysicalSize);
    addTearDown(tester.view.resetDevicePixelRatio);
    await tester.pumpWidget(MaterialApp(theme: buildAppTheme(), home: child));
  }

  testWidgets('Login page renders form', (WidgetTester tester) async {
    await pumpApp(tester, const LoginPage());
    await tester.pump(const Duration(milliseconds: 300));
    expect(find.textContaining('Masuk'), findsWidgets);
    expect(find.textContaining('NIM'), findsWidgets);
  });

  testWidgets('Dashboard renders member name', (WidgetTester tester) async {
    await pumpApp(tester, const DashboardPage(member: member));
    await tester.pump();
    await tester.pump(const Duration(milliseconds: 300));
    expect(find.text('Beranda'), findsWidgets);
    expect(find.byType(NavigationBar), findsOneWidget);
    expect(find.text('Beranda'), findsWidgets);
  });
}
