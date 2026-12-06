import 'package:flutter/material.dart';

import '../../models/models.dart';
import '../../theme/app_theme.dart';
import '../../utils/formatters.dart';
import '../../widgets/app_ui.dart';

class LoansTab extends StatefulWidget {
  const LoansTab({
    super.key,
    required this.loans,
    required this.fines,
    required this.reservations,
    required this.onRefresh,
    required this.onOpenLoan,
    required this.onOpenFine,
    required this.onOpenReservationBook,
    required this.onRenew,
    required this.onCancelLoan,
    required this.onCancelReservation,
  });

  final List<Loan> loans;
  final List<Fine> fines;
  final List<Reservation> reservations;
  final Future<void> Function() onRefresh;
  final ValueChanged<Loan> onOpenLoan;
  final ValueChanged<Fine> onOpenFine;
  final ValueChanged<String> onOpenReservationBook;
  final Future<void> Function(Loan) onRenew;
  final Future<void> Function(Loan) onCancelLoan;
  final Future<void> Function(Reservation) onCancelReservation;

  @override
  State<LoansTab> createState() => _LoansTabState();
}

class _LoansTabState extends State<LoansTab> {
  bool _tampilSemuaDenda = false;

  @override
  Widget build(BuildContext context) {
    final List<Loan> aktif = widget.loans
        .where((Loan loan) => loan.aktif)
        .toList();
    final List<Loan> riwayat = widget.loans
        .where((Loan loan) => !loan.aktif)
        .toList();
    final List<Fine> belumLunas = widget.fines
        .where((Fine fine) => fine.belumLunas)
        .toList();
    final int totalDenda = belumLunas.fold<int>(
      0,
      (int total, Fine fine) => total + fine.total.round(),
    );
    final int siap = widget.reservations
        .where((Reservation r) => r.siapDiambil)
        .length;

    return DefaultTabController(
      length: 4,
      child: Column(
        children: <Widget>[
          Container(
            color: Colors.white,
            padding: const EdgeInsets.fromLTRB(16, 14, 16, 0),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: <Widget>[
                Row(
                  children: <Widget>[
                    const Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: <Widget>[
                          Text(
                            'Peminjaman Saya',
                            style: TextStyle(
                              fontSize: 21,
                              fontWeight: FontWeight.w900,
                              color: AppColors.ink,
                            ),
                          ),
                          SizedBox(height: 2),
                          Text(
                            'Pantau pinjaman, denda, dan reservasi.',
                            style: TextStyle(
                              fontSize: 12,
                              color: AppColors.muted,
                            ),
                          ),
                        ],
                      ),
                    ),
                    if (siap > 0)
                      StatusPill(
                        label: '$siap siap',
                        color: AppColors.success,
                        icon: Icons.bookmark_added_rounded,
                      ),
                  ],
                ),
                const SizedBox(height: 12),
                TabBar(
                  isScrollable: true,
                  tabAlignment: TabAlignment.start,
                  labelColor: AppColors.primary,
                  unselectedLabelColor: AppColors.muted,
                  indicatorColor: AppColors.primary,
                  indicatorSize: TabBarIndicatorSize.tab,
                  dividerColor: AppColors.line,
                  labelStyle: const TextStyle(
                    fontSize: 12,
                    fontWeight: FontWeight.w800,
                  ),
                  unselectedLabelStyle: const TextStyle(
                    fontSize: 12,
                    fontWeight: FontWeight.w600,
                  ),
                  tabs: <Widget>[
                    Tab(text: 'Aktif (${aktif.length})'),
                    Tab(text: 'Riwayat (${riwayat.length})'),
                    Tab(text: 'Denda (${belumLunas.length})'),
                    Tab(text: 'Reservasi (${widget.reservations.length})'),
                  ],
                ),
              ],
            ),
          ),
          Expanded(
            child: TabBarView(
              children: <Widget>[
                _activeTab(aktif),
                _historyTab(riwayat),
                _fineTab(belumLunas, totalDenda),
                _reservationTab(),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _activeTab(List<Loan> aktif) {
    if (aktif.isEmpty) {
      return _refreshable(
        const EmptyState(
          icon: Icons.menu_book_outlined,
          title: 'Tidak ada pinjaman aktif',
          message: 'Buku yang Anda pinjam akan muncul di sini beserta jatuh temponya.',
        ),
      );
    }
    return _refreshable(
      ListView(
        padding: const EdgeInsets.fromLTRB(16, 16, 16, 28),
        children: <Widget>[
          Container(
            padding: const EdgeInsets.all(14),
            decoration: BoxDecoration(
              color: AppColors.primary.withValues(alpha: 0.07),
              borderRadius: BorderRadius.circular(16),
            ),
            child: const Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: <Widget>[
                Icon(
                  Icons.info_outline_rounded,
                  color: AppColors.primary,
                  size: 18,
                ),
                SizedBox(width: 9),
                Expanded(
                  child: Text(
                    'Perpanjangan bisa dipilih 1–7 hari dan hanya dilakukan satu kali sebelum jatuh tempo. Jika sudah terlambat, selesaikan denda di meja sirkulasi.',
                    style: TextStyle(
                      fontSize: 11.5,
                      height: 1.45,
                      color: AppColors.primaryDark,
                    ),
                  ),
                ),
              ],
            ),
          ),
          const SizedBox(height: 12),
          ...aktif.map(_activeLoanCard),
        ],
      ),
    );
  }

  Widget _activeLoanCard(Loan loan) {
    final Color color = loanStatusColor(loan);
    return AppCard(
      margin: const EdgeInsets.only(bottom: 12),
      onTap: () => widget.onOpenLoan(loan),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: <Widget>[
          Row(
            children: <Widget>[
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: <Widget>[
                    Text(
                      loan.id,
                      style: const TextStyle(
                        fontSize: 12.5,
                        fontWeight: FontWeight.w800,
                        color: AppColors.ink,
                      ),
                    ),
                    const SizedBox(height: 3),
                    Text(
                      'Pinjam ${formatTanggal(loan.pinjam)} • ${loan.totalBuku} buku • ${loan.durasiHari} hari',
                      style: const TextStyle(
                        fontSize: 11,
                        color: AppColors.muted,
                      ),
                    ),
                  ],
                ),
              ),
              StatusPill(label: loan.status, color: color),
            ],
          ),
          if (loan.menunggu) ...<Widget>[
            const SizedBox(height: 10),
            Container(
              padding: const EdgeInsets.all(10),
              decoration: BoxDecoration(
                color: AppColors.accent.withValues(alpha: 0.12),
                borderRadius: BorderRadius.circular(10),
              ),
              child: Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: <Widget>[
                  const Icon(
                    Icons.hourglass_top_rounded,
                    size: 15,
                    color: AppColors.ink,
                  ),
                  const SizedBox(width: 7),
                  Expanded(
                    child: Text(
                      'Pengajuan pinjam langsung menunggu ACC petugas. Masa pinjam ${loan.durasiHari} hari; jatuh tempo dihitung saat disetujui.',
                      style: const TextStyle(
                        fontSize: 11,
                        height: 1.4,
                        color: AppColors.ink,
                      ),
                    ),
                  ),
                ],
              ),
            ),
          ],
          const SizedBox(height: 12),
          ClipRRect(
            borderRadius: BorderRadius.circular(8),
            child: LinearProgressIndicator(
              value: loan.totalBuku == 0
                  ? 0
                  : loan.bukuKembali / loan.totalBuku,
              minHeight: 6,
              backgroundColor: AppColors.field,
              valueColor: AlwaysStoppedAnimation<Color>(color),
            ),
          ),
          const SizedBox(height: 10),
          Row(
            children: <Widget>[
              Icon(
                Icons.event_outlined,
                size: 14,
                color: loan.overdue ? AppColors.danger : AppColors.muted,
              ),
              const SizedBox(width: 5),
              Text(
                'Jatuh tempo ${formatTanggal(loan.jatuhTempo)}',
                style: TextStyle(
                  fontSize: 11.5,
                  color: loan.overdue ? AppColors.danger : AppColors.muted,
                ),
              ),
              const Spacer(),
              Text(
                labelSisaHari(sisaHari(loan.jatuhTempo)),
                style: TextStyle(
                  fontSize: 11.5,
                  fontWeight: FontWeight.w800,
                  color: color,
                ),
              ),
            ],
          ),
          const SizedBox(height: 10),
          ...loan.details.map(
            (LoanDetail detail) => Padding(
              padding: const EdgeInsets.only(bottom: 5),
              child: Row(
                children: <Widget>[
                  Icon(
                    detail.sudahKembali
                        ? Icons.check_circle_rounded
                        : Icons.menu_book_rounded,
                    size: 14,
                    color: detail.sudahKembali
                        ? AppColors.success
                        : AppColors.primary,
                  ),
                  const SizedBox(width: 6),
                  Expanded(
                    child: Text(
                      detail.judul,
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: TextStyle(
                        fontSize: 12,
                        color: detail.sudahKembali
                            ? AppColors.muted
                            : AppColors.ink,
                        decoration: detail.sudahKembali
                            ? TextDecoration.lineThrough
                            : null,
                      ),
                    ),
                  ),
                ],
              ),
            ),
          ),
          const SizedBox(height: 6),
          Row(
            children: <Widget>[
              if (loan.jumlahPerpanjangan > 0)
                const Text(
                  'Sudah diperpanjang',
                  style: TextStyle(fontSize: 10.5, color: AppColors.muted),
                ),
              const Spacer(),
              if (loan.bisaDibatalkan)
                TextButton.icon(
                  onPressed: () => widget.onCancelLoan(loan),
                  icon: const Icon(Icons.cancel_outlined, size: 17),
                  label: const Text('Batalkan'),
                  style: TextButton.styleFrom(
                    foregroundColor: AppColors.danger,
                  ),
                ),
              if (loan.canRenew)
                TextButton.icon(
                  onPressed: () => widget.onRenew(loan),
                  icon: const Icon(Icons.update_rounded, size: 17),
                  label: const Text('Perpanjang'),
                  style: TextButton.styleFrom(
                    foregroundColor: AppColors.primary,
                  ),
                ),
              TextButton(
                onPressed: () => widget.onOpenLoan(loan),
                child: const Text('Detail'),
              ),
            ],
          ),
        ],
      ),
    );
  }

  Widget _historyTab(List<Loan> riwayat) {
    if (riwayat.isEmpty) {
      return _refreshable(
        const EmptyState(
          icon: Icons.history_rounded,
          title: 'Belum ada riwayat',
          message:
              'Riwayat peminjaman yang sudah selesai akan tersimpan di sini.',
        ),
      );
    }
    return _refreshable(
      ListView(
        padding: const EdgeInsets.fromLTRB(16, 16, 16, 28),
        children: riwayat.map((Loan loan) {
          final Color color = loanStatusColor(loan);
          return AppCard(
            margin: const EdgeInsets.only(bottom: 10),
            onTap: () => widget.onOpenLoan(loan),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: <Widget>[
                Row(
                  children: <Widget>[
                    Expanded(
                      child: Text(
                        loan.id,
                        style: const TextStyle(
                          fontSize: 12.5,
                          fontWeight: FontWeight.w800,
                        ),
                      ),
                    ),
                    StatusPill(label: loan.status, color: color),
                  ],
                ),
                const SizedBox(height: 6),
                Text(
                  '${formatTanggal(loan.pinjam)} - ${formatTanggal(loan.jatuhTempo)}',
                  style: const TextStyle(fontSize: 11, color: AppColors.muted),
                ),
                const SizedBox(height: 8),
                ...loan.details.map(
                  (LoanDetail detail) => Padding(
                    padding: const EdgeInsets.only(bottom: 4),
                    child: Row(
                      children: <Widget>[
                        const Icon(
                          Icons.check_circle_outline_rounded,
                          size: 14,
                          color: AppColors.success,
                        ),
                        const SizedBox(width: 6),
                        Expanded(
                          child: Text(
                            detail.judul,
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                            style: const TextStyle(
                              fontSize: 12,
                              color: AppColors.ink,
                            ),
                          ),
                        ),
                        if (detail.tanggalKembali != null)
                          Text(
                            formatTanggal(detail.tanggalKembali),
                            style: const TextStyle(
                              fontSize: 10,
                              color: AppColors.muted,
                            ),
                          ),
                      ],
                    ),
                  ),
                ),
              ],
            ),
          );
        }).toList(),
      ),
    );
  }

  Widget _fineTab(List<Fine> belumLunas, int total) {
    if (widget.fines.isEmpty) {
      return _refreshable(
        const EmptyState(
          icon: Icons.payments_outlined,
          title: 'Tidak ada denda',
          message: 'Denda keterlambatan akan muncul otomatis setelah buku dikembalikan.',
        ),
      );
    }
    final List<Fine> tampil = _tampilSemuaDenda ? widget.fines : belumLunas;
    return _refreshable(
      ListView(
        padding: const EdgeInsets.fromLTRB(16, 16, 16, 28),
        children: <Widget>[
          Container(
            padding: const EdgeInsets.all(16),
            decoration: BoxDecoration(
              gradient: LinearGradient(
                colors: <Color>[
                  total > 0 ? AppColors.danger : AppColors.success,
                  total > 0 ? const Color(0xFF991B1B) : const Color(0xFF15803D),
                ],
              ),
              borderRadius: BorderRadius.circular(20),
            ),
            child: Row(
              children: <Widget>[
                const Icon(
                  Icons.account_balance_wallet_outlined,
                  color: Colors.white,
                  size: 28,
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: <Widget>[
                      Text(
                        total > 0 ? 'Total tagihan aktif' : 'Semua denda lunas',
                        style: const TextStyle(
                          color: Colors.white70,
                          fontSize: 11.5,
                        ),
                      ),
                      const SizedBox(height: 3),
                      Text(
                        formatRupiah(total),
                        style: const TextStyle(
                          color: Colors.white,
                          fontSize: 23,
                          fontWeight: FontWeight.w900,
                        ),
                      ),
                    ],
                  ),
                ),
                Text(
                  '${belumLunas.length} tagihan',
                  style: const TextStyle(color: Colors.white70, fontSize: 11),
                ),
              ],
            ),
          ),
          const SizedBox(height: 10),
          Row(
            children: <Widget>[
              const Spacer(),
              GestureDetector(
                onTap: () =>
                    setState(() => _tampilSemuaDenda = !_tampilSemuaDenda),
                child: Container(
                  padding: const EdgeInsets.symmetric(
                    horizontal: 12,
                    vertical: 7,
                  ),
                  decoration: BoxDecoration(
                    color: _tampilSemuaDenda
                        ? AppColors.primary.withValues(alpha: 0.1)
                        : Colors.white,
                    borderRadius: BorderRadius.circular(20),
                    border: Border.all(
                      color: _tampilSemuaDenda
                          ? AppColors.primary
                          : AppColors.line,
                    ),
                  ),
                  child: Row(
                    mainAxisSize: MainAxisSize.min,
                    children: <Widget>[
                      Icon(
                        _tampilSemuaDenda
                            ? Icons.filter_list_off_rounded
                            : Icons.filter_list_rounded,
                        size: 14,
                        color: _tampilSemuaDenda
                            ? AppColors.primary
                            : AppColors.muted,
                      ),
                      const SizedBox(width: 5),
                      Text(
                        _tampilSemuaDenda ? 'Semua denda' : 'Belum lunas',
                        style: TextStyle(
                          fontSize: 11.5,
                          fontWeight: FontWeight.w700,
                          color: _tampilSemuaDenda
                              ? AppColors.primary
                              : AppColors.muted,
                        ),
                      ),
                    ],
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 8),
          if (tampil.isEmpty)
            const Padding(
              padding: EdgeInsets.symmetric(vertical: 24),
              child: EmptyState(
                icon: Icons.check_circle_outline_rounded,
                title: 'Tidak ada tagihan',
                message: 'Semua denda telah dilunasi.',
                compact: true,
              ),
            )
          else
            ...tampil.map((Fine fine) {
              final Color color = fine.lunas
                  ? AppColors.success
                  : AppColors.danger;
              return AppCard(
                margin: const EdgeInsets.only(bottom: 10),
                onTap: () => widget.onOpenFine(fine),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: <Widget>[
                    Row(
                      children: <Widget>[
                        Expanded(
                          child: Text(
                            fine.jenis,
                            style: const TextStyle(
                              fontWeight: FontWeight.w800,
                              fontSize: 13,
                            ),
                          ),
                        ),
                        StatusPill(label: fine.status, color: color),
                      ],
                    ),
                    const SizedBox(height: 5),
                    Text(
                      fine.judul ?? '-',
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: const TextStyle(
                        fontSize: 11.5,
                        color: AppColors.muted,
                      ),
                    ),
                    const SizedBox(height: 8),
                    Row(
                      children: <Widget>[
                        Text(
                          formatRupiah(fine.total),
                          style: TextStyle(
                            fontSize: 15,
                            fontWeight: FontWeight.w900,
                            color: color,
                          ),
                        ),
                        const SizedBox(width: 8),
                        Text(
                          '• ${fine.hari} hari terlambat',
                          style: const TextStyle(
                            fontSize: 11,
                            color: AppColors.muted,
                          ),
                        ),
                        const Spacer(),
                        const Icon(
                          Icons.chevron_right_rounded,
                          color: AppColors.muted,
                        ),
                      ],
                    ),
                  ],
                ),
              );
            }),
        ],
      ),
    );
  }

  Widget _reservationTab() {
    if (widget.reservations.isEmpty) {
      return _refreshable(
        const EmptyState(
          icon: Icons.bookmark_add_outlined,
          title: 'Belum ada reservasi',
          message: 'Reservasi buku dari katalog untuk masuk daftar tunggu atau menahan buku yang tersedia.',
        ),
      );
    }
    return _refreshable(
      ListView(
        padding: const EdgeInsets.fromLTRB(16, 16, 16, 28),
        children: widget.reservations.map((Reservation reservation) {
          final Color color = reservationStatusColor(reservation);
          return AppCard(
            margin: const EdgeInsets.only(bottom: 10),
            onTap: reservation.idBuku == null
                ? null
                : () => widget.onOpenReservationBook(reservation.idBuku!),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: <Widget>[
                Row(
                  children: <Widget>[
                    Expanded(
                      child: Text(
                        reservation.judul,
                        style: const TextStyle(
                          fontWeight: FontWeight.w800,
                          fontSize: 13,
                          color: AppColors.ink,
                        ),
                      ),
                    ),
                    StatusPill(label: reservation.status, color: color),
                  ],
                ),
                const SizedBox(height: 5),
                Text(
                  'Diajukan ${formatTanggal(reservation.tanggal, denganWaktu: true)}',
                  style: const TextStyle(fontSize: 11, color: AppColors.muted),
                ),
                if (reservation.siapDiambil) ...<Widget>[
                  const SizedBox(height: 8),
                  Container(
                    padding: const EdgeInsets.all(10),
                    decoration: BoxDecoration(
                      color: AppColors.success.withValues(alpha: 0.08),
                      borderRadius: BorderRadius.circular(10),
                    ),
                    child: Text(
                      reservation.batasAmbil == null
                          ? 'Buku siap diambil di meja sirkulasi. Berlaku 1x24 jam.'
                          : 'Buku siap diambil di meja sirkulasi sebelum ${formatTanggal(reservation.batasAmbil, denganWaktu: true)}.',
                      style: const TextStyle(
                        fontSize: 11,
                        height: 1.4,
                        color: AppColors.success,
                      ),
                    ),
                  ),
                ],
                if (reservation.menunggu) ...<Widget>[
                  const SizedBox(height: 8),
                  Container(
                    padding: const EdgeInsets.all(10),
                    decoration: BoxDecoration(
                      color: AppColors.accent.withValues(alpha: 0.12),
                      borderRadius: BorderRadius.circular(10),
                    ),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: <Widget>[
                        Text(
                          reservation.posisiAntrean != null &&
                                  reservation.jumlahAntrean != null
                              ? 'Antrean ke-${reservation.posisiAntrean} dari ${reservation.jumlahAntrean} pemesan.'
                              : 'Anda masuk daftar tunggu. Anda akan diberitahu saat buku tersedia.',
                          style: const TextStyle(
                            fontSize: 11,
                            height: 1.4,
                            fontWeight: FontWeight.w700,
                            color: AppColors.ink,
                          ),
                        ),
                        if (reservation.estimasiTersedia != null) ...<Widget>[
                          const SizedBox(height: 3),
                          Text(
                            'Perkiraan kembali terdekat: ${formatTanggal(reservation.estimasiTersedia)}.',
                            style: const TextStyle(
                              fontSize: 11,
                              height: 1.35,
                              color: AppColors.muted,
                            ),
                          ),
                        ],
                      ],
                    ),
                  ),
                ],
                if (reservation.selesai) ...<Widget>[
                  const SizedBox(height: 8),
                  Text(
                    reservation.idPeminjaman != null
                        ? 'Diambil menjadi peminjaman ${reservation.idPeminjaman}${reservation.tanggalSelesai != null ? ' • ${formatTanggal(reservation.tanggalSelesai, denganWaktu: true)}' : ''}.'
                        : 'Reservasi selesai dan buku sudah dipinjam.',
                    style: const TextStyle(
                      fontSize: 11,
                      height: 1.4,
                      color: AppColors.muted,
                    ),
                  ),
                ],
                if (reservation.kedaluwarsa) ...<Widget>[
                  const SizedBox(height: 8),
                  const Text(
                    'Reservasi kedaluwarsa karena melewati batas ambil 1x24 jam.',
                    style: TextStyle(
                      fontSize: 11,
                      height: 1.4,
                      color: AppColors.danger,
                    ),
                  ),
                ] else if (reservation.batal &&
                    (reservation.alasanBatal?.isNotEmpty ?? false)) ...<Widget>[
                  const SizedBox(height: 8),
                  Text(
                    'Alasan batal: ${reservation.alasanBatal}',
                    style: const TextStyle(
                      fontSize: 11,
                      height: 1.4,
                      color: AppColors.muted,
                    ),
                  ),
                ],
                const SizedBox(height: 8),
                Row(
                  children: <Widget>[
                    Text(
                      reservation.id,
                      style: const TextStyle(
                        fontSize: 10.5,
                        color: AppColors.muted,
                      ),
                    ),
                    const Spacer(),
                    if (reservation.bisaDibatalkan)
                      TextButton.icon(
                        onPressed: () =>
                            widget.onCancelReservation(reservation),
                        icon: const Icon(Icons.cancel_outlined, size: 16),
                        label: const Text('Batalkan'),
                        style: TextButton.styleFrom(
                          foregroundColor: AppColors.danger,
                        ),
                      ),
                    if (reservation.idBuku != null)
                      TextButton(
                        onPressed: () =>
                            widget.onOpenReservationBook(reservation.idBuku!),
                        child: const Text('Lihat buku'),
                      ),
                  ],
                ),
              ],
            ),
          );
        }).toList(),
      ),
    );
  }

  Widget _refreshable(Widget child) {
    return RefreshIndicator(
      onRefresh: widget.onRefresh,
      child: child is ListView
          ? child
          : ListView(
              physics: const AlwaysScrollableScrollPhysics(),
              children: <Widget>[SizedBox(height: 420, child: child)],
            ),
    );
  }
}
