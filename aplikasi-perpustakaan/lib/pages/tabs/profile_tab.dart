import 'package:flutter/material.dart';
import 'package:package_info_plus/package_info_plus.dart';

import '../../models/models.dart';
import '../../theme/app_theme.dart';
import '../../utils/app_info.dart';
import '../../utils/formatters.dart';
import '../../widgets/app_ui.dart';

class ProfileTab extends StatelessWidget {
  const ProfileTab({
    super.key,
    required this.member,
    required this.summary,
    required this.onOpenCard,
    required this.onEditProfile,
    required this.onChangePassword,
    required this.onHelp,
    required this.onAbout,
    required this.onPrivacy,
    required this.onLogout,
  });

  final Member member;
  final Map<String, dynamic> summary;
  final VoidCallback onOpenCard;
  final VoidCallback onEditProfile;
  final VoidCallback onChangePassword;
  final VoidCallback onHelp;
  final VoidCallback onAbout;
  final VoidCallback onPrivacy;
  final VoidCallback onLogout;

  @override
  Widget build(BuildContext context) {
    final int pinjaman = (summary['pinjaman_aktif'] as num?)?.toInt() ?? 0;
    final double denda =
        (summary['denda_belum_lunas'] as num?)?.toDouble() ?? 0;
    final int reservasi = (summary['reservasi_siap'] as num?)?.toInt() ?? 0;

    return ListView(
      padding: const EdgeInsets.fromLTRB(16, 14, 16, 28),
      children: <Widget>[
        _profileHeader(),
        const SizedBox(height: 14),
        Row(
          children: <Widget>[
            Expanded(
              child: _miniStat(
                'Pinjaman',
                '$pinjaman',
                Icons.menu_book_rounded,
                AppColors.primary,
              ),
            ),
            const SizedBox(width: 8),
            Expanded(
              child: _miniStat(
                'Denda',
                formatRupiah(denda),
                Icons.payments_outlined,
                denda > 0 ? AppColors.danger : AppColors.success,
              ),
            ),
            const SizedBox(width: 8),
            Expanded(
              child: _miniStat(
                'Reservasi',
                '$reservasi',
                Icons.bookmark_added_outlined,
                AppColors.accent,
              ),
            ),
          ],
        ),
        if (!member.statusAktif) ...<Widget>[
          const SizedBox(height: 14),
          AppCard(
            color: AppColors.accent.withValues(alpha: 0.12),
            border: false,
            child: const Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: <Widget>[
                Icon(
                  Icons.hourglass_top_rounded,
                  color: AppColors.ink,
                  size: 20,
                ),
                SizedBox(width: 10),
                Expanded(
                  child: Text(
                    'Akun Anda masih menunggu verifikasi petugas. Sebagian fitur peminjaman belum dapat digunakan.',
                    style: TextStyle(
                      fontSize: 12.5,
                      height: 1.5,
                      color: AppColors.ink,
                    ),
                  ),
                ),
              ],
            ),
          ),
        ],
        const SizedBox(height: 16),
        AppCard(
          padding: EdgeInsets.zero,
          child: Column(
            children: <Widget>[
              _menuTile(
                icon: Icons.qr_code_2_rounded,
                title: 'Kartu Anggota Digital',
                subtitle: 'Tampilkan QR untuk petugas',
                color: AppColors.primary,
                onTap: onOpenCard,
              ),
              const Divider(height: 1, indent: 62, color: AppColors.line),
              _menuTile(
                icon: Icons.edit_outlined,
                title: 'Ubah Profil',
                subtitle: 'Perbarui email dan nomor telepon',
                color: const Color(0xFF2B6CB0),
                onTap: onEditProfile,
              ),
              const Divider(height: 1, indent: 62, color: AppColors.line),
              _menuTile(
                icon: Icons.lock_outline_rounded,
                title: 'Ubah Password',
                subtitle: 'Jaga keamanan akun Anda',
                color: const Color(0xFF7B5EA7),
                onTap: onChangePassword,
              ),
            ],
          ),
        ),
        const SizedBox(height: 18),
        const SectionHeader(title: 'Data Keanggotaan'),
        AppCard(
          child: Column(
            children: <Widget>[
              InfoRow(
                label: 'NIM / NIDN',
                value: member.nimNidn,
                icon: Icons.badge_outlined,
              ),
              InfoRow(
                label: 'Jenis anggota',
                value: member.jenis,
                icon: Icons.school_outlined,
              ),
              InfoRow(
                label: 'Program studi',
                value: member.programStudi ?? '-',
                icon: Icons.menu_book_outlined,
              ),
              InfoRow(
                label: 'Fakultas',
                value: member.fakultas ?? '-',
                icon: Icons.account_balance_outlined,
              ),
              InfoRow(
                label: 'Email',
                value: member.email ?? '-',
                icon: Icons.mail_outline_rounded,
              ),
              InfoRow(
                label: 'No. telepon',
                value: member.noTelepon ?? '-',
                icon: Icons.phone_outlined,
              ),
              InfoRow(
                label: 'Status',
                value: member.statusAktif ? 'Aktif' : 'Menunggu verifikasi',
                icon: Icons.verified_user_outlined,
              ),
            ],
          ),
        ),
        const SizedBox(height: 18),
        const SectionHeader(title: 'Aplikasi'),
        AppCard(
          padding: EdgeInsets.zero,
          child: Column(
            children: <Widget>[
              _menuTile(
                icon: Icons.support_agent_rounded,
                title: 'Pusat Bantuan',
                subtitle: 'FAQ, jam layanan, dan kontak',
                color: AppColors.primary,
                onTap: onHelp,
              ),
              const Divider(height: 1, indent: 62, color: AppColors.line),
              _menuTile(
                icon: Icons.privacy_tip_outlined,
                title: 'Kebijakan Privasi',
                subtitle: 'Cara kami melindungi data Anda',
                color: const Color(0xFF2C7A7B),
                onTap: onPrivacy,
              ),
              const Divider(height: 1, indent: 62, color: AppColors.line),
              FutureBuilder<PackageInfo?>(
                future: packageInfoOrNull(),
                builder:
                    (
                      BuildContext context,
                      AsyncSnapshot<PackageInfo?> snapshot,
                    ) {
                      final String version = appVersionText(snapshot.data);
                      return _menuTile(
                        icon: Icons.info_outline_rounded,
                        title: 'Tentang SiPustaka',
                        subtitle: version.isEmpty
                            ? 'Versi aplikasi'
                            : 'Versi $version',
                        color: AppColors.muted,
                        onTap: onAbout,
                      );
                    },
              ),
            ],
          ),
        ),
        const SizedBox(height: 18),
        OutlinedButton.icon(
          onPressed: onLogout,
          icon: const Icon(Icons.logout_rounded, size: 18),
          label: const Text('Keluar dari Akun'),
          style: OutlinedButton.styleFrom(
            foregroundColor: AppColors.danger,
            side: const BorderSide(color: AppColors.danger),
            padding: const EdgeInsets.symmetric(vertical: 14),
            shape: RoundedRectangleBorder(
              borderRadius: BorderRadius.circular(14),
            ),
          ),
        ),
        const SizedBox(height: 14),
        const Center(
          child: Text(
            'SiPustaka • Perpustakaan Universitas Putra Bangsa',
            style: TextStyle(fontSize: 10, color: AppColors.muted),
          ),
        ),
      ],
    );
  }

  Widget _profileHeader() {
    return Container(
      padding: const EdgeInsets.all(18),
      decoration: BoxDecoration(
        gradient: const LinearGradient(
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
          colors: <Color>[Color(0xFF0F6E5C), Color(0xFF0A4E41)],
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
        children: <Widget>[
          Container(
            width: 64,
            height: 64,
            decoration: BoxDecoration(
              shape: BoxShape.circle,
              border: Border.all(
                color: Colors.white.withValues(alpha: 0.25),
                width: 2,
              ),
            ),
            child: AppAvatar(
              name: member.nama,
              size: 64,
              color: Colors.white,
              photoUrl: member.foto,
            ),
          ),
          const SizedBox(width: 14),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: <Widget>[
                Text(
                  member.nama,
                  maxLines: 2,
                  overflow: TextOverflow.ellipsis,
                  style: const TextStyle(
                    color: Colors.white,
                    fontSize: 18,
                    fontWeight: FontWeight.w900,
                  ),
                ),
                const SizedBox(height: 4),
                Text(
                  '${member.nimNidn} • ${member.jenis}',
                  style: TextStyle(
                    color: Colors.white.withValues(alpha: 0.72),
                    fontSize: 11.5,
                  ),
                ),
                const SizedBox(height: 8),
                StatusPill(
                  label: member.statusAktif
                      ? 'Anggota Aktif'
                      : 'Menunggu Verifikasi',
                  color: member.statusAktif
                      ? AppColors.success
                      : AppColors.accent,
                  icon: Icons.verified_rounded,
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _miniStat(String label, String value, IconData icon, Color color) {
    return Container(
      padding: const EdgeInsets.symmetric(vertical: 12, horizontal: 10),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(15),
        border: Border.all(color: AppColors.line),
      ),
      child: Column(
        children: <Widget>[
          Icon(icon, color: color, size: 19),
          const SizedBox(height: 6),
          Text(
            value,
            maxLines: 1,
            overflow: TextOverflow.ellipsis,
            style: TextStyle(
              fontSize: 12.5,
              fontWeight: FontWeight.w900,
              color: color,
            ),
          ),
          const SizedBox(height: 2),
          Text(
            label,
            style: const TextStyle(fontSize: 9.5, color: AppColors.muted),
          ),
        ],
      ),
    );
  }

  Widget _menuTile({
    required IconData icon,
    required String title,
    required String subtitle,
    required Color color,
    required VoidCallback onTap,
  }) {
    return Material(
      color: Colors.transparent,
      borderRadius: BorderRadius.circular(16),
      clipBehavior: Clip.antiAlias,
      child: ListTile(
        onTap: onTap,
        contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 4),
        leading: Container(
          width: 36,
          height: 36,
          decoration: BoxDecoration(
            color: color.withValues(alpha: 0.1),
            borderRadius: BorderRadius.circular(11),
          ),
          child: Icon(icon, color: color, size: 18),
        ),
        title: Text(
          title,
          style: const TextStyle(
            fontSize: 13,
            fontWeight: FontWeight.w700,
            color: AppColors.ink,
          ),
        ),
        subtitle: Text(
          subtitle,
          style: const TextStyle(fontSize: 10.5, color: AppColors.muted),
        ),
        trailing: const Icon(
          Icons.chevron_right_rounded,
          color: AppColors.muted,
        ),
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
      ),
    );
  }
}
