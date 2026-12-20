import 'dart:convert';

import 'package:aplikasi_perpustakaan/models/models.dart';
import 'package:aplikasi_perpustakaan/services/api_service.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:shared_preferences/shared_preferences.dart';

class _MemoryTokenStore implements TokenStore {
  String? value;
  int reads = 0;
  int writes = 0;
  int deletes = 0;

  @override
  Future<String?> read() async {
    reads++;
    return value;
  }

  @override
  Future<void> write(String value) async {
    writes++;
    this.value = value;
  }

  @override
  Future<void> delete() async {
    deletes++;
    value = null;
  }
}

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();

  late _MemoryTokenStore store;
  late http.Client previousClient;
  late TokenStore previousStore;
  late void Function()? previousHandler;

  setUp(() async {
    SharedPreferences.setMockInitialValues(<String, Object>{});
    store = _MemoryTokenStore();
    previousClient = ApiService.httpClient;
    previousStore = ApiService.tokenStore;
    previousHandler = ApiService.onUnauthorized;

    ApiService.tokenStore = store;
    ApiService.onUnauthorized = null;
    // saveToken juga mereset penanda "sudah unauthorized" antar test.
    await ApiService.saveToken('__seed__', persist: false);
    await ApiService.clearToken();
    store.reads = 0;
    store.writes = 0;
    store.deletes = 0;
  });

  tearDown(() {
    ApiService.httpClient = previousClient;
    ApiService.tokenStore = previousStore;
    ApiService.onUnauthorized = previousHandler;
  });

  test('token tanpa Ingat saya hanya hidup di memory', () async {
    await ApiService.saveToken('session-token', persist: false);

    expect(await ApiService.getToken(), 'session-token');
    expect(store.value, isNull, reason: 'tidak boleh masuk secure storage');
    expect(store.writes, 0);
    expect(store.deletes, 1);

    final SharedPreferences prefs = await SharedPreferences.getInstance();
    expect(prefs.getString('auth_token'), isNull);

    await ApiService.clearToken();
    expect(await ApiService.getToken(), isNull);
  });

  test('token persisten memakai secure storage dan token lama dimigrasikan',
      () async {
    await ApiService.saveToken('persisted-token', persist: true);
    expect(store.value, 'persisted-token');
    expect(store.writes, 1);

    await ApiService.clearToken();
    await store.write('persisted-token');
    expect(await ApiService.getToken(), 'persisted-token');

    final SharedPreferences prefs = await SharedPreferences.getInstance();
    await prefs.setString('auth_token', 'legacy-token');
    await prefs.remove('auth_token_migrated_v1');
    await store.delete();

    expect(await ApiService.getToken(), 'legacy-token');
    expect(store.value, 'legacy-token');
    expect(prefs.getString('auth_token'), isNull);
    expect(prefs.getBool('auth_token_migrated_v1'), isTrue);
  });

  test('401 menghapus token dan memanggil handler sekali', () async {
    await ApiService.saveToken('expired-token', persist: false);
    int handlerCalls = 0;
    ApiService.onUnauthorized = () => handlerCalls++;
    ApiService.httpClient = MockClient((http.Request request) async {
      return http.Response(
        jsonEncode(<String, dynamic>{
          'message': 'Unauthenticated. secret backend detail',
          'errors': <String, dynamic>{'token': <String>['rahasia']},
        }),
        401,
      );
    });

    final ApiResult<Member> result = await ApiService.me();

    expect(result.ok, isFalse);
    expect(result.message, 'Sesi berakhir. Silakan masuk lagi.');
    expect(result.message, isNot(contains('secret')));
    expect(result.message, isNot(contains('rahasia')));
    expect(handlerCalls, 1);
    expect(await ApiService.getToken(), isNull);
  });

  test('beberapa 403 bersamaan hanya memicu satu handler', () async {
    await ApiService.saveToken('expired-token', persist: false);
    int handlerCalls = 0;
    ApiService.onUnauthorized = () => handlerCalls++;
    ApiService.httpClient = MockClient(
      (http.Request request) async => http.Response('{}', 403),
    );

    final List<dynamic> results = await Future.wait<dynamic>(<Future<dynamic>>[
      ApiService.me(),
      ApiService.dashboard(),
      ApiService.loans(),
    ]);

    expect(results, everyElement(isA<ApiResult<dynamic>>()));
    for (final dynamic result in results) {
      expect((result as ApiResult<dynamic>).ok, isFalse);
    }
    expect(handlerCalls, 1);
  });

  test('boot me dengan notifyUnauthorized=false tidak menavigasi', () async {
    await ApiService.saveToken('expired-token', persist: false);
    int handlerCalls = 0;
    ApiService.onUnauthorized = () => handlerCalls++;
    ApiService.httpClient = MockClient(
      (http.Request request) async => http.Response('{}', 401),
    );

    final ApiResult<Member> result = await ApiService.me(
      notifyUnauthorized: false,
    );

    expect(result.ok, isFalse);
    expect(handlerCalls, 0);
    expect(await ApiService.getToken(), isNull);
  });

  test('pesan validasi backend disanitasi dan URL tidak ikut tampil', () async {
    ApiService.httpClient = MockClient((http.Request request) async {
      return http.Response(
        jsonEncode(<String, dynamic>{
          'message': 'SQLSTATE error at ${ApiService.baseUrl}',
          'errors': <String, dynamic>{'q': <String>['detail rahasia']},
        }),
        422,
      );
    });

    final ApiResult<Map<String, dynamic>> result = await ApiService.catalog(
      q: 'buku',
    );

    expect(result.ok, isFalse);
    expect(result.message, 'Data tidak valid.');
    expect(result.message, isNot(contains(ApiService.baseUrl)));
    expect(result.message, isNot(contains('detail rahasia')));
  });

  test('kegagalan jaringan memakai pesan lokal tanpa base URL', () async {
    ApiService.httpClient = MockClient(
      (http.Request request) async => throw Exception('socket boom'),
    );

    final ApiResult<Member> result = await ApiService.me();

    expect(result.ok, isFalse);
    expect(
      result.message,
      'Tidak dapat terhubung ke server. Periksa koneksi Anda.',
    );
    expect(result.message, isNot(contains(ApiService.baseUrl)));
  });

  test('401 saat login dianggap kredensial salah, bukan sesi habis', () async {
    int handlerCalls = 0;
    ApiService.onUnauthorized = () => handlerCalls++;
    ApiService.httpClient = MockClient((http.Request request) async {
      return http.Response(
        jsonEncode(<String, dynamic>{
          'message': 'Those credentials do not match our records.',
        }),
        401,
      );
    });

    final ApiResult<Member> result = await ApiService.login(
      nimNidn: '250320588',
      password: 'salah',
    );

    expect(result.ok, isFalse);
    expect(result.message, 'NIM/NIDN atau kata sandi tidak benar.');
    expect(result.message, isNot(contains('credentials')));
    expect(handlerCalls, 0);
    expect(await ApiService.getToken(), isNull);
  });
}
