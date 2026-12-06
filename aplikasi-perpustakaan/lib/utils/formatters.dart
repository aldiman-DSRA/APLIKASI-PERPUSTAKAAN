const List<String> _namaBulan = <String>[
  'Jan',
  'Feb',
  'Mar',
  'Apr',
  'Mei',
  'Jun',
  'Jul',
  'Agu',
  'Sep',
  'Okt',
  'Nov',
  'Des',
];

const List<String> _namaBulanPanjang = <String>[
  'Januari',
  'Februari',
  'Maret',
  'April',
  'Mei',
  'Juni',
  'Juli',
  'Agustus',
  'September',
  'Oktober',
  'November',
  'Desember',
];

String formatTanggal(
  String? raw, {
  bool lengkap = false,
  bool denganWaktu = false,
}) {
  if (raw == null || raw.trim().isEmpty) return '-';
  final DateTime? date = DateTime.tryParse(raw.trim());
  if (date == null) return raw;
  final List<String> bulan = lengkap ? _namaBulanPanjang : _namaBulan;
  final String tanggal = '${date.day} ${bulan[date.month - 1]} ${date.year}';
  if (!denganWaktu) return tanggal;
  final String jam =
      '${date.hour.toString().padLeft(2, '0')}.${date.minute.toString().padLeft(2, '0')}';
  return '$tanggal • $jam';
}

String formatTanggalPanjang(DateTime date) {
  return '${date.day} ${_namaBulanPanjang[date.month - 1]} ${date.year}';
}

String formatRupiah(num value) {
  final int angka = value.round();
  final String digits = angka.abs().toString();
  final StringBuffer buffer = StringBuffer();
  for (int i = 0; i < digits.length; i++) {
    if (i > 0 && (digits.length - i) % 3 == 0) buffer.write('.');
    buffer.write(digits[i]);
  }
  return '${angka < 0 ? '-' : ''}Rp $buffer';
}

String tambahHari(String? tanggal, int hari) {
  final DateTime? date = DateTime.tryParse(tanggal ?? '');
  if (date == null) return tanggal ?? '-';
  final DateTime hasil = date.add(Duration(days: hari));
  return '${hasil.year.toString().padLeft(4, '0')}-${hasil.month.toString().padLeft(2, '0')}-${hasil.day.toString().padLeft(2, '0')}';
}

int sisaHari(String? tanggal) {
  final DateTime? date = DateTime.tryParse(tanggal ?? '');
  if (date == null) return 0;
  final DateTime hariIni = DateTime.now();
  final DateTime a = DateTime(hariIni.year, hariIni.month, hariIni.day);
  final DateTime b = DateTime(date.year, date.month, date.day);
  return b.difference(a).inDays;
}

String labelSisaHari(int hari) {
  if (hari < 0) return 'Terlambat ${hari.abs()} hari';
  if (hari == 0) return 'Jatuh tempo hari ini';
  if (hari == 1) return 'Jatuh tempo besok';
  return 'Sisa $hari hari';
}

String inisial(String nama) {
  final List<String> parts = nama
      .trim()
      .split(RegExp(r'\s+'))
      .where((String part) => part.isNotEmpty)
      .toList();
  if (parts.isEmpty) return '?';
  if (parts.length == 1) return parts.first.substring(0, 1).toUpperCase();
  return '${parts.first.substring(0, 1)}${parts.last.substring(0, 1)}'
      .toUpperCase();
}

String sapaan() {
  final int hour = DateTime.now().hour;
  if (hour < 11) return 'Selamat pagi';
  if (hour < 15) return 'Selamat siang';
  if (hour < 18) return 'Selamat sore';
  return 'Selamat malam';
}

String namaHari(DateTime date) {
  const List<String> hari = <String>[
    'Senin',
    'Selasa',
    'Rabu',
    'Kamis',
    'Jumat',
    'Sabtu',
    'Minggu',
  ];
  return hari[date.weekday - 1];
}
