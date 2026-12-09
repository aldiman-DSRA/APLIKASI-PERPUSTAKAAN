<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $title }} — SiPustaka</title>
    <style>
        body { font-family: system-ui, -apple-system, sans-serif; color: #111827; margin: 28px; font-size: 12px; }
        .head { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 2px solid #0f6e5c; padding-bottom: 12px; margin-bottom: 16px; }
        .head h1 { margin: 0 0 4px; font-size: 18px; color: #0f6e5c; }
        .meta { color: #4b5563; font-size: 11px; }
        .actions { display: flex; gap: 8px; }
        .btn { padding: 8px 14px; border-radius: 8px; border: 1px solid #d1d5db; background: #0f6e5c; color: #fff; font-weight: 600; cursor: pointer; text-decoration: none; font-size: 12px; }
        .btn--ghost { background: #fff; color: #111827; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #e5e7eb; padding: 7px 9px; text-align: left; }
        th { background: #f3f4f6; font-weight: 700; font-size: 11px; }
        tr:nth-child(even) td { background: #fafafa; }
        @media print { .actions { display: none; } body { margin: 0; } }
    </style>
</head>
<body>
    <div class="head">
        <div>
            <h1>{{ $title }}</h1>
            <div class="meta">SiPustaka &bull; Periode: {{ $periodeLabel }} &bull; Dicetak: {{ $generatedAt }} oleh {{ $generatedBy }}</div>
        </div>
        <div class="actions">
            <button type="button" class="btn" onclick="window.print()">Cetak / Simpan PDF</button>
            <a class="btn btn--ghost" href="{{ route(request()->routeIs('kepala.*') ? 'kepala.laporan' : 'admin.laporan') }}">Kembali</a>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                @foreach ($headers as $header)
                    <th>{{ $header }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $row)
                <tr>
                    @foreach ($row as $cell)
                        <td>{{ $cell }}</td>
                    @endforeach
                </tr>
            @empty
                <tr>
                    <td colspan="{{ count($headers) }}" style="text-align:center;color:#6b7280;padding:18px;">Tidak ada data pada periode ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
