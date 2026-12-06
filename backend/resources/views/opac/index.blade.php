@extends('opac.layout')

@section('title', 'Katalog Buku')
@section('description', 'Cari buku perpustakaan kampus, cek ketersediaan eksemplar, dan temukan lokasi rak melalui katalog daring SiPustaka.')

@php
    $adaFilter = $q !== '' || $kategori !== '' || $ketersediaan !== '';
    $chipParams = array_filter([
        'q' => $q,
        'ketersediaan' => $ketersediaan,
        'urut' => $urut !== 'judul' ? $urut : null,
    ], fn ($value) => $value !== null && $value !== '');
@endphp

@section('content')
    <section class="opac-hero" aria-labelledby="opac-hero-title">
        <div class="opac-hero__copy">
            <span class="eyebrow">Katalog Daring · OPAC</span>
            <h1 id="opac-hero-title">Temukan koleksi perpustakaan kampus.</h1>
            <p>Cari judul, penulis, ISBN, atau kategori. Ketersediaan eksemplar diperbarui otomatis dari data sirkulasi.</p>
        </div>

        <form class="opac-search" action="{{ route('opac.katalog') }}" method="get" role="search">
            <label class="visually-hidden" for="opac-q">Kata kunci pencarian</label>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="11" cy="11" r="7"/>
                <path d="m21 21-4.3-4.3"/>
            </svg>
            <input id="opac-q" type="search" name="q" value="{{ $q }}" placeholder="Cari judul, penulis, ISBN, atau kategori…" autocomplete="off">
            @if ($kategori !== '')
                <input type="hidden" name="kategori" value="{{ $kategori }}">
            @endif
            <button class="btn btn--primary" type="submit">Cari buku</button>
        </form>

        <div class="opac-stats" aria-label="Ringkasan koleksi">
            <div class="opac-stat">
                <span class="opac-stat__label">Judul</span>
                <strong class="opac-stat__value">{{ number_format($stats['judul'], 0, ',', '.') }}</strong>
            </div>
            <div class="opac-stat">
                <span class="opac-stat__label">Total eksemplar</span>
                <strong class="opac-stat__value">{{ number_format($stats['eksemplar'], 0, ',', '.') }}</strong>
            </div>
            <div class="opac-stat opac-stat--accent">
                <span class="opac-stat__label">Siap dipinjam</span>
                <strong class="opac-stat__value">{{ number_format($stats['tersedia'], 0, ',', '.') }}</strong>
            </div>
        </div>
    </section>

    <section class="opac-categories" aria-labelledby="opac-categories-title">
        <div class="opac-section-head">
            <h2 id="opac-categories-title">Jelajahi kategori</h2>
            <a class="opac-section-link" href="{{ route('opac.katalog') }}">Lihat semua</a>
        </div>

        <div class="opac-chips">
            <a class="opac-chip {{ $kategori === '' ? 'is-active' : '' }}"
               href="{{ route('opac.katalog', $chipParams) }}"
               @if ($kategori === '') aria-current="page" @endif>
                Semua koleksi
            </a>
            @foreach ($kategoriTeratas as $k)
                <a class="opac-chip {{ $kategori === $k->id_kategori ? 'is-active' : '' }}"
                   href="{{ route('opac.katalog', array_merge($chipParams, ['kategori' => $k->id_kategori])) }}"
                   @if ($kategori === $k->id_kategori) aria-current="page" @endif>
                    {{ $k->nama_kategori }}
                    <span class="opac-chip__count">{{ $k->buku_count }}</span>
                </a>
            @endforeach
        </div>
    </section>

    <section class="opac-results" aria-labelledby="opac-results-title">
        <div class="opac-section-head opac-section-head--results">
            <div>
                <h2 id="opac-results-title">{{ $adaFilter ? 'Hasil pencarian' : 'Semua koleksi' }}</h2>
                <p class="opac-results__info">
                    @if ($buku->total() > 0)
                        Menampilkan {{ $buku->firstItem() }}–{{ $buku->lastItem() }} dari {{ number_format($buku->total(), 0, ',', '.') }} judul
                    @else
                        Tidak ada judul yang cocok
                    @endif
                    @if ($q !== '')
                        untuk <strong>“{{ $q }}”</strong>
                    @endif
                </p>
            </div>

            <form class="opac-filter" action="{{ route('opac.katalog') }}" method="get">
                @if ($q !== '')
                    <input type="hidden" name="q" value="{{ $q }}">
                @endif

                <label class="opac-filter__field">
                    <span>Kategori</span>
                    <select name="kategori">
                        <option value="">Semua kategori</option>
                        @foreach ($categories as $c)
                            <option value="{{ $c->id_kategori }}" @selected($kategori === $c->id_kategori)>{{ $c->nama_kategori }}</option>
                        @endforeach
                    </select>
                </label>

                <label class="opac-filter__field">
                    <span>Ketersediaan</span>
                    <select name="ketersediaan">
                        <option value="">Semua status</option>
                        <option value="tersedia" @selected($ketersediaan === 'tersedia')>Tersedia</option>
                        <option value="habis" @selected($ketersediaan === 'habis')>Sedang habis</option>
                    </select>
                </label>

                <label class="opac-filter__field">
                    <span>Urutkan</span>
                    <select name="urut">
                        <option value="judul" @selected($urut === 'judul')>Judul A–Z</option>
                        <option value="terbaru" @selected($urut === 'terbaru')>Terbitan terbaru</option>
                        <option value="stok" @selected($urut === 'stok')>Stok terbanyak</option>
                    </select>
                </label>

                <div class="opac-filter__actions">
                    <button class="btn btn--primary" type="submit">Terapkan</button>
                    @if ($adaFilter)
                        <a class="btn btn--ghost" href="{{ route('opac.katalog') }}">Reset</a>
                    @endif
                </div>
            </form>
        </div>

        @if ($buku->isEmpty())
            <div class="opac-empty">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/>
                    <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/>
                </svg>
                <strong>Buku tidak ditemukan</strong>
                <span>Coba kata kunci lain atau hapus filter yang aktif.</span>
                <a class="btn btn--secondary" href="{{ route('opac.katalog') }}">Tampilkan semua koleksi</a>
            </div>
        @else
            <div class="book-grid">
                @foreach ($buku as $b)
                    @include('opac.partials.book-card', ['buku' => $b, 'index' => $loop->index])
                @endforeach
            </div>

            {{ $buku->links('crud.pagination') }}
        @endif
    </section>
@endsection
