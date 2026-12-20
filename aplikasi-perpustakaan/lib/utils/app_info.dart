import 'package:package_info_plus/package_info_plus.dart';

/// `PackageInfo.fromPlatform()` bisa gagal pada lingkungan test/desktop.
/// UI tetap harus tampil, jadi kegagalan diterjemahkan menjadi `null`.
Future<PackageInfo?> packageInfoOrNull() async {
  try {
    return await PackageInfo.fromPlatform();
  } catch (_) {
    return null;
  }
}

/// Versi ringkas yang dipakai UI, sinkron dengan `pubspec.yaml`.
String appVersionText(PackageInfo? info) {
  if (info == null || info.version.isEmpty) return '';
  final String build = info.buildNumber;
  return build.isEmpty ? info.version : '${info.version} ($build)';
}
