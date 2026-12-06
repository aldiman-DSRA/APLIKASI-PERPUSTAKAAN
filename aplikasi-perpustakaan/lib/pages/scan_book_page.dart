import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:mobile_scanner/mobile_scanner.dart';

import '../models/models.dart';
import '../services/api_service.dart';
import '../theme/app_theme.dart';

/// Halaman pemindai barcode/QR koleksi.
///
/// Hasil scan yang cocok dengan satu buku akan dikembalikan lewat
/// `Navigator.pop(context, book)`.
class ScanBookPage extends StatefulWidget {
  const ScanBookPage({super.key});

  @override
  State<ScanBookPage> createState() => _ScanBookPageState();
}

class _ScanBookPageState extends State<ScanBookPage>
    with WidgetsBindingObserver {
  late final MobileScannerController _controller;

  bool _busy = false;
  bool _interactionLocked = false;
  bool _torchOn = false;
  String _error = '';
  String _lastCode = '';
  DateTime _lastScanAt = DateTime.fromMillisecondsSinceEpoch(0);

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addObserver(this);
    _controller = MobileScannerController(
      formats: const <BarcodeFormat>[
        BarcodeFormat.ean13,
        BarcodeFormat.ean8,
        BarcodeFormat.upcA,
        BarcodeFormat.code128,
        BarcodeFormat.code39,
        BarcodeFormat.qrCode,
      ],
      detectionSpeed: DetectionSpeed.normal,
      detectionTimeoutMs: 350,
      autoZoom: true,
    );
  }

  @override
  void dispose() {
    WidgetsBinding.instance.removeObserver(this);
    unawaited(_controller.dispose());
    super.dispose();
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    switch (state) {
      case AppLifecycleState.resumed:
        unawaited(_startScanner());
      case AppLifecycleState.inactive:
      case AppLifecycleState.paused:
      case AppLifecycleState.detached:
      case AppLifecycleState.hidden:
        unawaited(_stopScanner());
    }
  }

  Future<void> _startScanner() async {
    if (!_controller.value.isInitialized || _controller.value.isRunning) return;
    try {
      await _controller.start();
    } catch (_) {}
  }

  Future<void> _stopScanner() async {
    if (!_controller.value.isRunning) return;
    try {
      await _controller.stop();
    } catch (_) {}
  }

  void _onDetect(BarcodeCapture capture) {
    if (_busy || _interactionLocked) return;
    for (final Barcode barcode in capture.barcodes) {
      final String? value = barcode.rawValue;
      if (value != null && value.trim().isNotEmpty) {
        unawaited(_handleCode(value));
        return;
      }
    }
  }

  Future<void> _handleCode(String raw, {bool force = false}) async {
    final String code = raw.trim();
    if (code.isEmpty || _busy) return;

    final DateTime now = DateTime.now();
    if (!force &&
        code == _lastCode &&
        now.difference(_lastScanAt) < const Duration(seconds: 3)) {
      return;
    }
    _lastCode = code;
    _lastScanAt = now;

    setState(() {
      _busy = true;
      _error = '';
    });
    unawaited(_feedback());

    final ApiResult<List<Book>> result = await ApiService.lookupByCode(code);
    if (!mounted) return;

    if (!result.ok) {
      setState(() {
        _busy = false;
        _error = result.message.isEmpty
            ? 'Gagal mencari buku. Periksa koneksi lalu coba lagi.'
            : result.message;
      });
      return;
    }

    final List<Book> matches = result.data ?? const <Book>[];
    if (matches.isEmpty) {
      setState(() {
        _busy = false;
        _error =
            'Buku dengan kode "$code" tidak ditemukan. Coba scan ulang atau masukkan kode manual.';
      });
      return;
    }

    if (matches.length == 1) {
      unawaited(_feedback(success: true));
      Navigator.of(context).pop(matches.first);
      return;
    }

    setState(() => _busy = false);
    await _pickMatch(code, matches);
  }

  Future<void> _feedback({bool success = false}) async {
    try {
      if (success) {
        await HapticFeedback.mediumImpact();
      } else {
        await HapticFeedback.selectionClick();
      }
      await SystemSound.play(SystemSoundType.click);
    } catch (_) {}
  }

  Future<void> _pickMatch(String code, List<Book> matches) async {
    _interactionLocked = true;
    final Book? selected = await showModalBottomSheet<Book>(
      context: context,
      useSafeArea: true,
      showDragHandle: true,
      isScrollControlled: true,
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(24)),
      ),
      builder: (BuildContext context) {
        return SafeArea(
          top: false,
          child: Padding(
            padding: const EdgeInsets.fromLTRB(20, 4, 20, 16),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.start,
              children: <Widget>[
                const Text(
                  'Beberapa buku cocok',
                  style: TextStyle(
                    fontSize: 17,
                    fontWeight: FontWeight.w900,
                    color: AppColors.ink,
                  ),
                ),
                const SizedBox(height: 4),
                Text(
                  'Kode $code cocok dengan ${matches.length} judul. Pilih buku yang ingin dibuka.',
                  style: const TextStyle(
                    fontSize: 12,
                    height: 1.45,
                    color: AppColors.muted,
                  ),
                ),
                const SizedBox(height: 12),
                Flexible(
                  child: ListView.separated(
                    shrinkWrap: true,
                    itemCount: matches.length,
                    separatorBuilder: (BuildContext context, int index) =>
                        const Divider(height: 1, color: AppColors.line),
                    itemBuilder: (BuildContext context, int index) {
                      final Book book = matches[index];
                      return ListTile(
                        contentPadding: EdgeInsets.zero,
                        leading: Container(
                          width: 38,
                          height: 38,
                          decoration: BoxDecoration(
                            color: AppColors.primary.withValues(alpha: 0.08),
                            borderRadius: BorderRadius.circular(11),
                          ),
                          child: const Icon(
                            Icons.menu_book_rounded,
                            color: AppColors.primary,
                            size: 19,
                          ),
                        ),
                        title: Text(
                          book.judul,
                          maxLines: 2,
                          overflow: TextOverflow.ellipsis,
                          style: const TextStyle(
                            fontSize: 13,
                            fontWeight: FontWeight.w700,
                            color: AppColors.ink,
                          ),
                        ),
                        subtitle: Text(
                          '${book.id} • ISBN ${book.isbn ?? '-'} • Stok ${book.stok}',
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                          style: const TextStyle(
                            fontSize: 10.5,
                            color: AppColors.muted,
                          ),
                        ),
                        trailing: const Icon(
                          Icons.chevron_right_rounded,
                          color: AppColors.muted,
                        ),
                        onTap: () => Navigator.of(context).pop(book),
                      );
                    },
                  ),
                ),
                const SizedBox(height: 10),
                SizedBox(
                  width: double.infinity,
                  child: OutlinedButton.icon(
                    onPressed: () => Navigator.of(context).pop(),
                    icon: const Icon(Icons.qr_code_scanner_rounded, size: 18),
                    label: const Text('Scan Ulang'),
                    style: OutlinedButton.styleFrom(
                      foregroundColor: AppColors.primary,
                      side: const BorderSide(color: AppColors.line),
                      padding: const EdgeInsets.symmetric(vertical: 13),
                      shape: RoundedRectangleBorder(
                        borderRadius: BorderRadius.circular(12),
                      ),
                    ),
                  ),
                ),
              ],
            ),
          ),
        );
      },
    );

    if (!mounted) return;
    if (selected != null) {
      Navigator.of(context).pop(selected);
      return;
    }
    setState(() {
      _interactionLocked = false;
      _error = '';
      _lastCode = '';
    });
  }

  Future<void> _manualInput() async {
    if (_busy || _interactionLocked) return;
    _interactionLocked = true;

    final TextEditingController controller = TextEditingController();
    final String? code = await showDialog<String>(
      context: context,
      builder: (BuildContext context) {
        return AlertDialog(
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(22),
          ),
          title: const Text('Masukkan Kode Buku'),
          content: TextField(
            controller: controller,
            autofocus: true,
            textInputAction: TextInputAction.search,
            decoration: const InputDecoration(
              hintText: 'ISBN, ID buku, atau isi QR',
              prefixIcon: Icon(Icons.keyboard_rounded),
            ),
            onSubmitted: (String value) => Navigator.of(context).pop(value),
          ),
          actions: <Widget>[
            TextButton(
              onPressed: () => Navigator.of(context).pop(),
              child: const Text('Batal'),
            ),
            FilledButton(
              onPressed: () => Navigator.of(context).pop(controller.text),
              child: const Text('Cari'),
            ),
          ],
        );
      },
    );
    controller.dispose();

    if (!mounted) return;
    _interactionLocked = false;
    if (code != null && code.trim().isNotEmpty) {
      await _handleCode(code, force: true);
    }
  }

  Future<void> _toggleTorch() async {
    try {
      await _controller.toggleTorch();
      if (!mounted) return;
      setState(() => _torchOn = _controller.value.torchState == TorchState.on);
    } catch (_) {
      if (!mounted) return;
      setState(() => _error = 'Senter tidak tersedia pada perangkat ini.');
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: Colors.black,
      body: Stack(
        fit: StackFit.expand,
        children: <Widget>[
          MobileScanner(
            controller: _controller,
            onDetect: _onDetect,
            placeholderBuilder: (BuildContext context) => const ColoredBox(
              color: Colors.black,
              child: Center(
                child: CircularProgressIndicator(color: Colors.white),
              ),
            ),
            errorBuilder: (BuildContext context, MobileScannerException error) {
              return _CameraError(error: error);
            },
          ),
          IgnorePointer(child: CustomPaint(painter: _ScanOverlayPainter())),
          SafeArea(
            child: Column(
              children: <Widget>[_topBar(), const Spacer(), _bottomPanel()],
            ),
          ),
          if (_busy)
            const Positioned.fill(
              child: ColoredBox(
                color: Colors.black54,
                child: Center(
                  child: Column(
                    mainAxisSize: MainAxisSize.min,
                    children: <Widget>[
                      CircularProgressIndicator(color: Colors.white),
                      SizedBox(height: 14),
                      Text(
                        'Mencari buku...',
                        style: TextStyle(
                          color: Colors.white,
                          fontSize: 13,
                          fontWeight: FontWeight.w600,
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

  Widget _topBar() {
    return Padding(
      padding: const EdgeInsets.fromLTRB(12, 8, 12, 0),
      child: Row(
        children: <Widget>[
          _circleButton(
            icon: Icons.close_rounded,
            tooltip: 'Tutup',
            onTap: () => Navigator.of(context).pop(),
          ),
          const SizedBox(width: 10),
          const Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: <Widget>[
                Text(
                  'Scan Buku',
                  style: TextStyle(
                    color: Colors.white,
                    fontSize: 16,
                    fontWeight: FontWeight.w900,
                  ),
                ),
                Text(
                  'Barcode atau QR koleksi',
                  style: TextStyle(color: Colors.white70, fontSize: 10.5),
                ),
              ],
            ),
          ),
          _circleButton(
            icon: _torchOn ? Icons.flash_on_rounded : Icons.flash_off_rounded,
            tooltip: _torchOn ? 'Matikan senter' : 'Nyalakan senter',
            onTap: _toggleTorch,
          ),
        ],
      ),
    );
  }

  Widget _circleButton({
    required IconData icon,
    required String tooltip,
    required VoidCallback onTap,
  }) {
    return IconButton(
      onPressed: onTap,
      tooltip: tooltip,
      style: IconButton.styleFrom(
        backgroundColor: Colors.black.withValues(alpha: 0.42),
        foregroundColor: Colors.white,
        minimumSize: const Size(42, 42),
        shape: const CircleBorder(),
      ),
      icon: Icon(icon, size: 21),
    );
  }

  Widget _bottomPanel() {
    return Padding(
      padding: const EdgeInsets.fromLTRB(16, 0, 16, 16),
      child: Container(
        padding: const EdgeInsets.all(16),
        decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.circular(20),
          boxShadow: <BoxShadow>[
            BoxShadow(
              color: Colors.black.withValues(alpha: 0.18),
              blurRadius: 24,
              offset: const Offset(0, 10),
            ),
          ],
        ),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: <Widget>[
            Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: <Widget>[
                Container(
                  width: 34,
                  height: 34,
                  decoration: BoxDecoration(
                    color: AppColors.primary.withValues(alpha: 0.1),
                    borderRadius: BorderRadius.circular(10),
                  ),
                  child: const Icon(
                    Icons.center_focus_strong_rounded,
                    color: AppColors.primary,
                    size: 18,
                  ),
                ),
                const SizedBox(width: 10),
                const Expanded(
                  child: Text(
                    'Posisikan barcode atau QR buku di dalam kotak. Hasil scan yang cocok langsung membuka detail buku.',
                    style: TextStyle(
                      fontSize: 11.5,
                      height: 1.45,
                      color: AppColors.muted,
                    ),
                  ),
                ),
              ],
            ),
            if (_error.isNotEmpty) ...<Widget>[
              const SizedBox(height: 10),
              Container(
                width: double.infinity,
                padding: const EdgeInsets.all(10),
                decoration: BoxDecoration(
                  color: AppColors.danger.withValues(alpha: 0.08),
                  borderRadius: BorderRadius.circular(10),
                ),
                child: Row(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: <Widget>[
                    const Icon(
                      Icons.error_outline_rounded,
                      color: AppColors.danger,
                      size: 16,
                    ),
                    const SizedBox(width: 7),
                    Expanded(
                      child: Text(
                        _error,
                        style: const TextStyle(
                          fontSize: 11,
                          height: 1.4,
                          color: AppColors.danger,
                        ),
                      ),
                    ),
                  ],
                ),
              ),
            ],
            const SizedBox(height: 12),
            SizedBox(
              width: double.infinity,
              child: OutlinedButton.icon(
                onPressed: _busy ? null : _manualInput,
                icon: const Icon(Icons.keyboard_rounded, size: 18),
                label: const Text('Masukkan Kode Manual'),
                style: OutlinedButton.styleFrom(
                  foregroundColor: AppColors.primary,
                  side: const BorderSide(color: AppColors.line),
                  padding: const EdgeInsets.symmetric(vertical: 13),
                  shape: RoundedRectangleBorder(
                    borderRadius: BorderRadius.circular(12),
                  ),
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class _CameraError extends StatelessWidget {
  const _CameraError({required this.error});

  final MobileScannerException error;

  @override
  Widget build(BuildContext context) {
    final bool denied =
        error.errorCode == MobileScannerErrorCode.permissionDenied;
    return ColoredBox(
      color: Colors.black,
      child: Center(
        child: Padding(
          padding: const EdgeInsets.symmetric(horizontal: 36),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: <Widget>[
              Icon(
                denied
                    ? Icons.no_photography_outlined
                    : Icons.videocam_off_outlined,
                color: Colors.white70,
                size: 42,
              ),
              const SizedBox(height: 12),
              Text(
                denied ? 'Izin kamera ditolak' : 'Kamera tidak dapat dibuka',
                textAlign: TextAlign.center,
                style: const TextStyle(
                  color: Colors.white,
                  fontSize: 15,
                  fontWeight: FontWeight.w800,
                ),
              ),
              const SizedBox(height: 6),
              Text(
                denied
                    ? 'Izinkan akses kamera dari pengaturan aplikasi, atau masukkan kode buku secara manual.'
                    : 'Perangkat ini tidak mendukung kamera. Gunakan input kode manual di bawah.',
                textAlign: TextAlign.center,
                style: const TextStyle(
                  color: Colors.white60,
                  fontSize: 11.5,
                  height: 1.5,
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _ScanOverlayPainter extends CustomPainter {
  @override
  void paint(Canvas canvas, Size size) {
    final Rect window = _windowRect(size);

    final Path overlay = Path()
      ..addRect(Offset.zero & size)
      ..addRRect(RRect.fromRectAndRadius(window, const Radius.circular(20)))
      ..fillType = PathFillType.evenOdd;
    canvas.drawPath(
      overlay,
      Paint()..color = Colors.black.withValues(alpha: 0.55),
    );

    final RRect frame = RRect.fromRectAndRadius(
      window,
      const Radius.circular(20),
    );
    canvas.drawRRect(
      frame,
      Paint()
        ..color = Colors.white.withValues(alpha: 0.55)
        ..style = PaintingStyle.stroke
        ..strokeWidth = 1.5,
    );

    final Paint corner = Paint()
      ..color = AppColors.accent
      ..style = PaintingStyle.stroke
      ..strokeWidth = 4
      ..strokeCap = StrokeCap.round;
    const double arm = 22;
    _drawCorner(canvas, window.topLeft, const Offset(arm, arm), corner);
    _drawCorner(canvas, window.topRight, const Offset(-arm, arm), corner);
    _drawCorner(canvas, window.bottomLeft, const Offset(arm, -arm), corner);
    _drawCorner(canvas, window.bottomRight, const Offset(-arm, -arm), corner);

    canvas.drawLine(
      Offset(window.left + 18, window.center.dy),
      Offset(window.right - 18, window.center.dy),
      Paint()
        ..color = AppColors.accent.withValues(alpha: 0.45)
        ..strokeWidth = 1.5,
    );
  }

  void _drawCorner(Canvas canvas, Offset origin, Offset arm, Paint paint) {
    final Path path = Path()
      ..moveTo(origin.dx, origin.dy + arm.dy)
      ..lineTo(origin.dx, origin.dy)
      ..lineTo(origin.dx + arm.dx, origin.dy);
    canvas.drawPath(path, paint);
  }

  Rect _windowRect(Size size) {
    final double width = (size.width * 0.76).clamp(220.0, 340.0).toDouble();
    const double height = 180;
    return Rect.fromCenter(
      center: Offset(size.width / 2, size.height * 0.42),
      width: width,
      height: height,
    );
  }

  @override
  bool shouldRepaint(covariant CustomPainter oldDelegate) => false;
}
