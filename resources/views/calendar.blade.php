@extends('layouts.app')

@section('title', 'Kalender Konten')

@section('content')
    @php
        $prev = $month->copy()->subMonth()->format('Y-m');
        $next = $month->copy()->addMonth()->format('Y-m');
    @endphp

    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-xl font-semibold">Kalender — {{ $month->translatedFormat('F Y') }}</h1>
        <div class="flex items-center gap-2 text-sm">
            <a href="{{ route('calendar', ['bulan' => $prev]) }}" class="rounded border border-slate-300 px-2 py-1 hover:bg-white">‹ Sebelumnya</a>
            <a href="{{ route('calendar') }}" class="rounded border border-slate-300 px-2 py-1 hover:bg-white">Bulan ini</a>
            <a href="{{ route('calendar', ['bulan' => $next]) }}" class="rounded border border-slate-300 px-2 py-1 hover:bg-white">Berikutnya ›</a>
        </div>
    </div>

    <div class="mt-3 flex flex-wrap gap-4 text-xs text-slate-600">
        <span class="flex items-center gap-1"><span class="h-3 w-3 rounded bg-emerald-400"></span> SUDAH</span>
        <span class="flex items-center gap-1"><span class="h-3 w-3 rounded bg-amber-300"></span> PROSES / mendekati deadline</span>
        <span class="flex items-center gap-1"><span class="h-3 w-3 rounded bg-rose-400"></span> BELUM BUAT / lewat deadline</span>
        <span class="text-slate-400">Jam 12:00 iklan &amp; story · Jam 18:00 artikel · Video sesuai jadwal upload</span>
    </div>

    <div class="mt-4 overflow-hidden rounded-xl border border-slate-200 bg-white">
        <div class="grid grid-cols-7 border-b border-slate-200 bg-slate-50 text-center text-xs font-medium uppercase tracking-wide text-slate-500">
            @foreach (['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $day)
                <div class="py-2">{{ $day }}</div>
            @endforeach
        </div>

        <div class="grid grid-cols-7">
            @for ($date = $from->copy(); $date->lte($to); $date->addDay())
                @php
                    $key = $date->toDateString();
                    $entries = $map[$key] ?? [];
                    $inMonth = $date->month === $month->month;
                    $isToday = $date->isToday();
                @endphp
                <div class="min-h-28 border-b border-r border-slate-100 p-1.5 {{ $inMonth ? '' : 'bg-slate-50/60' }}">
                    <div class="mb-1 flex items-center justify-between">
                        <span class="text-xs {{ $isToday ? 'rounded bg-slate-900 px-1.5 py-0.5 font-semibold text-white' : ($inMonth ? 'text-slate-600' : 'text-slate-400') }}">
                            {{ $date->day }}
                        </span>
                        @if ($entries)
                            <span class="text-[10px] text-slate-400">{{ count($entries) }}</span>
                        @endif
                    </div>

                    <div class="space-y-1">
                        @foreach (array_slice($entries, 0, 3) as $entry)
                            @php
                                $color = match ($entry['alert']) {
                                    'done' => 'bg-emerald-100 text-emerald-800 hover:bg-emerald-200',
                                    'overdue' => 'bg-rose-100 text-rose-800 hover:bg-rose-200',
                                    'soon' => 'bg-amber-100 text-amber-900 hover:bg-amber-200',
                                    default => 'bg-slate-100 text-slate-700 hover:bg-slate-200',
                                };
                            @endphp
                            <a href="{{ route('schedule.index', [$entry['type']->value, 'periode' => 'hari', 'tanggal' => $key]) }}"
                               class="block truncate rounded px-1.5 py-0.5 text-[10px] {{ $color }}"
                               title="{{ $entry['time'] }} · {{ $entry['type']->shortLabel() }} · {{ $entry['label'] }} · {{ $entry['pic'] ?? 'tanpa PIC' }}">
                                {{ $entry['time'] }} {{ $entry['type']->shortLabel() }}
                            </a>
                        @endforeach
                        @if (count($entries) > 3)
                            <details>
                                <summary class="cursor-pointer text-[10px] text-slate-500">+{{ count($entries) - 3 }} lagi</summary>
                                <div class="mt-1 space-y-1">
                                    @foreach (array_slice($entries, 3) as $entry)
                                        <a href="{{ route('schedule.index', [$entry['type']->value, 'periode' => 'hari', 'tanggal' => $key]) }}"
                                           class="block truncate rounded bg-slate-100 px-1.5 py-0.5 text-[10px] text-slate-700">
                                            {{ $entry['time'] }} {{ $entry['type']->shortLabel() }} · {{ $entry['pic'] ?? '-' }}
                                        </a>
                                    @endforeach
                                </div>
                            </details>
                        @endif
                    </div>
                </div>
            @endfor
        </div>
    </div>
@endsection