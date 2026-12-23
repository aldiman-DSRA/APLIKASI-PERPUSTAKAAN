@extends('admin.layouts.app')

@section('title', 'Hasil SPK Pengadaan')
@section('breadcrumb', 'SPK Pengadaan / Hasil')

@push('styles')
<link rel="stylesheet" href="{{ '/css/sipustaka-crud.css' }}?v=1">
<style>
    .spk-books {
        display: flex;
        flex-direction: column;
        gap: 3px;
        min-width: 250px;
    }

    .spk-books strong {
        font-size: 11px;
        line-height: 1.45;
    }

    .spk-books span {
        color: var(--color-text-muted);
        font-size: 9.5px;
    }

    .spk-score {
        font-size: 11.5px;
        font-weight: 700;
        color: var(--color-primary);
    }

    .spk-rekom {
        min-width: 190px;
        font-size: 10px;
        line-height: 1.5;
    }

    .spk-weight-list {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
    }

    .spk-meta-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 12px;
    }

    .spk-meta-item {
        padding: 11px 13px;
        border: 1px solid var(--color-border);
        border-radius: 11px;
        background: color-mix(in srgb, var(--color-background) 45%, var(--color-surface));
    }

    .spk-meta-item span {
        display: block;
        color: var(--color-text-muted);
        font-size: 9.5px;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.04em;
    }

    .spk-meta-item strong {
        display: block;
        margin-top: 5px;
        font-size: 12px;
    }

    .spk-details summary {
        cursor: pointer;
        padding: 15px 21px;
        font-size: 11.5px;
        font-weight: 700;
        color: var(--color-primary);
        list-style: none;
    }

    .spk-details summary::-webkit-details-marker {
        display: none;
    }

    .spk-details summary::before {
        content: '+';
        display: inline-block;
        width: 16px;
        font-weight: 700;
    }

    .spk-details[open] summary::before {
        content: 'âˆ’';
    }

    @media (max-width: 900px) {
        .spk-meta-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 560px) {
        .spk-meta-grid {
            grid-template-columns: 1fr;
        }
    }
</style>
@endpush

@php
    $area = request()->routeIs('kepala.*') ? 'kepala' : 'admin';
@endphp

@section('content')
<section class="page-head">
    <div>
        <span class="eyebrow">{{ $area === 'kepala' ? 'Portal Pimpinan' : 'Admin Panel' }}</span>
        <h1>Hasil Perhitungan SPK Pengadaan</h1>
        <p class="page-sub">
            Periode {{ $periodeLabel }} &bull; dihitung {{ $dihitungPada }} oleh {{ $dihitungOleh }}.
            <span class="status-inline"><span class="dot"></span>{{ count($rows) }} alternatif diperingkat</span>
        </p>
    </div>
    <div class="page-actions">
        <a class="btn btn--secondary" href="{{ route($area . '.spk.pengadaan.index') }}">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M21 12a9 9 0 1 1-3-6.7"/><path d="M21 3v6h-6"/>
            </svg>
            Hitung Ulang
        </a>
        <a class="btn btn--primary" href="{{ route($area . '.spk.pengadaan.export') }}">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                <path d="m7 10 5 5 5-5"/><path d="M12 15V3"/>
            </svg>
            Unduh CSV
        </a>
    </div>
</section>

@if (! $ringkasan['ada_data'])
    <div class="crud-flash crud-flash--error" role="alert">
        Belum ada transaksi peminjaman, reservasi, atau kerusakan pada periode {{ $periodeLabel }}.
        Seluruh skor bernilai 0. Coba pilih periode lain atau periksa data transaksi.
    </div>
@endif

@if ($ringkasan['buku_estimasi'] > 0 || $ringkasan['buku_tanpa_harga'] > 0)
    <div class="crud-flash" role="status">
        {{ $ringkasan['buku_estimasi'] }} judul memakai estimasi harga dari median kategori
        dan {{ $ringkasan['buku_tanpa_harga'] }} judul belum memiliki acuan harga.
        Lengkapi harga satuan pada menu Data Buku agar nilai C5 lebih akurat.
    </div>
@endif

<section class="kpi-grid" aria-label="Ringkasan hasil SPK">
    <article class="kpi">
        <div class="kpi__head">
            <span class="kpi__label">Alternatif Dinilai</span>
        </div>
        <div class="kpi__value">{{ number_format(count($rows), 0, ',', '.') }} <small>judul</small></div>
        <div class="kpi__meta">{{ number_format($ringkasan['total_eksemplar'], 0, ',', '.') }} eksemplar dalam koleksi</div>
    </article>

    <article class="kpi">
        <div class="kpi__head">
            <span class="kpi__label">C1 Frekuensi Peminjaman</span>
        </div>
        <div class="kpi__value">{{ number_format($ringkasan['total_peminjaman'], 0, ',', '.') }} <small>eksemplar</small></div>
        <div class="kpi__meta">Akumulasi seluruh judul pada periode ini</div>
    </article>

    <article class="kpi">
        <div class="kpi__head">
            <span class="kpi__label">C2 Antrean Reservasi</span>
        </div>
        <div class="kpi__value">{{ number_format($ringkasan['total_reservasi'], 0, ',', '.') }} <small>reservasi</small></div>
        <div class="kpi__meta">{{ number_format($ringkasan['total_kerusakan'], 0, ',', '.') }} eksemplar rusak/hilang (C4)</div>
    </article>

    <article class="kpi">
        <div class="kpi__head">
            <span class="kpi__label">Skor SAW Tertinggi</span>
        </div>
        <div class="kpi__value">{{ number_format((float) ($rows[0]['skor'] ?? 0), 3, ',', '.') }} <small>dari 1,000</small></div>
        <div class="kpi__meta">{{ $rows[0]['judul_buku'] ?? 'Belum ada data' }}</div>
    </article>
</section>

<section class="panel">
    <div class="panel__head">
        <div>
            <h2>Parameter Perhitungan</h2>
            <p>Bobot dan metode yang dipakai saat hasil ini dihitung.</p>
        </div>
        <span class="tag tag--info">{{ $periodeLabel }}</span>
    </div>

    <div class="crud-panel__body">
        <div class="spk-meta-grid">
            <div class="spk-meta-item">
                <span>Periode</span>
                <strong>{{ $mulai }} s.d. {{ $selesai }}</strong>
            </div>
            <div class="spk-meta-item">
                <span>Waktu Hitung</span>
                <strong>{{ $dihitungPada }}</strong>
            </div>
            <div class="spk-meta-item">
                <span>Dihitung Oleh</span>
                <strong>{{ $dihitungOleh }}</strong>
            </div>
            <div class="spk-meta-item">
                <span>Nilai Cost Terendah</span>
                <strong>{{ $minCost !== null ? 'Rp '.number_format((float) $minCost, 0, ',', '.') : 'Tidak tersedia' }}</strong>
            </div>
        </div>

        <div class="spk-weight-list" style="margin-top:14px;">
            @foreach ($criteria as $key => $criterion)
                <span class="tag {{ $criterion['jenis'] === 'Cost' ? 'tag--warn' : 'tag--info' }}">
                    {{ $criterion['kode'] }} {{ $criterion['nama'] }}: {{ number_format((float) $bobotPersen[$key], 2, ',', '.') }}%
                </span>
            @endforeach
        </div>
    </div>
</section>

@php
    $chartRows = array_slice($rows, 0, 10);
    $top3 = array_slice($rows, 0, 3);
@endphp

<div class="bi-grid-2" style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:20px;margin-bottom:20px;">
    <section class="panel">
        <div class="panel__head">
            <div>
                <h2>Grafik Batang Skor SAW (Top 10)</h2>
                <p>Perbandingan skor prioritas pengadaan antar judul buku.</p>
            </div>
        </div>
        <div class="panel__body"><div style="height:340px;"><canvas id="chartSawBar"></canvas></div></div>
    </section>

    <section class="panel">
        <div class="panel__head">
            <div>
                <h2>Grafik Lingkaran Porsi Skor (Top 10)</h2>
                <p>Proporsi kontribusi skor SAW dari 10 judul teratas.</p>
            </div>
        </div>
        <div class="panel__body"><div style="height:340px;"><canvas id="chartSawPie"></canvas></div></div>
    </section>
</div>

<section class="panel" style="margin-bottom:20px;">
    <div class="panel__head">
        <div>
            <h2>Ringkasan Peringkat Teratas</h2>
            <p>Tiga rekomendasi pengadaan paling prioritas berdasarkan hasil SAW.</p>
        </div>
    </div>
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>Peringkat</th><th>Buku</th><th>Skor SAW</th><th>Rekomendasi</th></tr></thead>
            <tbody>
                @forelse ($top3 as $row)
                    <tr>
                        <td><span class="tag tag--ok">#{{ $row['peringkat'] }}</span></td>
                        <td>
                            <div class="spk-books">
                                <strong>{{ $row['judul_buku'] }}</strong>
                                <span>{{ $row['id_buku'] }} &bull; {{ $row['kategori'] }}</span>
                            </div>
                        </td>
                        <td><span class="spk-score">{{ number_format((float) $row['skor'], 3, ',', '.') }}</span></td>
                        <td><div class="spk-rekom">{{ $row['rekomendasi'] }}</div></td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="empty-state">Belum ada hasil peringkat.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

<section class="panel">
    <div class="panel__head">
        <div>
            <h2>Ranking Prioritas Pengadaan (Detail)</h2>
            <p>Diurutkan dari skor SAW tertinggi. Detail nilai C1-C5 ditampilkan untuk transparansi perhitungan.</p>
        </div>
        <span class="tag tag--ok">{{ count($rows) }} baris</span>
    </div>

    <div class="table-wrap">
        <table class="data-table data-table--wide">
            <thead>
                <tr>
                    <th>Rank</th>
                    <th>Buku</th>
                    <th>C1</th>
                    <th>C2</th>
                    <th>C3</th>
                    <th>C4</th>
                    <th>C5 (Rp)</th>
                    <th>Skor SAW</th>
                    <th>Rekomendasi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($rows as $row)
                    <tr>
                        <td>
                            <span class="tag {{ $row['peringkat'] <= 3 ? 'tag--ok' : 'tag--info' }}">#{{ $row['peringkat'] }}</span>
                        </td>
                        <td>
                            <div class="spk-books">
                                <strong>{{ $row['judul_buku'] }}</strong>
                                <span>{{ $row['id_buku'] }} &bull; {{ $row['kategori'] }} &bull; {{ $row['penerbit'] }}</span>
                            </div>
                        </td>
                        <td>{{ number_format((int) $row['c1'], 0, ',', '.') }}</td>
                        <td>{{ number_format((int) $row['c2'], 0, ',', '.') }}</td>
                        <td>{{ number_format((float) $row['c3'], 3, ',', '.') }}</td>
                        <td>{{ number_format((int) $row['c4'], 0, ',', '.') }}</td>
                        <td>
                            @if ($row['c5'] !== null)
                                <strong>{{ number_format((float) $row['c5'], 0, ',', '.') }}</strong>
                                @if ($row['harga_estimasi'])
                                    <span class="tag tag--warn">estimasi</span>
                                @endif
                            @else
                                <span class="tag tag--warn">belum ada</span>
                            @endif
                        </td>
                        <td><span class="spk-score">{{ number_format((float) $row['skor'], 3, ',', '.') }}</span></td>
                        <td><div class="spk-rekom">{{ $row['rekomendasi'] }}</div></td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9">
                            <div class="crud-empty">
                                <strong>Belum ada buku yang dapat dinilai</strong>
                                <span>Tambahkan data buku terlebih dahulu melalui menu Data Buku.</span>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

<section class="panel spk-details">
    <details>
        <summary>Lihat matriks normalisasi dan nilai maksimum/minimum</summary>

        <div class="table-wrap">
            <table class="data-table data-table--wide">
                <thead>
                    <tr>
                        <th>Rank</th>
                        <th>Buku</th>
                        <th>C1</th>
                        <th>C2</th>
                        <th>C3</th>
                        <th>C4</th>
                        <th>C5</th>
                        <th>Skor</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rows as $row)
                        <tr>
                            <td>#{{ $row['peringkat'] }}</td>
                            <td>{{ $row['judul_buku'] }}</td>
                            <td>{{ number_format((float) $row['r1'], 4, ',', '.') }}</td>
                            <td>{{ number_format((float) $row['r2'], 4, ',', '.') }}</td>
                            <td>{{ number_format((float) $row['r3'], 4, ',', '.') }}</td>
                            <td>{{ number_format((float) $row['r4'], 4, ',', '.') }}</td>
                            <td>{{ number_format((float) $row['r5'], 4, ',', '.') }}</td>
                            <td>{{ number_format((float) $row['skor'], 4, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="crud-panel__body" style="padding-top:0;">
            <p class="crud-hint" style="margin:0;">
                Nilai maksimum benefit: C1 {{ number_format((float) $maxBenefit['c1'], 4, ',', '.') }},
                C2 {{ number_format((float) $maxBenefit['c2'], 4, ',', '.') }},
                C3 {{ number_format((float) $maxBenefit['c3'], 4, ',', '.') }},
                C4 {{ number_format((float) $maxBenefit['c4'], 4, ',', '.') }}.
                Nilai minimum cost C5: {{ $minCost !== null ? 'Rp '.number_format((float) $minCost, 0, ',', '.') : 'tidak tersedia' }}.
                @if ($semuaCostNol)
                    Seluruh harga bernilai nol, sehingga semua nilai normalisasi C5 = 1.
                @endif
            </p>
        </div>
    </details>
</section>
@push('scripts')
<script src="/js/chart.umd.min.js"></script>
<script>
(function () {
    const rows = @json(array_slice($rows, 0, 10));
    if (!rows.length || typeof window.Chart === 'undefined') return;
    Chart.defaults.font.family = "'Poppins', 'Nunito', 'Inter', sans-serif";
    Chart.defaults.color = '#55665D';
    const labels = rows.map(r => (r.judul_buku || '').length > 28 ? (r.judul_buku || '').slice(0, 28) + '?' : (r.judul_buku || ''));
    const values = rows.map(r => Number(r.skor || 0));
    const colors = ['#2F5D46','#4E7F67','#E07B39','#3E6EC4','#6B8F7D','#D4A853','#8FB39E','#C96A2B','#7DA6D8','#A8C5B5'];

    const bar = document.getElementById('chartSawBar');
    if (bar) {
        new Chart(bar, {
            type: 'bar',
            data: { labels, datasets: [{ label: 'Skor SAW', data: values, backgroundColor: labels.map((_,i)=>colors[i%colors.length]), borderRadius: 8, maxBarThickness: 48 }] },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, max: 1, ticks: { stepSize: 0.2 } }, x: { grid: { display: false } } } }
        });
    }

    const pie = document.getElementById('chartSawPie');
    if (pie) {
        new Chart(pie, {
            type: 'doughnut',
            data: { labels, datasets: [{ data: values, backgroundColor: labels.map((_,i)=>colors[i%colors.length]), borderColor: '#FFFFFF', borderWidth: 2, hoverOffset: 6 }] },
            options: { responsive: true, maintainAspectRatio: false, cutout: '58%', plugins: { legend: { position: 'bottom', labels: { boxWidth: 12, usePointStyle: true } } } }
        });
    }
})();
</script>
@endpush
@endsection