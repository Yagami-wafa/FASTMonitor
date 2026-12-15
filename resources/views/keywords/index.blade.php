@extends('layouts.app')

@section('title', 'Bank Keyword')

@section('content')
    <h1 class="text-xl font-semibold">Bank Keyword / RN001</h1>

    <form method="POST" action="{{ route('keywords.store') }}" class="mt-4 grid gap-2 rounded-xl border border-slate-200 bg-white p-4 sm:grid-cols-5">
        @csrf
        <input name="bank" placeholder="Bank (RN001)" value="{{ old('bank', 'RN001') }}" class="rounded-lg border-slate-300 text-sm">
        <input name="keyword" placeholder="Keyword" required value="{{ old('keyword') }}" class="rounded-lg border-slate-300 text-sm">
        <input name="theme" placeholder="Tema terkait" value="{{ old('theme') }}" class="rounded-lg border-slate-300 text-sm">
        <input name="notes" placeholder="Catatan" value="{{ old('notes') }}" class="rounded-lg border-slate-300 text-sm">
        <button class="rounded-lg bg-slate-900 px-3 py-2 text-sm text-white">Tambah</button>
    </form>

    <form method="GET" class="mt-4 flex flex-wrap items-center gap-2 text-sm">
        <input name="q" value="{{ request('q') }}" placeholder="Cari keyword" class="rounded border-slate-300 text-sm">
        <select name="bank" class="rounded border-slate-300 text-sm">
            <option value="">Semua bank</option>
            @foreach ($banks as $bank)
                <option value="{{ $bank }}" @selected(request('bank') === $bank)>{{ $bank }}</option>
            @endforeach
        </select>
        <button class="rounded bg-slate-900 px-3 py-1.5 text-xs text-white">Cari</button>
    </form>

    <div class="mt-4 grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
        @forelse ($keywords as $keyword)
            <div class="flex items-start justify-between gap-2 rounded-lg border border-slate-200 bg-white p-3">
                <div>
                    <div class="text-xs font-mono text-slate-400">{{ $keyword->bank }}</div>
                    <div class="text-sm font-medium">{{ $keyword->keyword }}</div>
                    @if ($keyword->theme)<div class="text-xs text-slate-500">{{ $keyword->theme }}</div>@endif
                </div>
                <form method="POST" action="{{ route('keywords.destroy', $keyword) }}">
                    @csrf @method('DELETE')
                    <button class="text-xs text-rose-500 hover:underline">hapus</button>
                </form>
            </div>
        @empty
            <p class="text-sm text-slate-400">Belum ada keyword.</p>
        @endforelse
    </div>

    <div class="mt-4">{{ $keywords->links() }}</div>
@endsection