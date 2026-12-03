import 'dart:async';
import 'dart:convert';

import 'package:flutter/foundation.dart';
import 'package:http/http.dart' as http;
import 'package:shared_preferences/shared_preferences.dart';

import '../models/models.dart';

class ApiService {
  ApiService._();
  static const String _overrideBaseUrl = String.fromEnvironment('API_BASE_URL');
  static const String _tokenKey = 'auth_token';

  static String get baseUrl {
    if (_overrideBaseUrl.isNotEmpty) return _overrideBaseUrl.replaceFirst(RegExp(r'/+$'), '');
    if (kIsWeb) return 'http://127.0.0.1:8000/api';
    if (defaultTargetPlatform == TargetPlatform.android) return 'http://10.0.2.2:8000/api';
    return 'http://127.0.0.1:8000/api';
  }

  static Future<String?> getToken() async {
    final prefs = await SharedPreferences.getInstance();
    return prefs.getString(_tokenKey);
  }

  static Future<void> saveToken(String token) async {
    final prefs = await SharedPreferences.getInstance();
    await prefs.setString(_tokenKey, token);
  }

  static Future<void> clearToken() async {
    final prefs = await SharedPreferences.getInstance();
    await prefs.remove(_tokenKey);
  }

  static Future<Map<String, String>> _headers({bool auth = false}) async {
    final headers = <String, String>{'Accept': 'application/json', 'Content-Type': 'application/json'};
    if (auth) {
      final token = await getToken();
      if (token != null && token.isNotEmpty) headers['Authorization'] = 'Bearer $token';
    }
    return headers;
  }

  static Map<String, dynamic> _decode(String body) {
    if (body.isEmpty) return <String, dynamic>{};
    try {
      final decoded = jsonDecode(body);
      if (decoded is Map<String, dynamic>) return decoded;
    } catch (_) {}
    return <String, dynamic>{};
  }

  static String _message(Map<String, dynamic> body, String fallback) {
    final errors = body['errors'];
    if (errors is Map && errors.isNotEmpty) {
      final msgs = <String>[];
      for (final v in errors.values) {
        if (v is List) msgs.addAll(v.map((e) => e.toString()));
      }
      if (msgs.isNotEmpty) return msgs.join('\n');
    }
    return body['message']?.toString() ?? fallback;
  }

  static Future<ApiResult<Map<String, dynamic>>> registerMember({
    required String nimNidn,
    required String namaLengkap,
    required String password,
    required String jenisAnggota,
    required String programStudi,
    String? fakultas,
    required String email,
    required String noTelepon,
  }) async {
    try {
      final res = await http.post(Uri.parse('$baseUrl/register'), headers: await _headers(), body: jsonEncode({
        'nim_nidn': nimNidn, 'nama_lengkap': namaLengkap, 'password': password, 'jenis_anggota': jenisAnggota,
        'program_studi': programStudi, 'fakultas': fakultas, 'email': email, 'no_telepon': noTelepon,
      })).timeout(const Duration(seconds: 20));
      final body = _decode(res.body);
      if (res.statusCode == 201) return ApiResult.success(Map<String, dynamic>.from(body['data'] as Map? ?? {}), body['message']?.toString() ?? 'Berhasil');
      return ApiResult.fail(_message(body, 'Registrasi gagal (kode ${res.statusCode}).'));
    } catch (_) {
      return ApiResult.fail('Tidak dapat terhubung ke server ($baseUrl).');
    }
  }

  static Future<ApiResult<Member>> login({required String nimNidn, required String password}) async {
    try {
      final res = await http.post(Uri.parse('$baseUrl/login'), headers: await _headers(), body: jsonEncode({
        'nim_nidn': nimNidn, 'password': password,
      })).timeout(const Duration(seconds: 20));
      final body = _decode(res.body);
      if (res.statusCode == 200) {
        final token = body['token']?.toString();
        if (token != null && token.isNotEmpty) await saveToken(token);
        return ApiResult.success(Member.fromJson(Map<String, dynamic>.from(body['data'] as Map? ?? {})), body['message']?.toString() ?? 'Login berhasil.');
      }
      return ApiResult.fail(_message(body, 'Login gagal.'));
    } catch (_) {
      return ApiResult.fail('Tidak dapat terhubung ke server ($baseUrl).');
    }
  }

  static Future<ApiResult<Member>> me() async {
    try {
      final res = await http.get(Uri.parse('$baseUrl/me'), headers: await _headers(auth: true)).timeout(const Duration(seconds: 20));
      final body = _decode(res.body);
      if (res.statusCode == 200) return ApiResult.success(Member.fromJson(Map<String, dynamic>.from(body['data'] as Map? ?? {})));
      return ApiResult.fail(_message(body, 'Sesi tidak valid.'));
    } catch (_) {
      return ApiResult.fail('Tidak dapat terhubung ke server ($baseUrl).');
    }
  }

  static Future<void> logout() async {
    try {
      await http.post(Uri.parse('$baseUrl/logout'), headers: await _headers(auth: true)).timeout(const Duration(seconds: 10));
    } catch (_) {}
    await clearToken();
  }

  static Future<ApiResult<Member>> updateProfile({required String email, String? noTelepon}) async {
    try {
      final res = await http.put(Uri.parse('$baseUrl/me'), headers: await _headers(auth: true), body: jsonEncode({'email': email, 'no_telepon': noTelepon})).timeout(const Duration(seconds: 20));
      final body = _decode(res.body);
      if (res.statusCode == 200) return ApiResult.success(Member.fromJson(Map<String, dynamic>.from(body['data'] as Map? ?? {})), body['message']?.toString() ?? 'Profil diperbarui.');
      return ApiResult.fail(_message(body, 'Gagal memperbarui profil.'));
    } catch (_) { return ApiResult.fail('Tidak dapat terhubung ke server ($baseUrl).'); }
  }

  static Future<ApiResult<void>> changePassword({required String current, required String password, required String confirm}) async {
    try {
      final res = await http.put(Uri.parse('$baseUrl/me/password'), headers: await _headers(auth: true), body: jsonEncode({'current_password': current, 'password': password, 'password_confirmation': confirm})).timeout(const Duration(seconds: 20));
      final body = _decode(res.body);
      if (res.statusCode == 200) return ApiResult.success(null, body['message']?.toString() ?? 'Password diubah.');
      return ApiResult.fail(_message(body, 'Gagal mengubah password.'));
    } catch (_) { return ApiResult.fail('Tidak dapat terhubung ke server ($baseUrl).'); }
  }

  static Future<ApiResult<Map<String, dynamic>>> dashboard() async => _getMap('/dashboard', auth: true);
  static Future<ApiResult<List<Loan>>> loans() async => _getList('/loans', auth: true, mapper: Loan.fromJson);
  static Future<ApiResult<List<Fine>>> fines() async => _getList('/fines', auth: true, mapper: Fine.fromJson);
  static Future<ApiResult<List<Reservation>>> reservations() async => _getList('/reservations', auth: true, mapper: Reservation.fromJson);
  static Future<ApiResult<void>> renewLoan(String id) async => _postVoid('/loans/$id/renew', auth: true);
  static Future<ApiResult<void>> cancelReservation(String id) async => _postVoid('/reservations/$id/cancel', auth: true);

  static Future<ApiResult<Map<String, dynamic>>> catalog({String q = '', String kategori = '', int page = 1}) async {
    final uri = Uri.parse('$baseUrl/catalog').replace(queryParameters: {
      if (q.isNotEmpty) 'q': q,
      if (kategori.isNotEmpty) 'kategori': kategori,
      'page': '$page',
    });
    try {
      final res = await http.get(uri, headers: await _headers()).timeout(const Duration(seconds: 20));
      final body = _decode(res.body);
      if (res.statusCode == 200) {
        final data = (body['data'] as List? ?? []).map((e) => Book.fromJson(Map<String, dynamic>.from(e as Map))).toList();
        return ApiResult.success({'items': data, 'meta': body['meta'] ?? {}, 'categories': body['categories'] ?? []});
      }
      return ApiResult.fail(_message(body, 'Gagal memuat katalog.'));
    } catch (_) {
      return ApiResult.fail('Tidak dapat terhubung ke server ($baseUrl).');
    }
  }

  static Future<ApiResult<void>> reserve(String bookId) async {
    try {
      final res = await http.post(Uri.parse('$baseUrl/reservations'), headers: await _headers(auth: true), body: jsonEncode({'id_buku': bookId})).timeout(const Duration(seconds: 20));
      final body = _decode(res.body);
      if (res.statusCode == 201) return ApiResult.success(null, body['message']?.toString() ?? 'Reservasi berhasil.');
      return ApiResult.fail(_message(body, 'Reservasi gagal.'));
    } catch (_) {
      return ApiResult.fail('Tidak dapat terhubung ke server ($baseUrl).');
    }
  }

  static Future<ApiResult<void>> _postVoid(String path, {bool auth = false}) async {
    try {
      final res = await http.post(Uri.parse('$baseUrl$path'), headers: await _headers(auth: auth)).timeout(const Duration(seconds: 20));
      final body = _decode(res.body);
      if (res.statusCode >= 200 && res.statusCode < 300) return ApiResult.success(null, body['message']?.toString() ?? 'Berhasil.');
      return ApiResult.fail(_message(body, 'Permintaan gagal.'));
    } catch (_) { return ApiResult.fail('Tidak dapat terhubung ke server ($baseUrl).'); }
  }

  static Future<ApiResult<Map<String, dynamic>>> _getMap(String path, {bool auth = false}) async {
    try {
      final res = await http.get(Uri.parse('$baseUrl$path'), headers: await _headers(auth: auth)).timeout(const Duration(seconds: 20));
      final body = _decode(res.body);
      if (res.statusCode == 200) return ApiResult.success(Map<String, dynamic>.from(body['data'] as Map? ?? {}));
      return ApiResult.fail(_message(body, 'Gagal memuat data.'));
    } catch (_) {
      return ApiResult.fail('Tidak dapat terhubung ke server ($baseUrl).');
    }
  }

  static Future<ApiResult<List<T>>> _getList<T>(String path, {bool auth = false, required T Function(Map<String, dynamic>) mapper}) async {
    try {
      final res = await http.get(Uri.parse('$baseUrl$path'), headers: await _headers(auth: auth)).timeout(const Duration(seconds: 20));
      final body = _decode(res.body);
      if (res.statusCode == 200) {
        final data = (body['data'] as List? ?? []).map((e) => mapper(Map<String, dynamic>.from(e as Map))).toList();
        return ApiResult.success(data);
      }
      return ApiResult.fail(_message(body, 'Gagal memuat data.'));
    } catch (_) {
      return ApiResult.fail('Tidak dapat terhubung ke server ($baseUrl).');
    }
  }
}
