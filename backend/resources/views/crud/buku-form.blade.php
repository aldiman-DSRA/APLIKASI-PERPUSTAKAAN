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
        <h1>{{ $title }}</h1>
        <p class="page-sub">{{ $subtitle }}</p>
    </div>
    <div class="page-actions">
        <a class="btn btn--secondary" href="{{ $cancelUrl }}">Kembali</a>
    </div>
</section>

<form method="POST" action="{{ $action }}" class="crud-form">
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    @if ($errors->any())
        <div class="crud-flash crud-flash--error" role="alert">
            <strong>Periksa kembali data berikut.</strong>
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <section class="panel crud-panel">
        <div class="panel__head">
            <div>
                <h2>Informasi Buku</h2>
                <p>Data utama koleksi dan lokasi penyimpanan.</p>
            </div>
        </div>

        <div class="crud-panel__body">
            <div class="crud-grid">
                <label class="crud-field crud-field--full">
                    <span>Judul Buku <em>*</em></span>
                    <input class="crud-input @error('judul_buku') is-invalid @enderror" type="text" name="judul_buku" value="{{ old('judul_buku', $buku->judul_buku) }}" maxlength="200" required>
                    @error('judul_buku')<small class="crud-error">{{ $message }}</small>@enderror
                </label>

                <label class="crud-field">
                    <span>ISBN</span>
                    <input class="crud-input @error('isbn') is-invalid @enderror" type="text" name="isbn" value="{{ old('isbn', $buku->isbn) }}" maxlength="20">
                    @error('isbn')<small class="crud-error">{{ $message }}</small>@enderror
                </label>

                <label class="crud-field crud-field--full">
                    <span>URL Cover (opsional)</span>
                    <input class="crud-input @error('cover_url') is-invalid @enderror" type="url" name="cover_url" value="{{ old('cover_url', $buku->cover_url) }}" maxlength="500" placeholder="https://...">
                    @error('cover_url')<small class="crud-error">{{ $message }}</small>@enderror
                    <small class="crud-hint">Kosongkan untuk memakai cover otomatis dari ISBN/judul (Open Library). Isi jika ingin pakai gambar tertentu.</small>
                </label>

                <label class="crud-field">
                    <span>Tahun Terbit</span>
                    <input class="crud-input @error('tahun_terbit') is-invalid @enderror" type="number" name="tahun_terbit" value="{{ old('tahun_terbit', $buku->tahun_terbit) }}" min="1900" max="{{ now()->year + 1 }}">
                    @error('tahun_terbit')<small class="crud-error">{{ $message }}</small>@enderror
                </label>

                <label class="crud-field">
                    <span>Harga Satuan (Rp)</span>
                    <input class="crud-input @error('harga_satuan') is-invalid @enderror" type="number" name="harga_satuan" value="{{ old('harga_satuan', $buku->harga_satuan) }}" min="0" max="9999999999" step="0.01" placeholder="Contoh: 85000">
                    @error('harga_satuan')<small class="crud-error">{{ $message }}</small>@enderror
                    <small class="crud-hint">Dipakai sebagai kriteria biaya (C5) pada SPK pengadaan. Kosongkan bila belum diketahui.</small>
                </label>

                <label class="crud-field">
                    <span>Jumlah Total <em>*</em></span>
                    <input class="crud-input @error('jumlah_total') is-invalid @enderror" type="number" name="jumlah_total" value="{{ old('jumlah_total', $buku->jumlah_total ?? 0) }}" min="0" max="100000" required>
                    @error('jumlah_total')<small class="crud-error">{{ $message }}</small>@enderror
                </label>

                <label class="crud-field">
                    <span>Stok Tersedia <em>*</em></span>
                    <input class="crud-input @error('stok_tersedia') is-invalid @enderror" type="number" name="stok_tersedia" value="{{ old('stok_tersedia', $buku->stok_tersedia ?? 0) }}" min="0" max="100000" required>
                    @error('stok_tersedia')<small class="crud-error">{{ $message }}</small>@enderror
                </label>

                <label class="crud-field">
                    <span>Kategori <em>*</em></span>
                    <select class="crud-input @error('id_kategori') is-invalid @enderror" name="id_kategori" required>
                        <option value="">Pilih kategori</option>
                        @foreach ($kategoris as $kategori)
                            <option value="{{ $kategori->id_kategori }}" @selected(old('id_kategori', $buku->id_kategori) === $kategori->id_kategori)>
                                {{ $kategori->nama_kategori }}
                            </option>
                        @endforeach
                    </select>
                    @error('id_kategori')<small class="crud-error">{{ $message }}</small>@enderror
                </label>

                <label class="crud-field">
                    <span>Penerbit <em>*</em></span>
                    <select class="crud-input @error('id_penerbit') is-invalid @enderror" name="id_penerbit" required>
                        <option value="">Pilih penerbit</option>
                        @foreach ($penerbitList as $penerbit)
                            <option value="{{ $penerbit->id_penerbit }}" @selected(old('id_penerbit', $buku->id_penerbit) === $penerbit->id_penerbit)>
                                {{ $penerbit->nama_penerbit }}
                            </option>
                        @endforeach
                    </select>
                    @error('id_penerbit')<small class="crud-error">{{ $message }}</small>@enderror
                </label>

                <label class="crud-field">
                    <span>Lokasi Rak <em>*</em></span>
                    <select class="crud-input @error('id_rak') is-invalid @enderror" name="id_rak" required>
                        <option value="">Pilih rak</option>
                        @foreach ($rakList as $rak)
                            <option value="{{ $rak->id_rak }}" @selected(old('id_rak', $buku->id_rak) === $rak->id_rak)>
                                {{ $rak->kode_rak }} &middot; {{ $rak->nama_ruangan }}
                            </option>
                        @endforeach
                    </select>
                    @error('id_rak')<small class="crud-error">{{ $message }}</small>@enderror
                </label>

                <div class="crud-field crud-field--full">
                    <span>Penulis</span>
                    <div class="crud-checkbox-grid">
                        @forelse ($penulisList as $penulis)
                            <label class="crud-check">
                                <input type="checkbox" name="penulis[]" value="{{ $penulis->id_penulis }}" @checked(in_array($penulis->id_penulis, $selectedPenulis))>
                                <span>{{ $penulis->nama_penulis }}</span>
                            </label>
                        @empty
                            <p class="crud-hint">Belum ada data penulis.</p>
                        @endforelse
                    </div>
                    @error('penulis')<small class="crud-error">{{ $message }}</small>@enderror
                    @error('penulis.*')<small class="crud-error">{{ $message }}</small>@enderror
                </div>
            </div>
        </div>

        <div class="crud-form__actions">
            <a class="btn btn--secondary" href="{{ $cancelUrl }}">Batal</a>
            <button class="btn btn--primary" type="submit">{{ $submitLabel }}</button>
        </div>
    </section>
</form>
@endsection
