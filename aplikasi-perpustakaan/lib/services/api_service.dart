import 'dart:async';
import 'dart:convert';

import 'package:http/http.dart' as http;
import 'package:shared_preferences/shared_preferences.dart';

import '../models/models.dart';

class ApiService {
  ApiService._();
  static const String _overrideBaseUrl = String.fromEnvironment('API_BASE_URL');
  static const String _tokenKey = 'auth_token';

  static String get baseUrl {
    if (_overrideBaseUrl.isNotEmpty) {
      return _overrideBaseUrl.replaceFirst(RegExp(r'/+$'), '');
    }

    return 'https://aplikasi-perpustakaan-production-a7786afc.up.railway.app/api';
  }

  static String? _sessionToken;

  static Future<String?> getToken() async {
    final memory = _sessionToken;
    if (memory != null && memory.isNotEmpty) return memory;
    final prefs = await SharedPreferences.getInstance();
    return prefs.getString(_tokenKey);
  }

  static Future<void> saveToken(String token, {bool persist = true}) async {
    _sessionToken = token;
    final prefs = await SharedPreferences.getInstance();
    if (persist) {
      await prefs.setString(_tokenKey, token);
    } else {
      // Sesi tanpa "Ingat saya": token hanya hidup selama aplikasi berjalan.
      await prefs.remove(_tokenKey);
    }
  }

  static Future<void> clearToken() async {
    _sessionToken = null;
    final prefs = await SharedPreferences.getInstance();
    await prefs.remove(_tokenKey);
  }

  static Future<Map<String, String>> _headers({bool auth = false}) async {
    final headers = <String, String>{
      'Accept': 'application/json',
      'Content-Type': 'application/json',
    };
    if (auth) {
      final token = await getToken();
      if (token != null && token.isNotEmpty) {
        headers['Authorization'] = 'Bearer $token';
      }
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
    String? fotoPath,
  }) async {
    try {
      // Registrasi memakai multipart agar foto KTM/KTP benar-benar terkirim.
      final request = http.MultipartRequest(
        'POST',
        Uri.parse('$baseUrl/register'),
      );
      request.headers['Accept'] = 'application/json';
      final token = await getToken();
      if (token != null && token.isNotEmpty) {
        request.headers['Authorization'] = 'Bearer $token';
      }
      request.fields.addAll({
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

      final streamed = await request.send().timeout(
        const Duration(seconds: 60),
      );
      final res = await http.Response.fromStream(streamed);
      final body = _decode(res.body);
      if (res.statusCode == 201) {
        return ApiResult.success(
          Map<String, dynamic>.from(body['data'] as Map? ?? {}),
          body['message']?.toString() ?? 'Berhasil',
        );
      }
      return ApiResult.fail(
        _message(body, 'Registrasi gagal (kode ${res.statusCode}).'),
      );
    } catch (_) {
      return ApiResult.fail('Tidak dapat terhubung ke server ($baseUrl).');
    }
  }

  static Future<ApiResult<Member>> login({
    required String nimNidn,
    required String password,
    bool remember = true,
  }) async {
    try {
      final res = await http
          .post(
            Uri.parse('$baseUrl/login'),
            headers: await _headers(),
            body: jsonEncode({'nim_nidn': nimNidn, 'password': password}),
          )
          .timeout(const Duration(seconds: 20));
      final body = _decode(res.body);
      if (res.statusCode == 200) {
        final token = body['token']?.toString();
        if (token != null && token.isNotEmpty) {
          await saveToken(token, persist: remember);
        }
        return ApiResult.success(
          Member.fromJson(
            Map<String, dynamic>.from(body['data'] as Map? ?? {}),
          ),
          body['message']?.toString() ?? 'Login berhasil.',
        );
      }
      return ApiResult.fail(_message(body, 'Login gagal.'));
    } catch (_) {
      return ApiResult.fail('Tidak dapat terhubung ke server ($baseUrl).');
    }
  }

  static Future<ApiResult<Member>> me() async {
    try {
      final res = await http
          .get(Uri.parse('$baseUrl/me'), headers: await _headers(auth: true))
          .timeout(const Duration(seconds: 20));
      final body = _decode(res.body);
      if (res.statusCode == 200) {
        return ApiResult.success(
          Member.fromJson(
            Map<String, dynamic>.from(body['data'] as Map? ?? {}),
          ),
        );
      }
      return ApiResult.fail(_message(body, 'Sesi tidak valid.'));
    } catch (_) {
      return ApiResult.fail('Tidak dapat terhubung ke server ($baseUrl).');
    }
  }

  static Future<void> logout() async {
    try {
      await http
          .post(
            Uri.parse('$baseUrl/logout'),
            headers: await _headers(auth: true),
          )
          .timeout(const Duration(seconds: 10));
    } catch (_) {}
    await clearToken();
  }

  static Future<ApiResult<Member>> updateProfile({
    required String email,
    String? noTelepon,
  }) async {
    try {
      final res = await http
          .put(
            Uri.parse('$baseUrl/me'),
            headers: await _headers(auth: true),
            body: jsonEncode({'email': email, 'no_telepon': noTelepon}),
          )
          .timeout(const Duration(seconds: 20));
      final body = _decode(res.body);
      if (res.statusCode == 200) {
        return ApiResult.success(
          Member.fromJson(
            Map<String, dynamic>.from(body['data'] as Map? ?? {}),
          ),
          body['message']?.toString() ?? 'Profil diperbarui.',
        );
      }
      return ApiResult.fail(_message(body, 'Gagal memperbarui profil.'));
    } catch (_) {
      return ApiResult.fail('Tidak dapat terhubung ke server ($baseUrl).');
    }
  }

  static Future<ApiResult<void>> changePassword({
    required String current,
    required String password,
    required String confirm,
  }) async {
    try {
      final res = await http
          .put(
            Uri.parse('$baseUrl/me/password'),
            headers: await _headers(auth: true),
            body: jsonEncode({
              'current_password': current,
              'password': password,
              'password_confirmation': confirm,
            }),
          )
          .timeout(const Duration(seconds: 20));
      final body = _decode(res.body);
      if (res.statusCode == 200) {
        return ApiResult.success(
          null,
          body['message']?.toString() ?? 'Password diubah.',
        );
      }
      return ApiResult.fail(_message(body, 'Gagal mengubah password.'));
    } catch (_) {
      return ApiResult.fail('Tidak dapat terhubung ke server ($baseUrl).');
    }
  }

  static Future<ApiResult<Map<String, dynamic>>> dashboard() async =>
      _getMap('/dashboard', auth: true);

  /// Membuat transaksi peminjaman baru.
  /// [idBuku] daftar id_buku yang akan dipinjam (minimal 1).
  /// [durasiHari] lama pinjam pilihan anggota (1-14 hari).
  static Future<ApiResult<Loan>> createLoan({
    required List<String> idBuku,
    int durasiHari = 7,
  }) async {
    try {
      final res = await http
          .post(
            Uri.parse('$baseUrl/loans'),
            headers: await _headers(auth: true),
            body: jsonEncode({'id_buku': idBuku, 'durasi_hari': durasiHari}),
          )
          .timeout(const Duration(seconds: 20));
      final body = _decode(res.body);
      if (res.statusCode == 201) {
        final data = body['data'];
        return ApiResult.success(
          Loan.fromJson(Map<String, dynamic>.from(data is Map ? data : {})),
          body['message']?.toString() ?? 'Peminjaman berhasil dibuat.',
        );
      }
      return ApiResult.fail(_message(body, 'Gagal membuat peminjaman.'));
    } catch (_) {
      return ApiResult.fail('Tidak dapat terhubung ke server ($baseUrl).');
    }
  }

  static Future<ApiResult<List<Loan>>> loans() async =>
      _getList('/loans', auth: true, mapper: Loan.fromJson);
  static Future<ApiResult<List<Fine>>> fines() async =>
      _getList('/fines', auth: true, mapper: Fine.fromJson);
  static Future<ApiResult<List<Reservation>>> reservations() async =>
      _getList('/reservations', auth: true, mapper: Reservation.fromJson);
  static Future<ApiResult<void>> renewLoan(String id, {int hari = 7}) async =>
      _postVoid('/loans/$id/renew', auth: true, payload: {'hari': hari});
  static Future<ApiResult<void>> cancelLoan(String id) async =>
      _postVoid('/loans/$id/cancel', auth: true);
  static Future<ApiResult<void>> cancelReservation(String id) async =>
      _postVoid('/reservations/$id/cancel', auth: true);

  static Future<ApiResult<Map<String, dynamic>>> catalog({
    String q = '',
    String kategori = '',
    int page = 1,
  }) async {
    final uri = Uri.parse('$baseUrl/catalog').replace(
      queryParameters: {
        if (q.isNotEmpty) 'q': q,
        if (kategori.isNotEmpty) 'kategori': kategori,
        'page': '$page',
      },
    );
    try {
      final res = await http
          .get(uri, headers: await _headers())
          .timeout(const Duration(seconds: 20));
      final body = _decode(res.body);
      if (res.statusCode == 200) {
        final data = (body['data'] as List? ?? [])
            .map((e) => Book.fromJson(Map<String, dynamic>.from(e as Map)))
            .toList();
        return ApiResult.success({
          'items': data,
          'meta': body['meta'] ?? {},
          'categories': body['categories'] ?? [],
        });
      }
      return ApiResult.fail(_message(body, 'Gagal memuat katalog.'));
    } catch (_) {
      return ApiResult.fail('Tidak dapat terhubung ke server ($baseUrl).');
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

      return ApiResult.success(exact.isEmpty ? items : exact);
    }

    if (lastError != null && lastError.isNotEmpty) {
      return ApiResult.fail(lastError);
    }
    return ApiResult.success(const <Book>[]);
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
      final res = await http
          .get(Uri.parse('$baseUrl/catalog/$id'), headers: await _headers())
          .timeout(const Duration(seconds: 20));
      final body = _decode(res.body);
      if (res.statusCode == 200) {
        return ApiResult.success(
          Book.fromJson(Map<String, dynamic>.from(body['data'] as Map? ?? {})),
        );
      }
      return ApiResult.fail(_message(body, 'Detail buku tidak ditemukan.'));
    } catch (_) {
      return ApiResult.fail('Tidak dapat terhubung ke server ($baseUrl).');
    }
  }

  static Future<ApiResult<void>> reserve(String bookId) async {
    try {
      final res = await http
          .post(
            Uri.parse('$baseUrl/reservations'),
            headers: await _headers(auth: true),
            body: jsonEncode({'id_buku': bookId}),
          )
          .timeout(const Duration(seconds: 20));
      final body = _decode(res.body);
      if (res.statusCode == 201) {
        return ApiResult.success(
          null,
          body['message']?.toString() ?? 'Reservasi berhasil.',
        );
      }
      return ApiResult.fail(_message(body, 'Reservasi gagal.'));
    } catch (_) {
      return ApiResult.fail('Tidak dapat terhubung ke server ($baseUrl).');
    }
  }

  static Future<ApiResult<void>> _postVoid(
    String path, {
    bool auth = false,
    Map<String, dynamic>? payload,
  }) async {
    try {
      final res = await http
          .post(
            Uri.parse('$baseUrl$path'),
            headers: await _headers(auth: auth),
            body: payload == null ? null : jsonEncode(payload),
          )
          .timeout(const Duration(seconds: 20));
      final body = _decode(res.body);
      if (res.statusCode >= 200 && res.statusCode < 300) {
        return ApiResult.success(
          null,
          body['message']?.toString() ?? 'Berhasil.',
        );
      }
      return ApiResult.fail(_message(body, 'Permintaan gagal.'));
    } catch (_) {
      return ApiResult.fail('Tidak dapat terhubung ke server ($baseUrl).');
    }
  }

  static Future<ApiResult<Map<String, dynamic>>> _getMap(
    String path, {
    bool auth = false,
  }) async {
    try {
      final res = await http
          .get(Uri.parse('$baseUrl$path'), headers: await _headers(auth: auth))
          .timeout(const Duration(seconds: 20));
      final body = _decode(res.body);
      if (res.statusCode == 200) {
        return ApiResult.success(
          Map<String, dynamic>.from(body['data'] as Map? ?? {}),
        );
      }
      return ApiResult.fail(_message(body, 'Gagal memuat data.'));
    } catch (_) {
      return ApiResult.fail('Tidak dapat terhubung ke server ($baseUrl).');
    }
  }

  static Future<ApiResult<List<T>>> _getList<T>(
    String path, {
    bool auth = false,
    required T Function(Map<String, dynamic>) mapper,
  }) async {
    try {
      final res = await http
          .get(Uri.parse('$baseUrl$path'), headers: await _headers(auth: auth))
          .timeout(const Duration(seconds: 20));
      final body = _decode(res.body);
      if (res.statusCode == 200) {
        final data = (body['data'] as List? ?? [])
            .map((e) => mapper(Map<String, dynamic>.from(e as Map)))
            .toList();
        return ApiResult.success(data);
      }
      return ApiResult.fail(_message(body, 'Gagal memuat data.'));
    } catch (_) {
      return ApiResult.fail('Tidak dapat terhubung ke server ($baseUrl).');
    }
  }
}
