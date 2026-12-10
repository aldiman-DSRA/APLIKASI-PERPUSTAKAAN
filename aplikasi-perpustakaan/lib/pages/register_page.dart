import 'dart:math' as math;

import 'package:flutter/material.dart';
import 'package:flutter/services.dart';

import '../services/api_service.dart';
import '../theme/app_theme.dart';
import '../widgets/app_backdrop.dart';
import '../widgets/brand_mark.dart';
import '../widgets/gradient_button.dart';

class RegisterPage extends StatefulWidget {
  const RegisterPage({super.key});

  @override
  State<RegisterPage> createState() => _RegisterPageState();
}

class _RegisterPageState extends State<RegisterPage> {
  final GlobalKey<FormState> _formKey = GlobalKey<FormState>();

  final TextEditingController _nimController = TextEditingController();
  final TextEditingController _nameController = TextEditingController();
  final TextEditingController _prodiController = TextEditingController();
  final TextEditingController _emailController = TextEditingController();
  final TextEditingController _whatsappController = TextEditingController();
  final TextEditingController _passwordController = TextEditingController();
  final TextEditingController _confirmController = TextEditingController();

  static const List<String> _fakultasOptions = <String>[
    'Fakultas Ekonomi & Bisnis',
    'Fakultas Ilmu Komputer',
    'Fakultas Sains & Teknologi',
    'Fakultas Ilmu Sosial & Politik',
    'Fakultas Keguruan & Ilmu Pendidikan',
  ];

  int _role = 0;
  String? _fakultas;
  bool _agree = false;
  bool _photoUploaded = false;
  bool _obscurePassword = true;
  bool _obscureConfirm = true;
  bool _loading = false;
  bool _nimVerified = false;

  @override
  void dispose() {
    _nimController.dispose();
    _nameController.dispose();
    _prodiController.dispose();
    _emailController.dispose();
    _whatsappController.dispose();
    _passwordController.dispose();
    _confirmController.dispose();
    super.dispose();
  }

  void _showMessage(String message) {
    ScaffoldMessenger.of(context)
      ..hideCurrentSnackBar()
      ..showSnackBar(
        SnackBar(
          content: Text(message),
          backgroundColor: AppColors.ink,
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(12),
          ),
        ),
      );
  }

  void _verifyNim() {
    final String nim = _nimController.text.trim();
    if (nim.isEmpty || nim.length < 6) {
      _showMessage('Isi NIM yang valid terlebih dahulu.');
      return;
    }
    setState(() => _nimVerified = true);
    _showMessage('NIM $nim terhubung dengan PDDikti.');
  }

  void _openPhotoSheet() {
    FocusScope.of(context).unfocus();
    showModalBottomSheet<void>(
      context: context,
      backgroundColor: Colors.transparent,
      builder: (BuildContext sheetContext) {
        return _PhotoSourceSheet(
          onCamera: () {
            Navigator.of(sheetContext).pop();
            _setPhoto('kamera');
          },
          onGallery: () {
            Navigator.of(sheetContext).pop();
            _setPhoto('galeri');
          },
        );
      },
    );
  }

  void _setPhoto(String source) {
    setState(() => _photoUploaded = true);
    _showMessage('Foto berhasil dipilih dari $source.');
  }

  Future<void> _submit() async {
    if (!(_formKey.currentState?.validate() ?? false)) return;
    if (!_agree) {
      _showMessage('Setujui tata tertib perpustakaan terlebih dahulu.');
      return;
    }
    if (!_photoUploaded) {
      _showMessage('Unggah foto KTM / KTP / pas foto terlebih dahulu.');
      return;
    }

    FocusScope.of(context).unfocus();
    setState(() => _loading = true);
    final result = await ApiService.registerMember(
      nimNidn: _nimController.text.trim(),
      namaLengkap: _nameController.text.trim(),
      password: _passwordController.text,
      jenisAnggota: _role == 0 ? 'Mahasiswa' : 'Dosen',
      programStudi: _prodiController.text.trim(),
      fakultas: _fakultas,
      email: _emailController.text.trim(),
      noTelepon: _whatsappController.text.trim(),
    );
    if (!mounted) return;
    setState(() => _loading = false);
    if (!result.ok) {
      _showMessage(result.message);
      return;
    }
    await _showSuccessDialog(message: result.message);
  }

  Future<void> _showSuccessDialog({String? message}) async {
    await showDialog<void>(
      context: context,
      barrierDismissible: false,
      builder: (BuildContext dialogContext) {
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
                  color: AppColors.success.withValues(alpha: 0.12),
                  shape: BoxShape.circle,
                ),
                child: const Icon(
                  Icons.check_rounded,
                  color: AppColors.success,
                  size: 34,
                ),
              ),
              const SizedBox(height: 16),
              const Text(
                'Pengajuan Terkirim',
                style: TextStyle(
                  fontSize: 18,
                  fontWeight: FontWeight.w800,
                  color: AppColors.ink,
                ),
              ),
              const SizedBox(height: 8),
              Text(
                message ??
                    'Data Anda sedang ditinjau Petugas Perpustakaan Pusat. '
                        'Hasil ACC dikirim via WhatsApp maksimal 1x24 jam kerja.',
                textAlign: TextAlign.center,
                style: const TextStyle(
                  fontSize: 12.5,
                  height: 1.55,
                  color: AppColors.muted,
                ),
              ),
            ],
          ),
          actionsPadding: const EdgeInsets.fromLTRB(24, 0, 24, 20),
          actions: <Widget>[
            SizedBox(
              width: double.infinity,
              child: FilledButton(
                onPressed: () => Navigator.of(dialogContext).pop(),
                style: FilledButton.styleFrom(
                  backgroundColor: AppColors.primary,
                  padding: const EdgeInsets.symmetric(vertical: 14),
                  shape: RoundedRectangleBorder(
                    borderRadius: BorderRadius.circular(12),
                  ),
                ),
                child: const Text(
                  'Mengerti',
                  style: TextStyle(fontWeight: FontWeight.w800),
                ),
              ),
            ),
          ],
        );
      },
    );
    if (!mounted) return;
    Navigator.of(context).pop();
  }

  String? _validateNim(String? value) {
    final String nim = value?.trim() ?? '';
    if (nim.isEmpty) return 'NIM tidak boleh kosong';
    if (nim.length < 6) return 'NIM minimal 6 digit';
    return null;
  }

  String? _validateName(String? value) {
    if (value == null || value.trim().isEmpty) {
      return 'Nama lengkap tidak boleh kosong';
    }
    return null;
  }

  String? _validateProdi(String? value) {
    if (value == null || value.trim().isEmpty) {
      return 'Program studi tidak boleh kosong';
    }
    return null;
  }

  String? _validateEmail(String? value) {
    final String email = value?.trim().toLowerCase() ?? '';
    if (email.isEmpty) return 'Email kampus tidak boleh kosong';
    if (!email.endsWith('@mhs.upb.ac.id')) {
      return 'Gunakan email kampus @mhs.upb.ac.id';
    }
    return null;
  }

  String? _validateWhatsapp(String? value) {
    final String phone = value?.trim() ?? '';
    if (phone.isEmpty) return 'Nomor WhatsApp tidak boleh kosong';
    if (phone.length < 9) return 'Nomor WhatsApp tidak valid';
    return null;
  }

  String? _validatePassword(String? value) {
    if (value == null || value.isEmpty) return 'Kata sandi tidak boleh kosong';
    if (value.length < 8) return 'Kata sandi minimal 8 karakter';
    return null;
  }

  String? _validateConfirm(String? value) {
    if (value == null || value.isEmpty) return 'Konfirmasi sandi wajib diisi';
    if (value != _passwordController.text) return 'Kata sandi tidak sama';
    return null;
  }

  InputDecoration _input({
    required String hint,
    required IconData icon,
    Widget? suffix,
    String? prefixText,
  }) {
    return InputDecoration(
      hintText: hint,
      hintStyle: TextStyle(
        color: AppColors.muted.withValues(alpha: 0.7),
        fontSize: 13.5,
      ),
      prefixIcon: Icon(icon, color: AppColors.primary, size: 19),
      prefixText: prefixText,
      prefixStyle: const TextStyle(
        fontSize: 14,
        fontWeight: FontWeight.w700,
        color: AppColors.ink,
      ),
      suffixIcon: suffix,
      suffixIconConstraints: const BoxConstraints(minWidth: 0, minHeight: 0),
      filled: true,
      fillColor: AppColors.field,
      contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 15),
      enabledBorder: OutlineInputBorder(
        borderRadius: BorderRadius.circular(14),
        borderSide: const BorderSide(color: AppColors.line),
      ),
      focusedBorder: OutlineInputBorder(
        borderRadius: BorderRadius.circular(14),
        borderSide: const BorderSide(color: AppColors.primary, width: 1.6),
      ),
      errorBorder: OutlineInputBorder(
        borderRadius: BorderRadius.circular(14),
        borderSide: const BorderSide(color: AppColors.danger),
      ),
      focusedErrorBorder: OutlineInputBorder(
        borderRadius: BorderRadius.circular(14),
        borderSide: const BorderSide(color: AppColors.danger, width: 1.6),
      ),
      errorStyle: const TextStyle(fontSize: 11),
    );
  }

  Widget _label(String text, {Widget? trailing, bool required = false}) {
    return Row(
      children: <Widget>[
        Expanded(
          child: Text.rich(
            TextSpan(
              children: <InlineSpan>[
                TextSpan(
                  text: text,
                  style: const TextStyle(
                    fontSize: 12.5,
                    fontWeight: FontWeight.w700,
                    color: AppColors.ink,
                    letterSpacing: 0.2,
                  ),
                ),
                if (required)
                  const TextSpan(
                    text: ' *',
                    style: TextStyle(
                      color: AppColors.danger,
                      fontWeight: FontWeight.w800,
                    ),
                  ),
              ],
            ),
          ),
        ),
        ?trailing,
      ],
    );
  }

  Widget _fieldBlock({required Widget label, required Widget field}) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: <Widget>[label, const SizedBox(height: 8), field],
    );
  }

  Widget _responsivePair(Widget first, Widget second) {
    return LayoutBuilder(
      builder: (BuildContext context, BoxConstraints constraints) {
        if (constraints.maxWidth >= 540) {
          return Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: <Widget>[
              Expanded(child: first),
              const SizedBox(width: 16),
              Expanded(child: second),
            ],
          );
        }
        return Column(
          children: <Widget>[first, const SizedBox(height: 18), second],
        );
      },
    );
  }

  bool get _formDirty =>
      _nimController.text.isNotEmpty ||
      _nameController.text.isNotEmpty ||
      _prodiController.text.isNotEmpty ||
      _emailController.text.isNotEmpty ||
      _whatsappController.text.isNotEmpty ||
      _passwordController.text.isNotEmpty ||
      _fakultas != null ||
      _photoUploaded;

  Future<bool> _confirmDiscard() async {
    if (!_formDirty) return true;
    final bool? keluar = await showDialog<bool>(
      context: context,
      builder: (BuildContext ctx) => AlertDialog(
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(22)),
        title: const Text('Keluar dari Formulir?'),
        content: const Text(
          'Data yang sudah diisi akan hilang. Yakin ingin kembali?',
          style: TextStyle(height: 1.5),
        ),
        actions: <Widget>[
          TextButton(
            onPressed: () => Navigator.of(ctx).pop(false),
            child: const Text('Lanjutkan Isi'),
          ),
          FilledButton(
            onPressed: () => Navigator.of(ctx).pop(true),
            style: FilledButton.styleFrom(backgroundColor: AppColors.danger),
            child: const Text('Keluar'),
          ),
        ],
      ),
    );
    return keluar ?? false;
  }

  @override
  Widget build(BuildContext context) {
    return PopScope(
      canPop: false,
      onPopInvokedWithResult: (bool didPop, _) async {
        if (didPop) return;
        final bool boleh = await _confirmDiscard();
        if (boleh && context.mounted) Navigator.of(context).pop();
      },
      child: Scaffold(
        body: Stack(
          children: <Widget>[
            const AppBackdrop(),
            SafeArea(
              child: Center(
                child: SingleChildScrollView(
                  padding: const EdgeInsets.symmetric(
                    horizontal: 20,
                    vertical: 20,
                  ),
                  child: ConstrainedBox(
                    constraints: const BoxConstraints(maxWidth: 780),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.stretch,
                      children: <Widget>[
                        _buildTopBar(),
                        const SizedBox(height: 18),
                        _buildCard(),
                        const SizedBox(height: 20),
                        _buildFooter(),
                      ],
                    ),
                  ),
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildTopBar() {
    return Row(
      children: <Widget>[
        Material(
          color: Colors.white.withValues(alpha: 0.85),
          shape: const CircleBorder(),
          child: InkWell(
            customBorder: const CircleBorder(),
            onTap: () async {
              final bool boleh = await _confirmDiscard();
              if (boleh && mounted) Navigator.of(context).pop();
            },
            child: const Padding(
              padding: EdgeInsets.all(9),
              child: Icon(
                Icons.arrow_back_rounded,
                size: 20,
                color: AppColors.ink,
              ),
            ),
          ),
        ),
        const SizedBox(width: 12),
        const BrandMark(size: 38),
        const SizedBox(width: 10),
        const Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: <Widget>[
              Text(
                'SiPustaka',
                maxLines: 1,
                overflow: TextOverflow.ellipsis,
                style: TextStyle(
                  fontSize: 16,
                  fontWeight: FontWeight.w800,
                  color: AppColors.ink,
                  letterSpacing: -0.3,
                ),
              ),
              Text(
                'KAMPUS PINTAR',
                maxLines: 1,
                overflow: TextOverflow.ellipsis,
                style: TextStyle(
                  fontSize: 10,
                  fontWeight: FontWeight.w800,
                  color: AppColors.primary,
                  letterSpacing: 2.2,
                ),
              ),
            ],
          ),
        ),
        const SizedBox(width: 8),
        TextButton.icon(
          onPressed: () async {
            final bool boleh = await _confirmDiscard();
            if (boleh && mounted) Navigator.of(context).pop();
          },
          icon: const Icon(Icons.login_rounded, size: 16),
          label: const Text('Masuk'),
          style: TextButton.styleFrom(
            foregroundColor: AppColors.primary,
            textStyle: const TextStyle(
              fontSize: 12.5,
              fontWeight: FontWeight.w700,
            ),
          ),
        ),
      ],
    );
  }

  Widget _buildCard() {
    return Container(
      padding: const EdgeInsets.all(22),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(26),
        border: Border.all(color: Colors.white),
        boxShadow: <BoxShadow>[
          BoxShadow(
            color: AppColors.primaryDark.withValues(alpha: 0.08),
            blurRadius: 40,
            offset: const Offset(0, 20),
          ),
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.03),
            blurRadius: 8,
            offset: const Offset(0, 2),
          ),
        ],
      ),
      child: Form(
        key: _formKey,
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: <Widget>[
            const Text(
              'Form Registrasi Anggota',
              style: TextStyle(
                fontSize: 22,
                height: 1.2,
                fontWeight: FontWeight.w800,
                color: AppColors.ink,
                letterSpacing: -0.5,
              ),
            ),
            const SizedBox(height: 6),
            const Text(
              'Lengkapi data civitas akademika untuk aktivasi kartu '
              'perpustakaan digital Anda.',
              style: TextStyle(
                fontSize: 12.5,
                height: 1.55,
                color: AppColors.muted,
              ),
            ),
            const SizedBox(height: 14),
            const Wrap(
              spacing: 8,
              runSpacing: 8,
              children: <Widget>[
                _Badge(
                  icon: Icons.auto_stories_rounded,
                  text: 'SIPUSTAKA KAMPUS',
                  foreground: AppColors.primary,
                  background: Color(0x1A0F6E5C),
                ),
                _Badge(
                  icon: Icons.hourglass_top_rounded,
                  text: 'Menunggu ACC',
                  foreground: Color(0xFF8A5A0B),
                  background: Color(0x2EF2B441),
                ),
              ],
            ),
            const SizedBox(height: 16),
            _buildDigitalCard(),
            const SizedBox(height: 24),
            _label('Jenis Civitas Akademika', required: true),
            const SizedBox(height: 10),
            _CivitasSelector(
              index: _role,
              onChanged: (int index) => setState(() => _role = index),
            ),
            const SizedBox(height: 18),
            _fieldBlock(
              label: _label(
                'Nomor Induk Mahasiswa (NIM)',
                required: true,
                trailing: _TextLink(label: 'Verifikasi', onTap: _verifyNim),
              ),
              field: TextFormField(
                controller: _nimController,
                validator: _validateNim,
                keyboardType: TextInputType.number,
                inputFormatters: <TextInputFormatter>[
                  FilteringTextInputFormatter.digitsOnly,
                ],
                textInputAction: TextInputAction.next,
                onChanged: (_) {
                  if (_nimVerified) setState(() => _nimVerified = false);
                  setState(() {});
                },
                style: const TextStyle(fontSize: 14, color: AppColors.ink),
                decoration: _input(
                  hint: 'Contoh: 2110502014',
                  icon: Icons.badge_outlined,
                  suffix: _DiktiChip(verified: _nimVerified),
                ),
              ),
            ),
            const SizedBox(height: 18),
            _fieldBlock(
              label: _label('Nama Lengkap Sesuai KTP / KTM', required: true),
              field: TextFormField(
                controller: _nameController,
                validator: _validateName,
                textCapitalization: TextCapitalization.words,
                textInputAction: TextInputAction.next,
                onChanged: (_) => setState(() {}),
                style: const TextStyle(fontSize: 14, color: AppColors.ink),
                decoration: _input(
                  hint: 'Masukkan nama resmi beserta gelar jika ada',
                  icon: Icons.person_outline_rounded,
                ),
              ),
            ),
            const SizedBox(height: 18),
            _responsivePair(
              _fieldBlock(
                label: _label('Fakultas', required: true),
                field: DropdownButtonFormField<String>(
                  initialValue: _fakultas,
                  isExpanded: true,
                  decoration: _input(
                    hint: 'Pilih Fakultas',
                    icon: Icons.account_balance_outlined,
                  ),
                  style: const TextStyle(fontSize: 13.5, color: AppColors.ink),
                  icon: const Icon(
                    Icons.expand_more_rounded,
                    color: AppColors.muted,
                  ),
                  items: _fakultasOptions
                      .map(
                        (String fakultas) => DropdownMenuItem<String>(
                          value: fakultas,
                          child: Text(
                            fakultas,
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                          ),
                        ),
                      )
                      .toList(),
                  onChanged: (String? value) {
                    setState(() => _fakultas = value);
                  },
                  validator: (String? value) =>
                      value == null ? 'Pilih fakultas' : null,
                ),
              ),
              _fieldBlock(
                label: _label('Program Studi', required: true),
                field: TextFormField(
                  controller: _prodiController,
                  validator: _validateProdi,
                  textInputAction: TextInputAction.next,
                  style: const TextStyle(fontSize: 14, color: AppColors.ink),
                  decoration: _input(
                    hint: 'Misal: Sains Data',
                    icon: Icons.school_outlined,
                  ),
                ),
              ),
            ),
            const SizedBox(height: 18),
            _fieldBlock(
              label: _label(
                'Alamat Email Resmi Kampus',
                required: true,
                trailing: const _HintTag('Wajib domain kampus'),
              ),
              field: TextFormField(
                controller: _emailController,
                validator: _validateEmail,
                keyboardType: TextInputType.emailAddress,
                textInputAction: TextInputAction.next,
                style: const TextStyle(fontSize: 14, color: AppColors.ink),
                decoration: _input(
                  hint: 'nama.nim@mhs.upb.ac.id',
                  icon: Icons.mail_outline_rounded,
                ),
              ),
            ),
            const SizedBox(height: 18),
            _fieldBlock(
              label: _label(
                'Nomor WhatsApp Aktif',
                required: true,
                trailing: const _HintTag('Pengingat H-2 Jatuh Tempo'),
              ),
              field: TextFormField(
                controller: _whatsappController,
                validator: _validateWhatsapp,
                keyboardType: TextInputType.phone,
                inputFormatters: <TextInputFormatter>[
                  FilteringTextInputFormatter.digitsOnly,
                ],
                textInputAction: TextInputAction.next,
                style: const TextStyle(fontSize: 14, color: AppColors.ink),
                decoration: _input(
                  hint: '81234567890',
                  icon: Icons.phone_iphone_rounded,
                  prefixText: '+62 ',
                ),
              ),
            ),
            const SizedBox(height: 18),
            _responsivePair(
              _fieldBlock(
                label: _label(
                  'Kata Sandi',
                  required: true,
                  trailing: const _HintTag('Minimal 8 karakter'),
                ),
                field: TextFormField(
                  controller: _passwordController,
                  validator: _validatePassword,
                  obscureText: _obscurePassword,
                  enableSuggestions: false,
                  autocorrect: false,
                  textInputAction: TextInputAction.next,
                  style: const TextStyle(fontSize: 14, color: AppColors.ink),
                  decoration: _input(
                    hint: 'Buat kata sandi',
                    icon: Icons.lock_outline_rounded,
                    suffix: _VisibilityToggle(
                      obscure: _obscurePassword,
                      onTap: () =>
                          setState(() => _obscurePassword = !_obscurePassword),
                    ),
                  ),
                ),
              ),
              _fieldBlock(
                label: _label(
                  'Ulangi Sandi',
                  required: true,
                  trailing: const _HintTag('Konfirmasi'),
                ),
                field: TextFormField(
                  controller: _confirmController,
                  validator: _validateConfirm,
                  obscureText: _obscureConfirm,
                  enableSuggestions: false,
                  autocorrect: false,
                  textInputAction: TextInputAction.done,
                  onFieldSubmitted: (_) => _submit(),
                  style: const TextStyle(fontSize: 14, color: AppColors.ink),
                  decoration: _input(
                    hint: 'Ulangi kata sandi',
                    icon: Icons.lock_outline_rounded,
                    suffix: _VisibilityToggle(
                      obscure: _obscureConfirm,
                      onTap: () =>
                          setState(() => _obscureConfirm = !_obscureConfirm),
                    ),
                  ),
                ),
              ),
            ),
            const SizedBox(height: 20),
            _label(
              'Unggah Foto KTM / KTP / Pas Foto',
              required: true,
              trailing: const _HintTag('Maks 2MB (JPG/PNG)'),
            ),
            const SizedBox(height: 8),
            _buildUploadArea(),
            const SizedBox(height: 8),
            const Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: <Widget>[
                Icon(
                  Icons.info_outline_rounded,
                  size: 13,
                  color: AppColors.muted,
                ),
                SizedBox(width: 5),
                Expanded(
                  child: Text(
                    'Pastikan teks kartu mahasiswa / KTP terlihat jelas '
                    'dan tidak buram.',
                    style: TextStyle(
                      fontSize: 10.5,
                      height: 1.4,
                      color: AppColors.muted,
                    ),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 20),
            _buildTerms(),
            const SizedBox(height: 16),
            _buildReviewInfo(),
            const SizedBox(height: 20),
            GradientButton(
              label: 'KIRIM PENGAJUAN',
              loading: _loading,
              onPressed: _submit,
              trailingIcon: Icons.send_rounded,
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildDigitalCard() {
    final String name = _nameController.text.trim();
    final String nim = _nimController.text.trim();
    final String roleLabel = _role == 0 ? 'Mahasiswa' : 'Dosen';

    return Container(
      decoration: BoxDecoration(
        gradient: const LinearGradient(
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
          colors: <Color>[AppColors.primary, AppColors.primaryDark],
        ),
        borderRadius: BorderRadius.circular(18),
        boxShadow: <BoxShadow>[
          BoxShadow(
            color: AppColors.primary.withValues(alpha: 0.24),
            blurRadius: 20,
            offset: const Offset(0, 12),
          ),
        ],
      ),
      child: ClipRRect(
        borderRadius: BorderRadius.circular(18),
        child: Stack(
          children: <Widget>[
            Positioned(
              right: -28,
              top: -40,
              child: Container(
                width: 120,
                height: 120,
                decoration: BoxDecoration(
                  color: Colors.white.withValues(alpha: 0.06),
                  shape: BoxShape.circle,
                ),
              ),
            ),
            Padding(
              padding: const EdgeInsets.all(16),
              child: Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: <Widget>[
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: <Widget>[
                        Row(
                          children: <Widget>[
                            Container(
                              padding: const EdgeInsets.all(5),
                              decoration: BoxDecoration(
                                color: Colors.white.withValues(alpha: 0.16),
                                borderRadius: BorderRadius.circular(7),
                              ),
                              child: const Icon(
                                Icons.credit_card_rounded,
                                size: 12,
                                color: Colors.white,
                              ),
                            ),
                            const SizedBox(width: 6),
                            const Flexible(
                              child: Text(
                                'Kartu Digital Anggota',
                                maxLines: 1,
                                overflow: TextOverflow.ellipsis,
                                style: TextStyle(
                                  fontSize: 10.5,
                                  fontWeight: FontWeight.w700,
                                  color: Color(0xCCFFFFFF),
                                ),
                              ),
                            ),
                          ],
                        ),
                        const SizedBox(height: 16),
                        const Text(
                          'NAMA ANGGOTA',
                          style: TextStyle(
                            fontSize: 10,
                            fontWeight: FontWeight.w800,
                            letterSpacing: 1.6,
                            color: Color(0xB3FFFFFF),
                          ),
                        ),
                        const SizedBox(height: 3),
                        Text(
                          name.isEmpty ? 'Nama Lengkap Pemohon' : name,
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                          style: const TextStyle(
                            fontSize: 15.5,
                            fontWeight: FontWeight.w800,
                            color: Colors.white,
                            letterSpacing: -0.2,
                          ),
                        ),
                        const SizedBox(height: 14),
                        Row(
                          children: <Widget>[
                            Expanded(
                              child: _cardMeta(
                                'ID Civitas',
                                nim.isEmpty ? '—' : nim,
                              ),
                            ),
                            const SizedBox(width: 12),
                            Expanded(child: _cardMeta('Kategori', roleLabel)),
                          ],
                        ),
                      ],
                    ),
                  ),
                  const SizedBox(width: 14),
                  _photoThumb(),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _cardMeta(String label, String value) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: <Widget>[
        Text(
          label.toUpperCase(),
          maxLines: 1,
          overflow: TextOverflow.ellipsis,
          style: const TextStyle(
            fontSize: 10,
            fontWeight: FontWeight.w800,
            letterSpacing: 1.2,
            color: Color(0xB3FFFFFF),
          ),
        ),
        const SizedBox(height: 2),
        Text(
          value,
          maxLines: 1,
          overflow: TextOverflow.ellipsis,
          style: const TextStyle(
            fontSize: 12,
            fontWeight: FontWeight.w700,
            color: Colors.white,
          ),
        ),
      ],
    );
  }

  Widget _photoThumb() {
    return Column(
      children: <Widget>[
        Container(
          width: 66,
          height: 82,
          decoration: BoxDecoration(
            color: Colors.white.withValues(alpha: 0.14),
            borderRadius: BorderRadius.circular(10),
            border: Border.all(color: Colors.white.withValues(alpha: 0.4)),
          ),
          child: _photoUploaded
              ? const Icon(
                  Icons.check_circle_rounded,
                  color: Colors.white,
                  size: 26,
                )
              : Column(
                  mainAxisAlignment: MainAxisAlignment.center,
                  children: <Widget>[
                    Icon(
                      Icons.person_rounded,
                      color: Colors.white.withValues(alpha: 0.8),
                      size: 26,
                    ),
                    const SizedBox(height: 4),
                    const Text(
                      'FOTO',
                      style: TextStyle(
                        fontSize: 7.5,
                        fontWeight: FontWeight.w800,
                        letterSpacing: 1,
                        color: Color(0xB3FFFFFF),
                      ),
                    ),
                  ],
                ),
        ),
        const SizedBox(height: 5),
        Text(
          _photoUploaded ? 'Siap diunggah' : 'Belum terverifikasi',
          style: TextStyle(
            fontSize: 7.5,
            fontWeight: FontWeight.w700,
            color: _photoUploaded
                ? const Color(0xFFB6F0C9)
                : const Color(0xFFFFE2A8),
          ),
        ),
      ],
    );
  }

  Widget _buildUploadArea() {
    final Color borderColor = _photoUploaded
        ? AppColors.success
        : AppColors.primary.withValues(alpha: 0.45);

    return Material(
      color: AppColors.field,
      borderRadius: BorderRadius.circular(16),
      child: InkWell(
        borderRadius: BorderRadius.circular(16),
        onTap: _openPhotoSheet,
        child: CustomPaint(
          painter: _DashedBorderPainter(color: borderColor, radius: 16),
          child: Container(
            width: double.infinity,
            padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 20),
            child: _photoUploaded
                ? Row(
                    children: <Widget>[
                      Container(
                        width: 46,
                        height: 46,
                        decoration: BoxDecoration(
                          color: AppColors.success.withValues(alpha: 0.14),
                          shape: BoxShape.circle,
                        ),
                        child: const Icon(
                          Icons.check_rounded,
                          color: AppColors.success,
                          size: 24,
                        ),
                      ),
                      const SizedBox(width: 12),
                      const Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: <Widget>[
                            Text(
                              'Foto berhasil dipilih',
                              style: TextStyle(
                                fontSize: 12.5,
                                fontWeight: FontWeight.w800,
                                color: AppColors.ink,
                              ),
                            ),
                            SizedBox(height: 2),
                            Text(
                              'foto_ktm.jpg • 1.2 MB',
                              style: TextStyle(
                                fontSize: 10.5,
                                color: AppColors.muted,
                              ),
                            ),
                          ],
                        ),
                      ),
                      const Text(
                        'Ganti',
                        style: TextStyle(
                          fontSize: 11.5,
                          fontWeight: FontWeight.w800,
                          color: AppColors.primary,
                        ),
                      ),
                    ],
                  )
                : Column(
                    children: <Widget>[
                      Container(
                        width: 46,
                        height: 46,
                        decoration: BoxDecoration(
                          color: AppColors.primary.withValues(alpha: 0.1),
                          shape: BoxShape.circle,
                        ),
                        child: const Icon(
                          Icons.add_a_photo_outlined,
                          color: AppColors.primary,
                          size: 22,
                        ),
                      ),
                      const SizedBox(height: 10),
                      const Text(
                        'Ketuk untuk Foto atau Ambil dari Galeri',
                        textAlign: TextAlign.center,
                        style: TextStyle(
                          fontSize: 12.5,
                          fontWeight: FontWeight.w700,
                          color: AppColors.ink,
                        ),
                      ),
                      const SizedBox(height: 3),
                      const Text(
                        'JPG atau PNG • Maks 2MB',
                        style: TextStyle(
                          fontSize: 10.5,
                          color: AppColors.muted,
                        ),
                      ),
                    ],
                  ),
          ),
        ),
      ),
    );
  }

  Widget _buildTerms() {
    return Container(
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: AppColors.field,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: AppColors.line),
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: <Widget>[
          SizedBox(
            width: 24,
            height: 24,
            child: Checkbox(
              value: _agree,
              onChanged: (bool? value) =>
                  setState(() => _agree = value ?? false),
              activeColor: AppColors.primary,
              shape: RoundedRectangleBorder(
                borderRadius: BorderRadius.circular(6),
              ),
              side: const BorderSide(color: AppColors.line),
              materialTapTargetSize: MaterialTapTargetSize.shrinkWrap,
              visualDensity: VisualDensity.compact,
            ),
          ),
          const SizedBox(width: 10),
          Expanded(
            child: Text.rich(
              TextSpan(
                children: <InlineSpan>[
                  const TextSpan(
                    text: 'Saya menyetujui seluruh ',
                    style: TextStyle(
                      fontSize: 11.5,
                      height: 1.55,
                      color: AppColors.muted,
                    ),
                  ),
                  const TextSpan(
                    text: 'Tata Tertib Perpustakaan',
                    style: TextStyle(
                      fontSize: 11.5,
                      height: 1.55,
                      fontWeight: FontWeight.w800,
                      color: AppColors.primary,
                    ),
                  ),
                  const TextSpan(
                    text:
                        ', mematuhi batas waktu peminjaman, serta '
                        'bersedia menerima sanksi/denda keterlambatan buku '
                        'sesuai regulasi kampus.',
                    style: TextStyle(
                      fontSize: 11.5,
                      height: 1.55,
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
  }

  Widget _buildReviewInfo() {
    return Container(
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: AppColors.accent.withValues(alpha: 0.12),
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: AppColors.accent.withValues(alpha: 0.35)),
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: <Widget>[
          Container(
            width: 38,
            height: 38,
            decoration: BoxDecoration(
              color: AppColors.accent.withValues(alpha: 0.22),
              borderRadius: BorderRadius.circular(11),
            ),
            child: const Icon(
              Icons.verified_rounded,
              color: Color(0xFF8A5A0B),
              size: 20,
            ),
          ),
          const SizedBox(width: 12),
          const Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: <Widget>[
                Text(
                  'Verifikasi Cepat 1x24 Jam',
                  style: TextStyle(
                    fontSize: 12.5,
                    fontWeight: FontWeight.w800,
                    color: Color(0xFF7A4F0B),
                  ),
                ),
                SizedBox(height: 3),
                Text(
                  'Pengajuan Anda akan ditinjau dan disetujui (ACC) oleh '
                  'Petugas Perpustakaan Pusat dalam kurun waktu 1x24 jam '
                  'kerja. Notifikasi dikirim via WhatsApp.',
                  style: TextStyle(
                    fontSize: 10.5,
                    height: 1.5,
                    color: AppColors.muted,
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildFooter() {
    return Column(
      children: <Widget>[
        Text(
          'PENDAFTARAN',
          style: TextStyle(
            fontSize: 9.5,
            fontWeight: FontWeight.w800,
            letterSpacing: 2.5,
            color: AppColors.muted.withValues(alpha: 0.8),
          ),
        ),
        const SizedBox(height: 8),
        Wrap(
          alignment: WrapAlignment.center,
          crossAxisAlignment: WrapCrossAlignment.center,
          spacing: 4,
          children: <Widget>[
            const Text(
              'Sudah punya akun terdaftar?',
              style: TextStyle(fontSize: 12, color: AppColors.muted),
            ),
            _TextLink(
              label: 'Masuk di sini',
              onTap: () async {
                final bool boleh = await _confirmDiscard();
                if (boleh && mounted) Navigator.of(context).pop();
              },
            ),
          ],
        ),
      ],
    );
  }
}

class _Badge extends StatelessWidget {
  const _Badge({
    required this.icon,
    required this.text,
    required this.foreground,
    required this.background,
  });

  final IconData icon;
  final String text;
  final Color foreground;
  final Color background;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
      decoration: BoxDecoration(
        color: background,
        borderRadius: BorderRadius.circular(30),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: <Widget>[
          Icon(icon, size: 12, color: foreground),
          const SizedBox(width: 4),
          Text(
            text,
            style: TextStyle(
              fontSize: 9.5,
              fontWeight: FontWeight.w800,
              letterSpacing: 0.7,
              color: foreground,
            ),
          ),
        ],
      ),
    );
  }
}

class _CivitasSelector extends StatelessWidget {
  const _CivitasSelector({required this.index, required this.onChanged});

  final int index;
  final ValueChanged<int> onChanged;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.all(4),
      decoration: BoxDecoration(
        color: AppColors.field,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: AppColors.line),
      ),
      child: Row(
        children: <Widget>[
          _option(index: 0, label: 'Mahasiswa', icon: Icons.school_rounded),
          _option(
            index: 1,
            label: 'Dosen',
            icon: Icons.workspace_premium_rounded,
          ),
        ],
      ),
    );
  }

  Widget _option({
    required int index,
    required String label,
    required IconData icon,
  }) {
    final bool active = this.index == index;
    return Expanded(
      child: GestureDetector(
        onTap: () => onChanged(index),
        behavior: HitTestBehavior.opaque,
        child: AnimatedContainer(
          duration: const Duration(milliseconds: 180),
          padding: const EdgeInsets.symmetric(vertical: 10),
          decoration: BoxDecoration(
            color: active ? Colors.white : Colors.transparent,
            borderRadius: BorderRadius.circular(10),
            boxShadow: active
                ? <BoxShadow>[
                    BoxShadow(
                      color: Colors.black.withValues(alpha: 0.06),
                      blurRadius: 8,
                      offset: const Offset(0, 3),
                    ),
                  ]
                : const <BoxShadow>[],
          ),
          child: Row(
            mainAxisAlignment: MainAxisAlignment.center,
            children: <Widget>[
              Icon(
                icon,
                size: 16,
                color: active ? AppColors.primary : AppColors.muted,
              ),
              const SizedBox(width: 6),
              Flexible(
                child: Text(
                  label,
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: TextStyle(
                    fontSize: 13,
                    fontWeight: active ? FontWeight.w800 : FontWeight.w600,
                    color: active ? AppColors.ink : AppColors.muted,
                  ),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _DiktiChip extends StatelessWidget {
  const _DiktiChip({required this.verified});

  final bool verified;

  @override
  Widget build(BuildContext context) {
    final Color color = verified ? AppColors.success : AppColors.primary;
    return Padding(
      padding: const EdgeInsets.only(right: 10),
      child: Container(
        padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 6),
        decoration: BoxDecoration(
          color: color.withValues(alpha: 0.12),
          borderRadius: BorderRadius.circular(20),
        ),
        child: Row(
          mainAxisSize: MainAxisSize.min,
          children: <Widget>[
            Icon(
              verified ? Icons.verified_rounded : Icons.link_rounded,
              size: 12,
              color: color,
            ),
            const SizedBox(width: 4),
            Text(
              verified ? 'Terverifikasi' : 'Dikti Connected',
              style: TextStyle(
                fontSize: 9.5,
                fontWeight: FontWeight.w800,
                color: color,
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class _HintTag extends StatelessWidget {
  const _HintTag(this.text);

  final String text;

  @override
  Widget build(BuildContext context) {
    return Text(
      text,
      style: const TextStyle(
        fontSize: 10,
        fontWeight: FontWeight.w700,
        color: AppColors.muted,
      ),
    );
  }
}

class _VisibilityToggle extends StatelessWidget {
  const _VisibilityToggle({required this.obscure, required this.onTap});

  final bool obscure;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return IconButton(
      onPressed: onTap,
      icon: Icon(
        obscure ? Icons.visibility_outlined : Icons.visibility_off_outlined,
        size: 20,
        color: AppColors.muted,
      ),
      tooltip: obscure ? 'Tampilkan sandi' : 'Sembunyikan sandi',
    );
  }
}

class _TextLink extends StatelessWidget {
  const _TextLink({required this.label, required this.onTap});

  final String label;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return InkWell(
      onTap: onTap,
      borderRadius: BorderRadius.circular(8),
      child: Padding(
        padding: const EdgeInsets.symmetric(horizontal: 2, vertical: 2),
        child: Text(
          label,
          style: const TextStyle(
            fontSize: 12,
            fontWeight: FontWeight.w800,
            color: AppColors.primary,
          ),
        ),
      ),
    );
  }
}

class _PhotoSourceSheet extends StatelessWidget {
  const _PhotoSourceSheet({required this.onCamera, required this.onGallery});

  final VoidCallback onCamera;
  final VoidCallback onGallery;

  @override
  Widget build(BuildContext context) {
    return Container(
      decoration: const BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.vertical(top: Radius.circular(24)),
      ),
      padding: const EdgeInsets.fromLTRB(20, 12, 20, 24),
      child: Column(
        mainAxisSize: MainAxisSize.min,
        children: <Widget>[
          Container(
            width: 42,
            height: 4,
            decoration: BoxDecoration(
              color: AppColors.line,
              borderRadius: BorderRadius.circular(4),
            ),
          ),
          const SizedBox(height: 16),
          const Text(
            'Unggah Foto',
            style: TextStyle(
              fontSize: 16,
              fontWeight: FontWeight.w800,
              color: AppColors.ink,
            ),
          ),
          const SizedBox(height: 4),
          const Text(
            'Ambil foto langsung atau pilih dari galeri.',
            style: TextStyle(fontSize: 12, color: AppColors.muted),
          ),
          const SizedBox(height: 16),
          _SourceTile(
            icon: Icons.photo_camera_rounded,
            title: 'Kamera',
            subtitle: 'Ambil foto KTM / KTP',
            onTap: onCamera,
          ),
          const SizedBox(height: 10),
          _SourceTile(
            icon: Icons.photo_library_rounded,
            title: 'Galeri',
            subtitle: 'Pilih foto dari penyimpanan',
            onTap: onGallery,
          ),
        ],
      ),
    );
  }
}

class _SourceTile extends StatelessWidget {
  const _SourceTile({
    required this.icon,
    required this.title,
    required this.subtitle,
    required this.onTap,
  });

  final IconData icon;
  final String title;
  final String subtitle;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return Material(
      color: AppColors.field,
      borderRadius: BorderRadius.circular(14),
      child: InkWell(
        borderRadius: BorderRadius.circular(14),
        onTap: onTap,
        child: Padding(
          padding: const EdgeInsets.all(12),
          child: Row(
            children: <Widget>[
              Container(
                width: 42,
                height: 42,
                decoration: BoxDecoration(
                  color: AppColors.primary.withValues(alpha: 0.1),
                  borderRadius: BorderRadius.circular(12),
                ),
                child: Icon(icon, color: AppColors.primary, size: 21),
              ),
              const SizedBox(width: 12),
              Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: <Widget>[
                  Text(
                    title,
                    style: const TextStyle(
                      fontSize: 13,
                      fontWeight: FontWeight.w800,
                      color: AppColors.ink,
                    ),
                  ),
                  const SizedBox(height: 2),
                  Text(
                    subtitle,
                    style: const TextStyle(
                      fontSize: 11,
                      color: AppColors.muted,
                    ),
                  ),
                ],
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _DashedBorderPainter extends CustomPainter {
  const _DashedBorderPainter({required this.color, required this.radius});

  final Color color;
  final double radius;

  @override
  void paint(Canvas canvas, Size size) {
    const double dash = 6;
    const double gap = 4;
    const double strokeWidth = 1.4;

    final Path source = Path()
      ..addRRect(
        RRect.fromRectAndRadius(Offset.zero & size, Radius.circular(radius)),
      );
    final Paint paint = Paint()
      ..color = color
      ..style = PaintingStyle.stroke
      ..strokeWidth = strokeWidth
      ..strokeCap = StrokeCap.round;

    for (final metric in source.computeMetrics()) {
      double distance = 0;
      while (distance < metric.length) {
        final double next = math.min(distance + dash, metric.length);
        canvas.drawPath(metric.extractPath(distance, next), paint);
        distance = next + gap;
      }
    }
  }

  @override
  bool shouldRepaint(covariant _DashedBorderPainter oldDelegate) {
    return oldDelegate.color != color || oldDelegate.radius != radius;
  }
}
