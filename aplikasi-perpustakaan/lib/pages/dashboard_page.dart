import 'dart:async';

import 'package:flutter/material.dart';
import 'package:package_info_plus/package_info_plus.dart';
import 'package:shared_preferences/shared_preferences.dart';

import '../models/models.dart';
import '../services/api_service.dart';
import '../services/update_service.dart';
import '../theme/app_theme.dart';
import '../utils/app_info.dart';
import '../utils/formatters.dart';
import '../widgets/brand_mark.dart';
import '../widgets/day_picker_dialog.dart';
import '../widgets/notifications_sheet.dart';
import 'book_detail_page.dart';
import 'fine_detail_page.dart';
import 'help_page.dart';
import 'loan_detail_page.dart';
import 'member_card_page.dart';
import 'scan_book_page.dart';
import 'tabs/app_tab.dart';
import 'tabs/catalog_tab.dart';
import 'tabs/home_tab.dart';
import 'tabs/loans_tab.dart';
import 'tabs/profile_tab.dart';

class DashboardPage extends StatefulWidget {
  const DashboardPage({super.key, required this.member});
  final Member member;
  @override
  State<DashboardPage> createState() => _DashboardPageState();
}

class _DashboardPageState extends State<DashboardPage>
    with WidgetsBindingObserver {
  static const String _readNotifKey = 'read_notifications_v1';

  AppTab _tab = AppTab.home;
  late Member _member;
  bool _loading = true;
  Timer? _pollTimer;
  String _error = '';
  Map<String, dynamic> _dash = <String, dynamic>{};
  List<Book> _books = <Book>[];
  List<dynamic> _categories = <dynamic>[];
  List<Loan> _loans = <Loan>[];
  List<Fine> _fines = <Fine>[];
  List<Reservation> _reservations = <Reservation>[];
  Set<String> _readNotifications = <String>{};

  String _searchQuery = '';
  String _kategori = '';
  int _catalogPage = 1;
  int _catalogLastPage = 1;
  int _catalogTotal = 0;
  bool _catalogLoadingMore = false;
  bool _catalogBusy = false;
  bool _catalogUserModified = false;
  int _refreshSequence = 0;
  int _catalogSequence = 0;
  int _catalogLoadingMoreSequence = 0;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addObserver(this);
    _member = widget.member;
    _loadReadNotifications();
    _loadAll();
    _startPolling();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      UpdateService.maybePrompt(context);
    });
  }

  void _startPolling() {
    _pollTimer?.cancel();
    _pollTimer = Timer.periodic(const Duration(seconds: 30), (_) => _loadAll());
  }

  void _stopPolling() {
    _pollTimer?.cancel();
    _pollTimer = null;
  }

  @override
  void dispose() {
    WidgetsBinding.instance.removeObserver(this);
    _stopPolling();
    super.dispose();
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    if (state == AppLifecycleState.resumed) {
      _startPolling();
      unawaited(_loadAll());
    } else if (state == AppLifecycleState.paused ||
        state == AppLifecycleState.inactive ||
        state == AppLifecycleState.hidden ||
        state == AppLifecycleState.detached) {
      _stopPolling();
    }
  }

  Future<void> _loadReadNotifications() async {
    try {
      final SharedPreferences prefs = await SharedPreferences.getInstance();
      if (!mounted) return;
      setState(
        () => _readNotifications =
            prefs.getStringList(_readNotifKey)?.toSet() ?? <String>{},
      );
    } catch (_) {
      _readNotifications = <String>{};
    }
  }

  Future<void> _saveReadNotifications() async {
    try {
      final SharedPreferences prefs = await SharedPreferences.getInstance();
      await prefs.setStringList(_readNotifKey, _readNotifications.toList());
    } catch (_) {}
  }

  Future<void> _loadAll() async {
    final int refreshSequence = ++_refreshSequence;
    final int catalogSequence = _catalogSequence;
    // Refresh/polling hanya boleh menyentuh katalog ketika katalog masih
    // dikelola oleh refresh itu sendiri (belum ada search/filter/load-more).
    final bool catalogOwnedByRefresh = !_catalogBusy && !_catalogUserModified;
    final bool initial =
        _dash.isEmpty &&
        _books.isEmpty &&
        _loans.isEmpty &&
        _fines.isEmpty &&
        _reservations.isEmpty;
    if (initial && mounted) setState(() => _loading = true);

    try {
      final List<dynamic> results = await Future.wait(<Future<dynamic>>[
        ApiService.dashboard(),
        ApiService.catalog(q: _searchQuery, kategori: _kategori),
        ApiService.loans(),
        ApiService.fines(),
        ApiService.reservations(),
        ApiService.me(),
      ]);
      if (!mounted || refreshSequence != _refreshSequence) return;

      final ApiResult<Map<String, dynamic>> dash =
          results[0] as ApiResult<Map<String, dynamic>>;
      final ApiResult<Map<String, dynamic>> catalog =
          results[1] as ApiResult<Map<String, dynamic>>;
      final ApiResult<List<Loan>> loans = results[2] as ApiResult<List<Loan>>;
      final ApiResult<List<Fine>> fines = results[3] as ApiResult<List<Fine>>;
      final ApiResult<List<Reservation>> reservations =
          results[4] as ApiResult<List<Reservation>>;
      final ApiResult<Member> me = results[5] as ApiResult<Member>;

      setState(() {
        if (dash.ok && dash.data != null) _dash = dash.data!;
        final bool catalogStillCurrent =
            catalogOwnedByRefresh &&
            catalogSequence == _catalogSequence &&
            !_catalogBusy &&
            !_catalogUserModified;
        if (catalogStillCurrent && catalog.ok && catalog.data != null) {
          _books = List<Book>.from(
            catalog.data!['items'] as List? ?? <Book>[],
          );
          _categories = List<dynamic>.from(
            catalog.data!['categories'] as List? ?? <dynamic>[],
          );
          final Map<String, dynamic> meta = Map<String, dynamic>.from(
            catalog.data!['meta'] as Map? ?? <String, dynamic>{},
          );
          _catalogPage = (meta['current_page'] as num?)?.toInt() ?? 1;
          _catalogLastPage = (meta['last_page'] as num?)?.toInt() ?? 1;
          _catalogTotal = (meta['total'] as num?)?.toInt() ?? _books.length;
        }
        if (loans.ok && loans.data != null) _loans = loans.data!;
        if (fines.ok && fines.data != null) _fines = fines.data!;
        if (reservations.ok && reservations.data != null) {
          _reservations = reservations.data!;
        }
        if (me.ok && me.data != null) _member = me.data!;
        _loading = false;
        final Iterable<ApiResult<dynamic>> gagal = <ApiResult<dynamic>>[
          dash,
          if (catalogStillCurrent) catalog,
          loans,
          fines,
          reservations,
        ];
        _error = gagal
            .where((ApiResult<dynamic> r) => !r.ok)
            .map((ApiResult<dynamic> r) => r.message)
            .where((String m) => m.isNotEmpty)
            .take(1)
            .join();
      });
    } catch (_) {
      if (!mounted || refreshSequence != _refreshSequence) return;
      setState(() => _loading = false);
    }
  }

  Future<void> _loadCatalog({bool reset = true}) async {
    if (!mounted) return;
    if (!reset && _catalogLoadingMore) return;
    if (!reset && _catalogPage >= _catalogLastPage) return;

    final int sequence = ++_catalogSequence;
    final int nextPage = reset ? 1 : _catalogPage + 1;
    _catalogBusy = true;

    if (reset) {
      _catalogUserModified = _searchQuery.isNotEmpty || _kategori.isNotEmpty;
      _catalogLoadingMore = false;
      _catalogLoadingMoreSequence = 0;
    } else {
      _catalogUserModified = true;
      _catalogLoadingMoreSequence = sequence;
      setState(() => _catalogLoadingMore = true);
    }

    try {
      final ApiResult<Map<String, dynamic>> result = await ApiService.catalog(
        q: _searchQuery,
        kategori: _kategori,
        page: nextPage,
      );
      if (!mounted || sequence != _catalogSequence) return;

      if (result.ok && result.data != null) {
        final List<Book> items = List<Book>.from(
          result.data!['items'] as List? ?? <Book>[],
        );
        final Map<String, dynamic> meta = Map<String, dynamic>.from(
          result.data!['meta'] as Map? ?? <String, dynamic>{},
        );
        setState(() {
          _books = reset ? items : <Book>[..._books, ...items];
          _categories = List<dynamic>.from(
            result.data!['categories'] as List? ?? _categories,
          );
          _catalogPage = (meta['current_page'] as num?)?.toInt() ?? nextPage;
          _catalogLastPage = (meta['last_page'] as num?)?.toInt() ?? nextPage;
          _catalogTotal = (meta['total'] as num?)?.toInt() ?? _books.length;
          _catalogLoadingMore = false;
          _catalogLoadingMoreSequence = 0;
        });
      } else if (mounted) {
        setState(() {
          _catalogLoadingMore = false;
          _catalogLoadingMoreSequence = 0;
        });
        _toast(result.message.isEmpty ? 'Gagal memuat katalog.' : result.message);
      }
    } catch (_) {
      if (!mounted || sequence != _catalogSequence) return;
      setState(() {
        _catalogLoadingMore = false;
        _catalogLoadingMoreSequence = 0;
      });
      _toast('Gagal memuat katalog.');
    } finally {
      _catalogBusy = false;
      // Urutan usang tidak boleh mematikan indikator milik request yang baru.
      if (mounted &&
          sequence != _catalogSequence &&
          sequence == _catalogLoadingMoreSequence) {
        setState(() => _catalogLoadingMore = false);
        _catalogLoadingMoreSequence = 0;
      }
    }
  }

  void _search(String query) {
    if (!mounted) return;
    setState(() => _searchQuery = query);
    unawaited(_loadCatalog());
  }

  void _selectCategory(String id) {
    if (!mounted) return;
    setState(() => _kategori = id);
    unawaited(_loadCatalog());
  }

  Future<ApiResult<void>> _reserve(String bookId) async {
    final ApiResult<void> result = await ApiService.reserve(bookId);
    if (result.ok) unawaited(_loadAll());
    return result;
  }

  Future<ApiResult<Loan>> _loan(String bookId, int durasiHari) async {
    final ApiResult<Loan> result = await ApiService.createLoan(
      idBuku: <String>[bookId],
      durasiHari: durasiHari,
    );
    if (result.ok) unawaited(_loadAll());
    return result;
  }

  Future<ApiResult<void>> _renew(String loanId, int hari) async {
    final ApiResult<void> result = await ApiService.renewLoan(
      loanId,
      hari: hari,
    );
    if (result.ok) unawaited(_loadAll());
    return result;
  }

  Future<void> _renewFromList(Loan loan) async {
    final int? hari = await showDayPickerDialog(
      context: context,
      title: 'Perpanjang Peminjaman',
      message:
          'Perpanjang ${loan.id}. Perpanjangan hanya dapat dilakukan 1 kali dan maksimal 7 hari.',
      confirmLabel: 'Perpanjang',
      initial: 7,
      min: 1,
      max: 7,
      preview: (int days) =>
          'Jatuh tempo baru: ${formatTanggal(tambahHari(loan.jatuhTempo, days))}',
    );
    if (hari == null) return;
    final ApiResult<void> result = await _renew(loan.id, hari);
    _toast(
      result.message.isEmpty
          ? (result.ok ? 'Berhasil diperpanjang.' : 'Gagal memperpanjang.')
          : result.message,
    );
  }

  Future<void> _cancelReservation(Reservation reservation) async {
    final bool? setuju = await showDialog<bool>(
      context: context,
      builder: (BuildContext context) => AlertDialog(
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(22)),
        title: const Text('Batalkan Reservasi'),
        content: Text(
          'Batalkan reservasi "${reservation.judul}"?',
          style: const TextStyle(height: 1.5),
        ),
        actions: <Widget>[
          TextButton(
            onPressed: () => Navigator.pop(context, false),
            child: const Text('Tidak'),
          ),
          FilledButton(
            onPressed: () => Navigator.pop(context, true),
            style: FilledButton.styleFrom(backgroundColor: AppColors.danger),
            child: const Text('Batalkan'),
          ),
        ],
      ),
    );
    if (setuju != true) return;
    final ApiResult<void> result = await ApiService.cancelReservation(
      reservation.id,
    );
    _toast(
      result.message.isEmpty
          ? (result.ok ? 'Reservasi dibatalkan.' : 'Gagal membatalkan.')
          : result.message,
    );
    if (result.ok) unawaited(_loadAll());
  }

  Future<ApiResult<void>> _cancelReservationById(String id) async {
    final ApiResult<void> result = await ApiService.cancelReservation(id);
    if (result.ok) unawaited(_loadAll());
    return result;
  }

  Future<void> _cancelLoan(Loan loan) async {
    final bool? setuju = await showDialog<bool>(
      context: context,
      builder: (BuildContext context) => AlertDialog(
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(22)),
        title: const Text('Batalkan Pengajuan Pinjam'),
        content: Text(
          'Batalkan pengajuan peminjaman ${loan.id}?',
          style: const TextStyle(height: 1.5),
        ),
        actions: <Widget>[
          TextButton(
            onPressed: () => Navigator.pop(context, false),
            child: const Text('Tidak'),
          ),
          FilledButton(
            onPressed: () => Navigator.pop(context, true),
            style: FilledButton.styleFrom(backgroundColor: AppColors.danger),
            child: const Text('Batalkan'),
          ),
        ],
      ),
    );
    if (setuju != true) return;
    final ApiResult<void> result = await _cancelLoanById(loan.id);
    _toast(
      result.message.isEmpty
          ? (result.ok
                ? 'Pengajuan peminjaman dibatalkan.'
                : 'Gagal membatalkan.')
          : result.message,
    );
  }

  Future<ApiResult<void>> _cancelLoanById(String id) async {
    final ApiResult<void> result = await ApiService.cancelLoan(id);
    if (result.ok) unawaited(_loadAll());
    return result;
  }

  void _openBook(Book book) {
    Reservation? activeReservation;
    for (final Reservation r in _reservations) {
      if (r.idBuku == book.id && r.bisaDibatalkan) {
        activeReservation = r;
        break;
      }
    }

    Loan? activeLoan;
    for (final Loan loan in _loans) {
      if (loan.aktif &&
          loan.details.any(
            (LoanDetail d) => d.idBuku == book.id && !d.sudahKembali,
          )) {
        activeLoan = loan;
        break;
      }
    }

    Navigator.of(context).push(
      MaterialPageRoute<void>(
        builder: (BuildContext context) => BookDetailPage(
          book: book,
          onReserve: _reserve,
          onLoan: _loan,
          activeReservation: activeReservation,
          activeLoan: activeLoan,
          onCancelReservation: _cancelReservationById,
          onCancelLoan: _cancelLoanById,
        ),
      ),
    );
  }

  Future<void> _openBookById(String id) async {
    for (final Book book in _books) {
      if (book.id == id) {
        _openBook(book);
        return;
      }
    }
    final ApiResult<Book> result = await ApiService.book(id);
    if (!mounted) return;
    if (result.ok && result.data != null) {
      _openBook(result.data!);
      return;
    }
    _toast(
      result.message.isEmpty ? 'Detail buku tidak ditemukan.' : result.message,
    );
  }

  void _openLoan(Loan loan) {
    Navigator.of(context).push(
      MaterialPageRoute<void>(
        builder: (BuildContext context) => LoanDetailPage(
          loan: loan,
          onRenew: _renew,
          onCancel: _cancelLoanById,
          onChanged: () => unawaited(_loadAll()),
        ),
      ),
    );
  }

  void _openFine(Fine fine) {
    Navigator.of(context).push(
      MaterialPageRoute<void>(
        builder: (BuildContext context) => FineDetailPage(fine: fine),
      ),
    );
  }

  void _openCard() {
    Navigator.of(context).push(
      MaterialPageRoute<void>(
        builder: (BuildContext context) => MemberCardPage(member: _member),
      ),
    );
  }

  Future<void> _openScanner() async {
    final Book? book = await Navigator.of(context).push<Book>(
      MaterialPageRoute<Book>(
        builder: (BuildContext context) => const ScanBookPage(),
      ),
    );
    if (!mounted || book == null) return;
    _openBook(book);
  }

  Widget _scanNavButton() {
    return Container(
      width: 40,
      height: 40,
      decoration: BoxDecoration(
        color: AppColors.primary,
        shape: BoxShape.circle,
        boxShadow: <BoxShadow>[
          BoxShadow(
            color: AppColors.primaryDark.withValues(alpha: 0.3),
            blurRadius: 10,
            offset: const Offset(0, 4),
          ),
        ],
      ),
      child: const Icon(
        Icons.qr_code_scanner_rounded,
        color: Colors.white,
        size: 21,
      ),
    );
  }

  void _openHelp() {
    Navigator.of(context).push(
      MaterialPageRoute<void>(
        builder: (BuildContext context) => const HelpPage(),
      ),
    );
  }

  Future<void> _editProfile() async {
    final TextEditingController email = TextEditingController(
      text: _member.email ?? '',
    );
    final TextEditingController telepon = TextEditingController(
      text: _member.noTelepon ?? '',
    );
    final GlobalKey<FormState> formKey = GlobalKey<FormState>();

    final bool? simpan = await showDialog<bool>(
      context: context,
      builder: (BuildContext context) => AlertDialog(
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(22)),
        title: const Text('Ubah Profil'),
        content: Form(
          key: formKey,
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: <Widget>[
              TextFormField(
                controller: email,
                keyboardType: TextInputType.emailAddress,
                decoration: const InputDecoration(
                  labelText: 'Email',
                  prefixIcon: Icon(Icons.mail_outline_rounded),
                ),
                validator: (String? value) {
                  if (value == null || value.trim().isEmpty) {
                    return 'Email wajib diisi';
                  }
                  if (!value.contains('@') || !value.contains('.')) {
                    return 'Format email tidak valid';
                  }
                  return null;
                },
              ),
              const SizedBox(height: 10),
              TextFormField(
                controller: telepon,
                keyboardType: TextInputType.phone,
                decoration: const InputDecoration(
                  labelText: 'Nomor telepon',
                  prefixIcon: Icon(Icons.phone_outlined),
                ),
              ),
            ],
          ),
        ),
        actions: <Widget>[
          TextButton(
            onPressed: () => Navigator.pop(context, false),
            child: const Text('Batal'),
          ),
          FilledButton(
            onPressed: () {
              if (formKey.currentState?.validate() ?? false) {
                Navigator.pop(context, true);
              }
            },
            child: const Text('Simpan'),
          ),
        ],
      ),
    );

    if (simpan == true) {
      final ApiResult<Member> result = await ApiService.updateProfile(
        email: email.text.trim(),
        noTelepon: telepon.text.trim(),
      );
      if (!mounted) return;
      _toast(result.message);
      if (result.ok && result.data != null) {
        setState(() => _member = result.data!);
      }
    }
    email.dispose();
    telepon.dispose();
  }

  Future<void> _changePassword() async {
    final TextEditingController current = TextEditingController();
    final TextEditingController baru = TextEditingController();
    final TextEditingController konfirmasi = TextEditingController();
    final GlobalKey<FormState> formKey = GlobalKey<FormState>();
    bool obscure = true;

    final bool? simpan = await showDialog<bool>(
      context: context,
      builder: (BuildContext context) => StatefulBuilder(
        builder: (BuildContext context, StateSetter setLocal) => AlertDialog(
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(22),
          ),
          title: const Text('Ubah Password'),
          content: Form(
            key: formKey,
            child: SingleChildScrollView(
              child: Column(
                mainAxisSize: MainAxisSize.min,
                children: <Widget>[
                  TextFormField(
                    controller: current,
                    obscureText: obscure,
                    decoration: const InputDecoration(
                      labelText: 'Password saat ini',
                      prefixIcon: Icon(Icons.lock_outline_rounded),
                    ),
                    validator: (String? value) => value == null || value.isEmpty
                        ? 'Password saat ini wajib diisi'
                        : null,
                  ),
                  const SizedBox(height: 10),
                  TextFormField(
                    controller: baru,
                    obscureText: obscure,
                    decoration: InputDecoration(
                      labelText: 'Password baru',
                      prefixIcon: const Icon(Icons.password_rounded),
                      suffixIcon: IconButton(
                        onPressed: () => setLocal(() => obscure = !obscure),
                        icon: Icon(
                          obscure
                              ? Icons.visibility_outlined
                              : Icons.visibility_off_outlined,
                        ),
                      ),
                    ),
                    validator: (String? value) =>
                        value == null || value.length < 8
                        ? 'Minimal 8 karakter'
                        : null,
                  ),
                  const SizedBox(height: 10),
                  TextFormField(
                    controller: konfirmasi,
                    obscureText: obscure,
                    decoration: const InputDecoration(
                      labelText: 'Konfirmasi password baru',
                      prefixIcon: Icon(Icons.password_rounded),
                    ),
                    validator: (String? value) =>
                        value != baru.text ? 'Konfirmasi tidak sama' : null,
                  ),
                ],
              ),
            ),
          ),
          actions: <Widget>[
            TextButton(
              onPressed: () => Navigator.pop(context, false),
              child: const Text('Batal'),
            ),
            FilledButton(
              onPressed: () {
                if (formKey.currentState?.validate() ?? false) {
                  Navigator.pop(context, true);
                }
              },
              child: const Text('Simpan'),
            ),
          ],
        ),
      ),
    );

    if (simpan == true) {
      final ApiResult<void> result = await ApiService.changePassword(
        current: current.text,
        password: baru.text,
        confirm: konfirmasi.text,
      );
      if (!mounted) return;
      _toast(
        result.message.isEmpty
            ? (result.ok ? 'Password diubah.' : 'Gagal mengubah password.')
            : result.message,
      );
    }
    current.dispose();
    baru.dispose();
    konfirmasi.dispose();
  }

  Future<void> _about() async {
    final PackageInfo? info = await packageInfoOrNull();
    if (!mounted) return;
    final String version = appVersionText(info);
    showAboutDialog(
      context: context,
      applicationName: 'SiPustaka',
      applicationVersion: version.isEmpty ? null : version,
      applicationIcon: const BrandMark(size: 44),
      children: const <Widget>[
        SizedBox(height: 8),
        Text(
          'Aplikasi anggota Perpustakaan Universitas Putra Bangsa. '
          'Membantu pencarian koleksi, pemantauan pinjaman, denda, reservasi, dan kartu anggota digital.',
          style: TextStyle(height: 1.5),
        ),
      ],
    );
  }

  Future<void> _privacy() async {
    await showDialog<void>(
      context: context,
      builder: (BuildContext context) => AlertDialog(
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(22)),
        title: const Text('Kebijakan Privasi'),
        content: const SingleChildScrollView(
          child: Text(
            'Data anggota digunakan hanya untuk layanan perpustakaan: verifikasi keanggotaan, peminjaman, '
            'pengembalian, denda, dan reservasi.\n\n'
            'Akses data dibatasi berdasarkan peran petugas. Aplikasi tidak membagikan data pribadi kepada pihak '
            'ketiga tanpa izin, kecuali diwajibkan oleh kebijakan kampus atau hukum yang berlaku.\n\n'
            'Anda dapat memperbarui email dan nomor telepon melalui menu Ubah Profil. Hubungi petugas jika ingin '
            'menonaktifkan akun.',
            style: TextStyle(height: 1.6, fontSize: 12.5),
          ),
        ),
        actions: <Widget>[
          FilledButton(
            onPressed: () => Navigator.pop(context),
            child: const Text('Mengerti'),
          ),
        ],
      ),
    );
  }

  Future<void> _logout() async {
    final bool? keluar = await showDialog<bool>(
      context: context,
      builder: (BuildContext context) => AlertDialog(
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(22)),
        title: const Text('Keluar dari Akun'),
        content: const Text(
          'Anda perlu masuk kembali untuk mengakses layanan perpustakaan.',
        ),
        actions: <Widget>[
          TextButton(
            onPressed: () => Navigator.pop(context, false),
            child: const Text('Batal'),
          ),
          FilledButton(
            onPressed: () => Navigator.pop(context, true),
            style: FilledButton.styleFrom(backgroundColor: AppColors.danger),
            child: const Text('Keluar'),
          ),
        ],
      ),
    );
    if (keluar != true) return;
    await ApiService.logout();
    if (!mounted) return;
    Navigator.of(context)
        .pushNamedAndRemoveUntil('/', (Route<dynamic> route) => false);
  }

  String _loanBookSummary(Loan loan) {
    final List<String> titles = loan.details
        .map((LoanDetail d) => d.judul.trim())
        .where((String t) => t.isNotEmpty && t != '-')
        .toList();
    if (titles.isEmpty) return loan.id;
    return titles.join(', ');
  }

  List<AppNotification> get _notifications {
    final List<AppNotification> items = <AppNotification>[];
    for (final Loan loan in _loans) {
      final String bukuLabel = _loanBookSummary(loan);
      if (loan.sedangDipinjam && loan.overdue) {
        items.add(
          AppNotification(
            id: 'overdue-${loan.id}',
            type: AppNotificationType.overdue,
            title: 'Buku terlambat dikembalikan',
            message:
                '$bukuLabel (${loan.id}) melewati jatuh tempo ${formatTanggal(loan.jatuhTempo)}. Kembalikan segera untuk mencegah denda bertambah.',
            waktu: loan.jatuhTempo,
            reference: loan.id,
          ),
        );
      } else if (loan.sedangDipinjam && loan.jatuhTempoDekat) {
        items.add(
          AppNotification(
            id: 'due-${loan.id}-${loan.jatuhTempo}',
            type: AppNotificationType.dueSoon,
            title: 'Jatuh tempo dalam ${loan.sisaHari} hari',
            message:
                '$bukuLabel (${loan.id}) jatuh tempo ${formatTanggal(loan.jatuhTempo)}. Perpanjang atau kembalikan tepat waktu.',
            waktu: loan.jatuhTempo,
            reference: loan.id,
          ),
        );
      } else if (loan.menunggu) {
        items.add(
          AppNotification(
            id: 'loan-pending-${loan.id}',
            type: AppNotificationType.loan,
            title: 'Menunggu ACC petugas',
            message:
                'Pengajuan pinjam $bukuLabel (${loan.id}) sedang menunggu persetujuan di meja sirkulasi.',
            waktu: loan.pinjam,
            reference: loan.id,
          ),
        );
      } else if (loan.sedangDipinjam && selisihHariTanggal(loan.pinjam) >= -3) {
        items.add(
          AppNotification(
            id: 'loan-approved-${loan.id}',
            type: AppNotificationType.loan,
            title: 'Peminjaman disetujui',
            message:
                '$bukuLabel (${loan.id}) telah disetujui petugas. Jatuh tempo ${formatTanggal(loan.jatuhTempo)}.',
            waktu: loan.pinjam,
            reference: loan.id,
          ),
        );
      } else if (loan.ditolak && selisihHariTanggal(loan.pinjam) >= -7) {
        items.add(
          AppNotification(
            id: 'loan-rejected-${loan.id}',
            type: AppNotificationType.loan,
            title: 'Pengajuan peminjaman ditolak',
            message:
                'Pengajuan $bukuLabel (${loan.id}) ditolak petugas. Periksa kuota, stok, atau konfirmasi di meja sirkulasi.',
            waktu: loan.pinjam,
            reference: loan.id,
          ),
        );
      }
    }
    for (final Fine fine in _fines) {
      if (fine.belumLunas) {
        items.add(
          AppNotification(
            id: 'fine-${fine.id}',
            type: AppNotificationType.fine,
            title: 'Tagihan denda ${formatRupiah(fine.total)}',
            message:
                '${fine.jenis}${fine.judul != null ? ' • ${fine.judul}' : ''}. Lunasi di meja sirkulasi.',
            reference: fine.id,
          ),
        );
      } else if (fine.lunas &&
          fine.tanggalBayar != null &&
          selisihHariTanggal(fine.tanggalBayar) >= -3) {
        items.add(
          AppNotification(
            id: 'fine-paid-${fine.id}',
            type: AppNotificationType.fine,
            title: 'Denda lunas ${formatRupiah(fine.total)}',
            message:
                'Pembayaran denda ${fine.jenis.toLowerCase()}${fine.metode != null ? ' via ${fine.metode}' : ''} telah tercatat lunas.',
            waktu: fine.tanggalBayar,
            reference: fine.id,
          ),
        );
      }
    }
    for (final Reservation reservation in _reservations.where(
      (Reservation r) => r.siapDiambil,
    )) {
      final String batasText = reservation.batasAmbil != null
          ? 'sebelum ${formatTanggal(reservation.batasAmbil, denganWaktu: true)}'
          : 'dalam 1x24 jam';
      items.add(
        AppNotification(
          id: 'reservation-${reservation.id}',
          type: AppNotificationType.reservation,
          title: 'Reservasi siap diambil',
          message:
              '${reservation.judul} sudah tersedia. Ambil $batasText di meja sirkulasi.',
          waktu: reservation.batasAmbil ?? reservation.tanggal,
          reference: reservation.id,
        ),
      );
    }
    for (final Reservation reservation in _reservations.where(
      (Reservation r) => r.menunggu,
    )) {
      final String posisiText = reservation.posisiAntrean != null
          ? 'Antrean ke-${reservation.posisiAntrean}${reservation.jumlahAntrean != null ? ' dari ${reservation.jumlahAntrean}' : ''}'
          : 'Dalam daftar tunggu';
      final String estimasiText = reservation.estimasiTersedia != null
          ? ' (perkiraan tersedia ${formatTanggal(reservation.estimasiTersedia)})'
          : '';
      items.add(
        AppNotification(
          id: 'reservation-queue-${reservation.id}',
          type: AppNotificationType.reservation,
          title: 'Reservasi dalam antrean',
          message: '${reservation.judul} • $posisiText$estimasiText.',
          waktu: reservation.tanggal,
          reference: reservation.id,
        ),
      );
    }
    for (final Reservation reservation in _reservations.where(
      (Reservation r) =>
          r.batal &&
          r.alasanBatal != null &&
          r.alasanBatal != 'Dibatalkan anggota',
    )) {
      items.add(
        AppNotification(
          id: 'reservation-cancel-${reservation.id}',
          type: AppNotificationType.reservation,
          title: reservation.kedaluwarsa
              ? 'Reservasi kedaluwarsa'
              : 'Reservasi dibatalkan',
          message:
              '${reservation.judul} (${reservation.alasanBatal}). Anda dapat membuat reservasi ulang jika diperlukan.',
          waktu: reservation.tanggal,
          reference: reservation.id,
        ),
      );
    }
    items.add(
      const AppNotification(
        id: 'info-layanan',
        type: AppNotificationType.info,
        title: 'Jam layanan perpustakaan',
        message: 'Senin-Jumat 08.00-16.00 WIB, Sabtu 08.00-12.00 WIB. Layanan sirkulasi tutup pada hari Minggu.',
      ),
    );
    const Map<AppNotificationType, int> prioritas = <AppNotificationType, int>{
      AppNotificationType.overdue: 0,
      AppNotificationType.fine: 1,
      AppNotificationType.reservation: 2,
      AppNotificationType.dueSoon: 3,
      AppNotificationType.loan: 4,
      AppNotificationType.info: 5,
    };
    items.sort(
      (AppNotification a, AppNotification b) =>
          prioritas[a.type]!.compareTo(prioritas[b.type]!),
    );
    return items;
  }

  int get _unreadCount => _notifications
      .where((AppNotification n) => !_readNotifications.contains(n.id))
      .length;

  void _markRead(String id) {
    if (_readNotifications.add(id)) {
      setState(() {});
      unawaited(_saveReadNotifications());
    }
  }

  void _markAllRead() {
    setState(
      () => _readNotifications = _notifications
          .map((AppNotification n) => n.id)
          .toSet(),
    );
    unawaited(_saveReadNotifications());
  }

  void _openNotification(AppNotification notification) {
    switch (notification.type) {
      case AppNotificationType.overdue:
      case AppNotificationType.dueSoon:
      case AppNotificationType.loan:
        for (final Loan loan in _loans) {
          if (loan.id == notification.reference) {
            _openLoan(loan);
            return;
          }
        }
        setState(() => _tab = AppTab.loans);
      case AppNotificationType.fine:
        for (final Fine fine in _fines) {
          if (fine.id == notification.reference) {
            _openFine(fine);
            return;
          }
        }
        setState(() => _tab = AppTab.loans);
      case AppNotificationType.reservation:
        setState(() => _tab = AppTab.loans);
      case AppNotificationType.info:
        _openHelp();
    }
  }

  Future<void> _openNotifications() async {
    await showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      useSafeArea: true,
      backgroundColor: Colors.transparent,
      builder: (BuildContext context) {
        return NotificationsSheet(
          notifications: _notifications,
          readIds: _readNotifications,
          onMarkRead: _markRead,
          onMarkAllRead: _markAllRead,
          onOpen: _openNotification,
        );
      },
    );
  }

  void _toast(String message) {
    if (!mounted) return;
    ScaffoldMessenger.of(context)
      ..hideCurrentSnackBar()
      ..showSnackBar(
        SnackBar(content: Text(message), backgroundColor: AppColors.ink),
      );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppColors.background,
      appBar: AppBar(
        backgroundColor: Colors.white,
        surfaceTintColor: Colors.white,
        elevation: 0,
        titleSpacing: 16,
        title: const Row(
          children: <Widget>[
            BrandMark(size: 30),
            SizedBox(width: 9),
            Text(
              'SiPustaka',
              style: TextStyle(
                color: AppColors.ink,
                fontWeight: FontWeight.w900,
                fontSize: 17,
              ),
            ),
          ],
        ),
        actions: <Widget>[
          IconButton(
            onPressed: _loading ? null : _loadAll,
            tooltip: 'Muat ulang',
            icon: const Icon(Icons.refresh_rounded, color: AppColors.primary),
          ),
          IconButton(
            onPressed: _loading ? null : _openNotifications,
            tooltip: 'Notifikasi',
            icon: Badge.count(
              count: _unreadCount,
              isLabelVisible: _unreadCount > 0,
              backgroundColor: AppColors.danger,
              child: const Icon(
                Icons.notifications_none_rounded,
                color: AppColors.ink,
              ),
            ),
          ),
          const SizedBox(width: 4),
        ],
      ),
      body: _loading
          ? const Center(
              child: CircularProgressIndicator(color: AppColors.primary),
            )
          : IndexedStack(
              index: _tab.index,
              children: <Widget>[
                HomeTab(
                  member: _member,
                  summary: _dash,
                  loans: _loans,
                  fines: _fines,
                  reservations: _reservations,
                  recommendations: _books
                      .where((Book book) => book.tersedia)
                      .take(8)
                      .toList(),
                  error: _error,
                  onRefresh: _loadAll,
                  onOpenCard: _openCard,
                  onOpenBook: _openBook,
                  onOpenLoan: _openLoan,
                  onOpenFine: _openFine,
                  onOpenHelp: _openHelp,
                  onTab: (AppTab tab) => setState(() => _tab = tab),
                ),
                CatalogTab(
                  books: _books,
                  categories: _categories,
                  query: _searchQuery,
                  categoryId: _kategori,
                  total: _catalogTotal,
                  loadingMore: _catalogLoadingMore,
                  hasMore: _catalogPage < _catalogLastPage,
                  onSearch: _search,
                  onCategory: _selectCategory,
                  onRefresh: _loadAll,
                  onLoadMore: () => _loadCatalog(reset: false),
                  onOpenBook: _openBook,
                ),
                LoansTab(
                  loans: _loans,
                  fines: _fines,
                  reservations: _reservations,
                  onRefresh: _loadAll,
                  onOpenLoan: _openLoan,
                  onOpenFine: _openFine,
                  onOpenReservationBook: _openBookById,
                  onRenew: _renewFromList,
                  onCancelLoan: _cancelLoan,
                  onCancelReservation: _cancelReservation,
                ),
                ProfileTab(
                  member: _member,
                  summary: _dash,
                  onOpenCard: _openCard,
                  onEditProfile: _editProfile,
                  onChangePassword: _changePassword,
                  onHelp: _openHelp,
                  onAbout: _about,
                  onPrivacy: _privacy,
                  onLogout: _logout,
                ),
              ],
            ),
      bottomNavigationBar: NavigationBar(
        selectedIndex: _tab.index < 2 ? _tab.index : _tab.index + 1,
        onDestinationSelected: (int index) {
          if (index == 2) {
            unawaited(_openScanner());
            return;
          }
          setState(() => _tab = AppTab.values[index < 2 ? index : index - 1]);
        },
        destinations: <NavigationDestination>[
          const NavigationDestination(
            icon: Icon(Icons.home_outlined),
            selectedIcon: Icon(Icons.home_rounded),
            label: 'Beranda',
          ),
          const NavigationDestination(
            icon: Icon(Icons.search_rounded),
            label: 'Katalog',
          ),
          NavigationDestination(
            icon: _scanNavButton(),
            selectedIcon: _scanNavButton(),
            label: 'Scan',
          ),
          const NavigationDestination(
            icon: Icon(Icons.menu_book_outlined),
            selectedIcon: Icon(Icons.menu_book_rounded),
            label: 'Pinjaman',
          ),
          const NavigationDestination(
            icon: Icon(Icons.person_outline_rounded),
            selectedIcon: Icon(Icons.person_rounded),
            label: 'Profil',
          ),
        ],
      ),
    );
  }
}
