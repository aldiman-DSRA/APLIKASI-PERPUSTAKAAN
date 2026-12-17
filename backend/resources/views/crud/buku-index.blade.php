@extends($layout)

@section('title', $pageTitle)
@section('breadcrumb', $breadcrumb)

@push('styles')
<link rel="stylesheet" href="{{ '/css/sipustaka-crud.css' }}?v=1">
@endpush

@section('content')
<section class="page-head">
    <div>
        <span class="eyebrow">{{ $eyebrow }}</span>
        <h1>{{ $pageTitle }}</h1>
        <p class="page-sub">Kelola koleksi buku, stok, kategori, dan penulis perpustakaan.</p>
    </div>
    <div class="page-actions">
        <a class="btn btn--primary" href="{{ route($routePrefix.'.create') }}">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M12 5v14"/><path d="M5 12h14"/>
            </svg>
            Tambah Buku
        </a>
    </div>
</section>

@if (session('status'))
    <div class="crud-flash" role="status">{{ session('status') }}</div>
@endif

@if (session('error'))
    <div class="crud-flash crud-flash--error" role="alert">{{ session('error') }}</div>
@endif

<section class="panel crud-panel">
    <div class="panel__head crud-toolbar">
        <div>
            <h2>Daftar Buku</h2>
            <p>{{ $items->total() }} judul terdaftar</p>
        </div>
        <form method="GET" action="{{ route($indexRouteName) }}" class="crud-search">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>
            </svg>
            <input type="search" name="q" value="{{ $search }}" placeholder="Cari judul, ISBN, atau ID buku">
            @if ($search !== '')
                <a href="{{ route($indexRouteName) }}">Reset</a>
            @endif
            <button type="submit" class="btn btn--secondary btn--xs">Cari</button>
        </form>
    </div>

    <div class="table-wrap">
        <table class="data-table data-table--wide">
            <thead>
                <tr>
                    <th scope="col">Buku</th>
                    <th scope="col">Kategori</th>
                    <th scope="col">Penulis</th>
                    <th scope="col">Rak</th>
                    <th scope="col">Stok</th>
                    <th scope="col" class="crud-actions-col">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($items as $buku)
                    <tr>
                        <td>
                            <div style="display:flex;align-items:flex-start;gap:12px;">
                                @if ($buku->coverImageUrl())
                                    <img src="{{ $buku->coverImageUrl() }}" alt="Cover {{ $buku->judul_buku }}" loading="lazy" style="width:40px;height:58px;object-fit:cover;border-radius:6px;border:1px solid #dbe3ef;background:#f3f6fb;flex:0 0 auto;">
                                @endif
                                <div>
                                    <strong>{{ $buku->judul_buku }}</strong>
                                    <span class="crud-sub">{{ $buku->id_buku }} &middot; {{ $buku->isbn ?: 'Tanpa ISBN' }} &middot; {{ $buku->tahun_terbit ?: 'Tahun tidak dicatat' }}</span>
                                </div>
                            </div>
                        </td>
                        <td>{{ $buku->kategori?->nama_kategori ?? '-' }}</td>
                        <td>{{ $buku->penulis->pluck('nama_penulis')->join(', ') ?: '-' }}</td>
                        <td>
                            <strong>{{ $buku->rak?->kode_rak ?? '-' }}</strong>
                            <span class="crud-sub">{{ $buku->rak?->nama_ruangan ?? '' }}</span>
                        </td>
                        <td>
                            <span class="tag {{ $buku->stok_tersedia > 2 ? 'tag--info' : ($buku->stok_tersedia > 0 ? 'tag--warn' : 'tag--danger') }}">
                                {{ $buku->stok_tersedia }} tersedia
                            </span>
                            <span class="crud-sub">dari {{ $buku->jumlah_total }} eksemplar</span>
                        </td>
                        <td>
                            <div class="crud-actions">
                                <a class="btn btn--secondary btn--xs" href="{{ route($routePrefix.'.edit', $buku) }}">Ubah</a>
                                <form method="POST" action="{{ route($routePrefix.'.destroy', $buku) }}" onsubmit="return confirm('Hapus buku ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn--ghost btn--xs crud-danger">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6">
                            <div class="crud-empty">
                                <strong>Belum ada buku.</strong>
                                <span>Tambahkan koleksi pertama atau ubah kata kunci pencarian.</span>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $items->links('crud.pagination') }}
</section>
@endsection
