@extends('admin.layouts.app')

@section('title', 'SPK Pengadaan Buku')
@section('breadcrumb', 'SPK Pengadaan')

@push('styles')
<link rel="stylesheet" href="{{ '/css/sipustaka-crud.css' }}?v=1">
<style>
    .spk-form {
        max-width: 1100px;
    }

    .spk-weight-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 14px;
    }

    .spk-weight {
        padding: 13px 14px;
        border: 1px solid var(--color-border);
        border-radius: 12px;
        background: color-mix(in srgb, var(--color-background) 45%, var(--color-surface));
    }

    .spk-weight__head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        margin-bottom: 8px;
    }

    .spk-weight__head strong {
        font-size: 10.5px;
    }

    .spk-total {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        margin-top: 14px;
        padding: 11px 14px;
        border: 1px dashed var(--color-border);
        border-radius: 11px;
        font-size: 11px;
        font-weight: 600;
    }

    .spk-total strong {
        font-size: 14px;
    }

    .spk-note {
        margin-top: 12px;
        color: var(--color-text-muted);
        font-size: 10px;
        line-height: 1.6;
    }

    .spk-inline-fields {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 15px;
    }

    @media (max-width: 760px) {
        .spk-weight-grid,
        .spk-inline-fields {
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
        <h1>SPK Prioritas Pengadaan Buku</h1>
        <p class="page-sub">
            Metode Simple Additive Weighting (SAW) dengan 5 kriteria:
            frekuensi peminjaman, antrean reservasi, tekanan stok, kerusakan/kehilangan, dan harga satuan.
            <span class="status-inline"><span class="dot"></span>Bobot default 35 / 20 / 15 / 10 / 20</span>
        </p>
    </div>
    <div class="page-actions">
        <a class="btn btn--secondary" href="{{ route($area . '.spk.pengadaan.hasil') }}">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M3 3v18h18"/><path d="m7 15 4-4 3 3 5-6"/>
            </svg>
            Lihat Hasil Terakhir
        </a>
    </div>
</section>

@if (session('error'))
    <div class="crud-flash crud-flash--error" role="alert">{{ session('error') }}</div>
@endif

<section class="kpi-grid" aria-label="Ringkasan data SPK">
    <article class="kpi">
        <div class="kpi__head">
            <span class="kpi__label">Judul Buku Dinilai</span>
        </div>
        <div class="kpi__value">{{ number_format($ringkasan['total_buku'], 0, ',', '.') }} <small>judul</small></div>
        <div class="kpi__meta">{{ number_format($ringkasan['total_eksemplar'], 0, ',', '.') }} eksemplar &bull; {{ number_format($ringkasan['total_tersedia'], 0, ',', '.') }} tersedia</div>
    </article>

    <article class="kpi">
        <div class="kpi__head">
            <span class="kpi__label">Harga Satuan Terdata</span>
        </div>
        <div class="kpi__value">{{ number_format($ringkasan['buku_berharga'], 0, ',', '.') }} <small>judul</small></div>
        <div class="kpi__meta">{{ $ringkasan['buku_estimasi'] }} estimasi median &bull; {{ $ringkasan['buku_tanpa_harga'] }} belum ada harga</div>
    </article>

    <article class="kpi">
        <div class="kpi__head">
            <span class="kpi__label">Frekuensi Peminjaman</span>
        </div>
        <div class="kpi__value">{{ number_format($ringkasan['total_peminjaman'], 0, ',', '.') }} <small>eksemplar</small></div>
        <div class="kpi__meta">Periode {{ $periodeDefault }} bulan terakhir</div>
    </article>

    <article class="kpi">
        <div class="kpi__head">
            <span class="kpi__label">Antrean &amp; Kerusakan</span>
        </div>
        <div class="kpi__value">{{ number_format($ringkasan['total_reservasi'], 0, ',', '.') }} <small>reservasi</small></div>
        <div class="kpi__meta">{{ number_format($ringkasan['total_kerusakan'], 0, ',', '.') }} eksemplar rusak/hilang</div>
    </article>
</section>

<form method="POST" action="{{ route($area . '.spk.pengadaan.hitung') }}" class="crud-form spk-form">
    @csrf

    @if ($errors->any())
        <div class="crud-flash crud-flash--error" role="alert">
            <strong>Perhitungan belum dapat dijalankan.</strong>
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
                <h2>1. Periode Perhitungan</h2>
                <p>C1 dan C4 dihitung dari transaksi pada rentang tanggal ini. C2 dan C3 memakai kondisi data saat tombol Hitung ditekan.</p>
            </div>
        </div>

        <div class="crud-panel__body">
            <div class="crud-grid">
                <label class="crud-field">
                    <span>Rentang Periode <em>*</em></span>
                    <select class="crud-input @error('periode') is-invalid @enderror" name="periode" id="spk-periode" required>
                        @foreach ([6 => '6 bulan terakhir', 12 => '12 bulan terakhir', 24 => '24 bulan terakhir', 'custom' => 'Rentang tanggal kustom'] as $value => $label)
                            <option value="{{ $value }}" @selected((string) old('periode', $periodeDefault) === (string) $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('periode')<small class="crud-error">{{ $message }}</small>@enderror
                </label>

                <div class="spk-inline-fields" id="spk-periode-custom" hidden>
                    <label class="crud-field">
                        <span>Tanggal Mulai <em>*</em></span>
                        <input class="crud-input @error('mulai') is-invalid @enderror" type="date" name="mulai" value="{{ old('mulai', $mulaiDefault) }}">
                        @error('mulai')<small class="crud-error">{{ $message }}</small>@enderror
                    </label>

                    <label class="crud-field">
                        <span>Tanggal Selesai <em>*</em></span>
                        <input class="crud-input @error('selesai') is-invalid @enderror" type="date" name="selesai" value="{{ old('selesai', $selesaiDefault) }}">
                        @error('selesai')<small class="crud-error">{{ $message }}</small>@enderror
                    </label>
                </div>
            </div>
        </div>
    </section>

    <section class="panel crud-panel">
        <div class="panel__head">
            <div>
                <h2>2. Bobot Kriteria</h2>
                <p>Total bobot wajib tepat 100%. Nilai default mengikuti hasil finalisasi rancangan SPK.</p>
            </div>
        </div>

        <div class="crud-panel__body">
            <div class="spk-weight-grid">
                @foreach ($criteria as $key => $criterion)
                    <div class="spk-weight">
                        <div class="spk-weight__head">
                            <strong>{{ $criterion['kode'] }} &middot; {{ $criterion['nama'] }}</strong>
                            <span class="tag {{ $criterion['jenis'] === 'Cost' ? 'tag--warn' : 'tag--info' }}">{{ $criterion['jenis'] }}</span>
                        </div>
                        <label class="crud-field">
                            <span>Bobot (%) <em>*</em></span>
                            <input
                                class="crud-input @error('bobot_'.$key) is-invalid @enderror"
                                type="number"
                                name="bobot_{{ $key }}"
                                value="{{ old('bobot_'.$key, $bobotDefault[$key]) }}"
                                min="0"
                                max="100"
                                step="0.01"
                                data-weight
                                required
                            >
                            @error('bobot_'.$key)<small class="crud-error">{{ $message }}</small>@enderror
                        </label>
                        <p class="spk-note">{{ $criterion['keterangan'] }}</p>
                    </div>
                @endforeach
            </div>

            @error('bobot')
                <div class="crud-flash crud-flash--error" role="alert" style="margin-top:14px;margin-bottom:0;">{{ $message }}</div>
            @enderror

            <div class="spk-total">
                <span>Total bobot saat ini</span>
                <strong id="spk-bobot-total">{{ number_format(array_sum($bobotDefault), 2, ',', '.') }}%</strong>
            </div>
        </div>
    </section>

    <section class="panel crud-panel">
        <div class="panel__head">
            <div>
                <h2>3. Metode Normalisasi</h2>
                <p>Benefit: x / max(x). Cost: min(x) / x. Skor akhir: jumlah bobot &times; nilai normalisasi.</p>
            </div>
            <span class="tag tag--ok">SAW</span>
        </div>

        <div class="crud-panel__body">
            <p class="spk-note" style="margin-top:0;">
                Harga yang kosong akan diisi median harga kategori yang sama dan ditandai sebagai estimasi.
                Jika kategori juga tidak memiliki data harga, nilai cost buku tersebut menjadi 0 agar tidak otomatis menang.
                Buku dengan harga Rp 0 atau seluruh harga nol ditangani tanpa pembagian dengan nol.
            </p>
        </div>

        <div class="crud-form__actions">
            <a class="btn btn--secondary" href="{{ route($area . '.spk.pengadaan.index') }}">Reset</a>
            <button class="btn btn--primary" type="submit">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <rect x="4" y="2" width="16" height="20" rx="2"/><path d="M8 6h8"/><path d="M8 10h.01"/><path d="M12 10h.01"/><path d="M16 10h.01"/><path d="M8 14h.01"/><path d="M12 14h.01"/><path d="M16 14h.01"/><path d="M8 18h.01"/><path d="M12 18h.01"/><path d="M16 18h.01"/>
                </svg>
                Hitung SAW
            </button>
        </div>
    </section>
</form>

@push('scripts')
<script>
    (function () {
        var periode = document.getElementById('spk-periode');
        var custom = document.getElementById('spk-periode-custom');
        var inputs = document.querySelectorAll('[data-weight]');
        var totalEl = document.getElementById('spk-bobot-total');

        function toggleCustom() {
            if (!periode || !custom) {
                return;
            }
            custom.hidden = periode.value !== 'custom';
        }

        function updateTotal() {
            if (!totalEl) {
                return;
            }

            var total = 0;
            inputs.forEach(function (input) {
                total += parseFloat(input.value || '0') || 0;
            });

            totalEl.textContent = total.toLocaleString('id-ID', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            }) + '%';
            totalEl.style.color = Math.abs(total - 100) < 0.01 ? 'var(--color-success)' : 'var(--color-danger)';
        }

        if (periode) {
            periode.addEventListener('change', toggleCustom);
            toggleCustom();
        }

        inputs.forEach(function (input) {
            input.addEventListener('input', updateTotal);
        });
        updateTotal();
    })();
</script>
@endpush
@endsection

