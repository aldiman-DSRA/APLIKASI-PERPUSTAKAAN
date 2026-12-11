import 'package:flutter/material.dart';
import 'package:qr_flutter/qr_flutter.dart';

import '../models/models.dart';
import '../theme/app_theme.dart';
import '../utils/formatters.dart';
import '../widgets/app_ui.dart';

typedef ReserveAction = Future<ApiResult<void>> Function(String bookId);
typedef CancelReservationAction = Future<ApiResult<void>> Function(String id);
typedef CancelLoanAction = Future<ApiResult<void>> Function(String id);
typedef LoanAction = Future<ApiResult<Loan>> Function(
  String bookId,
  int durasiHari,
);

class BookDetailPage extends StatefulWidget {
  const BookDetailPage({
    super.key,
    required this.book,
    required this.onReserve,
    this.onLoan,
    this.activeReservation,
    this.activeLoan,
    this.onCancelReservation,
    this.onCancelLoan,
  });

  final Book book;
  final ReserveAction onReserve;

  /// Jika null, tombol "Pinjam Langsung" tidak ditampilkan.
  final LoanAction? onLoan;
  final Reservation? activeReservation;
  final Loan? activeLoan;
  final CancelReservationAction? onCancelReservation;
  final CancelLoanAction? onCancelLoan;

  @override
  State<BookDetailPage> createState() => _BookDetailPageState();
}

class _BookDetailPageState extends State<BookDetailPage> {
  bool _reserving = false;
  bool _loaning = false;
  bool _cancelling = false;
  bool _actionSubmitted = false;
  late Reservation? _activeReservation = widget.activeReservation;
  late Loan? _activeLoan = widget.activeLoan;

  Future<void> _reserve() async {
    final bool? setuju = await showDialog<bool>(
      context: context,
      builder: (BuildContext context) => AlertDialog(
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(22)),
        title: Text(
          widget.book.tersedia
              ? 'Reservasi Pengambilan'
              : 'Masuk Daftar Tunggu',
        ),
        content: Text(
          widget.book.tersedia
              ? 'Buku ini tersedia. Reservasi akan menahan buku untuk Anda selama 1x24 jam. '
                    'Ambil buku di meja sirkulasi dengan menunjukkan QR kartu anggota.'
              : 'Stok buku sedang habis. Anda akan masuk daftar tunggu dan diberi notifikasi saat buku tersedia.',
          style: const TextStyle(height: 1.5),
        ),
        actions: <Widget>[
          TextButton(
            onPressed: () => Navigator.pop(context, false),
            child: const Text('Batal'),
          ),
          FilledButton(
            onPressed: () => Navigator.pop(context, true),
            child: const Text('Ya, Reservasi'),
          ),
        ],
      ),
    );
    if (setuju != true || !mounted) return;

    setState(() => _reserving = true);
    final ApiResult<void> result = await widget.onReserve(widget.book.id);
    if (!mounted) return;
    setState(() {
      _reserving = false;
      if (result.ok) _actionSubmitted = true;
    });

    if (!result.ok) {
      ScaffoldMessenger.of(context)
        ..hideCurrentSnackBar()
        ..showSnackBar(
          SnackBar(
            content: Text(result.message),
            backgroundColor: AppColors.danger,
          ),
        );
      return;
    }

    await showDialog<void>(
      context: context,
      builder: (BuildContext context) => AlertDialog(
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(22)),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          children: <Widget>[
            Container(
              width: 64,
              height: 64,
              decoration: BoxDecoration(
                color: AppColors.success.withValues(alpha: 0.12),
                shape: BoxShape.circle,
              ),
              child: const Icon(
                Icons.check_rounded,
                color: AppColors.success,
                size: 34,
              ),
            ),
            const SizedBox(height: 14),
            const Text(
              'Reservasi Berhasil',
              style: TextStyle(fontSize: 17, fontWeight: FontWeight.w800),
            ),
            const SizedBox(height: 8),
            Text(
              result.message.isEmpty
                  ? 'Buka menu Reservasi untuk memantau status buku.'
                  : result.message,
              textAlign: TextAlign.center,
              style: const TextStyle(color: AppColors.muted, height: 1.5),
            ),
          ],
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

  Future<void> _loan() async {
    final Book book = widget.book;
    int durasi = 7;

    // Dialog konfirmasi pinjam langsung + pilihan lama pinjam
    final int? dipilih = await showDialog<int>(
      context: context,
      builder: (BuildContext context) => StatefulBuilder(
        builder: (BuildContext context, StateSetter setDialogState) =>
            AlertDialog(
              shape: RoundedRectangleBorder(
                borderRadius: BorderRadius.circular(22),
              ),
              title: const Text('Pinjam Langsung'),
              content: SingleChildScrollView(
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: <Widget>[
                    Text(
                      'Anda akan mengajukan permintaan peminjaman untuk:',
                      style: const TextStyle(
                        height: 1.5,
                        color: AppColors.muted,
                      ),
                    ),
                    const SizedBox(height: 10),
                    Container(
                      padding: const EdgeInsets.all(12),
                      decoration: BoxDecoration(
                        color: AppColors.primary.withValues(alpha: 0.07),
                        borderRadius: BorderRadius.circular(12),
                      ),
                      child: Row(
                        children: <Widget>[
                          BookCover(book: book, width: 44, height: 62),
                          const SizedBox(width: 10),
                          Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: <Widget>[
                                Text(
                                  book.judul,
                                  maxLines: 2,
                                  overflow: TextOverflow.ellipsis,
                                  style: const TextStyle(
                                    fontWeight: FontWeight.w800,
                                    fontSize: 13,
                                    color: AppColors.ink,
                                  ),
                                ),
                                const SizedBox(height: 3),
                                Text(
                                  book.penulisText,
                                  maxLines: 1,
                                  overflow: TextOverflow.ellipsis,
                                  style: const TextStyle(
                                    fontSize: 11,
                                    color: AppColors.muted,
                                  ),
                                ),
                              ],
                            ),
                          ),
                        ],
                      ),
                    ),
                    const SizedBox(height: 12),
                    Container(
                      padding: const EdgeInsets.fromLTRB(12, 10, 12, 6),
                      decoration: BoxDecoration(
                        color: Colors.white,
                        borderRadius: BorderRadius.circular(12),
                        border: Border.all(color: AppColors.line),
                      ),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: <Widget>[
                          const Text(
                            'Lama pinjam',
                            style: TextStyle(
                              fontSize: 12,
                              fontWeight: FontWeight.w800,
                              color: AppColors.ink,
                            ),
                          ),
                          Row(
                            children: <Widget>[
                              IconButton(
                                tooltip: 'Kurangi',
                                onPressed: durasi > 1
                                    ? () => setDialogState(() => durasi--)
                                    : null,
                                icon: const Icon(
                                  Icons.remove_circle_outline_rounded,
                                  color: AppColors.primary,
                                ),
                              ),
                              Expanded(
                                child: Text(
                                  '$durasi hari',
                                  textAlign: TextAlign.center,
                                  style: const TextStyle(
                                    fontSize: 16,
                                    fontWeight: FontWeight.w900,
                                    color: AppColors.ink,
                                  ),
                                ),
                              ),
                              IconButton(
                                tooltip: 'Tambah',
                                onPressed: durasi < 14
                                    ? () => setDialogState(() => durasi++)
                                    : null,
                                icon: const Icon(
                                  Icons.add_circle_outline_rounded,
                                  color: AppColors.primary,
                                ),
                              ),
                            ],
                          ),
                          const Padding(
                            padding: EdgeInsets.only(bottom: 4),
                            child: Text(
                              'Pilih 1–14 hari. Jatuh tempo dihitung saat petugas menyetujui (ACC).',
                              style: TextStyle(
                                fontSize: 10.5,
                                height: 1.4,
                                color: AppColors.muted,
                              ),
                            ),
                          ),
                        ],
                      ),
                    ),
                    const SizedBox(height: 12),
                    Container(
                      padding: const EdgeInsets.all(11),
                      decoration: BoxDecoration(
                        color: AppColors.accent.withValues(alpha: 0.1),
                        borderRadius: BorderRadius.circular(10),
                      ),
                      child: const Row(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: <Widget>[
                          Icon(
                            Icons.info_outline_rounded,
                            size: 15,
                            color: AppColors.ink,
                          ),
                          SizedBox(width: 7),
                          Expanded(
                            child: Text(
                              'Pengajuan dikirim ke petugas untuk disetujui (ACC). Setelah disetujui, ambil buku di meja sirkulasi dengan menunjukkan QR kartu anggota.',
                              style: TextStyle(
                                fontSize: 11.5,
                                height: 1.45,
                                color: AppColors.ink,
                              ),
                            ),
                          ),
                        ],
                      ),
                    ),
                  ],
                ),
              ),
              actions: <Widget>[
                TextButton(
                  onPressed: () => Navigator.pop(context),
                  child: const Text('Batal'),
                ),
                FilledButton(
                  onPressed: () => Navigator.pop(context, durasi),
                  style: FilledButton.styleFrom(
                    backgroundColor: AppColors.primary,
                  ),
                  child: const Text('Pinjam Sekarang'),
                ),
              ],
            ),
      ),
    );
    if (dipilih == null || !mounted) return;

    setState(() => _loaning = true);
    final ApiResult<Loan> result = await widget.onLoan!(book.id, dipilih);
    if (!mounted) return;
    setState(() {
      _loaning = false;
      if (result.ok) {
        _actionSubmitted = true;
        if (result.data != null) _activeLoan = result.data;
      }
    });

    if (!result.ok) {
      ScaffoldMessenger.of(context)
        ..hideCurrentSnackBar()
        ..showSnackBar(
          SnackBar(
            content: Text(result.message),
            backgroundColor: AppColors.danger,
            shape: RoundedRectangleBorder(
              borderRadius: BorderRadius.circular(12),
            ),
          ),
        );
      return;
    }

    // Dialog sukses
    await showDialog<void>(
      context: context,
      barrierDismissible: false,
      builder: (BuildContext context) {
        final Loan? loan = result.data;
        return AlertDialog(
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(22),
          ),
          contentPadding: const EdgeInsets.fromLTRB(24, 26, 24, 8),
          content: Column(
            mainAxisSize: MainAxisSize.min,
            children: <Widget>[
              Container(
                width: 66,
                height: 66,
                decoration: BoxDecoration(
                  color: AppColors.primary.withValues(alpha: 0.1),
                  shape: BoxShape.circle,
                ),
                child: const Icon(
                  Icons.menu_book_rounded,
                  color: AppColors.primary,
                  size: 32,
                ),
              ),
              const SizedBox(height: 14),
              const Text(
                'Peminjaman Diajukan',
                style: TextStyle(
                  fontSize: 17,
                  fontWeight: FontWeight.w900,
                  color: AppColors.ink,
                ),
              ),
              const SizedBox(height: 8),
              Text(
                result.message.isEmpty
                    ? 'Pengajuan peminjaman dikirim. Menunggu persetujuan petugas sebelum buku dapat diambil.'
                    : result.message,
                textAlign: TextAlign.center,
                style: const TextStyle(
                  color: AppColors.muted,
                  height: 1.5,
                  fontSize: 13,
                ),
              ),
              if (loan != null) ...<Widget>[
                const SizedBox(height: 14),
                Container(
                  width: double.infinity,
                  padding: const EdgeInsets.all(14),
                  decoration: BoxDecoration(
                    color: AppColors.field,
                    borderRadius: BorderRadius.circular(14),
                    border: Border.all(color: AppColors.line),
                  ),
                  child: Column(
                    children: <Widget>[
                      _successRow(
                        Icons.receipt_long_outlined,
                        'No. Peminjaman',
                        loan.id,
                      ),
                      const SizedBox(height: 8),
                      _successRow(
                        Icons.timelapse_rounded,
                        'Masa pinjam',
                        '${loan.durasiHari} hari',
                      ),
                      const SizedBox(height: 8),
                      _successRow(
                        Icons.event_outlined,
                        'Perkiraan jatuh tempo',
                        formatTanggal(loan.jatuhTempo),
                      ),
                      const SizedBox(height: 8),
                      _successRow(
                        Icons.inventory_2_outlined,
                        'Status',
                        loan.status,
                      ),
                    ],
                  ),
                ),
                const SizedBox(height: 10),
                Container(
                  padding: const EdgeInsets.all(10),
                  decoration: BoxDecoration(
                    color: AppColors.success.withValues(alpha: 0.08),
                    borderRadius: BorderRadius.circular(10),
                  ),
                  child: Row(
                    children: <Widget>[
                      const Icon(
                        Icons.qr_code_2_rounded,
                        size: 15,
                        color: AppColors.success,
                      ),
                      const SizedBox(width: 7),
                      const Expanded(
                        child: Text(
                          'Tunjukkan QR kartu anggota ke petugas saat mengambil buku. Jatuh tempo final dihitung dari tanggal ACC.',
                          style: TextStyle(
                            fontSize: 11,
                            height: 1.4,
                            color: AppColors.success,
                          ),
                        ),
                      ),
                    ],
                  ),
                ),
              ],
            ],
          ),
          actionsPadding: const EdgeInsets.fromLTRB(24, 0, 24, 20),
          actions: <Widget>[
            SizedBox(
              width: double.infinity,
              child: FilledButton(
                onPressed: () => Navigator.pop(context),
                style: FilledButton.styleFrom(
                  backgroundColor: AppColors.primary,
                  padding: const EdgeInsets.symmetric(vertical: 14),
                  shape: RoundedRectangleBorder(
                    borderRadius: BorderRadius.circular(12),
                  ),
                ),
                child: const Text(
                  'Lihat Pinjaman Saya',
                  style: TextStyle(fontWeight: FontWeight.w800),
                ),
              ),
            ),
          ],
        );
      },
    );
  }

  Widget _successRow(IconData icon, String label, String value) {
    return Row(
      children: <Widget>[
        Icon(icon, size: 14, color: AppColors.primary),
        const SizedBox(width: 7),
        Text(
          label,
          style: const TextStyle(fontSize: 11.5, color: AppColors.muted),
        ),
        const Spacer(),
        Text(
          value,
          style: const TextStyle(
            fontSize: 12,
            fontWeight: FontWeight.w700,
            color: AppColors.ink,
          ),
        ),
      ],
    );
  }

  @override
  Widget build(BuildContext context) {
    final Book book = widget.book;
    return Scaffold(
      backgroundColor: AppColors.background,
      appBar: AppBar(
        title: const Text(
          'Detail Buku',
          style: TextStyle(fontWeight: FontWeight.w800, fontSize: 17),
        ),
        backgroundColor: Colors.white,
        surfaceTintColor: Colors.white,
      ),
      body: ListView(
        padding: const EdgeInsets.fromLTRB(16, 16, 16, 24),
        children: <Widget>[
          _hero(book),
          const SizedBox(height: 14),
          if (_activeReservation != null) ...<Widget>[
            _activeReservationBanner(_activeReservation!),
            const SizedBox(height: 14),
          ] else if (_activeLoan != null) ...<Widget>[
            _activeLoanBanner(_activeLoan!),
            const SizedBox(height: 14),
          ],
          _availability(book),
          const SizedBox(height: 14),
          AppCard(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: <Widget>[
                const SectionHeader(title: 'Informasi Buku'),
                InfoRow(
                  label: 'ISBN',
                  value: book.isbn?.isNotEmpty == true ? book.isbn! : '-',
                  icon: Icons.qr_code_2_rounded,
                ),
                InfoRow(
                  label: 'Kategori',
                  value: book.kategori ?? '-',
                  icon: Icons.category_outlined,
                ),
                InfoRow(
                  label: 'Penerbit',
                  value: book.penerbit ?? '-',
                  icon: Icons.business_outlined,
                ),
                InfoRow(
                  label: 'Tahun terbit',
                  value: book.tahun?.toString() ?? '-',
                  icon: Icons.calendar_today_outlined,
                ),
                InfoRow(
                  label: 'Penulis',
                  value: book.penulisText,
                  icon: Icons.edit_outlined,
                ),
                InfoRow(
                  label: 'Lokasi rak',
                  value: book.lokasiText,
                  icon: Icons.shelves,
                ),
              ],
            ),
          ),
          const SizedBox(height: 14),
          AppCard(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: <Widget>[
                const SectionHeader(
                  title: 'Cara Meminjam',
                  subtitle: 'Alur peminjaman di Perpustakaan Pusat',
                ),
                _step(
                  '1',
                  'Jika stok tersedia, gunakan "Pinjam Langsung" (pilih 1–14 hari, perlu ACC petugas) atau "Reservasi Pengambilan" untuk menahan 1 eksemplar selama 1x24 jam. Jika stok habis, reservasi untuk masuk daftar tunggu.',
                ),
                _step(
                  '2',
                  'Datang ke meja sirkulasi dengan menunjukkan QR kartu anggota.',
                ),
                _step(
                  '3',
                  'Petugas menyetujui (ACC) pengajuan di dashboard. Status pinjaman berubah menjadi "Dipinjam".',
                ),
                _step(
                  '4',
                  'Lama pinjam dipilih sendiri 1–14 hari dan dihitung saat ACC. Perpanjangan maksimal 7 hari, hanya 1 kali.',
                ),
              ],
            ),
          ),
          const SizedBox(height: 14),
          AppCard(
            child: Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: <Widget>[
                Container(
                  padding: const EdgeInsets.all(8),
                  decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(10),
                    border: Border.all(color: AppColors.line),
                  ),
                  child: QrImageView(
                    data: book.isbn?.isNotEmpty == true ? book.isbn! : book.id,
                    size: 78,
                    backgroundColor: Colors.white,
                  ),
                ),
                const SizedBox(width: 14),
                const Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: <Widget>[
                      Text(
                        'Pindai di rak',
                        style: TextStyle(
                          fontWeight: FontWeight.w800,
                          color: AppColors.ink,
                        ),
                      ),
                      SizedBox(height: 4),
                      Text(
                        'Gunakan kode ini saat mencari buku atau tunjukkan ke petugas untuk pengecekan cepat.',
                        style: TextStyle(
                          fontSize: 12,
                          height: 1.5,
                          color: AppColors.muted,
                        ),
                      ),
                    ],
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
      bottomNavigationBar: SafeArea(
        minimum: const EdgeInsets.fromLTRB(16, 8, 16, 14),
        child: _bottomBar(book),
      ),
    );
  }

  Future<void> _cancelActiveReservation() async {
    final Reservation? res = _activeReservation;
    if (res == null || widget.onCancelReservation == null) return;
    final bool? setuju = await showDialog<bool>(
      context: context,
      builder: (BuildContext context) => AlertDialog(
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(22)),
        title: const Text('Batalkan Reservasi'),
        content: Text(
          'Batalkan reservasi "${widget.book.judul}"?',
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
    if (setuju != true || !mounted) return;
    setState(() => _cancelling = true);
    final ApiResult<void> result = await widget.onCancelReservation!(res.id);
    if (!mounted) return;
    setState(() {
      _cancelling = false;
      if (result.ok) _activeReservation = null;
    });
    ScaffoldMessenger.of(context)
      ..hideCurrentSnackBar()
      ..showSnackBar(
        SnackBar(
          content: Text(
            result.message.isEmpty
                ? (result.ok ? 'Reservasi dibatalkan.' : 'Gagal membatalkan.')
                : result.message,
          ),
          backgroundColor: result.ok ? AppColors.ink : AppColors.danger,
        ),
      );
  }

  Future<void> _cancelActiveLoan() async {
    final Loan? loan = _activeLoan;
    if (loan == null || !loan.bisaDibatalkan || widget.onCancelLoan == null) {
      return;
    }
    final bool? setuju = await showDialog<bool>(
      context: context,
      builder: (BuildContext context) => AlertDialog(
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(22)),
        title: const Text('Batalkan Pengajuan Pinjam'),
        content: Text(
          'Batalkan pengajuan pinjam "${widget.book.judul}" (${loan.id})?',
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
    if (setuju != true || !mounted) return;
    setState(() => _cancelling = true);
    final ApiResult<void> result = await widget.onCancelLoan!(loan.id);
    if (!mounted) return;
    setState(() {
      _cancelling = false;
      if (result.ok) {
        _activeLoan = null;
        _actionSubmitted = false;
      }
    });
    ScaffoldMessenger.of(context)
      ..hideCurrentSnackBar()
      ..showSnackBar(
        SnackBar(
          content: Text(
            result.message.isEmpty
                ? (result.ok
                      ? 'Pengajuan peminjaman dibatalkan.'
                      : 'Gagal membatalkan.')
                : result.message,
          ),
          backgroundColor: result.ok ? AppColors.ink : AppColors.danger,
        ),
      );
  }

  Widget _activeReservationBanner(Reservation r) {
    final bool siap = r.siapDiambil;
    final Color color = siap ? AppColors.success : AppColors.accent;
    final String subtitle = siap
        ? (r.batasAmbil != null
              ? 'Ambil di meja sirkulasi sebelum ${formatTanggal(r.batasAmbil, denganWaktu: true)}.'
              : 'Siap diambil di meja sirkulasi dalam 1x24 jam.')
        : (r.posisiAntrean != null && r.jumlahAntrean != null
              ? 'Antrean ke-${r.posisiAntrean} dari ${r.jumlahAntrean}.${r.estimasiTersedia != null ? ' Estimasi kembali: ${formatTanggal(r.estimasiTersedia)}.' : ''}'
              : 'Anda sudah masuk daftar tunggu buku ini.');

    return AppCard(
      color: color.withValues(alpha: 0.08),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: <Widget>[
          Icon(
            siap ? Icons.bookmark_added_rounded : Icons.hourglass_top_rounded,
            color: siap ? AppColors.success : AppColors.ink,
          ),
          const SizedBox(width: 10),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: <Widget>[
                Text(
                  siap ? 'Reservasi Siap Diambil' : 'Dalam Antrean Reservasi',
                  style: TextStyle(
                    fontWeight: FontWeight.w800,
                    color: siap ? AppColors.success : AppColors.ink,
                  ),
                ),
                const SizedBox(height: 3),
                Text(
                  subtitle,
                  style: const TextStyle(
                    fontSize: 12,
                    height: 1.45,
                    color: AppColors.ink,
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _activeLoanBanner(Loan loan) {
    return AppCard(
      color: AppColors.primary.withValues(alpha: 0.08),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: <Widget>[
          const Icon(Icons.menu_book_rounded, color: AppColors.primary),
          const SizedBox(width: 10),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: <Widget>[
                Text(
                  loan.menunggu
                      ? 'Pengajuan Pinjam Menunggu ACC'
                      : 'Buku Sedang Anda Pinjam',
                  style: const TextStyle(
                    fontWeight: FontWeight.w800,
                    color: AppColors.primaryDark,
                  ),
                ),
                const SizedBox(height: 3),
                Text(
                  loan.menunggu
                      ? 'No. ${loan.id} menunggu persetujuan petugas di meja sirkulasi.'
                      : 'No. ${loan.id} • Jatuh tempo ${formatTanggal(loan.jatuhTempo)}.',
                  style: const TextStyle(
                    fontSize: 12,
                    height: 1.45,
                    color: AppColors.ink,
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _bottomBar(Book book) {
    if (_activeReservation != null && widget.onCancelReservation != null) {
      return SizedBox(
        height: 52,
        child: OutlinedButton.icon(
          onPressed: _cancelling ? null : _cancelActiveReservation,
          style: OutlinedButton.styleFrom(
            foregroundColor: AppColors.danger,
            side: const BorderSide(color: AppColors.danger),
            shape: RoundedRectangleBorder(
              borderRadius: BorderRadius.circular(15),
            ),
          ),
          icon: _cancelling
              ? const SizedBox(
                  width: 18,
                  height: 18,
                  child: CircularProgressIndicator(
                    strokeWidth: 2.2,
                    color: AppColors.danger,
                  ),
                )
              : const Icon(Icons.cancel_outlined),
          label: Text(
            _cancelling ? 'Membatalkan...' : 'Batalkan Reservasi',
            style: const TextStyle(fontWeight: FontWeight.w800),
          ),
        ),
      );
    }

    if (_activeLoan != null &&
        _activeLoan!.bisaDibatalkan &&
        widget.onCancelLoan != null) {
      return SizedBox(
        height: 52,
        child: OutlinedButton.icon(
          onPressed: _cancelling ? null : _cancelActiveLoan,
          style: OutlinedButton.styleFrom(
            foregroundColor: AppColors.danger,
            side: const BorderSide(color: AppColors.danger),
            shape: RoundedRectangleBorder(
              borderRadius: BorderRadius.circular(15),
            ),
          ),
          icon: _cancelling
              ? const SizedBox(
                  width: 18,
                  height: 18,
                  child: CircularProgressIndicator(
                    strokeWidth: 2.2,
                    color: AppColors.danger,
                  ),
                )
              : const Icon(Icons.cancel_outlined),
          label: Text(
            _cancelling ? 'Membatalkan...' : 'Batalkan Pengajuan Pinjam',
            style: const TextStyle(fontWeight: FontWeight.w800),
          ),
        ),
      );
    }

    if (_activeLoan != null || _actionSubmitted) {
      return SizedBox(
        height: 52,
        child: FilledButton.icon(
          onPressed: null,
          style: FilledButton.styleFrom(
            shape: RoundedRectangleBorder(
              borderRadius: BorderRadius.circular(15),
            ),
          ),
          icon: const Icon(Icons.check_circle_outline_rounded),
          label: Text(
            _activeLoan != null
                ? 'Sudah dalam Pinjaman / Pengajuan'
                : 'Pengajuan / Reservasi Tercatat',
            style: const TextStyle(fontWeight: FontWeight.w800),
          ),
        ),
      );
    }

    if (widget.onLoan != null && book.tersedia) {
      return Column(
        mainAxisSize: MainAxisSize.min,
        children: <Widget>[
          SizedBox(
            height: 52,
            child: FilledButton.icon(
              onPressed: (_loaning || _reserving) ? null : _loan,
              style: FilledButton.styleFrom(
                backgroundColor: AppColors.primary,
                shape: RoundedRectangleBorder(
                  borderRadius: BorderRadius.circular(15),
                ),
              ),
              icon: _loaning
                  ? const SizedBox(
                      width: 18,
                      height: 18,
                      child: CircularProgressIndicator(
                        strokeWidth: 2.2,
                        color: Colors.white,
                      ),
                    )
                  : const Icon(Icons.menu_book_rounded),
              label: Text(
                _loaning ? 'Memproses...' : 'Pinjam Langsung',
                style: const TextStyle(fontWeight: FontWeight.w800),
              ),
            ),
          ),
          const SizedBox(height: 8),
          SizedBox(
            height: 44,
            child: OutlinedButton.icon(
              onPressed: (_loaning || _reserving) ? null : _reserve,
              style: OutlinedButton.styleFrom(
                foregroundColor: AppColors.primary,
                side: const BorderSide(color: AppColors.primary),
                shape: RoundedRectangleBorder(
                  borderRadius: BorderRadius.circular(14),
                ),
              ),
              icon: _reserving
                  ? const SizedBox(
                      width: 16,
                      height: 16,
                      child: CircularProgressIndicator(
                        strokeWidth: 2,
                        color: AppColors.primary,
                      ),
                    )
                  : const Icon(Icons.bookmark_add_rounded, size: 18),
              label: Text(
                _reserving ? 'Memproses...' : 'Reservasi Pengambilan',
                style: const TextStyle(
                  fontWeight: FontWeight.w700,
                  fontSize: 13,
                ),
              ),
            ),
          ),
        ],
      );
    }

    return SizedBox(
      height: 52,
      child: FilledButton.icon(
        onPressed: _reserving ? null : _reserve,
        style: FilledButton.styleFrom(
          backgroundColor: book.tersedia ? AppColors.primary : AppColors.accent,
          foregroundColor: book.tersedia ? Colors.white : AppColors.ink,
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(15),
          ),
        ),
        icon: _reserving
            ? const SizedBox(
                width: 18,
                height: 18,
                child: CircularProgressIndicator(
                  strokeWidth: 2.2,
                  color: Colors.white,
                ),
              )
            : Icon(
                book.tersedia
                    ? Icons.bookmark_add_rounded
                    : Icons.hourglass_top_rounded,
              ),
        label: Text(
          _reserving
              ? 'Memproses...'
              : (book.tersedia
                    ? 'Reservasi Pengambilan'
                    : 'Masuk Daftar Tunggu'),
          style: const TextStyle(fontWeight: FontWeight.w800),
        ),
      ),
    );
  }

  Widget _hero(Book book) {
    return Container(
      padding: const EdgeInsets.all(18),
      decoration: BoxDecoration(
        gradient: const LinearGradient(
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
          colors: <Color>[AppColors.primary, AppColors.primaryDark],
        ),
        borderRadius: BorderRadius.circular(24),
        boxShadow: <BoxShadow>[
          BoxShadow(
            color: AppColors.primaryDark.withValues(alpha: 0.2),
            blurRadius: 24,
            offset: const Offset(0, 12),
          ),
        ],
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: <Widget>[
          BookCover(book: book, width: 104, height: 148, showTitle: true),
          const SizedBox(width: 16),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: <Widget>[
                Container(
                  padding: const EdgeInsets.symmetric(
                    horizontal: 9,
                    vertical: 4,
                  ),
                  decoration: BoxDecoration(
                    color: Colors.white.withValues(alpha: 0.16),
                    borderRadius: BorderRadius.circular(20),
                  ),
                  child: Text(
                    book.kategori ?? 'Umum',
                    style: const TextStyle(
                      color: Colors.white,
                      fontSize: 10.5,
                      fontWeight: FontWeight.w700,
                    ),
                  ),
                ),
                const SizedBox(height: 10),
                Text(
                  book.judul,
                  style: const TextStyle(
                    color: Colors.white,
                    fontSize: 18,
                    height: 1.3,
                    fontWeight: FontWeight.w900,
                  ),
                ),
                const SizedBox(height: 8),
                Text(
                  book.penulisText,
                  maxLines: 2,
                  overflow: TextOverflow.ellipsis,
                  style: TextStyle(
                    color: Colors.white.withValues(alpha: 0.82),
                    fontSize: 12,
                    height: 1.4,
                  ),
                ),
                const SizedBox(height: 14),
                Row(
                  children: <Widget>[
                    const Icon(
                      Icons.inventory_2_outlined,
                      color: Colors.white70,
                      size: 15,
                    ),
                    const SizedBox(width: 5),
                    Text(
                      '${book.stok} dari ${book.jumlah} tersedia',
                      style: const TextStyle(
                        color: Colors.white,
                        fontSize: 11.5,
                        fontWeight: FontWeight.w700,
                      ),
                    ),
                  ],
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _availability(Book book) {
    final Color color = book.tersedia ? AppColors.success : AppColors.danger;
    return AppCard(
      child: Row(
        children: <Widget>[
          Container(
            width: 44,
            height: 44,
            decoration: BoxDecoration(
              color: color.withValues(alpha: 0.12),
              borderRadius: BorderRadius.circular(14),
            ),
            child: Icon(
              book.tersedia
                  ? Icons.check_circle_outline_rounded
                  : Icons.hourglass_empty_rounded,
              color: color,
            ),
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: <Widget>[
                Text(
                  book.tersedia ? 'Buku tersedia' : 'Stok sedang habis',
                  style: TextStyle(fontWeight: FontWeight.w800, color: color),
                ),
                const SizedBox(height: 2),
                Text(
                  book.tersedia
                      ? 'Silakan reservasi atau langsung ambil di rak.'
                      : 'Reservasi untuk masuk daftar tunggu.',
                  style: const TextStyle(fontSize: 12, color: AppColors.muted),
                ),
              ],
            ),
          ),
          StatusPill(label: book.tersedia ? 'Tersedia' : 'Habis', color: color),
        ],
      ),
    );
  }

  Widget _step(String no, String text) {
    return Padding(
      padding: const EdgeInsets.only(top: 10),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: <Widget>[
          Container(
            width: 22,
            height: 22,
            alignment: Alignment.center,
            decoration: BoxDecoration(
              color: AppColors.primary.withValues(alpha: 0.1),
              shape: BoxShape.circle,
            ),
            child: Text(
              no,
              style: const TextStyle(
                fontSize: 11,
                fontWeight: FontWeight.w800,
                color: AppColors.primary,
              ),
            ),
          ),
          const SizedBox(width: 10),
          Expanded(
            child: Text(
              text,
              style: const TextStyle(
                fontSize: 12.5,
                height: 1.5,
                color: AppColors.muted,
              ),
            ),
          ),
        ],
      ),
    );
  }
}
