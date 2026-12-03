@extends($layout)

@section('title', $pageTitle)
@section('breadcrumb', $breadcrumb)

@push('styles')
<link rel="stylesheet" href="{{ asset('css/sipustaka-crud.css') }}?v=1">
@endpush

@section('content')
<section class="page-head">
    <div>
        <span class="eyebrow">{{ $eyebrow }}</span>
        <h1>{{ $pageTitle }}</h1>
        <p class="page-sub">Kelola profil, status keaktifan, dan kredensial anggota perpustakaan.</p>
    </div>
    <div class="page-actions">
        <a class="btn btn--primary" href="{{ route($routePrefix.'.create') }}">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M12 5v14"/><path d="M5 12h14"/>
            </svg>
            Tambah Anggota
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
            <h2>Daftar Anggota</h2>
            <p>{{ $items->total() }} anggota terdaftar</p>
        </div>
        <form method="GET" action="{{ route($indexRouteName) }}" class="crud-search">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>
            </svg>
            <input type="search" name="q" value="{{ $search }}" placeholder="Cari nama, NIM/NIDN, atau email">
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
                    <th scope="col">Anggota</th>
                    <th scope="col">Jenis</th>
                    <th scope="col">Program Studi</th>
                    <th scope="col">Kontak</th>
                    <th scope="col">Status</th>
                    <th scope="col" class="crud-actions-col">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($items as $anggota)
                    <tr>
                        <td>
                            <div class="crud-person">
                                @if ($anggota->foto)
                                    <img class="crud-thumb" src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($anggota->foto) }}" alt="">
                                @else
                                    <span class="crud-thumb">{{ strtoupper(substr($anggota->nama_lengkap, 0, 2)) }}</span>
                                @endif
                                <span>
                                    <strong>{{ $anggota->nama_lengkap }}</strong>
                                    <span class="crud-sub">{{ $anggota->id_anggota }} &middot; {{ $anggota->nim_nidn }}</span>
                                </span>
                            </div>
                        </td>
                        <td>{{ $anggota->jenis_anggota }}</td>
                        <td>
                            <strong>{{ $anggota->program_studi ?: '-' }}</strong>
                            <span class="crud-sub">{{ $anggota->fakultas ?: 'Fakultas belum dicatat' }}</span>
                        </td>
                        <td>
                            <strong>{{ $anggota->email ?: '-' }}</strong>
                            <span class="crud-sub">{{ $anggota->no_telepon ?: 'Tanpa nomor telepon' }}</span>
                        </td>
                        <td>
                            <span class="tag {{ $anggota->status_aktif ? 'tag--info' : 'tag--danger' }}">
                                {{ $anggota->status_aktif ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </td>
                        <td>
                            <div class="crud-actions">
                                <a class="btn btn--secondary btn--xs" href="{{ route($routePrefix.'.edit', $anggota) }}">Ubah</a>
                                <form method="POST" action="{{ route($routePrefix.'.destroy', $anggota) }}" onsubmit="return confirm('Hapus anggota ini?')">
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
                                <strong>Belum ada anggota.</strong>
                                <span>Tambahkan anggota pertama atau ubah kata kunci pencarian.</span>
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
