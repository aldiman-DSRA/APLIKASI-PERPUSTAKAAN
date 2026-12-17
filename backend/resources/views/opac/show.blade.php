@extends('opac.layout')

@section('title', $item->judul_buku)
@section('description', 'Detail buku '.$item->judul_buku.' — cek ketersediaan, lokasi rak, dan informasi bibliografi di katalog SiPustaka.')

@php
    $penulis = $item->penulis->pluck('nama_penulis')->filter()->values();
    $tersedia = (int) $item->stok_tersedia;
    $total = (int) $item->jumlah_total;
    $persen = $total > 0 ? (int) round(($tersedia / $total) * 100) : 0;
    $varian = ($item->id_buku !== null ? (crc32((string) $item->id_buku) % 5) : 0) + 1;
    $lokasi = array_filter([
        $item->rak?->kode_rak,
        $item->rak?->nama_ruangan,
        $item->rak?->lantai,
        $item->rak?->baris,
    ], fn ($value) => $value !== null && $value !== '');
    $coverUrl = $item->coverImageUrl();
@endphp

@section('content')
    <nav class="opac-breadcrumb" aria-label="Breadcrumb">
        <a href="{{ route('opac.index') }}">Katalog</a>
        <span aria-hidden="true">/</span>
        @if ($item->kategori)
            <a href="{{ route('opac.katalog', ['kategori' => $item->kategori->id_kategori]) }}">{{ $item->kategori->nama_kategori }}</a>
            <span aria-hidden="true">/</span>
        @endif
        <span aria-current="page">{{ \Illuminate\Support\Str::limit($item->judul_buku, 40) }}</span>
    </nav>

    <section class="detail-grid" aria-labelledby="detail-title">
        <aside class="detail-aside">
            <span class="detail-cover book-cover book-cover--{{ $varian }}{{ $coverUrl ? ' book-cover--has-image' : '' }}" aria-hidden="true">
                @if ($coverUrl)
                    <img class="book-cover__img" src="{{ $coverUrl }}" alt="Sampul {{ $item->judul_buku }}" loading="lazy" onerror="this.remove(); this.closest('.book-cover')?.classList.remove('book-cover--has-image');">
                @endif
                <span class="book-cover__badge">{{ $item->kategori?->nama_kategori ?? 'Koleksi' }}</span>
                <span class="book-cover__title">{{ \Illuminate\Support\Str::limit($item->judul_buku, 60) }}</span>
                <span class="book-cover__year">{{ $item->tahun_terbit ?? '—' }}</span>
            </span>

            <div class="detail-status {{ $tersedia > 0 ? 'detail-status--ok' : 'detail-status--off' }}">
                <span class="detail-status__label">Ketersediaan</span>
                @if ($tersedia > 0)
                    <strong class="detail-status__value">Tersedia {{ $tersedia }} eksemplar</strong>
                    <span class="detail-status__note">Dari {{ $total }} eksemplar yang dimiliki perpustakaan.</span>
                @else
                    <strong class="detail-status__value">Sedang habis dipinjam</strong>
                    <span class="detail-status__note">Seluruh {{ $total }} eksemplar sedang berada di peminjam.</span>
                @endif
                <div class="detail-status__bar" role="img" aria-label="{{ $persen }}% eksemplar tersedia">
                    <span style="width: {{ $persen }}%"></span>
                </div>
            </div>
        </aside>

        <div class="detail-main">
            <span class="eyebrow">{{ $item->kategori?->nama_kategori ?? 'Koleksi perpustakaan' }}</span>
            <h1 id="detail-title">{{ $item->judul_buku }}</h1>

            <p class="detail-authors">
                @if ($penulis->isNotEmpty())
                    Oleh <strong>{{ $penulis->join(', ') }}</strong>
                @else
                    Penulis belum tercatat
                @endif
            </p>

            <div class="detail-badges">
                @if ($item->tahun_terbit)
                    <span class="tag tag--info">Terbit {{ $item->tahun_terbit }}</span>
                @endif
                @if ($item->penerbit?->nama_penerbit)
                    <span class="tag">{{ $item->penerbit->nama_penerbit }}</span>
                @endif
                @if ($item->isbn)
                    <span class="tag">ISBN {{ $item->isbn }}</span>
                @endif
                @if ($tersedia > 0)
                    <span class="tag tag--ok">{{ $tersedia }} siap dipinjam</span>
                @else
                    <span class="tag tag--danger">Habis dipinjam</span>
                @endif
            </div>

            <div class="detail-panel">
                <h2>Informasi bibliografi</h2>
                <dl class="detail-facts">
                    <div>
                        <dt>Kategori</dt>
                        <dd>{{ $item->kategori?->nama_kategori ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt>Penerbit</dt>
                        <dd>
                            {{ $item->penerbit?->nama_penerbit ?? '—' }}
                            @if ($item->penerbit?->kota)
                                <span class="detail-facts__muted">· {{ $item->penerbit->kota }}</span>
                            @endif
                        </dd>
                    </div>
                    <div>
                        <dt>Tahun terbit</dt>
                        <dd>{{ $item->tahun_terbit ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt>ISBN</dt>
                        <dd>{{ $item->isbn ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt>Jumlah eksemplar</dt>
                        <dd>{{ $total }} eksemplar</dd>
                    </div>
                    <div>
                        <dt>Lokasi rak</dt>
                        <dd>{{ $lokasi ? implode(' · ', $lokasi) : 'Belum ditentukan' }}</dd>
                    </div>
                </dl>
            </div>

            <div class="detail-callout">
                <div class="detail-callout__icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="7" y="2" width="10" height="20" rx="2"/>
                        <path d="M11 18h2"/>
                    </svg>
                </div>
                <div>
                    <strong>Ingin meminjam buku ini?</strong>
                    <p>Gunakan aplikasi Android SiPustaka. Masuk dengan NIM/NIDN, lalu ajukan peminjaman atau reservasi bila stok sedang habis. Petugas akan memverifikasi di meja sirkulasi.</p>
                </div>
            </div>
        </div>
    </section>

    @if ($terkait->isNotEmpty())
        <section class="opac-related" aria-labelledby="related-title">
            <div class="opac-section-head">
                <h2 id="related-title">Judul terkait</h2>
                @if ($item->kategori)
                    <a class="opac-section-link" href="{{ route('opac.katalog', ['kategori' => $item->kategori->id_kategori]) }}">Lihat kategori</a>
                @endif
            </div>

            <div class="book-grid book-grid--related">
                @foreach ($terkait as $b)
                    @include('opac.partials.book-card', ['buku' => $b, 'index' => $loop->index])
                @endforeach
            </div>
        </section>
    @endif
@endsection
