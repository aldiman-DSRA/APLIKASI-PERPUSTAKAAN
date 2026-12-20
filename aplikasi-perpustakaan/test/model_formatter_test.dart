import 'package:aplikasi_perpustakaan/models/models.dart';
import 'package:aplikasi_perpustakaan/utils/formatters.dart';
import 'package:flutter_test/flutter_test.dart';

String _tanggalRelatif(int hari) {
  final DateTime d = DateTime.now().add(Duration(days: hari));
  return '${d.year.toString().padLeft(4, '0')}-'
      '${d.month.toString().padLeft(2, '0')}-'
      '${d.day.toString().padLeft(2, '0')}';
}

void main() {
  group('parsing model', () {
    test('Member.fromJson memetakan field dan status aktif', () {
      final Member member = Member.fromJson(<String, dynamic>{
        'id_anggota': 'AGT-1',
        'nim_nidn': 250320588,
        'nama_lengkap': 'Ayu Ida Nuraini',
        'jenis_anggota': 'Mahasiswa',
        'status_aktif': 1,
        'program_studi': 'Sains Data',
        'email': 'ayu@mhs.upb.ac.id',
      });

      expect(member.id, 'AGT-1');
      expect(member.nimNidn, '250320588');
      expect(member.nama, 'Ayu Ida Nuraini');
      expect(member.statusAktif, isFalse, reason: 'hanya true boolean yang aktif');
      expect(member.programStudi, 'Sains Data');
      expect(member.fakultas, isNull);
    });

    test('Book.fromJson membersihkan URL dan merangkai info tampilan', () {
      final Book book = Book.fromJson(<String, dynamic>{
        'id_buku': 'BK-1',
        'judul_buku': 'Statistik Dasar',
        'stok_tersedia': 3,
        'jumlah_total': 5,
        'isbn': '978-979-1',
        'cover_url': 'null',
        'tahun_terbit': 2024,
        'penulis': <dynamic>['A. Rahman', 'B. Sari'],
        'rak': ' A-12 ',
        'lokasi_rak': 'Lantai 2',
      });

      expect(book.stok, 3);
      expect(book.jumlah, 5);
      expect(book.dipinjam, 2);
      expect(book.tersedia, isTrue);
      expect(book.coverUrl, isNull);
      expect(book.penulisText, 'A. Rahman, B. Sari');
      expect(book.lokasiText, 'A-12 • Lantai 2');
    });

    test('Loan.fromJson mengisi detail dan sifat turunan', () {
      final Loan loan = Loan.fromJson(<String, dynamic>{
        'id_peminjaman': 'PJ-9',
        'tanggal_pinjam': _tanggalRelatif(-2),
        'tanggal_jatuh_tempo': _tanggalRelatif(5),
        'status_peminjaman': 'Dipinjam',
        'is_overdue': false,
        'jumlah_perpanjangan': 0,
        'batas_perpanjangan': 1,
        'details': <dynamic>[
          <String, dynamic>{
            'id_detail_peminjaman': 'D-1',
            'judul_buku': 'Statistik Dasar',
            'id_buku': 'BK-1',
            'sudah_kembali': false,
          },
        ],
      });

      expect(loan.details, hasLength(1));
      expect(loan.details.single.idBuku, 'BK-1');
      expect(loan.sedangDipinjam, isTrue);
      expect(loan.aktif, isTrue);
      expect(loan.canRenew, isTrue);
      expect(loan.jatuhTempoDekat, isFalse);
    });

    test('Fine dan Reservation membaca field bersarang', () {
      final Fine fine = Fine.fromJson(<String, dynamic>{
        'id_denda': 'DN-1',
        'jenis_denda': 'Keterlambatan',
        'hari_terlambat': 3,
        'total_denda': 15000,
        'status_pembayaran': 'Belum Lunas',
      });
      final Reservation reservation = Reservation.fromJson(<String, dynamic>{
        'id_reservasi': 'RS-1',
        'status_reservasi': 'Tersedia',
        'tanggal_reservasi': '2026-12-20',
        'buku': <String, dynamic>{
          'judul_buku': 'Statistik Dasar',
          'id_buku': 'BK-1',
          'stok_tersedia': 2,
        },
      });

      expect(fine.belumLunas, isTrue);
      expect(fine.total, 15000);
      expect(reservation.siapDiambil, isTrue);
      expect(reservation.judul, 'Statistik Dasar');
      expect(reservation.idBuku, 'BK-1');
      expect(reservation.stokBuku, 2);
    });

    test('ApiResult.success/fail membawa status dan pesan', () {
      const ApiResult<int> sukses = ApiResult<int>.success(7, 'Selesai');
      const ApiResult<int> gagal = ApiResult<int>.fail('Gagal');

      expect(sukses.ok, isTrue);
      expect(sukses.data, 7);
      expect(sukses.message, 'Selesai');
      expect(gagal.ok, isFalse);
      expect(gagal.data, isNull);
      expect(gagal.message, 'Gagal');
    });
  });

  group('formatter', () {
    test('formatTanggal menampilkan bulan Indonesia dan jam', () {
      const String raw = '2026-12-21T10:05:00';
      expect(formatTanggal(raw), '21 Des 2026');
      expect(formatTanggal(raw, lengkap: true), '21 Desember 2026');
      expect(formatTanggal(raw, denganWaktu: true), '21 Des 2026 • 10.05');
      expect(formatTanggal(''), '-');
      expect(formatTanggal('bukan-tanggal'), 'bukan-tanggal');
    });

    test('formatRupiah mengelompokkan ribuan', () {
      expect(formatRupiah(1234567), 'Rp 1.234.567');
      expect(formatRupiah(0), 'Rp 0');
      expect(formatRupiah(25000.6), 'Rp 25.001');
    });

    test('tambahHari melintasi bulan dan tahun', () {
      expect(tambahHari('2026-12-30', 3), '2027-01-02');
      expect(tambahHari('tidak-valid', 1), 'tidak-valid');
    });

    test('labelSisaHari dan selisihHariTanggal konsisten', () {
      expect(selisihHariTanggal(_tanggalRelatif(2)), 2);
      expect(selisihHariTanggal(null), 0);
      expect(labelSisaHari(-2), 'Terlambat 2 hari');
      expect(labelSisaHari(0), 'Jatuh tempo hari ini');
      expect(labelSisaHari(1), 'Jatuh tempo besok');
      expect(labelSisaHari(4), 'Sisa 4 hari');
    });

    test('inisial mengambil huruf depan dan belakang', () {
      expect(inisial('  Ayu   Ida Nuraini '), 'AN');
      expect(inisial('Sipustaka'), 'S');
      expect(inisial('   '), '?');
    });
  });
}
