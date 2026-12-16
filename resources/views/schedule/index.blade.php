@extends('layouts.app')

@section('title', $type->label())

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-semibold">{{ $type->label() }}</h1>
            <p class="text-sm text-slate-500">
                {{ $from }} s/d {{ $to }} · deadline {{ $type->deadline() }}
            </p>
        </div>
        @if (auth()->user()->canAccessType($type))
            <a href="{{ route('schedule.create', $type->value) }}" class="rounded-lg bg-slate-900 px-3 py-2 text-sm text-white hover:bg-slate-800">
                + Tambah Jadwal
            </a>
        @endif
    </div>

    <form method="GET" class="mt-4 flex flex-wrap items-end gap-2 rounded-lg border border-slate-200 bg-white p-3 text-sm">
        <div>
            <label class="block text-xs text-slate-500">Periode</label>
            <select name="periode" class="rounded border-slate-300 text-sm">
                @foreach (['hari' => 'Harian', 'minggu' => 'Mingguan', 'bulan' => 'Bulanan'] as $value => $label)
                    <option value="{{ $value }}" @selected($period === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs text-slate-500">Tanggal acuan</label>
            <input type="date" name="tanggal" value="{{ request('tanggal', now()->format('Y-m-d')) }}" class="rounded border-slate-300 text-sm">
        </div>
        <div>
            <label class="block text-xs text-slate-500">PIC</label>
            <select name="pic" class="rounded border-slate-300 text-sm">
                <option value="">Semua PIC</option>
                @foreach ($pics as $pic)
                    <option value="{{ $pic }}" @selected(request('pic') === $pic)>{{ $pic }}</option>
                @endforeach
            </select>
        </div>
        <button class="rounded bg-slate-900 px-3 py-2 text-xs text-white">Terapkan</button>
        <a href="{{ route('schedule.index', $type->value) }}" class="text-xs text-slate-500 hover:underline">Reset</a>
    </form>

    <div class="mt-4 grid gap-3 sm:grid-cols-3">
        @foreach (['total' => 'Total', 'done' => 'Selesai', 'pending' => 'Belum selesai'] as $key => $label)
            @php $sum = array_sum(array_column($summary, $key)); @endphp
            <div class="rounded-lg border border-slate-200 bg-white p-4">
                <div class="text-xs uppercase tracking-wide text-slate-500">{{ $label }}</div>
                <div class="mt-1 text-2xl font-semibold">{{ $sum }}</div>
            </div>
        @endforeach
    </div>

    <div class="mt-4 overflow-x-auto rounded-lg border border-slate-200 bg-white">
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
                @forelse ($items as $item)
                    @include('partials.row', ['item' => $item])
                @empty
                    <tr><td colspan="6" class="px-3 py-6 text-center text-slate-400">Belum ada jadwal pada periode ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection