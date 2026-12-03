import 'package:flutter/material.dart';
import 'package:qr_flutter/qr_flutter.dart';

import '../models/models.dart';
import '../services/api_service.dart';
import '../theme/app_theme.dart';
import '../widgets/brand_mark.dart';

class DashboardPage extends StatefulWidget {
  const DashboardPage({super.key, required this.member});
  final Member member;
  @override
  State<DashboardPage> createState() => _DashboardPageState();
}

class _DashboardPageState extends State<DashboardPage> {
  int _tab = 0;
  late Member _member;
  bool _loading = true;
  String _error = '';
  Map<String, dynamic> _dash = {};
  List<Book> _books = [];
  List<dynamic> _categories = [];
  List<Loan> _loans = [];
  List<Fine> _fines = [];
  List<Reservation> _reservations = [];
  final TextEditingController _search = TextEditingController();
  String _kategori = '';

  @override
  void initState() {
    super.initState();
    _member = widget.member;
    _loadAll();
  }

  @override
  void dispose() { _search.dispose(); super.dispose(); }

  Future<void> _loadAll() async {
    setState(() { _loading = true; _error = ''; });
    final results = await Future.wait([
      ApiService.dashboard(), ApiService.catalog(), ApiService.loans(), ApiService.fines(), ApiService.reservations(), ApiService.me(),
    ]);
    if (!mounted) return;
    final dash = results[0] as ApiResult<Map<String, dynamic>>;
    final cat = results[1] as ApiResult<Map<String, dynamic>>;
    final loans = results[2] as ApiResult<List<Loan>>;
    final fines = results[3] as ApiResult<List<Fine>>;
    final resv = results[4] as ApiResult<List<Reservation>>;
    final me = results[5] as ApiResult<Member>;
    setState(() {
      if (dash.ok) { _dash = dash.data ?? {}; }
      if (cat.ok) {
        _books = List<Book>.from((cat.data?['items'] as List? ?? []));
        _categories = List<dynamic>.from((cat.data?['categories'] as List? ?? []));
      }
      if (loans.ok) { _loans = loans.data ?? []; }
      if (fines.ok) { _fines = fines.data ?? []; }
      if (resv.ok) { _reservations = resv.data ?? []; }
      if (me.ok && me.data != null) { _member = me.data!; }
      _loading = false;
      _error = [dash, cat, loans, fines, resv].where((r) => !r.ok).map((r) => r.message).where((m) => m.isNotEmpty).take(1).join();
    });
  }

  Future<void> _searchCatalog() async {
    final r = await ApiService.catalog(q: _search.text.trim(), kategori: _kategori);
    if (!mounted) return;
    if (r.ok) {
      setState(() { _books = List<Book>.from((r.data?['items'] as List? ?? [])); _categories = List<dynamic>.from((r.data?['categories'] as List? ?? [])); });
    } else {
      _toast(r.message);
    }
  }

  Future<void> _reserve(Book b) async {
    final r = await ApiService.reserve(b.id);
    _toast(r.message.isNotEmpty ? r.message : (r.ok ? 'Reservasi dibuat.' : 'Gagal reservasi.'));
    if (r.ok) _loadAll();
  }

  Future<void> _renew(Loan l) async {
    final r = await ApiService.renewLoan(l.id);
    _toast(r.message.isNotEmpty ? r.message : (r.ok ? 'Berhasil diperpanjang.' : 'Gagal memperpanjang.'));
    if (r.ok) _loadAll();
  }

  Future<void> _cancelReservation(Reservation rsv) async {
    final r = await ApiService.cancelReservation(rsv.id);
    _toast(r.message.isNotEmpty ? r.message : (r.ok ? 'Reservasi dibatalkan.' : 'Gagal membatalkan.'));
    if (r.ok) _loadAll();
  }

  Future<void> _logout() async { await ApiService.logout(); if (!mounted) return; Navigator.of(context).pushNamedAndRemoveUntil('/', (_) => false); }
  void _toast(String m) => ScaffoldMessenger.of(context)..hideCurrentSnackBar()..showSnackBar(SnackBar(content: Text(m), backgroundColor: AppColors.ink));

  @override
  Widget build(BuildContext context) {
    final pages = [_home(), _catalog(), _loansPage(), _profile()];
    return Scaffold(
      backgroundColor: AppColors.background,
      appBar: AppBar(backgroundColor: Colors.white, elevation: 0, title: const Row(children:[BrandMark(size:30), SizedBox(width:8), Text('SiPustaka', style: TextStyle(color: AppColors.ink, fontWeight: FontWeight.w800))]),
        actions: [IconButton(onPressed: _loadAll, icon: const Icon(Icons.refresh_rounded, color: AppColors.primary)), IconButton(onPressed: _logout, icon: const Icon(Icons.logout_rounded, color: AppColors.danger))]),
      body: _loading ? const Center(child: CircularProgressIndicator(color: AppColors.primary)) : pages[_tab],
      bottomNavigationBar: NavigationBar(selectedIndex: _tab, onDestinationSelected: (i)=>setState(()=>_tab=i), destinations: const [
        NavigationDestination(icon: Icon(Icons.home_outlined), selectedIcon: Icon(Icons.home_rounded), label:'Beranda'),
        NavigationDestination(icon: Icon(Icons.search_rounded), label:'Katalog'),
        NavigationDestination(icon: Icon(Icons.menu_book_outlined), selectedIcon: Icon(Icons.menu_book_rounded), label:'Pinjaman'),
        NavigationDestination(icon: Icon(Icons.person_outline_rounded), selectedIcon: Icon(Icons.person_rounded), label:'Profil'),
      ]),
    );
  }

  Widget _home() {
    final pinjaman = (_dash['pinjaman'] as List? ?? []).map((e)=>Loan.fromJson(Map<String,dynamic>.from(e as Map))).toList();
    return RefreshIndicator(onRefresh: _loadAll, child: ListView(padding: const EdgeInsets.all(16), children: [
      _card(child: Column(crossAxisAlignment: CrossAxisAlignment.start, children:[
        Text('Halo, ${_member.nama}', style: const TextStyle(fontSize:20,fontWeight:FontWeight.w800,color:AppColors.ink)),
        const SizedBox(height:4), Text('${_member.nimNidn} • ${_member.jenis}', style: const TextStyle(color:AppColors.muted)),
        if (_error.isNotEmpty) Padding(padding: const EdgeInsets.only(top:8), child: Text(_error, style: const TextStyle(color:AppColors.danger,fontSize:12))),
      ])),
      const SizedBox(height:12),
      Row(children:[
        Expanded(child:_stat('Pinjam Aktif','${_dash['pinjaman_aktif'] ?? 0}',Icons.menu_book_rounded,AppColors.primary)),
        const SizedBox(width:10), Expanded(child:_stat('Terlambat','${_dash['terlambat'] ?? 0}',Icons.warning_amber_rounded,AppColors.danger)),
      ]),
      const SizedBox(height:10),
      Row(children:[
        Expanded(child:_stat('Denda','Rp ${(_dash['denda_belum_lunas'] ?? 0).toString()}',Icons.payments_outlined,AppColors.accent)),
        const SizedBox(width:10), Expanded(child:_stat('Reservasi Siap','${_dash['reservasi_siap'] ?? 0}',Icons.bookmark_added_outlined,AppColors.primaryDark)),
      ]),
      const SizedBox(height:16), const _Section('Pinjaman Aktif'),
      if (pinjaman.isEmpty) _empty('Tidak ada pinjaman aktif.') else ...pinjaman.map(_loanTile),
    ]));
  }

  Widget _catalog() {
    return Column(children:[
      Padding(padding: const EdgeInsets.fromLTRB(16,16,16,8), child: Row(children:[
        Expanded(child: TextField(controller:_search, decoration: InputDecoration(hintText:'Cari judul, ISBN, penulis...', prefixIcon: const Icon(Icons.search), filled:true, fillColor:Colors.white, border: OutlineInputBorder(borderRadius:BorderRadius.circular(14), borderSide: BorderSide.none)), onSubmitted: (_)=>_searchCatalog())),
        const SizedBox(width:8), FilledButton(onPressed:_searchCatalog, style:FilledButton.styleFrom(backgroundColor:AppColors.primary), child: const Text('Cari')),
      ])),
      SizedBox(height:42, child: ListView(scrollDirection: Axis.horizontal, padding: const EdgeInsets.symmetric(horizontal:16), children:[
        Padding(padding: const EdgeInsets.only(right:8), child: ChoiceChip(label: const Text('Semua'), selected: _kategori.isEmpty, onSelected: (_){ setState(()=>_kategori=''); _searchCatalog(); })),
        ..._categories.map((c){ final m=Map<String,dynamic>.from(c as Map); final id=m['id_kategori']?.toString()??''; final nama=m['nama_kategori']?.toString()??''; return Padding(padding: const EdgeInsets.only(right:8), child: ChoiceChip(label: Text(nama), selected:_kategori==id, onSelected: (_){ setState(()=>_kategori=id); _searchCatalog(); })); }),
      ])),
      Expanded(child: _books.isEmpty ? _empty('Buku tidak ditemukan.') : ListView.builder(padding: const EdgeInsets.all(16), itemCount:_books.length, itemBuilder: (_,i){ final b=_books[i]; return _card(margin: const EdgeInsets.only(bottom:12), child: Column(crossAxisAlignment: CrossAxisAlignment.start, children:[
        Text(b.judul, style: const TextStyle(fontSize:15,fontWeight:FontWeight.w800,color:AppColors.ink)),
        const SizedBox(height:4), Text([b.penulis.join(', '), b.kategori].where((e)=>e!=null && e.toString().isNotEmpty).join(' • '), style: const TextStyle(color:AppColors.muted,fontSize:12)),
        const SizedBox(height:6), Text('Rak: ${b.rak ?? '-'} ${b.lokasiRak!=null ? "(${b.lokasiRak})" : ""} • Stok: ${b.stok}/${b.jumlah}', style: const TextStyle(fontSize:12,color:AppColors.ink)),
        const SizedBox(height:10), Row(children:[
          _pill(b.stok>0?'Tersedia':'Habis', b.stok>0?AppColors.success:AppColors.danger),
          const Spacer(),
          OutlinedButton(onPressed: b.stok==0?()=>_reserve(b):null, child: const Text('Reservasi')),
        ])
      ])); }))
    ]);
  }

  Widget _loansPage() {
    return DefaultTabController(length:3, child: Column(children:[
      const TabBar(labelColor:AppColors.primary, tabs:[Tab(text:'Pinjaman'),Tab(text:'Denda'),Tab(text:'Reservasi')]),
      Expanded(child: TabBarView(children:[
        _listOrEmpty(_loans.isEmpty, 'Belum ada riwayat pinjaman.', ListView(padding: const EdgeInsets.all(16), children:_loans.map(_loanTile).toList())),
        _listOrEmpty(_fines.isEmpty, 'Tidak ada denda.', ListView(padding: const EdgeInsets.all(16), children:_fines.map((f)=>_card(margin: const EdgeInsets.only(bottom:12), child: Column(crossAxisAlignment: CrossAxisAlignment.start, children:[
          Row(children:[Expanded(child: Text(f.jenis, style: const TextStyle(fontWeight:FontWeight.w800))), _pill(f.status, f.status=='Lunas'?AppColors.success:AppColors.danger)]),
          const SizedBox(height:4), Text(f.judul ?? '-', style: const TextStyle(color:AppColors.muted,fontSize:12)),
          const SizedBox(height:6), Text('Rp ${f.total.toStringAsFixed(0)} • ${f.hari} hari', style: const TextStyle(fontWeight:FontWeight.w700)),
        ]))).toList())),
        _listOrEmpty(_reservations.isEmpty, 'Belum ada reservasi.', ListView(padding: const EdgeInsets.all(16), children:_reservations.map((r)=>_card(margin: const EdgeInsets.only(bottom:12), child: Row(children:[
          Expanded(child: Column(crossAxisAlignment: CrossAxisAlignment.start, children:[Text(r.judul, style: const TextStyle(fontWeight:FontWeight.w800)), const SizedBox(height:4), Text(r.tanggal, style: const TextStyle(color:AppColors.muted,fontSize:12))])),
          if (r.status=='Menunggu' || r.status=='Tersedia') IconButton(onPressed: ()=>_cancelReservation(r), icon: const Icon(Icons.cancel_outlined, color: AppColors.danger), tooltip: 'Batalkan'),
          _pill(r.status, r.status=='Tersedia'?AppColors.success:r.status=='Batal'?AppColors.muted:AppColors.accent),
        ]))).toList())),
      ]))
    ]));
  }

  Widget _profile() {
    return ListView(padding: const EdgeInsets.all(16), children:[
      _card(child: Column(children:[
        QrImageView(data: _member.nimNidn, size: 160, backgroundColor: Colors.white),
        const SizedBox(height:12), Text(_member.nama, style: const TextStyle(fontSize:18,fontWeight:FontWeight.w800)),
        Text(_member.nimNidn, style: const TextStyle(color:AppColors.muted)),
        const SizedBox(height:8), _pill(_member.statusAktif ? 'Aktif' : 'Menunggu ACC', _member.statusAktif ? AppColors.success : AppColors.accent),
      ])),
      const SizedBox(height:12),
      _card(child: Column(children:[
        _kv('Jenis', _member.jenis), _kv('Program Studi', _member.programStudi ?? '-'), _kv('Fakultas', _member.fakultas ?? '-'),
        _kv('Email', _member.email ?? '-'), _kv('No. Telepon', _member.noTelepon ?? '-'),
      ])),
      const SizedBox(height:12),
      _card(child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children:[
        OutlinedButton.icon(onPressed: _editProfile, icon: const Icon(Icons.edit_outlined), label: const Text('Ubah Email / Telepon')),
        const SizedBox(height:8),
        OutlinedButton.icon(onPressed: _changePassword, icon: const Icon(Icons.lock_outline), label: const Text('Ubah Password')),
      ])),
    ]);
  }

  Future<void> _editProfile() async {
    final email = TextEditingController(text: _member.email ?? '');
    final hp = TextEditingController(text: _member.noTelepon ?? '');
    final ok = await showDialog<bool>(context: context, builder: (c)=>AlertDialog(title: const Text('Ubah Profil'), content: Column(mainAxisSize: MainAxisSize.min, children:[
      TextField(controller: email, decoration: const InputDecoration(labelText: 'Email')),
      TextField(controller: hp, decoration: const InputDecoration(labelText: 'No. Telepon')),
    ]), actions:[TextButton(onPressed: ()=>Navigator.pop(c,false), child: const Text('Batal')), FilledButton(onPressed: ()=>Navigator.pop(c,true), child: const Text('Simpan'))]));
    if (ok != true) return;
    final r = await ApiService.updateProfile(email: email.text.trim(), noTelepon: hp.text.trim());
    _toast(r.message);
    if (r.ok && r.data != null) setState(()=>_member = r.data!);
  }

  Future<void> _changePassword() async {
    final cur = TextEditingController(); final nw = TextEditingController(); final cf = TextEditingController();
    final ok = await showDialog<bool>(context: context, builder: (c)=>AlertDialog(title: const Text('Ubah Password'), content: Column(mainAxisSize: MainAxisSize.min, children:[
      TextField(controller: cur, obscureText: true, decoration: const InputDecoration(labelText: 'Password saat ini')),
      TextField(controller: nw, obscureText: true, decoration: const InputDecoration(labelText: 'Password baru')),
      TextField(controller: cf, obscureText: true, decoration: const InputDecoration(labelText: 'Konfirmasi password')),
    ]), actions:[TextButton(onPressed: ()=>Navigator.pop(c,false), child: const Text('Batal')), FilledButton(onPressed: ()=>Navigator.pop(c,true), child: const Text('Simpan'))]));
    if (ok != true) return;
    final r = await ApiService.changePassword(current: cur.text, password: nw.text, confirm: cf.text);
    _toast(r.message);
  }

  Widget _loanTile(Loan l) => _card(margin: const EdgeInsets.only(bottom:12), child: Column(crossAxisAlignment: CrossAxisAlignment.start, children:[
    Row(children:[Expanded(child: Text(l.id, style: const TextStyle(fontWeight:FontWeight.w800))), _pill(l.status, l.overdue ? AppColors.danger : AppColors.primary)]),
    const SizedBox(height:4), Text('Pinjam: ${l.pinjam}  •  Jatuh tempo: ${l.jatuhTempo}', style: const TextStyle(fontSize:12,color:AppColors.muted)),
    const SizedBox(height:8), ...l.details.map((d)=>Padding(padding: const EdgeInsets.only(bottom:4), child: Row(children:[Icon(d.sudahKembali?Icons.check_circle:Icons.schedule, size:16, color:d.sudahKembali?AppColors.success:AppColors.accent), const SizedBox(width:6), Expanded(child: Text(d.judul, style: const TextStyle(fontSize:12)))]))),
    if (l.canRenew) Align(alignment: Alignment.centerRight, child: TextButton.icon(onPressed: ()=>_renew(l), icon: const Icon(Icons.update), label: const Text('Perpanjang +7 hari'))),
    if (l.jumlahPerpanjangan > 0) const Padding(padding: EdgeInsets.only(top:4), child: Text('Sudah diperpanjang', style: TextStyle(fontSize:12,color:AppColors.muted))),
  ]));

  Widget _stat(String label, String value, IconData icon, Color color) => _card(child: Column(crossAxisAlignment: CrossAxisAlignment.start, children:[Icon(icon,color:color), const SizedBox(height:8), Text(value, style: TextStyle(fontSize:18,fontWeight:FontWeight.w800,color:color)), Text(label, style: const TextStyle(fontSize:12,color:AppColors.muted))]));
  Widget _card({required Widget child, EdgeInsets? margin}) => Container(margin: margin, padding: const EdgeInsets.all(14), decoration: BoxDecoration(color:Colors.white,borderRadius:BorderRadius.circular(18), border: Border.all(color: AppColors.line)), child: child);
  Widget _pill(String text, Color color) => Container(padding: const EdgeInsets.symmetric(horizontal:10,vertical:4), decoration: BoxDecoration(color: color.withValues(alpha:.12), borderRadius: BorderRadius.circular(20)), child: Text(text, style: TextStyle(color:color,fontSize:11,fontWeight:FontWeight.w700)));
  Widget _empty(String text) => Center(child: Padding(padding: const EdgeInsets.all(24), child: Text(text, style: const TextStyle(color:AppColors.muted))));
  Widget _listOrEmpty(bool empty, String msg, Widget child) => empty ? _empty(msg) : child;
  Widget _kv(String k, String v) => Padding(padding: const EdgeInsets.symmetric(vertical:6), child: Row(children:[Expanded(child: Text(k, style: const TextStyle(color:AppColors.muted))), Flexible(child: Text(v, textAlign: TextAlign.right, style: const TextStyle(fontWeight:FontWeight.w600)))]));
}

class _Section extends StatelessWidget { const _Section(this.text); final String text; @override Widget build(BuildContext context)=>Padding(padding: const EdgeInsets.only(bottom:8), child: Text(text, style: const TextStyle(fontSize:16,fontWeight:FontWeight.w800,color:AppColors.ink))); }
