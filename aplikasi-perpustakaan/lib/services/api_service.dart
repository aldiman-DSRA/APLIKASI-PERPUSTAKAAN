import 'dart:async';
import 'dart:convert';

import 'package:flutter/foundation.dart';
import 'package:http/http.dart' as http;

class RegisterResult {
  const RegisterResult._({
    required this.success,
    required this.message,
    this.data,
  });

  const RegisterResult.ok(String message, [Map<String, dynamic>? data])
    : this._(success: true, message: message, data: data);

  const RegisterResult.fail(String message)
    : this._(success: false, message: message);

  final bool success;
  final String message;
  final Map<String, dynamic>? data;
}

class ApiService {
  ApiService._();

  static const String _overrideBaseUrl = String.fromEnvironment('API_BASE_URL');

  static String get baseUrl {
    if (_overrideBaseUrl.isNotEmpty) {
      return _overrideBaseUrl.replaceFirst(RegExp(r'/+$'), '');
    }
    if (kIsWeb) return 'http://127.0.0.1:8000/api';
    if (defaultTargetPlatform == TargetPlatform.android) {
      return 'http://10.0.2.2:8000/api';
    }
    return 'http://127.0.0.1:8000/api';
  }

  static Future<RegisterResult> registerMember({
    required String nimNidn,
    required String namaLengkap,
    required String password,
    required String jenisAnggota,
    required String programStudi,
    String? fakultas,
    required String email,
    required String noTelepon,
  }) async {
    final Map<String, dynamic> payload = <String, dynamic>{
      'nim_nidn': nimNidn,
      'nama_lengkap': namaLengkap,
      'password': password,
      'jenis_anggota': jenisAnggota,
      'program_studi': programStudi,
      'fakultas': fakultas,
      'email': email,
      'no_telepon': noTelepon,
    };

    try {
      final http.Response response = await http
          .post(
            Uri.parse('$baseUrl/register'),
            headers: const <String, String>{
              'Accept': 'application/json',
              'Content-Type': 'application/json',
            },
            body: jsonEncode(payload),
          )
          .timeout(const Duration(seconds: 20));

      final Map<String, dynamic> body = _decode(response.body);

      if (response.statusCode == 201) {
        final Object? data = body['data'];
        return RegisterResult.ok(
          body['message']?.toString() ??
              'Pengajuan registrasi berhasil dikirim.',
          data is Map<String, dynamic> ? data : null,
        );
      }

      if (response.statusCode == 422) {
        final Object? errors = body['errors'];
        if (errors is Map && errors.isNotEmpty) {
          final List<String> messages = <String>[];
          for (final Object? value in errors.values) {
            if (value is List) {
              messages.addAll(value.map((Object? item) => item.toString()));
            } else if (value != null) {
              messages.add(value.toString());
            }
          }
          if (messages.isNotEmpty) {
            return RegisterResult.fail(messages.join('\n'));
          }
        }
        return RegisterResult.fail(
          body['message']?.toString() ?? 'Data registrasi tidak valid.',
        );
      }

      return RegisterResult.fail(
        body['message']?.toString() ??
            'Registrasi gagal (kode ${response.statusCode}).',
      );
    } on TimeoutException {
      return const RegisterResult.fail(
        'Server tidak merespons. Periksa koneksi lalu coba lagi.',
      );
    } catch (_) {
      return RegisterResult.fail(
        'Tidak dapat terhubung ke server ($baseUrl). '
        'Pastikan backend Laravel sudah berjalan.',
      );
    }
  }

  static Map<String, dynamic> _decode(String body) {
    if (body.isEmpty) return <String, dynamic>{};
    try {
      final Object? decoded = jsonDecode(body);
      if (decoded is Map<String, dynamic>) return decoded;
    } catch (_) {
      // Biarkan kosong bila respons bukan JSON.
    }
    return <String, dynamic>{};
  }
}
