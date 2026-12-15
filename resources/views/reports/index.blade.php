@extends('layouts.app')

@section('title', 'Laporan')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-xl font-semibold">Laporan &amp; Rekap</h1>
        <div class="flex gap-2">
            <a href="{{ route('reports.export', request()->query()) }}"
               class="rounded-lg border border-slate-300 px-3 py-2 text-sm hover:bg-white">Export CSV / Excel</a>
            <button onclick="window.print()" class="rounded-lg bg-slate-900 px-3 py-2 text-sm text-white">Cetak / PDF</button>
        </div>
    </div>

    <form method="GET" class="mt-4 flex flex-wrap items-end gap-2 rounded-lg border border-slate-200 bg-white p-3 text-sm">
        <div>
            <label class="block text-xs text-slate-500">Bulan</label>
            <input type="month" name="bulan" value="{{ $month->format('Y-m') }}" class="rounded border-slate-300 text-sm">
        </div>
        <div>
            <label class="block text-xs text-slate-500">PIC</label>
            <input name="pic" value="{{ request('pic') }}" placeholder="Semua" class="rounded border-slate-300 text-sm">
        </div>
        <div>
            <label class="block text-xs text-slate-500">Jenis</label>
            <select name="jenis" class="rounded border-slate-300 text-sm">
                <option value="">Semua</option>
                @foreach (\App\Enums\ContentType::cases() as $type)
                    <option value="{{ $type->value }}" @selected(request('jenis') === $type->value)>{{ $type->shortLabel() }}</option>
                @endforeach
            </select>
        </div>
        <button class="rounded bg-slate-900 px-3 py-2 text-xs text-white">Tampilkan</button>
    </form>

    <div class="mt-4 grid gap-3 sm:grid-cols-4">
        @php
            $totals = array_sum(array_column($summary, 'total'));
            $done = array_sum(array_column($summary, 'done'));
        @endphp
        @foreach ([
            'Total konten' => $totals,
            'Selesai' => $done,
            'Belum selesai' => $totals - $done,
            'On-time' => $onTime.'%',
        ] as $label => $value)
            <div class="rounded-lg border border-slate-200 bg-white p-4">
                <div class="text-xs uppercase tracking-wide text-slate-500">{{ $label }}</div>
                <div class="mt-1 text-2xl font-semibold">{{ $value }}</div>
            </div>
        @endforeach
    </div>

    <div class="mt-4 grid gap-4 lg:grid-cols-2">
        <section class="rounded-xl border border-slate-200 bg-white p-4">
            <h2 class="text-sm font-semibold">Rekap per PIC</h2>
            <table class="mt-2 min-w-full text-sm">
                <thead class="text-left text-xs uppercase text-slate-500">
                    <tr><th class="py-1">PIC</th><th>Artikel</th><th>Iklan</th><th>Video</th></tr>
                </thead>
                <tbody>
                    @foreach ($perPic as $pic => $types)
                        <tr class="border-t border-slate-100">
                            <td class="py-1 font-medium">{{ $pic }}</td>
                            @foreach (['Artikel', 'Iklan', 'Video'] as $label)
                                <td>{{ isset($types[$label]) ? $types[$label]['done'].'/'.$types[$label]['total'] : '—' }}</td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </section>

        <section class="rounded-xl border border-slate-200 bg-white p-4">
            <h2 class="text-sm font-semibold">Konten tayang per jenis</h2>
            <table class="mt-2 min-w-full text-sm">
                <thead class="text-left text-xs uppercase text-slate-500">
                    <tr><th class="py-1">Jenis</th><th>Total</th><th>Selesai</th></tr>
                </thead>
                <tbody>
                    @foreach (['Artikel', 'Iklan', 'Video'] as $label)
                        <tr class="border-t border-slate-100">
                            <td class="py-1 font-medium">{{ $label }}</td>
                            <td>{{ $perType[$label] ?? 0 }}</td>
                            <td>{{ $donePerType[$label] ?? 0 }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </section>
    </div>

    <section class="mt-4 overflow-x-auto rounded-xl border border-slate-200 bg-white">
        <header class="border-b border-slate-200 px-4 py-2 text-sm font-semibold">Detail konten</header>
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-3 py-2">Tanggal</th>
                    <th class="px-3 py-2">Jenis</th>
                    <th class="px-3 py-2">Tema / Judul</th>
                    <th class="px-3 py-2">PIC</th>
                    <th class="px-3 py-2">Status</th>
                    <th class="px-3 py-2">Selesai</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($items as $item)
                    <tr class="{{ $item->isOverdue() ? 'bg-rose-50' : '' }}">
                        <td class="px-3 py-2 whitespace-nowrap">{{ $item->scheduled_date->format('d/m/Y') }}</td>
                        <td class="px-3 py-2">{{ $item->type->shortLabel() }}</td>
                        <td class="px-3 py-2">{{ $item->theme }} — {{ $item->title }}</td>
                        <td class="px-3 py-2">{{ $item->pic }}</td>
                        <td class="px-3 py-2">{{ $item->doneCount() }}/{{ $item->statusCount() }}</td>
                        <td class="px-3 py-2 whitespace-nowrap">{{ $item->completed_at?->format('d/m H:i') ?? '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </section>
@endsection