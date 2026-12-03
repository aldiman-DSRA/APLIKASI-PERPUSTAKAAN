import 'package:aplikasi_perpustakaan/main.dart';
import 'package:aplikasi_perpustakaan/pages/dashboard_page.dart';
import 'package:aplikasi_perpustakaan/theme/app_theme.dart';
import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';

void main() {
  Future<void> pumpAt(WidgetTester tester, Size size) async {
    tester.view.physicalSize = size;
    tester.view.devicePixelRatio = 1.0;
    addTearDown(tester.view.resetPhysicalSize);
    addTearDown(tester.view.resetDevicePixelRatio);
    await tester.pumpWidget(const SiPustakaApp());
  }

  Future<void> pumpDashboardAt(WidgetTester tester, Size size) async {
    tester.view.physicalSize = size;
    tester.view.devicePixelRatio = 1.0;
    addTearDown(tester.view.resetPhysicalSize);
    addTearDown(tester.view.resetDevicePixelRatio);
    await tester.pumpWidget(
      MaterialApp(theme: buildAppTheme(), home: const DashboardPage()),
    );
  }

  testWidgets('Login page renders the SiPustaka form', (
    WidgetTester tester,
  ) async {
    await tester.pumpWidget(const SiPustakaApp());

    expect(find.text('SiPustaka'), findsWidgets);
    expect(find.text('Masuk Akun'), findsOneWidget);
    expect(find.text('Daftar Baru'), findsOneWidget);
    expect(find.text('MASUK KE SIPUSTAKA'), findsOneWidget);
    expect(find.text('Single Sign-On (SSO)'), findsOneWidget);
  });

  testWidgets('Dashboard follows the NIM used at login', (
    WidgetTester tester,
  ) async {
    await tester.pumpWidget(
      MaterialApp(
        theme: buildAppTheme(),
        home: const DashboardPage(nim: '250320588'),
      ),
    );

    expect(find.textContaining('Ayu Ida N.'), findsOneWidget);
    expect(find.text('NIM 250320588'), findsOneWidget);
  });

  testWidgets('Dashboard shows the member overview', (
    WidgetTester tester,
  ) async {
    await pumpDashboardAt(tester, const Size(390, 844));

    expect(find.text('Semester Gasal Aktif'), findsOneWidget);
    expect(find.textContaining('Selamat'), findsOneWidget);
    expect(find.text('Sedang Dipinjam'), findsOneWidget);
    expect(find.text('Perlu Perhatian Hari Ini'), findsOneWidget);
    expect(find.text('Layanan Mandiri'), findsOneWidget);
    expect(find.text('Agenda Literasi Kampus'), findsOneWidget);
    expect(find.text('Populer Minggu Ini'), findsOneWidget);
    expect(find.text('Beranda'), findsOneWidget);
  });

  for (final Size size in <Size>[
    const Size(360, 640),
    const Size(390, 844),
    const Size(1200, 800),
  ]) {
    testWidgets('Dashboard lays out at ${size.width}x${size.height}', (
      WidgetTester tester,
    ) async {
      await pumpDashboardAt(tester, size);
      expect(find.text('Cari'), findsOneWidget);
      expect(find.text('Perpanjang (+7 Hari)'), findsOneWidget);
    });

    testWidgets('Login page lays out at ${size.width}x${size.height}', (
      WidgetTester tester,
    ) async {
      await pumpAt(tester, size);
      expect(find.text('MASUK KE SIPUSTAKA'), findsOneWidget);
    });

    testWidgets('Register page lays out at ${size.width}x${size.height}', (
      WidgetTester tester,
    ) async {
      await pumpAt(tester, size);
      await tester.tap(find.text('Daftar Baru'));
      await tester.pumpAndSettle();

      expect(find.text('Form Registrasi Anggota'), findsOneWidget);
      expect(find.text('KIRIM PENGAJUAN'), findsOneWidget);
      expect(find.text('Kartu Digital Anggota'), findsOneWidget);
    });
  }
}
