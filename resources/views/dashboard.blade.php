@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    <div class="flex flex-wrap items-baseline justify-between gap-2">
        <h1 class="text-xl font-semibold">Dashboard Monitoring</h1>
        <span class="text-sm text-slate-500">{{ now()->translatedFormat('l, d F Y') }}</span>
    </div>

    <div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        @php
            $cards = [
                ['Tugas hari ini', $todayItems->count(), 'text-slate-900'],
                ['Belum selesai', $todayItems->reject->isComplete()->count(), 'text-rose-600'],
                ['Lewat deadline', $overdue->count(), 'text-rose-700'],
                ['On-time bulan ini', $onTime.'%', 'text-emerald-600'],
            ];
        @endphp
        @foreach ($cards as [$label, $value, $color])
            <div class="rounded-xl border border-slate-200 bg-white p-4">
                <div class="text-xs uppercase tracking-wide text-slate-500">{{ $label }}</div>
                <div class="mt-1 text-2xl font-semibold {{ $color }}">{{ $value }}</div>
            </div>
        @endforeach
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        <section class="lg:col-span-2 rounded-xl border border-slate-200 bg-white">
            <header class="flex items-center justify-between border-b border-slate-200 px-4 py-3">
                <h2 class="text-sm font-semibold">Jadwal hari ini</h2>
                <span class="text-xs text-slate-500">{{ $todayItems->filter->isComplete()->count() }}/{{ $todayItems->count() }} selesai</span>
            </header>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-3 py-2">Tanggal</th>
                            <th class="px-3 py-2">Tema / Judul</th>
                            <th class="px-3 py-2">Posisi</th>
                            <th class="px-3 py-2">Status</th>
                            <th class="px-3 py-2">PIC</th>
                            <th class="px-3 py-2 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($todayItems as $item)
                            @include('partials.row', ['item' => $item])
                        @empty
                            <tr><td colspan="6" class="px-3 py-6 text-center text-slate-400">Tidak ada tugas hari ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="rounded-xl border border-slate-200 bg-white">
            <header class="border-b border-slate-200 px-4 py-3">
                <h2 class="text-sm font-semibold">Beban tugas minggu ini</h2>
            </header>
            <ul class="divide-y divide-slate-100">
                @forelse ($weekSummary as $pic => $row)
                    <li class="px-4 py-3">
                        <div class="flex items-center justify-between text-sm">
                            <span class="font-medium">{{ $pic }}</span>
                            <span class="text-xs text-slate-500">{{ $row['done'] }}/{{ $row['total'] }} · {{ $row['percent'] }}%</span>
                        </div>
                        <div class="mt-2 h-2 overflow-hidden rounded-full bg-slate-100">
                            <div class="h-full rounded-full {{ $row['percent'] === 100 ? 'bg-emerald-500' : ($row['overdue'] > 0 ? 'bg-rose-500' : 'bg-amber-400') }}"
                                 style="width: {{ $row['percent'] }}%"></div>
                        </div>
                        @if ($row['overdue'] > 0)
                            <div class="mt-1 text-xs text-rose-600">{{ $row['overdue'] }} lewat deadline</div>
                        @endif
                    </li>
                @empty
                    <li class="px-4 py-6 text-center text-sm text-slate-400">Belum ada jadwal minggu ini.</li>
                @endforelse
            </ul>
        </section>
    </div>

    <section class="mt-6 rounded-xl border border-slate-200 bg-white">
        <header class="border-b border-slate-200 px-4 py-3">
            <h2 class="text-sm font-semibold">Leaderboard performa PIC — {{ now()->translatedFormat('F Y') }}</h2>
        </header>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-4 py-2">PIC</th>
                        <th class="px-4 py-2">Artikel</th>
                        <th class="px-4 py-2">Iklan</th>
                        <th class="px-4 py-2">Video</th>
                        <th class="px-4 py-2">Total selesai</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($perPic as $pic => $types)
                        @php
                            $totalDone = array_sum(array_column($types, 'done'));
                            $totalAll = array_sum(array_column($types, 'total'));
                        @endphp
                        <tr>
                            <td class="px-4 py-2 font-medium">{{ $pic }}</td>
                            @foreach (['Artikel', 'Iklan', 'Video'] as $label)
                                @php $cell = $types[$label] ?? null; @endphp
                                <td class="px-4 py-2 text-slate-600">
                                    {{ $cell ? $cell['done'].'/'.$cell['total'] : '—' }}
                                </td>
                            @endforeach
                            <td class="px-4 py-2">
                                <span class="font-semibold">{{ $totalDone }}/{{ $totalAll }}</span>
                                <span class="text-xs text-slate-500">({{ $totalAll ? round($totalDone / $totalAll * 100) : 0 }}%)</span>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-6 text-center text-slate-400">Belum ada data bulan ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection