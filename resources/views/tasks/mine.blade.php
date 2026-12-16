@extends('layouts.app')

@section('title', 'Tugas Saya')

@section('content')
    <div class="flex flex-wrap items-baseline justify-between gap-2">
        <h1 class="text-xl font-semibold">Tugas Saya — {{ auth()->user()->name }}</h1>
        <div class="flex gap-3 text-sm text-slate-600">
            @php $all = array_sum(array_column($summary, 'total')); $done = array_sum(array_column($summary, 'done')); @endphp
            <span>{{ $done }}/{{ $all }} selesai</span>
            <span class="text-rose-600">{{ array_sum(array_column($summary, 'overdue')) }} lewat deadline</span>
        </div>
    </div>

    <div class="mt-4 space-y-4">
        @forelse ($groups as $date => $items)
            @php $day = \Illuminate\Support\Carbon::parse($date); @endphp
            <section class="overflow-hidden rounded-xl border border-slate-200 bg-white">
                <header class="flex items-center justify-between border-b border-slate-200 bg-slate-50 px-4 py-2">
                    <span class="text-sm font-medium">{{ $day->translatedFormat('l, d F Y') }}</span>
                    <span class="text-xs text-slate-500">
                        {{ $items->filter->isComplete()->count() }}/{{ $items->count() }} selesai
                        @if ($day->isToday())<span class="ml-2 rounded bg-slate-900 px-1.5 py-0.5 text-[10px] text-white">Hari ini</span>@endif
                    </span>
                </header>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($items as $item)
                                @include('partials.row', ['item' => $item])
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @empty
            <p class="rounded-xl border border-slate-200 bg-white px-4 py-8 text-center text-sm text-slate-400">
            Belum ada tugas pada alur konten yang jadi tanggung jawabmu.
            </p>
        @endforelse
    </div>
@endsection