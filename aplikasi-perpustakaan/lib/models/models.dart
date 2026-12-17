class ApiResult<T> {
  const ApiResult({required this.ok, this.data, this.message = ''});
  final bool ok;
  final T? data;
  final String message;
  const ApiResult.success(T data, [String message = ''])
    : this(ok: true, data: data, message: message);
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
    this.coverUrl,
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
  final String? coverUrl;
  final int? tahun;
  final String? kategori;
  final String? idKategori;
  final String? penerbit;
  final String? rak;
  final String? lokasiRak;
  final List<String> penulis;

  bool get tersedia => stok > 0;
  int get dipinjam => (jumlah - stok).clamp(0, jumlah);
  String get penulisText =>
      penulis.isEmpty ? 'Penulis tidak dicatat' : penulis.join(', ');
  String get lokasiText {
    final List<String> parts = <String>[
      if (rak != null && rak!.trim().isNotEmpty) rak!.trim(),
      if (lokasiRak != null && lokasiRak!.trim().isNotEmpty) lokasiRak!.trim(),
    ];
    return parts.isEmpty ? 'Lokasi belum diatur' : parts.join(' • ');
  }

  factory Book.fromJson(Map<String, dynamic> j) => Book(
    id: j['id_buku']?.toString() ?? '',
    judul: j['judul_buku']?.toString() ?? '',
    stok: (j['stok_tersedia'] as num?)?.toInt() ?? 0,
    jumlah: (j['jumlah_total'] as num?)?.toInt() ?? 0,
    isbn: j['isbn']?.toString(),
    coverUrl: _cleanUrl(j['cover_url']),
    tahun: (j['tahun_terbit'] as num?)?.toInt(),
    kategori: j['kategori']?.toString(),
    idKategori: j['id_kategori']?.toString(),
    penerbit: j['penerbit']?.toString(),
    rak: j['rak']?.toString(),
    lokasiRak: j['lokasi_rak']?.toString(),
    penulis: (j['penulis'] as List? ?? []).map((e) => e.toString()).toList(),
  );

  static String? _cleanUrl(dynamic value) {
    final String text = value?.toString().trim() ?? '';
    if (text.isEmpty || text == 'null') return null;
    return text;
  }
}

class LoanDetail {
  const LoanDetail({
    required this.id,
    required this.judul,
    required this.sudahKembali,
    this.idBuku,
    this.jumlah = 1,
    this.kondisi,
    this.tanggalKembali,
  });
  final String id;
  final String judul;
  final bool sudahKembali;
  final String? idBuku;
  final int jumlah;
  final String? kondisi;
  final String? tanggalKembali;
  factory LoanDetail.fromJson(Map<String, dynamic> j) => LoanDetail(
    id: j['id_detail_peminjaman']?.toString() ?? '',
    judul: j['judul_buku']?.toString() ?? '-',
    sudahKembali: j['sudah_kembali'] == true,
    idBuku: j['id_buku']?.toString(),
    jumlah: (j['jumlah'] as num?)?.toInt() ?? 1,
    kondisi: j['kondisi_buku']?.toString(),
    tanggalKembali: j['tanggal_kembali']?.toString(),
  );
}

class Loan {
  const Loan({
    required this.id,
    required this.pinjam,
    required this.jatuhTempo,
    required this.status,
    required this.overdue,
    required this.details,
    this.jumlahPerpanjangan = 0,
    this.batasPerpanjangan = 1,
    this.durasiHari = 7,
  });
  final String id;
  final String pinjam;
  final String jatuhTempo;
  final String status;
  final bool overdue;
  final List<LoanDetail> details;
  final int jumlahPerpanjangan;
  final int batasPerpanjangan;
  final int durasiHari;

  bool get menunggu => status == 'Menunggu';
  bool get ditolak => status == 'Ditolak';
  bool get dibatalkan => status == 'Dibatalkan';
  bool get bisaDibatalkan => status == 'Menunggu';
  bool get sedangDipinjam => status == 'Dipinjam' || status == 'Sebagian';
  bool get aktif =>
      status == 'Dipinjam' || status == 'Sebagian' || status == 'Menunggu';
  bool get selesai =>
      status == 'Selesai' || status == 'Ditolak' || status == 'Dibatalkan';
  bool get canRenew =>
      !overdue &&
      sedangDipinjam &&
      batasPerpanjangan > 0 &&
      jumlahPerpanjangan < batasPerpanjangan;
  int get totalBuku => details.length;
  int get bukuKembali => details.where((LoanDetail d) => d.sudahKembali).length;
  int get sisaHari => selisihHariTanggal(jatuhTempo);
  bool get jatuhTempoDekat =>
      sedangDipinjam && !overdue && sisaHari >= 0 && sisaHari <= 3;

  Loan copyWith({
    String? jatuhTempo,
    int? jumlahPerpanjangan,
    int? batasPerpanjangan,
    String? status,
  }) => Loan(
    id: id,
    pinjam: pinjam,
    jatuhTempo: jatuhTempo ?? this.jatuhTempo,
    status: status ?? this.status,
    overdue: overdue,
    details: details,
    jumlahPerpanjangan: jumlahPerpanjangan ?? this.jumlahPerpanjangan,
    batasPerpanjangan: batasPerpanjangan ?? this.batasPerpanjangan,
    durasiHari: durasiHari,
  );

  factory Loan.fromJson(Map<String, dynamic> j) => Loan(
    id: j['id_peminjaman']?.toString() ?? '',
    pinjam: j['tanggal_pinjam']?.toString() ?? '-',
    jatuhTempo: j['tanggal_jatuh_tempo']?.toString() ?? '-',
    status: j['status_peminjaman']?.toString() ?? '-',
    overdue: j['is_overdue'] == true,
    jumlahPerpanjangan: (j['jumlah_perpanjangan'] as num?)?.toInt() ?? 0,
    batasPerpanjangan: (j['batas_perpanjangan'] as num?)?.toInt() ?? 1,
    durasiHari: (j['durasi_hari'] as num?)?.toInt() ?? 7,
    details: (j['details'] as List? ?? [])
        .map((e) => LoanDetail.fromJson(Map<String, dynamic>.from(e as Map)))
        .toList(),
  );
}

class Fine {
  const Fine({
    required this.id,
    required this.jenis,
    required this.hari,
    required this.total,
    required this.status,
    this.tarif = 0,
    this.judul,
    this.metode,
    this.tanggalBayar,
  });
  final String id;
  final String jenis;
  final int hari;
  final double total;
  final String status;
  final double tarif;
  final String? judul;
  final String? metode;
  final String? tanggalBayar;

  bool get lunas => status == 'Lunas';
  bool get belumLunas => !lunas;

  factory Fine.fromJson(Map<String, dynamic> j) => Fine(
    id: j['id_denda']?.toString() ?? '',
    jenis: j['jenis_denda']?.toString() ?? '-',
    hari: (j['hari_terlambat'] as num?)?.toInt() ?? 0,
    total: (j['total_denda'] as num?)?.toDouble() ?? 0,
    status: j['status_pembayaran']?.toString() ?? '-',
    tarif: (j['tarif_per_hari'] as num?)?.toDouble() ?? 0,
    judul: j['judul_buku']?.toString(),
    metode: j['metode_pembayaran']?.toString(),
    tanggalBayar: j['tanggal_pembayaran']?.toString(),
  );
}

class Reservation {
  const Reservation({
    required this.id,
    required this.status,
    required this.tanggal,
    required this.judul,
    this.idBuku,
    this.batasAmbil,
    this.tanggalSelesai,
    this.alasanBatal,
    this.idPeminjaman,
    this.posisiAntrean,
    this.jumlahAntrean,
    this.estimasiTersedia,
    this.stokBuku,
  });
  final String id;
  final String status;
  final String tanggal;
  final String judul;
  final String? idBuku;
  final String? batasAmbil;
  final String? tanggalSelesai;
  final String? alasanBatal;
  final String? idPeminjaman;
  final int? posisiAntrean;
  final int? jumlahAntrean;
  final String? estimasiTersedia;
  final int? stokBuku;

  bool get siapDiambil => status == 'Tersedia';
  bool get menunggu => status == 'Menunggu';
  bool get batal => status == 'Batal';
  bool get selesai => status == 'Selesai';
  bool get kedaluwarsa => batal && alasanBatal == 'Kedaluwarsa';
  bool get bisaDibatalkan => status == 'Menunggu' || status == 'Tersedia';

  factory Reservation.fromJson(Map<String, dynamic> j) => Reservation(
    id: j['id_reservasi']?.toString() ?? '',
    status: j['status_reservasi']?.toString() ?? '-',
    tanggal: j['tanggal_reservasi']?.toString() ?? '-',
    judul: (j['buku'] as Map?)?['judul_buku']?.toString() ?? '-',
    idBuku: (j['buku'] as Map?)?['id_buku']?.toString(),
    batasAmbil: j['batas_ambil']?.toString(),
    tanggalSelesai: j['tanggal_selesai']?.toString(),
    alasanBatal: j['alasan_batal']?.toString(),
    idPeminjaman: j['id_peminjaman']?.toString(),
    posisiAntrean: (j['posisi_antrean'] as num?)?.toInt(),
    jumlahAntrean: (j['jumlah_antrean'] as num?)?.toInt(),
    estimasiTersedia: j['estimasi_tersedia']?.toString(),
    stokBuku: ((j['buku'] as Map?)?['stok_tersedia'] as num?)?.toInt(),
  );
}

enum AppNotificationType { overdue, dueSoon, loan, fine, reservation, info }

class AppNotification {
  const AppNotification({
    required this.id,
    required this.type,
    required this.title,
    required this.message,
    this.waktu,
    this.reference,
  });
  final String id;
  final AppNotificationType type;
  final String title;
  final String message;
  final String? waktu;
  final String? reference;
}

int selisihHariTanggal(String? raw) {
  final DateTime? date = DateTime.tryParse(raw ?? '');
  if (date == null) return 0;
  final DateTime now = DateTime.now();
  return DateTime(
    date.year,
    date.month,
    date.day,
  ).difference(DateTime(now.year, now.month, now.day)).inDays;
}
