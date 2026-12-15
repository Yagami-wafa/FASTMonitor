@extends('layouts.app')

@section('title', 'Audit Log')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-xl font-semibold">Audit Log</h1>
        <form method="GET" class="text-sm">
            <select name="user" onchange="this.form.submit()" class="rounded border-slate-300 text-sm">
                <option value="">Semua pengguna</option>
                @foreach ($users as $user)
                    <option value="{{ $user }}" @selected(request('user') === $user)>{{ $user }}</option>
                @endforeach
            </select>
        </form>
    </div>

    <div class="mt-4 overflow-x-auto rounded-xl border border-slate-200 bg-white">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-3 py-2">Waktu</th>
                    <th class="px-3 py-2">Pengguna</th>
                    <th class="px-3 py-2">Konten</th>
                    <th class="px-3 py-2">Aksi</th>
                    <th class="px-3 py-2">Perubahan</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($logs as $log)
                    <tr>
                        <td class="px-3 py-2 whitespace-nowrap">{{ $log->created_at?->format('d/m/Y H:i') }}</td>
                        <td class="px-3 py-2">{{ $log->user_name ?? '—' }}</td>
                        <td class="px-3 py-2">
                            @if ($log->contentItem)
                                {{ $log->contentItem->type->shortLabel() }} · {{ $log->contentItem->title ?: $log->contentItem->theme }}
                                <span class="text-xs text-slate-400">({{ $log->contentItem->scheduled_date->format('d/m/Y') }})</span>
                            @else
                                —
                            @endif
                        </td>
                        <td class="px-3 py-2 text-xs uppercase tracking-wide text-slate-500">{{ $log->action }}</td>
                        <td class="px-3 py-2">
                            @if ($log->column_name)
                                <span class="text-xs text-slate-500">{{ $log->column_name }}:</span>
                                @include('partials.badge', ['status' => $log->old_value])
                                <span class="text-slate-400">→</span>
                                @include('partials.badge', ['status' => $log->new_value])
                            @else
                                {{ $log->new_value }}
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-3 py-6 text-center text-slate-400">Belum ada aktivitas.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $logs->links() }}</div>
@endsection