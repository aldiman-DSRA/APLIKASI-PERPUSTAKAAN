import 'dart:convert';

import 'package:flutter/foundation.dart' show visibleForTesting;
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:http/http.dart' as http;
import 'package:shared_preferences/shared_preferences.dart';

import '../models/models.dart';

const String _tokenStorageKey = 'auth_token';
const String _legacyTokenPrefsKey = 'auth_token';
const String _legacyTokenMigratedKey = 'auth_token_migrated_v1';

/// Tempat penyimpanan token persisten.
///
/// Diimplementasikan oleh [FlutterSecureStorage]; testing memakai implementasi
/// in-memory agar tidak bergantung pada platform channel.
abstract class TokenStore {
  const TokenStore();

  Future<String?> read();
  Future<void> write(String value);
  Future<void> delete();
}

class _SecureTokenStore implements TokenStore {
  const _SecureTokenStore(this._storage);

  final FlutterSecureStorage _storage;

  @override
  Future<String?> read() => _storage.read(key: _tokenStorageKey);

  @override
  Future<void> write(String value) =>
      _storage.write(key: _tokenStorageKey, value: value);

  @override
  Future<void> delete() => _storage.delete(key: _tokenStorageKey);
}

class ApiService {
  ApiService._();

  static const String _overrideBaseUrl = String.fromEnvironment('API_BASE_URL');

  static const String _networkMessage =
      'Tidak dapat terhubung ke server. Periksa koneksi Anda.';
  static const String _sessionMessage = 'Sesi berakhir. Silakan masuk lagi.';
  static const String _invalidDataMessage = 'Data tidak valid.';
  static const String _requestFailedMessage = 'Permintaan gagal.';

  static String get baseUrl {
    if (_overrideBaseUrl.isNotEmpty) {
      return _overrideBaseUrl.replaceFirst(RegExp(r'/+$'), '');
    }

    return 'https://aplikasi-perpustakaan-production-a7786afc.up.railway.app/api';
  }

  /// Dipasang dari `main.dart`. Dipanggil maksimal sekali per sesi ketika
  /// server menolak kredensial (401/403).
  static void Function()? onUnauthorized;

  /// Client HTTP bisa diganti di test dengan `http.MockClient`.
  @visibleForTesting
  static http.Client httpClient = http.Client();

  /// Penyimpanan token bisa diganti di test dengan implementasi in-memory.
  @visibleForTesting
  static TokenStore tokenStore = const _SecureTokenStore(
    FlutterSecureStorage(),
  );

  static String? _sessionToken;
  static bool _unauthorizedHandled = false;

  static Future<String?> getToken() async {
    final String? memory = _sessionToken;
    if (memory != null && memory.isNotEmpty) return memory;

    final String? stored = await _readTokenSafely();
    if (stored != null && stored.isNotEmpty) return stored;

    return _migrateLegacyToken();
  }

  static Future<void> saveToken(String token, {bool persist = true}) async {
    _sessionToken = token;
    _unauthorizedHandled = false;

    if (persist) {
      // "Ingat saya": token masuk secure storage, bukan SharedPreferences.
      final bool written = await _writeTokenSafely(token);
      if (written) await _clearLegacyToken();
      return;
    }

    // Tanpa "Ingat saya": token hanya hidup di memory untuk sesi ini.
    await _deleteTokenSafely();
    await _clearLegacyToken();
  }

  static Future<void> clearToken() async {
    _sessionToken = null;
    await _deleteTokenSafely();
    await _clearLegacyToken();
  }

  static Future<bool> _writeTokenSafely(String token) async {
    try {
      await tokenStore.write(token);
      return true;
    } catch (_) {
      return false;
    }
  }

  static Future<String?> _readTokenSafely() async {
    try {
      return await tokenStore.read();
    } catch (_) {
      return null;
    }
  }

  static Future<void> _deleteTokenSafely() async {
    try {
      await tokenStore.delete();
    } catch (_) {}
  }

  /// Migrasi sekali dari token lama di SharedPreferences.
  static Future<String?> _migrateLegacyToken() async {
    try {
      final SharedPreferences prefs = await SharedPreferences.getInstance();
      if (prefs.getBool(_legacyTokenMigratedKey) == true) return null;

      final String? legacy = prefs.getString(_legacyTokenPrefsKey);
      if (legacy == null || legacy.isEmpty) {
        await prefs.setBool(_legacyTokenMigratedKey, true);
        return null;
      }

      final bool written = await _writeTokenSafely(legacy);
      if (!written) return null;

      await prefs.remove(_legacyTokenPrefsKey);
      await prefs.setBool(_legacyTokenMigratedKey, true);
      return legacy;
    } catch (_) {
      return null;
    }
  }

  static Future<void> _clearLegacyToken() async {
    try {
      final SharedPreferences prefs = await SharedPreferences.getInstance();
      await prefs.remove(_legacyTokenPrefsKey);
      await prefs.setBool(_legacyTokenMigratedKey, true);
    } catch (_) {}
  }

  static Future<void> _handleUnauthorized({required bool notify}) async {
    await clearToken();
    if (!notify || _unauthorizedHandled) return;

    // Tandai sebelum memanggil handler supaya 401 parallel tidak menumpuk
    // navigasi/login handler yang sama.
    _unauthorizedHandled = true;
    final void Function()? handler = onUnauthorized;
    if (handler == null) return;
    try {
      handler();
    } catch (_) {}
  }

  static Future<void> _handleStatus(
    int status, {
    required bool notifyUnauthorized,
  }) async {
    if (status == 401 || status == 403) {
      await _handleUnauthorized(notify: notifyUnauthorized);
    }
  }

  static Future<http.Response> _send(
    Future<http.Response> Function() request, {
    bool notifyUnauthorized = true,
    bool handleUnauthorized = true,
    Duration timeout = const Duration(seconds: 20),
  }) async {
    final http.Response response = await request().timeout(timeout);
    if (handleUnauthorized) {
      await _handleStatus(
        response.statusCode,
        notifyUnauthorized: notifyUnauthorized,
      );
    }
    return response;
  }

  static Future<Map<String, String>> _headers({bool auth = false}) async {
    final Map<String, String> headers = <String, String>{
      'Accept': 'application/json',
      'Content-Type': 'application/json',
    };
    if (auth) {
      final String? token = await getToken();
      if (token != null && token.isNotEmpty) {
        headers['Authorization'] = 'Bearer $token';
      }
    }
    return headers;
  }

  static Map<String, dynamic> _decode(String body) {
    if (body.isEmpty) return <String, dynamic>{};
    try {
      final dynamic decoded = jsonDecode(body);
      if (decoded is Map<String, dynamic>) return decoded;
    } catch (_) {}
    return <String, dynamic>{};
  }

  /// Pesan error dibuat lokal. `message`/`errors` backend tidak pernah
  /// diteruskan ke UI karena bisa berisi detail teknis atau URL internal.
  static String _errorMessage(
    int status,
    String fallback, {
    bool unauthorizedAsSession = true,
  }) {
    if (status == 401 || status == 403) {
      return unauthorizedAsSession ? _sessionMessage : fallback;
    }
    if (status == 400 || status == 422) return _invalidDataMessage;
    if (status == 404) return 'Data tidak ditemukan.';
    if (status == 429) return 'Terlalu banyak permintaan. Coba lagi nanti.';
    if (status >= 500) return _requestFailedMessage;
    return fallback;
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
    String? fotoPath,
  }) async {
    try {
      // Registrasi memakai multipart agar foto KTM/KTP benar-benar terkirim.
      final http.MultipartRequest request = http.MultipartRequest(
        'POST',
        Uri.parse('$baseUrl/register'),
      );
      request.headers['Accept'] = 'application/json';
      final String? token = await getToken();
      if (token != null && token.isNotEmpty) {
        request.headers['Authorization'] = 'Bearer $token';
      }
      request.fields.addAll(<String, String>{
        'nim_nidn': nimNidn,
        'nama_lengkap': namaLengkap,
        'password': password,
        'jenis_anggota': jenisAnggota,
        'program_studi': programStudi,
        'email': email,
        'no_telepon': noTelepon,
      });
      if (fakultas != null && fakultas.isNotEmpty) {
        request.fields['fakultas'] = fakultas;
      }
      if (fotoPath != null && fotoPath.isNotEmpty) {
        request.files.add(await http.MultipartFile.fromPath('foto', fotoPath));
      }

      final http.StreamedResponse streamed = await request
          .send()
          .timeout(const Duration(seconds: 60));
      await _handleStatus(
        streamed.statusCode,
        notifyUnauthorized: true,
      );
      final http.Response res = await http.Response.fromStream(streamed);
      final Map<String, dynamic> body = _decode(res.body);
      if (res.statusCode == 201) {
        return ApiResult.success(
          Map<String, dynamic>.from(body['data'] as Map? ?? <String, dynamic>{}),
          'Pendaftaran berhasil.',
        );
      }
      return ApiResult<Map<String, dynamic>>.fail(
        _errorMessage(res.statusCode, 'Registrasi gagal.'),
      );
    } catch (_) {
      return ApiResult<Map<String, dynamic>>.fail(_networkMessage);
    }
  }

  static Future<ApiResult<Member>> login({
    required String nimNidn,
    required String password,
    bool remember = true,
  }) async {
    try {
      final http.Response res = await _send(
        () async => httpClient.post(
          Uri.parse('$baseUrl/login'),
          headers: await _headers(),
          body: jsonEncode(<String, String>{
            'nim_nidn': nimNidn,
            'password': password,
          }),
        ),
        // 401 di sini berarti kredensial salah, bukan sesi kedaluwarsa.
        handleUnauthorized: false,
      );
      final Map<String, dynamic> body = _decode(res.body);
      if (res.statusCode == 200) {
        final String? token = body['token']?.toString();
        if (token != null && token.isNotEmpty) {
          await saveToken(token, persist: remember);
        }
        return ApiResult<Member>.success(
          Member.fromJson(
            Map<String, dynamic>.from(body['data'] as Map? ?? <String, dynamic>{}),
          ),
          'Login berhasil.',
        );
      }
      return ApiResult<Member>.fail(
        _errorMessage(
          res.statusCode,
          'NIM/NIDN atau kata sandi tidak benar.',
          unauthorizedAsSession: false,
        ),
      );
    } catch (_) {
      return ApiResult<Member>.fail(_networkMessage);
    }
  }

  /// [notifyUnauthorized] dimatikan hanya oleh BootPage: halaman boot sudah
  /// menampilkan LoginPage sendiri, jadi navigasi tambahan hanya akan
  /// menyebabkan loop.
  static Future<ApiResult<Member>> me({
    bool notifyUnauthorized = true,
  }) async {
    try {
      final http.Response res = await _send(
        () async => httpClient.get(
          Uri.parse('$baseUrl/me'),
          headers: await _headers(auth: true),
        ),
        notifyUnauthorized: notifyUnauthorized,
      );
      final Map<String, dynamic> body = _decode(res.body);
      if (res.statusCode == 200) {
        return ApiResult<Member>.success(
          Member.fromJson(
            Map<String, dynamic>.from(body['data'] as Map? ?? <String, dynamic>{}),
          ),
        );
      }
      return ApiResult<Member>.fail(
        _errorMessage(res.statusCode, 'Sesi tidak valid.'),
      );
    } catch (_) {
      return ApiResult<Member>.fail(_networkMessage);
    }
  }

  static Future<void> logout() async {
    try {
      await _send(
        () async => httpClient.post(
          Uri.parse('$baseUrl/logout'),
          headers: await _headers(auth: true),
        ),
        // Logout memang sudah diharapkan: jangan memicu handler unauthorized.
        notifyUnauthorized: false,
        timeout: const Duration(seconds: 10),
      );
    } catch (_) {}
    await clearToken();
  }

  static Future<ApiResult<Member>> updateProfile({
    required String email,
    String? noTelepon,
  }) async {
    try {
      final http.Response res = await _send(
        () async => httpClient.put(
          Uri.parse('$baseUrl/me'),
          headers: await _headers(auth: true),
          body: jsonEncode(<String, dynamic>{
            'email': email,
            'no_telepon': noTelepon,
          }),
        ),
      );
      final Map<String, dynamic> body = _decode(res.body);
      if (res.statusCode == 200) {
        return ApiResult<Member>.success(
          Member.fromJson(
            Map<String, dynamic>.from(body['data'] as Map? ?? <String, dynamic>{}),
          ),
          'Profil diperbarui.',
        );
      }
      return ApiResult<Member>.fail(
        _errorMessage(res.statusCode, 'Gagal memperbarui profil.'),
      );
    } catch (_) {
      return ApiResult<Member>.fail(_networkMessage);
    }
  }

  static Future<ApiResult<void>> changePassword({
    required String current,
    required String password,
    required String confirm,
  }) async {
    try {
      final http.Response res = await _send(
        () async => httpClient.put(
          Uri.parse('$baseUrl/me/password'),
          headers: await _headers(auth: true),
          body: jsonEncode(<String, String>{
            'current_password': current,
            'password': password,
            'password_confirmation': confirm,
          }),
        ),
      );
      if (res.statusCode == 200) {
        return const ApiResult<void>.success(null, 'Password diubah.');
      }
      return ApiResult<void>.fail(
        _errorMessage(res.statusCode, 'Gagal mengubah password.'),
      );
    } catch (_) {
      return ApiResult<void>.fail(_networkMessage);
    }
  }

  static Future<ApiResult<Map<String, dynamic>>> dashboard() =>
      _getMap('/dashboard', auth: true);

  /// Membuat transaksi peminjaman baru.
  /// [idBuku] daftar id_buku yang akan dipinjam (minimal 1).
  /// [durasiHari] lama pinjam pilihan anggota (1-14 hari).
  static Future<ApiResult<Loan>> createLoan({
    required List<String> idBuku,
    int durasiHari = 7,
  }) async {
    try {
      final http.Response res = await _send(
        () async => httpClient.post(
          Uri.parse('$baseUrl/loans'),
          headers: await _headers(auth: true),
          body: jsonEncode(<String, dynamic>{
            'id_buku': idBuku,
            'durasi_hari': durasiHari,
          }),
        ),
      );
      final Map<String, dynamic> body = _decode(res.body);
      if (res.statusCode == 201) {
        final dynamic data = body['data'];
        return ApiResult<Loan>.success(
          Loan.fromJson(
            Map<String, dynamic>.from(data is Map ? data : <String, dynamic>{}),
          ),
          'Peminjaman berhasil dibuat.',
        );
      }
      return ApiResult<Loan>.fail(
        _errorMessage(res.statusCode, 'Gagal membuat peminjaman.'),
      );
    } catch (_) {
      return ApiResult<Loan>.fail(_networkMessage);
    }
  }

  static Future<ApiResult<List<Loan>>> loans() =>
      _getList<Loan>('/loans', auth: true, mapper: Loan.fromJson);

  static Future<ApiResult<List<Fine>>> fines() =>
      _getList<Fine>('/fines', auth: true, mapper: Fine.fromJson);

  static Future<ApiResult<List<Reservation>>> reservations() =>
      _getList<Reservation>(
        '/reservations',
        auth: true,
        mapper: Reservation.fromJson,
      );

  static Future<ApiResult<void>> renewLoan(String id, {int hari = 7}) =>
      _postVoid(
        '/loans/$id/renew',
        auth: true,
        payload: <String, dynamic>{'hari': hari},
      );

  static Future<ApiResult<void>> cancelLoan(String id) =>
      _postVoid('/loans/$id/cancel', auth: true);

  static Future<ApiResult<void>> cancelReservation(String id) =>
      _postVoid('/reservations/$id/cancel', auth: true);

  static Future<ApiResult<Map<String, dynamic>>> catalog({
    String q = '',
    String kategori = '',
    int page = 1,
  }) async {
    final Uri uri = Uri.parse('$baseUrl/catalog').replace(
      queryParameters: <String, String>{
        if (q.isNotEmpty) 'q': q,
        if (kategori.isNotEmpty) 'kategori': kategori,
        'page': '$page',
      },
    );
    try {
      final http.Response res = await _send(
        () async => httpClient.get(uri, headers: await _headers()),
      );
      final Map<String, dynamic> body = _decode(res.body);
      if (res.statusCode == 200) {
        final List<Book> data = (body['data'] as List? ?? <dynamic>[])
            .map(
              (dynamic e) => Book.fromJson(
                Map<String, dynamic>.from(e as Map),
              ),
            )
            .toList();
        return ApiResult<Map<String, dynamic>>.success(<String, dynamic>{
          'items': data,
          'meta': body['meta'] ?? <String, dynamic>{},
          'categories': body['categories'] ?? <dynamic>[],
        });
      }
      return ApiResult<Map<String, dynamic>>.fail(
        _errorMessage(res.statusCode, 'Gagal memuat katalog.'),
      );
    } catch (_) {
      return ApiResult<Map<String, dynamic>>.fail(_networkMessage);
    }
  }

  /// Mencari buku dari hasil scan barcode/QR.
  ///
  /// Kode bisa berupa `id_buku` (mis. `BK-000123`), ISBN-10/ISBN-13,
  /// atau ISBN yang masih mengandung spasi, tanda hubung, dan prefix `ISBN:`.
  /// Hasil yang cocok persis dengan id/ISBN diletakkan paling depan.
  static Future<ApiResult<List<Book>>> lookupByCode(String code) async {
    final List<String> candidates = _scanCandidates(code);
    if (candidates.isEmpty) {
      return const ApiResult<List<Book>>.fail('Kode tidak valid.');
    }

    final Set<String> normalized = candidates
        .map(_normalizeCode)
        .where((String value) => value.isNotEmpty)
        .toSet();

    String? lastError;
    for (final String query in candidates) {
      final ApiResult<Map<String, dynamic>> result = await catalog(q: query);
      if (!result.ok || result.data == null) {
        lastError = result.message;
        continue;
      }

      final List<Book> items = List<Book>.from(
        result.data!['items'] as List? ?? <Book>[],
      );
      if (items.isEmpty) continue;

      final List<Book> exact = items.where((Book book) {
        final String id = _normalizeCode(book.id);
        final String isbn = _normalizeCode(book.isbn ?? '');
        return (id.isNotEmpty && normalized.contains(id)) ||
            (isbn.isNotEmpty && normalized.contains(isbn));
      }).toList();

      return ApiResult<List<Book>>.success(exact.isEmpty ? items : exact);
    }

    if (lastError != null && lastError.isNotEmpty) {
      return ApiResult<List<Book>>.fail(lastError);
    }
    return const ApiResult<List<Book>>.success(<Book>[]);
  }

  static List<String> _scanCandidates(String raw) {
    final String trimmed = raw.trim();
    if (trimmed.isEmpty) return const <String>[];

    final String compact = trimmed.replaceAll(RegExp(r'\s+'), '');
    final String withoutPrefix = compact.replaceFirst(
      RegExp(r'^(?:ISBN(?:-1[03])?|EAN)[:\-]?', caseSensitive: false),
      '',
    );
    final String digits = withoutPrefix.replaceAll(RegExp(r'[-–—]'), '');

    return <String>{
      trimmed,
      compact,
      withoutPrefix,
      digits,
    }.where((String value) => value.isNotEmpty).toList(growable: false);
  }

  static String _normalizeCode(String value) =>
      value.replaceAll(RegExp(r'[^0-9A-Za-z]'), '').toUpperCase();

  static Future<ApiResult<Book>> book(String id) async {
    try {
      final http.Response res = await _send(
        () async => httpClient.get(
          Uri.parse('$baseUrl/catalog/$id'),
          headers: await _headers(),
        ),
      );
      final Map<String, dynamic> body = _decode(res.body);
      if (res.statusCode == 200) {
        return ApiResult<Book>.success(
          Book.fromJson(
            Map<String, dynamic>.from(body['data'] as Map? ?? <String, dynamic>{}),
          ),
        );
      }
      return ApiResult<Book>.fail(
        _errorMessage(res.statusCode, 'Detail buku tidak ditemukan.'),
      );
    } catch (_) {
      return ApiResult<Book>.fail(_networkMessage);
    }
  }

  static Future<ApiResult<void>> reserve(String bookId) async {
    try {
      final http.Response res = await _send(
        () async => httpClient.post(
          Uri.parse('$baseUrl/reservations'),
          headers: await _headers(auth: true),
          body: jsonEncode(<String, String>{'id_buku': bookId}),
        ),
      );
      if (res.statusCode == 201) {
        return const ApiResult<void>.success(null, 'Reservasi berhasil.');
      }
      return ApiResult<void>.fail(
        _errorMessage(res.statusCode, 'Reservasi gagal.'),
      );
    } catch (_) {
      return ApiResult<void>.fail(_networkMessage);
    }
  }

  static Future<ApiResult<void>> _postVoid(
    String path, {
    bool auth = false,
    Map<String, dynamic>? payload,
  }) async {
    try {
      final http.Response res = await _send(
        () async => httpClient.post(
          Uri.parse('$baseUrl$path'),
          headers: await _headers(auth: auth),
          body: payload == null ? null : jsonEncode(payload),
        ),
      );
      if (res.statusCode >= 200 && res.statusCode < 300) {
        return const ApiResult<void>.success(null, 'Berhasil.');
      }
      return ApiResult<void>.fail(
        _errorMessage(res.statusCode, 'Permintaan gagal.'),
      );
    } catch (_) {
      return ApiResult<void>.fail(_networkMessage);
    }
  }

  static Future<ApiResult<Map<String, dynamic>>> _getMap(
    String path, {
    bool auth = false,
  }) async {
    try {
      final http.Response res = await _send(
        () async => httpClient.get(
          Uri.parse('$baseUrl$path'),
          headers: await _headers(auth: auth),
        ),
      );
      final Map<String, dynamic> body = _decode(res.body);
      if (res.statusCode == 200) {
        return ApiResult<Map<String, dynamic>>.success(
          Map<String, dynamic>.from(body['data'] as Map? ?? <String, dynamic>{}),
        );
      }
      return ApiResult<Map<String, dynamic>>.fail(
        _errorMessage(res.statusCode, 'Gagal memuat data.'),
      );
    } catch (_) {
      return ApiResult<Map<String, dynamic>>.fail(_networkMessage);
    }
  }

  static Future<ApiResult<List<T>>> _getList<T>(
    String path, {
    bool auth = false,
    required T Function(Map<String, dynamic>) mapper,
  }) async {
    try {
      final http.Response res = await _send(
        () async => httpClient.get(
          Uri.parse('$baseUrl$path'),
          headers: await _headers(auth: auth),
        ),
      );
      final Map<String, dynamic> body = _decode(res.body);
      if (res.statusCode == 200) {
        final List<T> data = (body['data'] as List? ?? <dynamic>[])
            .map((dynamic e) => mapper(Map<String, dynamic>.from(e as Map)))
            .toList();
        return ApiResult<List<T>>.success(data);
      }
      return ApiResult<List<T>>.fail(
        _errorMessage(res.statusCode, 'Gagal memuat data.'),
      );
    } catch (_) {
      return ApiResult<List<T>>.fail(_networkMessage);
    }
  }
}
