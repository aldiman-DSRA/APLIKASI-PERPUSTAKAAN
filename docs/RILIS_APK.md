# Rilis APK SiPustaka (Tanpa Play Store)

Panduan ini dipakai untuk membangun APK release yang **ditandatangani secara
resmi**, membagikannya langsung ke pengguna, dan mengaktifkan fitur
**Cek Update** di dalam aplikasi.

> APK release tidak diunggah ke Play Store. Karena itu, keamanan dan
> konsistensi kunci tanda tangan sepenuhnya menjadi tanggung jawab pengelola.

---

## 1. Sekali saja: simpan keystore dengan aman

File yang **wajib di-backup** (jangan hanya ada di laptop):

| File | Lokasi | Fungsi |
| --- | --- | --- |
| `sipustaka-release.jks` | `aplikasi-perpustakaan/android/app/` | Kunci tanda tangan APK |
| `key.properties` | `aplikasi-perpustakaan/android/` | Alias + password keystore |

- Kedua file sudah **di-ignore Git** (tidak akan ikut ter-commit).
- Simpan salinan di dua tempat aman (flashdisk + cloud pribadi).
- **Jika keystore hilang**, pengguna tidak bisa memperbarui aplikasi yang sudah
  terpasang. Mereka harus menghapus aplikasi lama lalu memasang ulang, dan data
  login akan hilang.
- Jangan pernah mengganti keystore untuk aplikasi yang sudah beredar.

Password keystore saat ini tercatat di `android/key.properties`. Ganti dengan
password sendiri bila perlu (buat keystore baru dengan `keytool`), lalu perbarui
file tersebut. Aplikasi **belum pernah dipublikasikan**, jadi sekarang masih
aman untuk mengganti keystore.

---

## 2. Setiap rilis: naikkan versi

Edit `aplikasi-perpustakaan/pubspec.yaml`:

```yaml
version: 1.1.0+2
```

- Angka sebelum `+` = `versionName` (tampil ke pengguna).
- Angka setelah `+` = `build`/`versionCode` (**wajib selalu naik**).
- Fitur Cek Update membandingkan **build number**, bukan nama versi.

---

## 3. Build APK release

Jalankan dari folder `aplikasi-perpustakaan`:

```powershell
powershell -ExecutionPolicy Bypass -File tool\build_release.ps1
```

Hasilnya:

- `dist/sipustaka-v1.1.0+2.apk` â€” APK universal, bisa dipasang di semua HP.
- `dist/SHA256SUMS.txt` â€” checksum untuk verifikasi unduhan.

Butuh APK lebih kecil? Gunakan `-Split` sehingga dihasilkan APK per arsitektur
(umumnya pengguna memakai `arm64-v8a`). Untuk fitur update in-app, tetap
publikasikan APK **universal** agar semua perangkat bisa memasangnya.

Verifikasi manual (opsional):

```powershell
& "C:\Android\Sdk\build-tools\37.0.0\apksigner.bat" verify --print-certs dist\sipustaka-v1.1.0+2.apk
& "C:\Android\Sdk\build-tools\37.0.0\aapt2.exe" dump badging dist\sipustaka-v1.1.0+2.apk
```

Pastikan `package: name='id.sipustaka.app'` dan sertifikat `CN=SiPustaka`.

---

## 4. Publikasikan update ke server

Fitur Cek Update membaca rilis terbaru dari endpoint `GET /api/app/version`.

1. Upload APK ke server (Railway Shell / `railway run`):

   ```bash
   php artisan release:publish /path/sipustaka-v1.1.0+2.apk \
     --app-version=1.1.0 \
     --build=2 \
     --notes="Perbaikan login dan tampilan katalog"
   ```

2. Perintah di atas menyalin APK ke `storage/app/public/releases/` dan menyimpan
   metadata ke tabel `app_releases`. URL APK akan dicetak di akhir perintah.
3. Uji endpoint:

   ```bash
   curl "https://DOMAIN-ANDA/api/app/version?build=1"
   ```

4. **Wajib untuk Railway:** pasang Volume dan mount ke `/var/www/html/storage/app`
   agar foto anggota dan file APK tidak hilang saat redeploy. Lihat
   `backend/RAILWAY.md`.

### Memaksa semua pengguna update

Set variabel server `SIPUSTAKA_MIN_BUILD` ke build minimum yang masih
didukung, misalnya `2`. Pengguna dengan build di bawah nilai itu akan melihat
dialog update yang tidak bisa ditutup. Atau tambahkan flag `--mandatory` saat
`release:publish` untuk satu rilis tertentu.

---

## 5. Bagikan ke pengguna

- Bagikan APK universal melalui Google Drive / OneDrive / WhatsApp (maks. 100 MB).
- Sertakan tautan yang sama setiap rilis agar mudah ditemukan.
- Pengguna mengizinkan "Instal dari sumber tidak dikenal" saat memasang.
- Update berikutnya dipasang **di atas** aplikasi lama (tanpa uninstall) selama
  package name dan keystore sama, sehingga data login tetap tersimpan.

---

## 6. Checklist singkat setiap rilis

1. `flutter analyze` â†’ tanpa masalah.
2. `flutter test` â†’ semua lulus.
3. Naikkan `version: x.y.z+build` di `pubspec.yaml`.
4. Jalankan `tool\build_release.ps1`.
5. Uji APK di HP: login, katalog, pinjam, kembali, kartu anggota, scan.
6. `php artisan release:publish ...` di server.
7. Bagikan APK baru + catatan rilis ke pengguna.
