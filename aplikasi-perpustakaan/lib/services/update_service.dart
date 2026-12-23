import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:http/http.dart' as http;
import 'package:package_info_plus/package_info_plus.dart';
import 'package:url_launcher/url_launcher.dart';

import '../theme/app_theme.dart';
import 'api_service.dart';

/// Pemeriksa versi APK terbaru dari backend.
///
/// Dipakai karena aplikasi didistribusikan manual (tanpa Play Store),
/// sehingga pengguna perlu diberi tahu saat ada pembaruan.
class UpdateService {
  UpdateService._();

  static bool _prompted = false;

  /// Dimatikan di widget test supaya tidak ada request jaringan nyata.
  @visibleForTesting
  static bool enabled = true;

  static Future<void> maybePrompt(BuildContext context) async {
    if (!enabled || _prompted) return;
    _prompted = true;

    try {
      final PackageInfo info = await PackageInfo.fromPlatform();
      final int currentBuild = int.tryParse(info.buildNumber) ?? 0;
      final Uri uri = Uri.parse(
        '${ApiService.baseUrl}/app/version?build=$currentBuild',
      );
      final http.Response res = await http
          .get(uri, headers: <String, String>{'Accept': 'application/json'})
          .timeout(const Duration(seconds: 10));

      if (res.statusCode != 200) return;
      final dynamic decoded = jsonDecode(res.body);
      if (decoded is! Map<String, dynamic>) return;
      final dynamic payload = decoded['data'];
      if (payload is! Map) return;

      if (payload['update_available'] != true) return;

      final String latestVersion = payload['latest_version']?.toString() ?? '';
      final int latestBuild =
          int.tryParse(payload['latest_build']?.toString() ?? '') ?? 0;
      final String apkUrl = payload['apk_url']?.toString() ?? '';
      final String notes = payload['notes']?.toString().trim() ?? '';
      final bool mandatory = payload['mandatory'] == true;

      if (!context.mounted) return;

      await _showUpdateDialog(
        context: context,
        currentVersion: info.version,
        currentBuild: currentBuild,
        latestVersion: latestVersion,
        latestBuild: latestBuild,
        apkUrl: apkUrl,
        notes: notes,
        mandatory: mandatory,
      );
    } catch (_) {
      // Gagal cek update tidak boleh mengganggu penggunaan aplikasi.
    }
  }

  static Future<void> _showUpdateDialog({
    required BuildContext context,
    required String currentVersion,
    required int currentBuild,
    required String latestVersion,
    required int latestBuild,
    required String apkUrl,
    required String notes,
    required bool mandatory,
  }) async {
    await showDialog<void>(
      context: context,
      barrierDismissible: !mandatory,
      builder: (BuildContext dialogContext) {
        return PopScope(
          canPop: !mandatory,
          child: AlertDialog(
            shape: RoundedRectangleBorder(
              borderRadius: BorderRadius.circular(22),
            ),
            title: const Row(
              children: <Widget>[
                Icon(Icons.system_update_rounded, color: AppColors.primary),
                SizedBox(width: 10),
                Expanded(child: Text('Pembaruan Tersedia')),
              ],
            ),
            content: SingleChildScrollView(
              child: Column(
                mainAxisSize: MainAxisSize.min,
                crossAxisAlignment: CrossAxisAlignment.start,
                children: <Widget>[
                  Text(
                    'Versi $latestVersion (build $latestBuild) sudah tersedia. '
                    'Anda memakai versi $currentVersion (build $currentBuild).',
                    style: const TextStyle(fontSize: 13, height: 1.5),
                  ),
                  if (notes.isNotEmpty) ...<Widget>[
                    const SizedBox(height: 12),
                    const Text(
                      'Yang baru:',
                      style: TextStyle(
                        fontSize: 12.5,
                        fontWeight: FontWeight.w800,
                        color: AppColors.ink,
                      ),
                    ),
                    const SizedBox(height: 4),
                    Text(
                      notes,
                      style: const TextStyle(fontSize: 12.5, height: 1.5),
                    ),
                  ],
                  if (mandatory) ...<Widget>[
                    const SizedBox(height: 12),
                    const Text(
                      'Pembaruan ini wajib dipasang agar aplikasi tetap dapat '
                      'digunakan.',
                      style: TextStyle(
                        fontSize: 12,
                        height: 1.4,
                        fontWeight: FontWeight.w700,
                        color: Color(0xFFB3261E),
                      ),
                    ),
                  ],
                ],
              ),
            ),
            actions: <Widget>[
              if (!mandatory)
                TextButton(
                  onPressed: () => Navigator.of(dialogContext).pop(),
                  child: const Text('Nanti'),
                ),
              FilledButton(
                onPressed: () async {
                  if (!mandatory) {
                    Navigator.of(dialogContext).pop();
                  }
                  final Uri? url = Uri.tryParse(apkUrl.trim());
                  if (url == null || url.scheme.toLowerCase() != 'https') {
                    if (context.mounted) {
                      ScaffoldMessenger.of(context).showSnackBar(
                        const SnackBar(
                          content: Text(
                            'Tautan pembaruan tidak valid atau tidak aman.',
                          ),
                          backgroundColor: AppColors.ink,
                        ),
                      );
                    }
                    return;
                  }
                  final bool ok = await launchUrl(
                    url,
                    mode: LaunchMode.externalApplication,
                  );
                  if (!ok && context.mounted) {
                    ScaffoldMessenger.of(context).showSnackBar(
                      const SnackBar(
                        content: Text(
                          'Tidak dapat membuka tautan pembaruan. Periksa koneksi Anda.',
                        ),
                        backgroundColor: AppColors.ink,
                      ),
                    );
                  }
                },
                child: const Text('Unduh Pembaruan'),
              ),
            ],
          ),
        );
      },
    );
  }
}
