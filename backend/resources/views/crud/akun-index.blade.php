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
        <p class="page-sub">Kelola kredensial staf, peran pengguna, dan izin akses modul perpustakaan.</p>
    </div>
    <div class="page-actions">
        <a class="btn btn--primary" href="{{ route('admin.akun.create') }}">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M12 5v14"/><path d="M5 12h14"/>
            </svg>
            Tambah Akun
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
            <h2>Daftar Akun Staf</h2>
            <p>{{ $items->total() }} akun terdaftar</p>
        </div>
        <form method="GET" action="{{ route('admin.akun') }}" class="crud-search">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>
            </svg>
            <input type="search" name="q" value="{{ $search }}" placeholder="Cari nama, username, atau peran">
            @if ($search !== '')
                <a href="{{ route('admin.akun') }}">Reset</a>
            @endif
            <button type="submit" class="btn btn--secondary btn--xs">Cari</button>
        </form>
    </div>

    <div class="table-wrap">
        <table class="data-table data-table--wide">
            <thead>
                <tr>
                    <th scope="col">Staf</th>
                    <th scope="col">Peran</th>
                    <th scope="col">Kontak</th>
                    <th scope="col">Status</th>
                    <th scope="col" class="crud-actions-col">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($items as $akun)
                    <tr>
                        <td>
                            <div class="crud-person">
                                <span class="crud-thumb">{{ strtoupper(substr($akun->nama_petugas, 0, 2)) }}</span>
                                <span>
                                    <strong>{{ $akun->nama_petugas }}</strong>
                                    <span class="crud-sub">{{ $akun->id_petugas }} &middot; {{ $akun->username }}</span>
                                </span>
                            </div>
                        </td>
                        <td>
                            <span class="admin-role {{ $akun->peran === 'Admin' ? 'admin-role--admin' : ($akun->peran === 'Kepala' ? 'admin-role--kepala' : 'admin-role--petugas') }}">
                                {{ $akun->peran }}
                            </span>
                        </td>
                        <td>{{ $akun->no_telepon ?: '-' }}</td>
                        <td><span class="tag tag--info">Aktif</span></td>
                        <td>
                            <div class="crud-actions">
                                <a class="btn btn--secondary btn--xs" href="{{ route('admin.akun.edit', $akun) }}">Ubah</a>
                                <form method="POST" action="{{ route('admin.akun.destroy', $akun) }}" onsubmit="return confirm('Hapus akun ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn--ghost btn--xs crud-danger">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5">
                            <div class="crud-empty">
                                <strong>Belum ada akun staf.</strong>
                                <span>Tambahkan akun pertama atau ubah kata kunci pencarian.</span>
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
