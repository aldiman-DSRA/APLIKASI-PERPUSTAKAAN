# SiPustaka Mobile

Aplikasi mobile anggota Perpustakaan Kampus SiPustaka, dibangun dengan **Flutter**. Aplikasi ini terhubung ke REST API backend Laravel.

## Fitur

- Registrasi dan login anggota
- Dashboard ringkasan pinjaman, denda, dan reservasi
- Katalog buku, detail buku, dan pencarian
- Peminjaman, perpanjangan, dan riwayat transaksi
- Reservasi buku
- Kartu anggota dengan QR Code
- Profil anggota dan ubah kata sandi

## Menjalankan

```bash
flutter pub get
flutter run
```

Alamat API default di `lib/services/api_service.dart`:

- Android Emulator: `http://10.0.2.2:8000/api`
- Web/Desktop: `http://127.0.0.1:8000/api`

Untuk perangkat fisik atau host lain, gunakan `--dart-define`:

```bash
flutter run --dart-define=API_BASE_URL=http://192.168.1.10:8000/api
```

Pastikan backend sudah berjalan dan database sudah dimigrasikan. Panduan backend ada di [README utama](../README.md).
