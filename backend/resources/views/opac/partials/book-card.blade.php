@php
    $penulis = $buku->penulis->pluck('nama_penulis')->filter()->values();
    $tersedia = (int) $buku->stok_tersedia;
    $varian = (($index ?? 0) % 5) + 1;
@endphp

<article class="book-card">
    <a class="book-card__link" href="{{ route('opac.show', $buku->id_buku) }}"
       aria-label="Lihat detail {{ $buku->judul_buku }}">
        <span class="book-cover book-cover--{{ $varian }}" aria-hidden="true">
            <span class="book-cover__badge">{{ $buku->kategori?->nama_kategori ?? 'Koleksi' }}</span>
            <span class="book-cover__title">{{ \Illuminate\Support\Str::limit($buku->judul_buku, 46) }}</span>
            <span class="book-cover__year">{{ $buku->tahun_terbit ?? '—' }}</span>
        </span>

        <span class="book-card__body">
            <span class="book-card__tags">
                @if ($tersedia > 0)
                    <span class="tag tag--ok">Tersedia {{ $tersedia }} eksemplar</span>
                @else
                    <span class="tag tag--danger">Habis dipinjam</span>
                @endif
            </span>

            <span class="book-card__title">{{ $buku->judul_buku }}</span>

            <span class="book-card__authors">
                {{ $penulis->isNotEmpty() ? $penulis->join(', ') : 'Penulis belum tercatat' }}
            </span>

            <span class="book-card__meta">
                {{ $buku->penerbit?->nama_penerbit ?? 'Penerbit belum tercatat' }}
                @if ($buku->tahun_terbit)
                    <span aria-hidden="true">·</span> {{ $buku->tahun_terbit }}
                @endif
            </span>

            <span class="book-card__cta">Lihat detail <span aria-hidden="true">→</span></span>
        </span>
    </a>
</article>
