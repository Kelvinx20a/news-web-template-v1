<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan {{ $type === 'articles' ? 'Artikel' : 'Pengguna' }}</title>
    <style>
        @page { size: A4 landscape; margin: 10mm 12mm; }
        * { box-sizing: border-box; }
        body {
            color: #1f2937;
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 9px;
            line-height: 1.35;
            margin: 0;
        }
        .report-head {
            border-bottom: 2px solid #111827;
            display: flex;
            justify-content: space-between;
            padding-bottom: 8px;
        }
        .report-head h1 {
            font-size: 17px;
            margin: 0 0 3px;
        }
        .report-head p,
        .report-head strong {
            color: #4b5563;
            font-size: 9px;
            margin: 0;
        }
        .report-head strong {
            font-size: 12px;
        }
        .report-summary {
            margin: 10px 0 12px;
        }
        .report-summary span {
            background: #f3f4f6;
            border: 1px solid #e5e7eb;
            border-radius: 3px;
            display: inline-block;
            font-size: 8px;
            margin: 0 4px 4px 0;
            padding: 4px 7px;
        }
        .report-note {
            background: #fff7ed;
            border: 1px solid #fed7aa;
            border-radius: 3px;
            color: #9a3412;
            margin-bottom: 10px;
            padding: 5px 8px;
        }
        table {
            border-collapse: collapse;
            table-layout: fixed;
            width: 100%;
        }
        thead { display: table-header-group; }
        tr { page-break-inside: avoid; }
        th {
            background: #f3f4f6;
            border: 1px solid #d1d5db;
            color: #374151;
            font-size: 8px;
            padding: 5px 6px;
            text-align: left;
            text-transform: uppercase;
        }
        td {
            border: 1px solid #e5e7eb;
            overflow-wrap: anywhere;
            padding: 5px 6px;
            vertical-align: top;
        }
        tbody tr:nth-child(even) td { background: #fafafa; }
        .empty { text-align: center; }
    </style>
</head>
<body>
    <div class="report-head">
        <div>
            <h1>Laporan {{ $type === 'articles' ? 'Artikel' : 'Pengguna' }}</h1>
            <p>KRONIKA &middot; Panel Redaksi &middot; Periode {{ $dateFrom ?? 'semua' }} s.d. {{ $dateTo ?? 'semua' }}</p>
            <p>Dicetak {{ $generatedAt }}</p>
        </div>
        <strong>Total: {{ $total }}</strong>
    </div>

    <div class="report-summary">
        @foreach($summary as $label => $value)
            <span>{{ ucfirst(str_replace('_', ' ', $label)) }}: <b>{{ $value }}</b></span>
        @endforeach
    </div>

    @if($truncated)
        <p class="report-note">Menampilkan {{ number_format($shown) }} dari {{ number_format($total) }} baris. Gunakan Ekspor CSV untuk data lengkap.</p>
    @endif

    <table>
        <colgroup>
            @foreach($columns as $column)
                @php
                    $width = $type === 'articles'
                        ? [11, 30, 11, 12, 12, 9, 11, 4][$loop->index] ?? 12
                        : [11, 14, 18, 10, 10, 13, 8, 8, 8][$loop->index] ?? 11;
                @endphp
                <col style="width: {{ $width }}%">
            @endforeach
        </colgroup>
        <thead>
            <tr>
                @foreach($columns as $column)
                    <th>{{ $column }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $row)
                <tr>
                    @foreach($row as $cell)
                        <td>{{ $cell }}</td>
                    @endforeach
                </tr>
            @empty
                <tr>
                    <td class="empty" colspan="{{ count($columns) }}">Tidak ada data pada filter ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
