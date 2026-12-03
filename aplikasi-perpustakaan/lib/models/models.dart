class ApiResult<T> {
  const ApiResult({required this.ok, this.data, this.message = ''});
  final bool ok;
  final T? data;
  final String message;
  const ApiResult.success(T data, [String message = '']) : this(ok: true, data: data, message: message);
  const ApiResult.fail(String message) : this(ok: false, message: message);
}

class Member {
  const Member({
    required this.id,
    required this.nimNidn,
    required this.nama,
    required this.jenis,
    required this.statusAktif,
    this.programStudi,
    this.fakultas,
    this.email,
    this.noTelepon,
    this.foto,
  });
  final String id;
  final String nimNidn;
  final String nama;
  final String jenis;
  final bool statusAktif;
  final String? programStudi;
  final String? fakultas;
  final String? email;
  final String? noTelepon;
  final String? foto;

  factory Member.fromJson(Map<String, dynamic> j) => Member(
        id: j['id_anggota']?.toString() ?? '',
        nimNidn: j['nim_nidn']?.toString() ?? '',
        nama: j['nama_lengkap']?.toString() ?? '',
        jenis: j['jenis_anggota']?.toString() ?? '',
        statusAktif: j['status_aktif'] == true,
        programStudi: j['program_studi']?.toString(),
        fakultas: j['fakultas']?.toString(),
        email: j['email']?.toString(),
        noTelepon: j['no_telepon']?.toString(),
        foto: j['foto']?.toString(),
      );
}

class Book {
  const Book({
    required this.id,
    required this.judul,
    required this.stok,
    required this.jumlah,
    this.isbn,
    this.tahun,
    this.kategori,
    this.idKategori,
    this.penerbit,
    this.rak,
    this.lokasiRak,
    this.penulis = const [],
  });
  final String id;
  final String judul;
  final int stok;
  final int jumlah;
  final String? isbn;
  final int? tahun;
  final String? kategori;
  final String? idKategori;
  final String? penerbit;
  final String? rak;
  final String? lokasiRak;
  final List<String> penulis;

  factory Book.fromJson(Map<String, dynamic> j) => Book(
        id: j['id_buku']?.toString() ?? '',
        judul: j['judul_buku']?.toString() ?? '',
        stok: (j['stok_tersedia'] as num?)?.toInt() ?? 0,
        jumlah: (j['jumlah_total'] as num?)?.toInt() ?? 0,
        isbn: j['isbn']?.toString(),
        tahun: (j['tahun_terbit'] as num?)?.toInt(),
        kategori: j['kategori']?.toString(),
        idKategori: j['id_kategori']?.toString(),
        penerbit: j['penerbit']?.toString(),
        rak: j['rak']?.toString(),
        lokasiRak: j['lokasi_rak']?.toString(),
        penulis: (j['penulis'] as List? ?? []).map((e) => e.toString()).toList(),
      );
}

class LoanDetail {
  const LoanDetail({required this.id, required this.judul, required this.sudahKembali, this.kondisi, this.tanggalKembali});
  final String id;
  final String judul;
  final bool sudahKembali;
  final String? kondisi;
  final String? tanggalKembali;
  factory LoanDetail.fromJson(Map<String, dynamic> j) => LoanDetail(
        id: j['id_detail_peminjaman']?.toString() ?? '',
        judul: j['judul_buku']?.toString() ?? '-',
        sudahKembali: j['sudah_kembali'] == true,
        kondisi: j['kondisi_buku']?.toString(),
        tanggalKembali: j['tanggal_kembali']?.toString(),
      );
}

class Loan {
  const Loan({required this.id, required this.pinjam, required this.jatuhTempo, required this.status, required this.overdue, required this.details, this.jumlahPerpanjangan = 0});
  final String id;
  final String pinjam;
  final String jatuhTempo;
  final String status;
  final bool overdue;
  final List<LoanDetail> details;
  final int jumlahPerpanjangan;
  bool get canRenew => !overdue && (status == 'Dipinjam' || status == 'Sebagian') && jumlahPerpanjangan < 1;
  factory Loan.fromJson(Map<String, dynamic> j) => Loan(
        id: j['id_peminjaman']?.toString() ?? '',
        pinjam: j['tanggal_pinjam']?.toString() ?? '-',
        jatuhTempo: j['tanggal_jatuh_tempo']?.toString() ?? '-',
        status: j['status_peminjaman']?.toString() ?? '-',
        overdue: j['is_overdue'] == true,
        jumlahPerpanjangan: (j['jumlah_perpanjangan'] as num?)?.toInt() ?? 0,
        details: (j['details'] as List? ?? []).map((e) => LoanDetail.fromJson(Map<String, dynamic>.from(e as Map))).toList(),
      );
}

class Fine {
  const Fine({required this.id, required this.jenis, required this.hari, required this.total, required this.status, this.judul, this.metode, this.tanggalBayar});
  final String id;
  final String jenis;
  final int hari;
  final double total;
  final String status;
  final String? judul;
  final String? metode;
  final String? tanggalBayar;
  factory Fine.fromJson(Map<String, dynamic> j) => Fine(
        id: j['id_denda']?.toString() ?? '',
        jenis: j['jenis_denda']?.toString() ?? '-',
        hari: (j['hari_terlambat'] as num?)?.toInt() ?? 0,
        total: (j['total_denda'] as num?)?.toDouble() ?? 0,
        status: j['status_pembayaran']?.toString() ?? '-',
        judul: j['judul_buku']?.toString(),
        metode: j['metode_pembayaran']?.toString(),
        tanggalBayar: j['tanggal_pembayaran']?.toString(),
      );
}

class Reservation {
  const Reservation({required this.id, required this.status, required this.tanggal, required this.judul});
  final String id;
  final String status;
  final String tanggal;
  final String judul;
  factory Reservation.fromJson(Map<String, dynamic> j) => Reservation(
        id: j['id_reservasi']?.toString() ?? '',
        status: j['status_reservasi']?.toString() ?? '-',
        tanggal: j['tanggal_reservasi']?.toString() ?? '-',
        judul: (j['buku'] as Map?)?['judul_buku']?.toString() ?? '-',
      );
}
