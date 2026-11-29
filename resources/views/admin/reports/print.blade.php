@extends('layouts.admin')

@section('content')
<style>
    @media print {
        .admin-sidebar,
        .admin-topbar,
        .print-actions {
            display: none !important;
        }
        .admin-main,
        .admin-main.is-expanded {
            margin-left: 0 !important;
        }
        body {
            background: #fff !important;
        }
        .print-sheet {
            border: 0 !important;
            box-shadow: none !important;
        }
        @page {
            size: A4 landscape;
            margin: 12mm;
        }
    }
</style>
<div class="mx-auto max-w-7xl space-y-5 p-6 lg:p-8">
    <div class="print-actions flex flex-wrap items-center justify-between gap-3">
        <div>
            <p class="text-xs font-bold uppercase tracking-[.18em] text-accent">LAPORAN REDAKSI</p>
            <h1 class="mt-2 font-serif text-3xl font-bold text-ink">Cetak Laporan</h1>
        </div>
        <div class="flex gap-2">
            <a class="admin-btn admin-btn-ghost" href="{{ route('admin.reports.index', request()->query()) }}">Kembali</a>
            <button class="admin-btn admin-btn-dark" type="button" onclick="window.print()">Cetak / Simpan PDF</button>
        </div>
    </div>

    <section class="print-sheet rounded-xl border border-line bg-paper p-6 shadow-sm">
        <div class="flex flex-col justify-between gap-3 border-b border-line pb-4 sm:flex-row sm:items-end">
            <div>
                <h2 class="font-serif text-2xl font-bold text-ink">Laporan {{ $type === 'articles' ? 'Artikel' : 'Pengguna' }}</h2>
                <p class="mt-1 text-sm text-ink-soft">
                    Periode {{ $date_from ?? 'semua' }} s.d. {{ $date_to ?? 'semua' }}
                    &middot; Dicetak {{ now()->translatedFormat('d F Y H:i') }} WIB
                </p>
            </div>
            <strong class="text-sm text-ink">Total: {{ $summary['total'] }}</strong>
        </div>

        <div class="mt-4 flex flex-wrap gap-2">
            @foreach($summary as $label => $value)
                <span class="admin-badge">{{ ucfirst(str_replace('_', ' ', $label)) }}: <b>{{ $value }}</b></span>
            @endforeach
        </div>

        <div class="mt-5 overflow-x-auto">
            <table class="w-full border-collapse text-left text-sm">
                <thead>
                    <tr>
                        @foreach($columns as $column)
                            <th class="border border-line bg-paper-alt px-3 py-2 text-xs font-bold uppercase tracking-wide text-ink-soft">{{ $column }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @forelse($rows as $row)
                        <tr>
                            @foreach($row as $cell)
                                <td class="border border-line px-3 py-2 align-top text-ink-soft">{{ $cell }}</td>
                            @endforeach
                        </tr>
                    @empty
                        <tr>
                            <td class="border border-line px-3 py-4 text-center text-ink-soft" colspan="{{ count($columns) }}">Tidak ada data pada filter ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
