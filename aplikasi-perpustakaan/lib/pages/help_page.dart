import 'package:flutter/material.dart';
import 'package:url_launcher/url_launcher.dart';

import '../config/app_config.dart';
import '../theme/app_theme.dart';
import '../widgets/app_ui.dart';

class HelpPage extends StatelessWidget {
  const HelpPage({super.key});

  static const String _email = AppConfig.libraryEmail;
  static const String _telepon = AppConfig.libraryPhone;

  static const List<(String, String)> _faq = <(String, String)>[
    (
      'Bagaimana cara meminjam buku?',
      'Cari buku di menu Katalog. Jika stok tersedia, ajukan Pinjam Langsung dan pilih lama pinjam 1–14 hari. '
          'Petugas akan menyetujui (ACC); jatuh tempo dihitung sejak tanggal ACC.',
    ),
    (
      'Berapa lama masa pinjam dan apakah bisa diperpanjang?',
      'Lama pinjam dipilih sendiri 1–14 hari saat mengajukan Pinjam Langsung. Perpanjangan bisa dipilih 1–7 hari '
          'melalui tombol Perpanjang, hanya satu kali dan selama belum melewati jatuh tempo.',
    ),
    (
      'Kapan reservasi buku dianggap siap?',
      'Jika stok tersedia, reservasi langsung menahan 1 eksemplar untuk Anda selama 1x24 jam (tidak dihitung saat Minggu tutup). '
          'Jika stok habis, Anda masuk daftar tunggu berurutan; peminjam saat ini juga tidak dapat memperpanjang jika buku masih diantre. '
          'Batas maksimal 3 buku aktif (gabungan pinjaman dan reservasi).',
    ),
    (
      'Bagaimana denda dihitung?',
      'Denda keterlambatan dihitung otomatis sebesar Rp 1.000 per hari per transaksi. Denda dibuat saat buku '
          'dikembalikan dan harus dilunasi di meja sirkulasi.',
    ),
    (
      'Mengapa akun saya belum aktif?',
      'Pendaftaran diverifikasi petugas. Akun aktif setelah data anggota disetujui. Jika lebih dari 1x24 jam kerja, '
          'hubungi petugas perpustakaan.',
    ),
    (
      'Apa yang terjadi jika kartu anggota hilang?',
      'Segera hubungi petugas untuk menonaktifkan kartu lama. Kartu digital di aplikasi tetap dapat digunakan setelah '
          'akun diverifikasi ulang.',
    ),
  ];

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppColors.background,
      appBar: AppBar(
        title: const Text(
          'Pusat Bantuan',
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
              gradient: const LinearGradient(
                begin: Alignment.topLeft,
                end: Alignment.bottomRight,
                colors: <Color>[AppColors.primary, AppColors.primaryDark],
              ),
              borderRadius: BorderRadius.circular(22),
            ),
            child: const Row(
              children: <Widget>[
                Icon(
                  Icons.support_agent_rounded,
                  color: Colors.white,
                  size: 36,
                ),
                SizedBox(width: 14),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: <Widget>[
                      Text(
                        'Butuh bantuan?',
                        style: TextStyle(
                          color: Colors.white,
                          fontSize: 17,
                          fontWeight: FontWeight.w900,
                        ),
                      ),
                      SizedBox(height: 3),
                      Text(
                        'Tim perpustakaan siap membantu pada jam layanan.',
                        style: TextStyle(
                          color: Colors.white70,
                          fontSize: 11.5,
                          height: 1.4,
                        ),
                      ),
                    ],
                  ),
                ),
              ],
            ),
          ),
          const SizedBox(height: 14),
          AppCard(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: <Widget>[
                const SectionHeader(title: 'Jam Layanan'),
                InfoRow(
                  label: 'Senin - Jumat',
                  value: '08.00 - 16.00 WIB',
                  icon: Icons.schedule_rounded,
                ),
                InfoRow(
                  label: 'Sabtu',
                  value: '08.00 - 12.00 WIB',
                  icon: Icons.schedule_rounded,
                ),
                InfoRow(
                  label: 'Minggu & libur nasional',
                  value: 'Tutup',
                  icon: Icons.event_busy_rounded,
                ),
              ],
            ),
          ),
          const SizedBox(height: 14),
          AppCard(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: <Widget>[
                const SectionHeader(title: 'Kontak'),
                const InfoRow(
                  label: 'Lokasi',
                  value: 'Gedung Perpustakaan Pusat UPB',
                  icon: Icons.location_on_outlined,
                ),
                _tapableInfoRow(
                  context,
                  label: 'Email',
                  value: _email,
                  icon: Icons.mail_outline_rounded,
                  onTap: () => _launch(context, 'mailto:$_email'),
                ),
                _tapableInfoRow(
                  context,
                  label: 'Telepon',
                  value: '(0287) 000000',
                  icon: Icons.call_outlined,
                  onTap: () => _launch(context, 'tel:$_telepon'),
                ),
              ],
            ),
          ),
          const SizedBox(height: 18),
          const SectionHeader(
            title: 'Pertanyaan Umum',
            subtitle: 'Ketuk untuk melihat jawaban',
          ),
          ..._faq.map(
            ((String, String) item) => Container(
              margin: const EdgeInsets.only(bottom: 8),
              decoration: BoxDecoration(
                color: Colors.white,
                borderRadius: BorderRadius.circular(16),
                border: Border.all(color: AppColors.line),
              ),
              clipBehavior: Clip.antiAlias,
              child: Theme(
                data: Theme.of(context)
                    .copyWith(dividerColor: Colors.transparent),
                child: ExpansionTile(
                  tilePadding: const EdgeInsets.symmetric(horizontal: 14),
                  childrenPadding: const EdgeInsets.fromLTRB(14, 0, 14, 14),
                  iconColor: AppColors.primary,
                  collapsedIconColor: AppColors.muted,
                  title: Text(
                    item.$1,
                    style: const TextStyle(
                      fontSize: 13,
                      fontWeight: FontWeight.w700,
                      color: AppColors.ink,
                    ),
                  ),
                  children: <Widget>[
                    Align(
                      alignment: Alignment.centerLeft,
                      child: Text(
                        item.$2,
                        style: const TextStyle(
                          fontSize: 12.5,
                          height: 1.55,
                          color: AppColors.muted,
                        ),
                      ),
                    ),
                  ],
                ),
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _tapableInfoRow(
    BuildContext context, {
    required String label,
    required String value,
    required IconData icon,
    required VoidCallback onTap,
  }) {
    return InkWell(
      onTap: onTap,
      borderRadius: BorderRadius.circular(10),
      child: Padding(
        padding: const EdgeInsets.symmetric(vertical: 8),
        child: Row(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: <Widget>[
            Icon(icon, size: 16, color: AppColors.primary),
            const SizedBox(width: 8),
            Expanded(
              flex: 4,
              child: Text(
                label,
                style: const TextStyle(fontSize: 12.5, color: AppColors.muted),
              ),
            ),
            const SizedBox(width: 12),
            Expanded(
              flex: 6,
              child: Text(
                value,
                textAlign: TextAlign.right,
                style: const TextStyle(
                  fontSize: 12.5,
                  fontWeight: FontWeight.w700,
                  color: AppColors.primary,
                  decoration: TextDecoration.underline,
                  decorationColor: AppColors.primary,
                ),
              ),
            ),
            const SizedBox(width: 4),
            const Icon(
              Icons.open_in_new_rounded,
              size: 13,
              color: AppColors.primary,
            ),
          ],
        ),
      ),
    );
  }

  Future<void> _launch(BuildContext context, String url) async {
    final Uri uri = Uri.parse(url);
    if (!await launchUrl(uri)) {
      if (context.mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text('Tidak dapat membuka: $url'),
            backgroundColor: AppColors.ink,
            shape: RoundedRectangleBorder(
              borderRadius: BorderRadius.circular(12),
            ),
          ),
        );
      }
    }
  }
}
