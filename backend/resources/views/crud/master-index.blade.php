@extends($layout)

@section('title', $pageTitle)
@section('breadcrumb', $breadcrumb)

@push('styles')
<link rel="stylesheet" href="{{ asset('css/sipustaka-crud.css') }}?v=2">
@endpush

@section('content')
<section class="page-head">
    <div>
        <span class="eyebrow">{{ $eyebrow }}</span>
        <h1>{{ $pageTitle }}</h1>
        <p class="page-sub">Kelola data master {{ strtolower($label) }} untuk kebutuhan koleksi perpustakaan.</p>
    </div>
    <div class="page-actions">
        <a class="btn btn--primary" href="{{ route($routePrefix.'.create') }}">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M12 5v14"/><path d="M5 12h14"/>
            </svg>
            Tambah {{ $label }}
        </a>
    </div>
</section>

@if (session('status'))
    <div class="crud-flash" role="status">{{ session('status') }}</div>
@endif

@if (session('error'))
    <div class="crud-flash crud-flash--error" role="alert">{{ session('error') }}</div>
@endif

@include('crud.master-tabs')

<section class="panel crud-panel">
    <div class="panel__head crud-toolbar">
        <div>
            <h2>Daftar {{ $label }}</h2>
            <p>{{ $items->total() }} data terdaftar</p>
        </div>
        <form method="GET" action="{{ route($indexRouteName) }}" class="crud-search">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>
            </svg>
            <input type="search" name="q" value="{{ $search }}" placeholder="Cari {{ strtolower($label) }}">
            @if ($search !== '')
                <a href="{{ route($indexRouteName) }}">Reset</a>
            @endif
            <button type="submit" class="btn btn--secondary btn--xs">Cari</button>
        </form>
    </div>

    @php($colspan = count($indexColumns) + 1)

    <div class="table-wrap">
        <table class="data-table data-table--wide">
            <thead>
                <tr>
                    @foreach ($indexColumns as $column)
                        <th scope="col">{{ $column['label'] }}</th>
                    @endforeach
                    <th scope="col" class="crud-actions-col">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($items as $record)
                    <tr>
                        @foreach ($indexColumns as $column)
                            @php($value = $record->{$column['key']})
                            <td>
                                @if (! empty($column['primary']))
                                    <strong>{{ $value ?: '-' }}</strong>
                                    <span class="crud-sub">{{ $record->{$primaryKey} }}</span>
                                @else
                                    {{ $value ? \Illuminate\Support\Str::limit((string) $value, 90) : '-' }}
                                @endif
                            </td>
                        @endforeach
                        <td>
                            <div class="crud-actions">
                                <a class="btn btn--secondary btn--xs" href="{{ route($routePrefix.'.edit', $record) }}">Ubah</a>
                                <form method="POST" action="{{ route($routePrefix.'.destroy', $record) }}" onsubmit="return confirm('Hapus data {{ $label }} ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn--ghost btn--xs crud-danger">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ $colspan }}">
                            <div class="crud-empty">
                                <strong>Belum ada data {{ strtolower($label) }}.</strong>
                                <span>Tambahkan data pertama atau ubah kata kunci pencarian.</span>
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
