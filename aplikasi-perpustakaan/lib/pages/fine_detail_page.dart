import 'package:flutter/material.dart';

import '../models/models.dart';
import '../theme/app_theme.dart';
import '../utils/formatters.dart';
import '../widgets/app_ui.dart';

class FineDetailPage extends StatelessWidget {
  const FineDetailPage({super.key, required this.fine});

  final Fine fine;

  @override
  Widget build(BuildContext context) {
    final Color color = fine.lunas ? AppColors.success : AppColors.danger;
    return Scaffold(
      backgroundColor: AppColors.background,
      appBar: AppBar(
        title: const Text(
          'Detail Denda',
          style: TextStyle(fontWeight: FontWeight.w800, fontSize: 17),
        ),
        backgroundColor: Colors.white,
        surfaceTintColor: Colors.white,
      ),
      body: ListView(
        padding: const EdgeInsets.all(16),
        children: <Widget>[
          Container(
            padding: const EdgeInsets.all(20),
            decoration: BoxDecoration(
              color: color,
              borderRadius: BorderRadius.circular(24),
              boxShadow: <BoxShadow>[
                BoxShadow(
                  color: color.withValues(alpha: 0.25),
                  blurRadius: 24,
                  offset: const Offset(0, 12),
                ),
              ],
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: <Widget>[
                Row(
                  children: <Widget>[
                    const Expanded(
                      child: Text(
                        'Total Denda',
                        style: TextStyle(color: Colors.white70, fontSize: 12),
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
                        fine.status,
                        style: const TextStyle(
                          color: Colors.white,
                          fontSize: 11,
                          fontWeight: FontWeight.w800,
                        ),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 6),
                Text(
                  formatRupiah(fine.total),
                  style: const TextStyle(
                    color: Colors.white,
                    fontSize: 30,
                    fontWeight: FontWeight.w900,
                  ),
                ),
                const SizedBox(height: 14),
                Text(
                  fine.jenis,
                  style: const TextStyle(
                    color: Colors.white,
                    fontSize: 13,
                    fontWeight: FontWeight.w700,
                  ),
                ),
                if (fine.judul != null && fine.judul!.isNotEmpty) ...<Widget>[
                  const SizedBox(height: 3),
                  Text(
                    fine.judul!,
                    style: const TextStyle(
                      color: Colors.white70,
                      fontSize: 11.5,
                    ),
                  ),
                ],
              ],
            ),
          ),
          const SizedBox(height: 14),
          AppCard(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: <Widget>[
                const SectionHeader(title: 'Rincian Perhitungan'),
                InfoRow(label: 'ID Denda', value: fine.id),
                InfoRow(label: 'Jenis denda', value: fine.jenis),
                InfoRow(label: 'Hari terlambat', value: '${fine.hari} hari'),
                if (fine.tarif > 0)
                  InfoRow(
                    label: 'Tarif per hari',
                    value: formatRupiah(fine.tarif),
                  ),
                InfoRow(label: 'Total denda', value: formatRupiah(fine.total)),
                if (fine.metode != null)
                  InfoRow(label: 'Metode bayar', value: fine.metode!),
                if (fine.tanggalBayar != null)
                  InfoRow(
                    label: 'Tanggal bayar',
                    value: formatTanggal(fine.tanggalBayar),
                  ),
              ],
            ),
          ),
          const SizedBox(height: 14),
          if (fine.lunas)
            AppCard(
              color: AppColors.success.withValues(alpha: 0.08),
              border: false,
              child: const Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: <Widget>[
                  Icon(
                    Icons.verified_rounded,
                    color: AppColors.success,
                    size: 20,
                  ),
                  SizedBox(width: 10),
                  Expanded(
                    child: Text(
                      'Denda sudah lunas. Tidak ada tagihan yang perlu diselesaikan.',
                      style: TextStyle(
                        fontSize: 12.5,
                        height: 1.5,
                        color: AppColors.ink,
                      ),
                    ),
                  ),
                ],
              ),
            )
          else
            AppCard(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: <Widget>[
                  const SectionHeader(title: 'Cara Melunasi'),
                  _step('Datang ke meja sirkulasi Perpustakaan Pusat.'),
                  _step('Tunjukkan QR kartu anggota dan sebutkan ID denda.'),
                  _step(
                    'Petugas menerima pembayaran (Tunai atau QRIS) dan memperbarui status denda.',
                  ),
                  _step(
                    'Status denda di aplikasi berubah menjadi Lunas setelah dicatat petugas.',
                  ),
                  const SizedBox(height: 12),
                  Container(
                    padding: const EdgeInsets.all(12),
                    decoration: BoxDecoration(
                      color: AppColors.accent.withValues(alpha: 0.12),
                      borderRadius: BorderRadius.circular(12),
                    ),
                    child: const Row(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: <Widget>[
                        Icon(
                          Icons.info_outline_rounded,
                          size: 17,
                          color: AppColors.ink,
                        ),
                        SizedBox(width: 8),
                        Expanded(
                          child: Text(
                            'Anggota dengan denda belum lunas tidak dapat meminjam buku baru.',
                            style: TextStyle(
                              fontSize: 12,
                              height: 1.5,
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
        ],
      ),
    );
  }

  Widget _step(String text) {
    return Padding(
      padding: const EdgeInsets.only(top: 10),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: <Widget>[
          const Padding(
            padding: EdgeInsets.only(top: 2),
            child: Icon(
              Icons.arrow_right_rounded,
              size: 18,
              color: AppColors.primary,
            ),
          ),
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
