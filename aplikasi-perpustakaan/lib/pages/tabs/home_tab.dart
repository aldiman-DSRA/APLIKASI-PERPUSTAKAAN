import 'package:flutter/material.dart';

import '../../models/models.dart';
import '../../theme/app_theme.dart';
import '../../utils/formatters.dart';
import '../../widgets/app_ui.dart';
import 'app_tab.dart';

class HomeTab extends StatelessWidget {
  const HomeTab({
    super.key,
    required this.member,
    required this.summary,
    required this.loans,
    required this.fines,
    required this.reservations,
    required this.recommendations,
    required this.error,
    required this.onRefresh,
    required this.onOpenCard,
    required this.onOpenBook,
    required this.onOpenLoan,
    required this.onOpenFine,
    required this.onOpenHelp,
    required this.onTab,
  });

  final Member member;
  final Map<String, dynamic> summary;
  final List<Loan> loans;
  final List<Fine> fines;
  final List<Reservation> reservations;
  final List<Book> recommendations;
  final String error;
  final Future<void> Function() onRefresh;
  final VoidCallback onOpenCard;
  final ValueChanged<Book> onOpenBook;
  final ValueChanged<Loan> onOpenLoan;
  final ValueChanged<Fine> onOpenFine;
  final VoidCallback onOpenHelp;
  final ValueChanged<AppTab> onTab;

  @override
  Widget build(BuildContext context) {
    final List<Loan> aktif = loans.where((Loan loan) => loan.aktif).toList()
      ..sort((Loan a, Loan b) => a.jatuhTempo.compareTo(b.jatuhTempo));
    final List<Fine> belumLunas = fines
        .where((Fine fine) => fine.belumLunas)
        .toList();
    final int jumlahTerlambat =
        (summary['terlambat'] as num?)?.toInt() ??
        aktif.where((Loan loan) => loan.overdue).length;
    final int pinjamanAktif =
        (summary['pinjaman_aktif'] as num?)?.toInt() ?? aktif.length;
    final double totalDenda =
        (summary['denda_belum_lunas'] as num?)?.toDouble() ??
        belumLunas.fold<double>(
          0,
          (double total, Fine fine) => total + fine.total,
        );
    final int reservasiSiap =
        (summary['reservasi_siap'] as num?)?.toInt() ??
        reservations.where((Reservation r) => r.siapDiambil).length;

    return RefreshIndicator(
      onRefresh: onRefresh,
      child: ListView(
        physics: const AlwaysScrollableScrollPhysics(),
        padding: const EdgeInsets.fromLTRB(16, 12, 16, 28),
        children: <Widget>[
          _hero(context),
          if (error.isNotEmpty) ...<Widget>[
            const SizedBox(height: 10),
            Container(
              padding: const EdgeInsets.all(12),
              decoration: BoxDecoration(
                color: AppColors.danger.withValues(alpha: 0.08),
                borderRadius: BorderRadius.circular(13),
              ),
              child: Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: <Widget>[
                  const Icon(
                    Icons.cloud_off_rounded,
                    color: AppColors.danger,
                    size: 17,
                  ),
                  const SizedBox(width: 8),
                  Expanded(
                    child: Text(
                      error,
                      style: const TextStyle(
                        fontSize: 11.5,
                        height: 1.4,
                        color: AppColors.danger,
                      ),
                    ),
                  ),
                ],
              ),
            ),
          ],
          const SizedBox(height: 14),
          _quickActions(context),
          const SizedBox(height: 14),
          Row(
            children: <Widget>[
              Expanded(
                child: AppStatCard(
                  label: 'Pinjam aktif',
                  value: '$pinjamanAktif',
                  icon: Icons.menu_book_rounded,
                  color: AppColors.primary,
                  onTap: () => onTab(AppTab.loans),
                ),
              ),
              const SizedBox(width: 10),
              Expanded(
                child: AppStatCard(
                  label: 'Terlambat',
                  value: '$jumlahTerlambat',
                  icon: Icons.warning_amber_rounded,
                  color: AppColors.danger,
                  onTap: () => onTab(AppTab.loans),
                ),
              ),
            ],
          ),
          const SizedBox(height: 10),
          Row(
            children: <Widget>[
              Expanded(
                child: AppStatCard(
                  label: 'Denda belum lunas',
                  value: formatRupiah(totalDenda),
                  icon: Icons.payments_outlined,
                  color: AppColors.accent,
                  onTap: belumLunas.isEmpty
                      ? null
                      : () => onOpenFine(belumLunas.first),
                ),
              ),
              const SizedBox(width: 10),
              Expanded(
                child: AppStatCard(
                  label: 'Reservasi siap',
                  value: '$reservasiSiap',
                  icon: Icons.bookmark_added_outlined,
                  color: AppColors.primaryDark,
                  onTap: () => onTab(AppTab.loans),
                ),
              ),
            ],
          ),
          if (jumlahTerlambat > 0 ||
              totalDenda > 0 ||
              reservasiSiap > 0) ...<Widget>[
            const SizedBox(height: 16),
            _attentionCards(context),
          ],
          const SizedBox(height: 18),
          SectionHeader(
            title: 'Jatuh Tempo Terdekat',
            subtitle: aktif.isEmpty
                ? 'Tidak ada buku yang sedang dipinjam'
                : 'Segera kembalikan sebelum jatuh tempo',
            action: TextButton(
              onPressed: () => onTab(AppTab.loans),
              child: const Text('Lihat semua'),
            ),
          ),
          if (aktif.isEmpty)
            AppCard(
              child: Row(
                children: <Widget>[
                  Container(
                    width: 42,
                    height: 42,
                    decoration: BoxDecoration(
                      color: AppColors.primary.withValues(alpha: 0.08),
                      borderRadius: BorderRadius.circular(13),
                    ),
                    child: const Icon(
                      Icons.menu_book_outlined,
                      color: AppColors.primary,
                    ),
                  ),
                  const SizedBox(width: 12),
                  const Expanded(
                    child: Text(
                      'Pinjaman aktif akan tampil di sini beserta hitung mundur jatuh temponya.',
                      style: TextStyle(
                        fontSize: 12.5,
                        height: 1.45,
                        color: AppColors.muted,
                      ),
                    ),
                  ),
                ],
              ),
            )
          else
            ...aktif.take(2).map((Loan loan) => _loanCard(context, loan)),
          if (recommendations.isNotEmpty) ...<Widget>[
            const SizedBox(height: 18),
            SectionHeader(
              title: 'Pilihan untuk Dibaca',
              subtitle: 'Koleksi yang sedang tersedia di perpustakaan',
              action: TextButton(
                onPressed: () => onTab(AppTab.catalog),
                child: const Text('Katalog'),
              ),
            ),
            SizedBox(
              height: 196,
              child: ListView.separated(
                scrollDirection: Axis.horizontal,
                itemCount: recommendations.take(8).length,
                separatorBuilder: (_, _) => const SizedBox(width: 12),
                itemBuilder: (BuildContext context, int index) {
                  final Book book = recommendations[index];
                  return SizedBox(
                    width: 116,
                    child: InkWell(
                      onTap: () => onOpenBook(book),
                      borderRadius: BorderRadius.circular(14),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: <Widget>[
                          BookCover(
                            book: book,
                            width: 116,
                            height: 148,
                            showTitle: true,
                          ),
                          const SizedBox(height: 8),
                          Text(
                            book.judul,
                            maxLines: 2,
                            overflow: TextOverflow.ellipsis,
                            style: const TextStyle(
                              fontSize: 11.5,
                              height: 1.3,
                              fontWeight: FontWeight.w700,
                              color: AppColors.ink,
                            ),
                          ),
                        ],
                      ),
                    ),
                  );
                },
              ),
            ),
          ],
          const SizedBox(height: 18),
          AppCard(
            onTap: onOpenHelp,
            child: Row(
              children: <Widget>[
                Container(
                  width: 44,
                  height: 44,
                  decoration: BoxDecoration(
                    color: AppColors.accent.withValues(alpha: 0.16),
                    borderRadius: BorderRadius.circular(14),
                  ),
                  child: const Icon(
                    Icons.support_agent_rounded,
                    color: AppColors.ink,
                  ),
                ),
                const SizedBox(width: 12),
                const Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: <Widget>[
                      Text(
                        'Bantuan & Jam Layanan',
                        style: TextStyle(
                          fontWeight: FontWeight.w800,
                          color: AppColors.ink,
                        ),
                      ),
                      SizedBox(height: 3),
                      Text(
                        'Senin - Jumat 08.00 - 16.00 WIB',
                        style: TextStyle(
                          fontSize: 11.5,
                          color: AppColors.muted,
                        ),
                      ),
                    ],
                  ),
                ),
                const Icon(Icons.chevron_right_rounded, color: AppColors.muted),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _hero(BuildContext context) {
    return Container(
      padding: const EdgeInsets.all(20),
      decoration: BoxDecoration(
        gradient: const LinearGradient(
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
          colors: <Color>[Color(0xFF0F6E5C), Color(0xFF0A4E41)],
        ),
        borderRadius: BorderRadius.circular(24),
        boxShadow: <BoxShadow>[
          BoxShadow(
            color: AppColors.primaryDark.withValues(alpha: 0.22),
            blurRadius: 24,
            offset: const Offset(0, 12),
          ),
        ],
      ),
      child: Stack(
        children: <Widget>[
          Positioned(
            right: -24,
            top: -36,
            child: Container(
              width: 130,
              height: 130,
              decoration: BoxDecoration(
                color: Colors.white.withValues(alpha: 0.05),
                shape: BoxShape.circle,
              ),
            ),
          ),
          Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: <Widget>[
              Row(
                children: <Widget>[
                  AppAvatar(
                    name: member.nama,
                    size: 44,
                    color: Colors.white,
                    photoUrl: member.foto,
                  ),
                  const SizedBox(width: 12),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: <Widget>[
                        Text(
                          '${sapaan()},',
                          style: TextStyle(
                            color: Colors.white.withValues(alpha: 0.7),
                            fontSize: 11.5,
                          ),
                        ),
                        Text(
                          member.nama,
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                          style: const TextStyle(
                            color: Colors.white,
                            fontSize: 17,
                            fontWeight: FontWeight.w900,
                          ),
                        ),
                      ],
                    ),
                  ),
                  StatusPill(
                    label: member.statusAktif ? 'Aktif' : 'Menunggu',
                    color: member.statusAktif
                        ? AppColors.success
                        : AppColors.accent,
                    icon: Icons.verified_rounded,
                  ),
                ],
              ),
              const SizedBox(height: 16),
              Text(
                '${namaHari(DateTime.now())}, ${formatTanggalPanjang(DateTime.now())}',
                style: TextStyle(
                  color: Colors.white.withValues(alpha: 0.62),
                  fontSize: 11,
                ),
              ),
              const SizedBox(height: 14),
              Row(
                children: <Widget>[
                  _heroBadge(Icons.badge_outlined, member.nimNidn),
                  const SizedBox(width: 8),
                  _heroBadge(Icons.school_outlined, member.jenis),
                ],
              ),
              const SizedBox(height: 18),
              SizedBox(
                height: 40,
                child: FilledButton.icon(
                  onPressed: onOpenCard,
                  style: FilledButton.styleFrom(
                    backgroundColor: Colors.white,
                    foregroundColor: AppColors.primaryDark,
                    padding: const EdgeInsets.symmetric(horizontal: 14),
                    shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(12),
                    ),
                  ),
                  icon: const Icon(Icons.qr_code_2_rounded, size: 18),
                  label: const Text(
                    'Kartu Anggota',
                    style: TextStyle(fontSize: 12, fontWeight: FontWeight.w800),
                  ),
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }

  Widget _heroBadge(IconData icon, String label) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
      decoration: BoxDecoration(
        color: Colors.white.withValues(alpha: 0.12),
        borderRadius: BorderRadius.circular(20),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: <Widget>[
          Icon(icon, color: Colors.white70, size: 13),
          const SizedBox(width: 5),
          Text(
            label,
            style: const TextStyle(
              color: Colors.white,
              fontSize: 10.5,
              fontWeight: FontWeight.w700,
            ),
          ),
        ],
      ),
    );
  }

  Widget _quickActions(BuildContext context) {
    final List<_QuickActionData> actions = <_QuickActionData>[
      _QuickActionData(
        'Kartu',
        Icons.qr_code_2_rounded,
        AppColors.primary,
        onOpenCard,
      ),
      _QuickActionData(
        'Katalog',
        Icons.search_rounded,
        AppColors.primaryDark,
        () => onTab(AppTab.catalog),
      ),
      _QuickActionData(
        'Pinjaman',
        Icons.menu_book_rounded,
        AppColors.accent,
        () => onTab(AppTab.loans),
      ),
      _QuickActionData(
        'Bantuan',
        Icons.support_agent_rounded,
        const Color(0xFF2B6CB0),
        onOpenHelp,
      ),
    ];
    return Row(
      children: actions
          .map(
            (_QuickActionData action) => Expanded(
              child: Padding(
                padding: EdgeInsets.only(right: action == actions.last ? 0 : 8),
                child: InkWell(
                  onTap: action.onTap,
                  borderRadius: BorderRadius.circular(16),
                  child: Container(
                    padding: const EdgeInsets.symmetric(
                      vertical: 12,
                      horizontal: 4,
                    ),
                    decoration: BoxDecoration(
                      color: Colors.white,
                      borderRadius: BorderRadius.circular(16),
                      border: Border.all(color: AppColors.line),
                    ),
                    child: Column(
                      children: <Widget>[
                        Container(
                          width: 36,
                          height: 36,
                          decoration: BoxDecoration(
                            color: action.color.withValues(alpha: 0.1),
                            borderRadius: BorderRadius.circular(11),
                          ),
                          child: Icon(
                            action.icon,
                            color: action.color,
                            size: 19,
                          ),
                        ),
                        const SizedBox(height: 7),
                        Text(
                          action.label,
                          style: const TextStyle(
                            fontSize: 10.5,
                            fontWeight: FontWeight.w700,
                            color: AppColors.ink,
                          ),
                        ),
                      ],
                    ),
                  ),
                ),
              ),
            ),
          )
          .toList(),
    );
  }

  Widget _attentionCards(BuildContext context) {
    final List<Widget> cards = <Widget>[];
    final int jumlahTerlambat = (summary['terlambat'] as num?)?.toInt() ?? 0;
    final double totalDenda =
        (summary['denda_belum_lunas'] as num?)?.toDouble() ?? 0;
    final int reservasiSiap = (summary['reservasi_siap'] as num?)?.toInt() ?? 0;

    if (jumlahTerlambat > 0) {
      cards.add(
        _alert(
          Icons.warning_amber_rounded,
          '$jumlahTerlambat buku terlambat',
          'Kembalikan segera agar denda tidak bertambah.',
          AppColors.danger,
          () => onTab(AppTab.loans),
        ),
      );
    }
    if (totalDenda > 0) {
      cards.add(
        _alert(
          Icons.payments_outlined,
          'Denda belum lunas ${formatRupiah(totalDenda)}',
          'Selesaikan di meja sirkulasi untuk dapat meminjam lagi.',
          AppColors.accent,
          () {
            final List<Fine> belumLunas = fines
                .where((Fine fine) => fine.belumLunas)
                .toList();
            if (belumLunas.isNotEmpty) onOpenFine(belumLunas.first);
          },
        ),
      );
    }
    if (reservasiSiap > 0) {
      cards.add(
        _alert(
          Icons.bookmark_added_rounded,
          '$reservasiSiap reservasi siap diambil',
          'Ambil buku di meja sirkulasi dalam 1x24 jam.',
          AppColors.success,
          () => onTab(AppTab.loans),
        ),
      );
    }

    return Column(
      children: cards
          .map(
            (Widget card) => Padding(
              padding: EdgeInsets.only(bottom: card == cards.last ? 0 : 8),
              child: card,
            ),
          )
          .toList(),
    );
  }

  Widget _alert(
    IconData icon,
    String title,
    String message,
    Color color,
    VoidCallback onTap,
  ) {
    return InkWell(
      onTap: onTap,
      borderRadius: BorderRadius.circular(16),
      child: Container(
        padding: const EdgeInsets.all(13),
        decoration: BoxDecoration(
          color: color.withValues(alpha: 0.08),
          borderRadius: BorderRadius.circular(16),
        ),
        child: Row(
          children: <Widget>[
            Container(
              width: 34,
              height: 34,
              decoration: BoxDecoration(
                color: color.withValues(alpha: 0.15),
                borderRadius: BorderRadius.circular(10),
              ),
              child: Icon(icon, color: color, size: 18),
            ),
            const SizedBox(width: 10),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: <Widget>[
                  Text(
                    title,
                    style: TextStyle(
                      fontSize: 12.5,
                      fontWeight: FontWeight.w800,
                      color: color,
                    ),
                  ),
                  const SizedBox(height: 2),
                  Text(
                    message,
                    style: const TextStyle(
                      fontSize: 11,
                      color: AppColors.muted,
                    ),
                  ),
                ],
              ),
            ),
            Icon(Icons.chevron_right_rounded, color: color, size: 20),
          ],
        ),
      ),
    );
  }

  Widget _loanCard(BuildContext context, Loan loan) {
    final Color color = loanStatusColor(loan);
    return AppCard(
      margin: const EdgeInsets.only(bottom: 10),
      onTap: () => onOpenLoan(loan),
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
                    color: AppColors.ink,
                  ),
                ),
              ),
              StatusPill(label: loan.status, color: color),
            ],
          ),
          const SizedBox(height: 8),
          Row(
            children: <Widget>[
              const Icon(
                Icons.calendar_today_outlined,
                size: 14,
                color: AppColors.muted,
              ),
              const SizedBox(width: 5),
              Text(
                'Jatuh tempo ${formatTanggal(loan.jatuhTempo)}',
                style: const TextStyle(fontSize: 11.5, color: AppColors.muted),
              ),
              const Spacer(),
              Text(
                labelSisaHari(sisaHari(loan.jatuhTempo)),
                style: TextStyle(
                  fontSize: 11.5,
                  fontWeight: FontWeight.w800,
                  color: loan.overdue ? AppColors.danger : AppColors.primary,
                ),
              ),
            ],
          ),
          const SizedBox(height: 10),
          ...loan.details
              .where((LoanDetail detail) => !detail.sudahKembali)
              .take(2)
              .map(
                (LoanDetail detail) => Padding(
                  padding: const EdgeInsets.only(bottom: 4),
                  child: Row(
                    children: <Widget>[
                      const Icon(
                        Icons.menu_book_rounded,
                        size: 14,
                        color: AppColors.primary,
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
                    ],
                  ),
                ),
              ),
        ],
      ),
    );
  }
}

class _QuickActionData {
  const _QuickActionData(this.label, this.icon, this.color, this.onTap);
  final String label;
  final IconData icon;
  final Color color;
  final VoidCallback onTap;
}
