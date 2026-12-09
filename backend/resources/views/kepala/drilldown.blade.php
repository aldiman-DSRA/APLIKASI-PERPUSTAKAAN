@extends('admin.layouts.app')

@section('title', $drilldown['title'])
@section('breadcrumb', 'Analitik / Drill-down')

@section('content')
<section class="page-head">
    <div>
        <span class="eyebrow">Portal Pimpinan &bull; Drill-down Analitik</span>
        <h1>{{ $drilldown['title'] }}</h1>
        <p class="page-sub">{{ $drilldown['subtitle'] }}</p>
    </div>
    <div class="page-actions">
        <a class="btn btn--secondary" href="{{ route('kepala.dashboard', ['periode' => $filter['periode'], 'dari' => $filter['dari'], 'sampai' => $filter['sampai']]) }}">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="m15 18-6-6 6-6"/>
            </svg>
            Kembali ke Dashboard
        </a>
    </div>
</section>

<section class="panel">
    <div class="panel__head">
        <div>
            <h2>Data Terfilter ({{ number_format($drilldown['total'], 0, ',', '.') }} baris)</h2>
            <p>Periode acuan: {{ $periodeLabel }} &bull; Ditampilkan sebagai agregat / transaksi tanpa identitas pribadi anggota.</p>
        </div>
        <span class="tag tag--info">{{ strtoupper($metrik) }}</span>
    </div>

    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    @foreach ($drilldown['headers'] as $header)
                        <th>{{ $header }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse ($drilldown['rows'] as $row)
                    <tr>
                        @foreach ($row as $cell)
                            <td>{{ $cell }}</td>
                        @endforeach
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ count($drilldown['headers']) }}">
                            <div class="crud-empty">
                                <strong>Tidak ada transaksi yang sesuai filter ini</strong>
                                <span>Coba ubah rentang periode atau kembali ke ringkasan dashboard.</span>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
