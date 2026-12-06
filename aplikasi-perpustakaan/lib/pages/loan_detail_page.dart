import 'package:flutter/material.dart';

import '../models/models.dart';
import '../theme/app_theme.dart';
import '../utils/formatters.dart';
import '../widgets/app_ui.dart';
import '../widgets/day_picker_dialog.dart';

typedef RenewAction = Future<ApiResult<void>> Function(String loanId, int hari);
typedef CancelLoanAction = Future<ApiResult<void>> Function(String loanId);

class LoanDetailPage extends StatefulWidget {
  const LoanDetailPage({
    super.key,
    required this.loan,
    required this.onRenew,
    required this.onChanged,
    this.onCancel,
  });

  final Loan loan;
  final RenewAction onRenew;
  final CancelLoanAction? onCancel;
  final VoidCallback onChanged;

  @override
  State<LoanDetailPage> createState() => _LoanDetailPageState();
}

class _LoanDetailPageState extends State<LoanDetailPage> {
  late Loan _loan;
  bool _renewing = false;
  bool _cancelling = false;

  @override
  void initState() {
    super.initState();
    _loan = widget.loan;
  }

  Future<void> _renew() async {
    final int? hari = await showDayPickerDialog(
      context: context,
      title: 'Perpanjang Peminjaman',
      message: 'Pilih lama perpanjangan. Perpanjangan hanya dapat dilakukan 1 kali dan maksimal 7 hari.',
      confirmLabel: 'Perpanjang',
      initial: 7,
      min: 1,
      max: 7,
      preview: (int days) =>
          'Jatuh tempo baru: ${formatTanggal(tambahHari(_loan.jatuhTempo, days))}',
    );
    if (hari == null || !mounted) return;

    setState(() => _renewing = true);
    final ApiResult<void> result = await widget.onRenew(_loan.id, hari);
    if (!mounted) return;
    setState(() => _renewing = false);
    if (result.ok) {
      setState(() {
        _loan = _loan.copyWith(
          jatuhTempo: tambahHari(_loan.jatuhTempo, hari),
          jumlahPerpanjangan: _loan.jumlahPerpanjangan + 1,
        );
      });
      widget.onChanged();
    }
    ScaffoldMessenger.of(context)
      ..hideCurrentSnackBar()
      ..showSnackBar(
        SnackBar(
          content: Text(
            result.message.isEmpty
                ? (result.ok
                      ? 'Berhasil diperpanjang.'
                      : 'Gagal memperpanjang.')
                : result.message,
          ),
          backgroundColor: result.ok ? AppColors.ink : AppColors.danger,
        ),
      );
  }

  Future<void> _cancel() async {
    if (widget.onCancel == null || !_loan.bisaDibatalkan) return;
    final bool? setuju = await showDialog<bool>(
      context: context,
      builder: (BuildContext context) => AlertDialog(
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(22)),
        title: const Text('Batalkan Pengajuan Pinjam'),
        content: Text(
          'Batalkan pengajuan peminjaman ${_loan.id}?',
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
    final ApiResult<void> result = await widget.onCancel!(_loan.id);
    if (!mounted) return;
    setState(() {
      _cancelling = false;
      if (result.ok) {
        _loan = _loan.copyWith(status: 'Dibatalkan');
      }
    });
    if (result.ok) {
      widget.onChanged();
    }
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

  @override
  Widget build(BuildContext context) {
    final Color statusColor = loanStatusColor(_loan);
    return Scaffold(
      backgroundColor: AppColors.background,
      appBar: AppBar(
        title: const Text(
          'Detail Peminjaman',
          style: TextStyle(fontWeight: FontWeight.w800, fontSize: 17),
        ),
        backgroundColor: Colors.white,
        surfaceTintColor: Colors.white,
      ),
      body: ListView(
        padding: const EdgeInsets.all(16),
        children: <Widget>[
          Container(
            padding: const EdgeInsets.all(18),
            decoration: BoxDecoration(
              gradient: LinearGradient(
                begin: Alignment.topLeft,
                end: Alignment.bottomRight,
                colors: <Color>[
                  statusColor,
                  statusColor.withValues(alpha: 0.78),
                ],
              ),
              borderRadius: BorderRadius.circular(24),
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: <Widget>[
                Row(
                  children: <Widget>[
                    Expanded(
                      child: Text(
                        _loan.id,
                        style: const TextStyle(
                          color: Colors.white,
                          fontSize: 16,
                          fontWeight: FontWeight.w900,
                        ),
                      ),
                    ),
                    Container(
                      padding: const EdgeInsets.symmetric(
                        horizontal: 10,
                        vertical: 5,
                      ),
                      decoration: BoxDecoration(
                        color: Colors.white.withValues(alpha: 0.18),
                        borderRadius: BorderRadius.circular(20),
                      ),
                      child: Text(
                        _loan.status,
                        style: const TextStyle(
                          color: Colors.white,
                          fontSize: 11,
                          fontWeight: FontWeight.w800,
                        ),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 16),
                Row(
                  children: <Widget>[
                    Expanded(
                      child: _heroInfo(
                        'Tanggal pinjam',
                        formatTanggal(_loan.pinjam),
                      ),
                    ),
                    Expanded(
                      child: _heroInfo(
                        'Jatuh tempo',
                        formatTanggal(_loan.jatuhTempo),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 12),
                Row(
                  children: <Widget>[
                    const Icon(
                      Icons.timelapse_rounded,
                      color: Colors.white70,
                      size: 16,
                    ),
                    const SizedBox(width: 6),
                    Text(
                      _loan.menunggu
                          ? 'Menunggu persetujuan petugas'
                          : (_loan.ditolak
                                ? 'Pengajuan ditolak petugas'
                                : (_loan.dibatalkan
                                      ? 'Pengajuan dibatalkan anggota'
                                      : (_loan.aktif
                                            ? labelSisaHari(
                                                sisaHari(_loan.jatuhTempo),
                                              )
                                            : 'Peminjaman selesai'))),
                      style: const TextStyle(
                        color: Colors.white,
                        fontSize: 12,
                        fontWeight: FontWeight.w700,
                      ),
                    ),
                    if (_loan.jumlahPerpanjangan > 0) ...<Widget>[
                      const Spacer(),
                      const Icon(
                        Icons.update_rounded,
                        color: Colors.white70,
                        size: 15,
                      ),
                      const SizedBox(width: 4),
                      const Text(
                        'Diperpanjang',
                        style: TextStyle(color: Colors.white70, fontSize: 11),
                      ),
                    ],
                  ],
                ),
              ],
            ),
          ),
          const SizedBox(height: 14),
          AppCard(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: <Widget>[
                SectionHeader(
                  title: 'Daftar Buku',
                  subtitle:
                      '${_loan.bukuKembali} dari ${_loan.totalBuku} buku sudah dikembalikan',
                ),
                ..._loan.details.map(_detailTile),
              ],
            ),
          ),
          const SizedBox(height: 14),
          AppCard(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: <Widget>[
                const SectionHeader(title: 'Ketentuan Peminjaman'),
                _rule(
                  Icons.schedule_rounded,
                  'Masa pinjam ${_loan.durasiHari} hari sejak petugas menyetujui (ACC).',
                ),
                _rule(
                  Icons.update_rounded,
                  'Perpanjangan maksimal 7 hari, hanya 1 kali, dan tidak berlaku jika sudah terlambat.',
                ),
                _rule(
                  Icons.payments_outlined,
                  'Denda keterlambatan Rp 1.000 per hari per transaksi.',
                ),
                _rule(
                  Icons.qr_code_2_rounded,
                  'Tunjukkan QR kartu anggota saat mengembalikan buku.',
                ),
              ],
            ),
          ),
        ],
      ),
      bottomNavigationBar: _loan.canRenew
          ? SafeArea(
              minimum: const EdgeInsets.fromLTRB(16, 8, 16, 14),
              child: SizedBox(
                height: 52,
                child: FilledButton.icon(
                  onPressed: _renewing ? null : _renew,
                  style: FilledButton.styleFrom(
                    backgroundColor: AppColors.primary,
                    shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(15),
                    ),
                  ),
                  icon: _renewing
                      ? const SizedBox(
                          width: 18,
                          height: 18,
                          child: CircularProgressIndicator(
                            strokeWidth: 2.2,
                            color: Colors.white,
                          ),
                        )
                      : const Icon(Icons.update_rounded),
                  label: Text(
                    _renewing ? 'Memproses...' : 'Perpanjang (maks. 7 hari)',
                    style: const TextStyle(fontWeight: FontWeight.w800),
                  ),
                ),
              ),
            )
          : (_loan.bisaDibatalkan && widget.onCancel != null)
          ? SafeArea(
              minimum: const EdgeInsets.fromLTRB(16, 8, 16, 14),
              child: SizedBox(
                height: 52,
                child: OutlinedButton.icon(
                  onPressed: _cancelling ? null : _cancel,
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
                    _cancelling ? 'Membatalkan...' : 'Batalkan Pengajuan',
                    style: const TextStyle(fontWeight: FontWeight.w800),
                  ),
                ),
              ),
            )
          : null,
    );
  }

  Widget _heroInfo(String label, String value) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: <Widget>[
        Text(
          label,
          style: const TextStyle(color: Colors.white60, fontSize: 10.5),
        ),
        const SizedBox(height: 3),
        Text(
          value,
          style: const TextStyle(
            color: Colors.white,
            fontSize: 13,
            fontWeight: FontWeight.w800,
          ),
        ),
      ],
    );
  }

  Widget _detailTile(LoanDetail detail) {
    final Color color = detail.sudahKembali
        ? AppColors.success
        : AppColors.accent;
    return Container(
      margin: const EdgeInsets.only(top: 10),
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(
        color: AppColors.field,
        borderRadius: BorderRadius.circular(14),
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: <Widget>[
          Container(
            width: 34,
            height: 34,
            decoration: BoxDecoration(
              color: color.withValues(alpha: 0.12),
              borderRadius: BorderRadius.circular(10),
            ),
            child: Icon(
              detail.sudahKembali
                  ? Icons.assignment_turned_in_rounded
                  : Icons.menu_book_rounded,
              color: color,
              size: 18,
            ),
          ),
          const SizedBox(width: 10),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: <Widget>[
                Text(
                  detail.judul,
                  style: const TextStyle(
                    fontWeight: FontWeight.w800,
                    fontSize: 13,
                    color: AppColors.ink,
                  ),
                ),
                const SizedBox(height: 3),
                Text(
                  detail.sudahKembali
                      ? 'Dikembalikan ${formatTanggal(detail.tanggalKembali)}${detail.kondisi != null ? ' • Kondisi ${detail.kondisi}' : ''}'
                      : 'Belum dikembalikan',
                  style: const TextStyle(
                    fontSize: 11.5,
                    color: AppColors.muted,
                  ),
                ),
              ],
            ),
          ),
          StatusPill(
            label: detail.sudahKembali ? 'Kembali' : 'Dipinjam',
            color: color,
          ),
        ],
      ),
    );
  }

  Widget _rule(IconData icon, String text) {
    return Padding(
      padding: const EdgeInsets.only(top: 10),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: <Widget>[
          Icon(icon, size: 16, color: AppColors.primary),
          const SizedBox(width: 9),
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
