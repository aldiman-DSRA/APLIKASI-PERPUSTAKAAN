import 'dart:async';

import 'package:flutter/material.dart';

import '../../models/models.dart';
import '../../theme/app_theme.dart';
import '../../widgets/app_ui.dart';

enum _SortOption { relevan, judul, tahunHalaman, stokHalaman }

class CatalogTab extends StatefulWidget {
  const CatalogTab({
    super.key,
    required this.books,
    required this.categories,
    required this.query,
    required this.categoryId,
    required this.total,
    required this.loadingMore,
    required this.hasMore,
    required this.onSearch,
    required this.onCategory,
    required this.onRefresh,
    required this.onLoadMore,
    required this.onOpenBook,
  });

  final List<Book> books;
  final List<dynamic> categories;
  final String query;
  final String categoryId;
  final int total;
  final bool loadingMore;
  final bool hasMore;
  final ValueChanged<String> onSearch;
  final ValueChanged<String> onCategory;
  final Future<void> Function() onRefresh;
  final VoidCallback onLoadMore;
  final ValueChanged<Book> onOpenBook;

  @override
  State<CatalogTab> createState() => _CatalogTabState();
}

class _CatalogTabState extends State<CatalogTab> {
  late final TextEditingController _searchController;
  final ScrollController _scrollController = ScrollController();
  Timer? _debounce;
  _SortOption _sort = _SortOption.relevan;

  @override
  void initState() {
    super.initState();
    _searchController = TextEditingController(text: widget.query);
    _scrollController.addListener(_onScroll);
  }

  @override
  void didUpdateWidget(covariant CatalogTab oldWidget) {
    super.didUpdateWidget(oldWidget);
    if (oldWidget.query != widget.query &&
        _searchController.text != widget.query) {
      _searchController.text = widget.query;
    }
  }

  @override
  void dispose() {
    _debounce?.cancel();
    _searchController.dispose();
    _scrollController.removeListener(_onScroll);
    _scrollController.dispose();
    super.dispose();
  }

  void _onScroll() {
    if (!_scrollController.hasClients) return;
    if (_scrollController.position.pixels >=
        _scrollController.position.maxScrollExtent - 240) {
      widget.onLoadMore();
    }
  }

  void _onQueryChanged(String value) {
    setState(() {});
    _debounce?.cancel();
    _debounce = Timer(
      const Duration(milliseconds: 420),
      () => widget.onSearch(value.trim()),
    );
  }

  void _submitSearch() {
    _debounce?.cancel();
    widget.onSearch(_searchController.text.trim());
  }

  List<Book> get _sortedBooks {
    final List<Book> items = List<Book>.from(widget.books);
    switch (_sort) {
      case _SortOption.judul:
        items.sort(
          (Book a, Book b) =>
              a.judul.toLowerCase().compareTo(b.judul.toLowerCase()),
        );
        break;
      case _SortOption.tahunHalaman:
        items.sort((Book a, Book b) => (b.tahun ?? 0).compareTo(a.tahun ?? 0));
        break;
      case _SortOption.stokHalaman:
        items.sort((Book a, Book b) => b.stok.compareTo(a.stok));
        break;
      case _SortOption.relevan:
        break;
    }
    return items;
  }

  @override
  Widget build(BuildContext context) {
    final List<Book> books = _sortedBooks;
    return RefreshIndicator(
      onRefresh: widget.onRefresh,
      child: ListView(
        controller: _scrollController,
        physics: const AlwaysScrollableScrollPhysics(),
        padding: const EdgeInsets.fromLTRB(16, 14, 16, 28),
        children: <Widget>[
          Row(
            crossAxisAlignment: CrossAxisAlignment.end,
            children: <Widget>[
              const Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: <Widget>[
                    Text(
                      'Katalog Koleksi',
                      style: TextStyle(
                        fontSize: 21,
                        fontWeight: FontWeight.w900,
                        color: AppColors.ink,
                      ),
                    ),
                    SizedBox(height: 2),
                    Text(
                      'Cari buku, cek stok, dan lihat lokasi rak.',
                      style: TextStyle(fontSize: 12, color: AppColors.muted),
                    ),
                  ],
                ),
              ),
              Text(
                '${widget.total} buku',
                style: const TextStyle(
                  fontSize: 11.5,
                  fontWeight: FontWeight.w700,
                  color: AppColors.primary,
                ),
              ),
            ],
          ),
          const SizedBox(height: 14),
          TextField(
            controller: _searchController,
            textInputAction: TextInputAction.search,
            onChanged: _onQueryChanged,
            onSubmitted: (_) => _submitSearch(),
            decoration: InputDecoration(
              hintText: 'Cari judul, penulis, ISBN...',
              prefixIcon: const Icon(
                Icons.search_rounded,
                color: AppColors.primary,
              ),
              suffixIcon: _searchController.text.isEmpty
                  ? IconButton(
                      onPressed: _submitSearch,
                      icon: const Icon(Icons.arrow_forward_rounded),
                    )
                  : IconButton(
                      onPressed: () {
                        _searchController.clear();
                        widget.onSearch('');
                        setState(() {});
                      },
                      icon: const Icon(Icons.close_rounded),
                    ),
              filled: true,
              fillColor: Colors.white,
              contentPadding: const EdgeInsets.symmetric(vertical: 14),
              enabledBorder: OutlineInputBorder(
                borderRadius: BorderRadius.circular(16),
                borderSide: const BorderSide(color: AppColors.line),
              ),
              focusedBorder: OutlineInputBorder(
                borderRadius: BorderRadius.circular(16),
                borderSide: const BorderSide(
                  color: AppColors.primary,
                  width: 1.5,
                ),
              ),
            ),
          ),
          const SizedBox(height: 12),
          Row(
            children: <Widget>[
              Expanded(
                child: SizedBox(
                  height: 36,
                  child: ListView(
                    scrollDirection: Axis.horizontal,
                    children: <Widget>[
                      _categoryChip('Semua', ''),
                      ...widget.categories.map((dynamic item) {
                        final Map<String, dynamic> map =
                            Map<String, dynamic>.from(item as Map);
                        return _categoryChip(
                          map['nama_kategori']?.toString() ?? '-',
                          map['id_kategori']?.toString() ?? '',
                        );
                      }),
                    ],
                  ),
                ),
              ),
              const SizedBox(width: 8),
              PopupMenuButton<_SortOption>(
                initialValue: _sort,
                tooltip: 'Urutkan',
                onSelected: (_SortOption value) =>
                    setState(() => _sort = value),
                shape: RoundedRectangleBorder(
                  borderRadius: BorderRadius.circular(14),
                ),
                itemBuilder: (BuildContext context) =>
                    const <PopupMenuEntry<_SortOption>>[
                      PopupMenuItem<_SortOption>(
                        value: _SortOption.relevan,
                        child: Text('Relevansi'),
                      ),
                      PopupMenuItem<_SortOption>(
                        value: _SortOption.judul,
                        child: Text('Judul A-Z (halaman ini)'),
                      ),
                      PopupMenuItem<_SortOption>(
                        value: _SortOption.tahunHalaman,
                        child: Text('Tahun terbit (halaman ini)'),
                      ),
                      PopupMenuItem<_SortOption>(
                        value: _SortOption.stokHalaman,
                        child: Text('Stok (halaman ini)'),
                      ),
                    ],
                child: Container(
                  width: 38,
                  height: 38,
                  decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(12),
                    border: Border.all(color: AppColors.line),
                  ),
                  child: const Icon(
                    Icons.tune_rounded,
                    size: 19,
                    color: AppColors.primary,
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 14),
          if (_sort != _SortOption.relevan)
            const Padding(
              padding: EdgeInsets.only(bottom: 8),
              child: Text(
                'Urutan ini hanya berlaku untuk buku di halaman ini.',
                style: TextStyle(fontSize: 10.5, color: AppColors.muted),
              ),
            ),
          if (books.isEmpty)
            EmptyState(
              icon: Icons.search_off_rounded,
              title: 'Buku tidak ditemukan',
              message: 'Coba kata kunci lain, ganti kategori, atau periksa ejaan judul.',
              action: (widget.query.isNotEmpty || widget.categoryId.isNotEmpty)
                  ? OutlinedButton.icon(
                      onPressed: () {
                        _searchController.clear();
                        widget.onSearch('');
                        widget.onCategory('');
                        setState(() {});
                      },
                      icon: const Icon(Icons.clear_rounded, size: 16),
                      label: const Text('Reset Pencarian'),
                      style: OutlinedButton.styleFrom(
                        foregroundColor: AppColors.primary,
                        side: const BorderSide(color: AppColors.primary),
                        shape: RoundedRectangleBorder(
                          borderRadius: BorderRadius.circular(12),
                        ),
                      ),
                    )
                  : null,
            )
          else ...<Widget>[
            Padding(
              padding: const EdgeInsets.only(bottom: 8),
              child: Text(
                'Menampilkan ${books.length} dari ${widget.total} buku',
                style: const TextStyle(fontSize: 11, color: AppColors.muted),
              ),
            ),
            ...books.map((Book book) => _bookTile(book)),
            if (widget.loadingMore)
              const Padding(
                padding: EdgeInsets.symmetric(vertical: 18),
                child: Center(
                  child: CircularProgressIndicator(
                    strokeWidth: 2.2,
                    color: AppColors.primary,
                  ),
                ),
              )
            else if (widget.hasMore)
              Padding(
                padding: const EdgeInsets.only(top: 6),
                child: OutlinedButton(
                  onPressed: widget.onLoadMore,
                  style: OutlinedButton.styleFrom(
                    foregroundColor: AppColors.primary,
                    side: const BorderSide(color: AppColors.primary),
                    shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(13),
                    ),
                    padding: const EdgeInsets.symmetric(vertical: 13),
                  ),
                  child: const Text('Muat lebih banyak'),
                ),
              ),
          ],
        ],
      ),
    );
  }

  Widget _categoryChip(String label, String id) {
    final bool selected = widget.categoryId == id;
    return Padding(
      padding: const EdgeInsets.only(right: 7),
      child: ChoiceChip(
        label: Text(label),
        selected: selected,
        onSelected: (_) => widget.onCategory(id),
        showCheckmark: false,
        labelStyle: TextStyle(
          fontSize: 11.5,
          fontWeight: FontWeight.w700,
          color: selected ? Colors.white : AppColors.muted,
        ),
        selectedColor: AppColors.primary,
        backgroundColor: Colors.white,
        side: BorderSide(color: selected ? AppColors.primary : AppColors.line),
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(20)),
        padding: const EdgeInsets.symmetric(horizontal: 8),
      ),
    );
  }

  Widget _bookTile(Book book) {
    final Color color = book.tersedia ? AppColors.success : AppColors.danger;
    return AppCard(
      margin: const EdgeInsets.only(bottom: 10),
      padding: const EdgeInsets.all(12),
      onTap: () => widget.onOpenBook(book),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: <Widget>[
          BookCover(book: book, width: 66, height: 92),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: <Widget>[
                Row(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: <Widget>[
                    Expanded(
                      child: Text(
                        book.judul,
                        maxLines: 2,
                        overflow: TextOverflow.ellipsis,
                        style: const TextStyle(
                          fontSize: 13.5,
                          height: 1.3,
                          fontWeight: FontWeight.w800,
                          color: AppColors.ink,
                        ),
                      ),
                    ),
                    const SizedBox(width: 6),
                    StatusPill(
                      label: book.tersedia ? 'Tersedia' : 'Habis',
                      color: color,
                    ),
                  ],
                ),
                const SizedBox(height: 5),
                Text(
                  book.penulisText,
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: const TextStyle(
                    fontSize: 11.5,
                    color: AppColors.muted,
                  ),
                ),
                const SizedBox(height: 7),
                Row(
                  children: <Widget>[
                    Container(
                      padding: const EdgeInsets.symmetric(
                        horizontal: 7,
                        vertical: 3,
                      ),
                      decoration: BoxDecoration(
                        color: AppColors.field,
                        borderRadius: BorderRadius.circular(7),
                      ),
                      child: Text(
                        book.kategori ?? 'Umum',
                        style: const TextStyle(
                          fontSize: 9.5,
                          fontWeight: FontWeight.w700,
                          color: AppColors.primaryDark,
                        ),
                      ),
                    ),
                    const SizedBox(width: 6),
                    Text(
                      book.tahun?.toString() ?? '-',
                      style: const TextStyle(
                        fontSize: 10,
                        color: AppColors.muted,
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 7),
                Row(
                  children: <Widget>[
                    const Icon(
                      Icons.shelves,
                      size: 13,
                      color: AppColors.primary,
                    ),
                    const SizedBox(width: 4),
                    Expanded(
                      child: Text(
                        book.lokasiText,
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: const TextStyle(
                          fontSize: 10.5,
                          color: AppColors.muted,
                        ),
                      ),
                    ),
                    Text(
                      '${book.stok}/${book.jumlah}',
                      style: TextStyle(
                        fontSize: 10.5,
                        fontWeight: FontWeight.w800,
                        color: color,
                      ),
                    ),
                  ],
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}
