@props(['item'])
@php
    $row = match ($item->alertLevel()) {
        'overdue' => 'bg-rose-50 ring-1 ring-rose-200',
        'soon' => 'bg-amber-50',
        default => '',
    };
@endphp
<tr class="{{ $row }}">
    <td class="whitespace-nowrap">
        <div class="font-medium">{{ $item->scheduled_date->format('d/m/Y') }}</div>
        <div class="text-xs text-slate-500">{{ $item->day_name }}</div>
        @if ($item->code)<div class="text-xs font-mono text-slate-400">{{ $item->code }}</div>@endif
    </td>
    <td>
        <div class="font-medium">{{ $item->theme ?: '—' }}</div>
        @if ($item->title)<div class="text-xs text-slate-500">{{ $item->title }}</div>@endif
        @if ($item->final_video_title && $item->final_video_title !== $item->title)
            <div class="text-xs text-slate-500">Final: {{ $item->final_video_title }}</div>
        @endif
        @if ($item->notes)<div class="mt-1 text-xs text-slate-400 line-clamp-2">{{ $item->notes }}</div>@endif
    </td>
    <td class="text-xs">
        {{ $item->image_position?->label() ?? '—' }}
        @if ($item->type === \App\Enums\ContentType::Video && $item->video_stage)
            <div class="mt-1 text-slate-500">Tahap: {{ $item->video_stage->label() }}</div>
        @endif
    </td>
    <td>
        <div class="flex flex-col gap-1">
            @foreach ($item->statuses() as $column => $status)
                @php $editable = auth()->user()->seesAllContent() || $item->pic === auth()->user()->name; @endphp
                <form method="POST" action="{{ route('items.status', $item) }}">
                    @csrf
                    <input type="hidden" name="column" value="{{ $column }}">
                    <span class="text-[10px] uppercase tracking-wide text-slate-400">{{ $item->statusMap()[$column] }}</span>
                    @if ($editable)
                        <select name="status" onchange="this.form.requestSubmit()" class="badge badge-{{ $status->token() }} border-0 cursor-pointer">
                            @foreach (\App\Enums\WorkflowStatus::cases() as $option)
                                <option value="{{ $option->value }}" @selected($option === $status)>{{ $option->value }}</option>
                            @endforeach
                        </select>
                    @else
                        @include('partials.badge', ['status' => $status])
                    @endif
                </form>
            @endforeach
        </div>
    </td>
    <td class="whitespace-nowrap">
        <div class="font-medium">{{ $item->pic ?: '—' }}</div>
        <div class="text-xs text-slate-500">Deadline {{ $item->deadline() }}</div>
        @if ($item->completed_at)
            <div class="text-xs text-emerald-600">{{ $item->completed_at->format('d/m H:i') }}</div>
        @elseif ($item->isOverdue())
            <div class="text-xs font-semibold text-rose-600">Lewat deadline</div>
        @endif
    </td>
    <td class="text-right">
        <div class="flex flex-col items-end gap-1">
            @if (auth()->user()->canManageSchedule())
                <a href="{{ route('schedule.edit', [$item->type->value, $item]) }}" class="text-xs text-indigo-600 hover:underline">Edit</a>
            @endif
            <details class="relative">
                <summary class="text-xs text-slate-600 cursor-pointer list-none">Bukti ({{ $item->assets->count() }})</summary>
                <div class="absolute right-0 z-20 mt-1 w-72 rounded-lg border border-slate-200 bg-white p-3 shadow-lg text-left">
                    <ul class="space-y-1">
                        @forelse ($item->assets as $asset)
                            <li class="flex items-center justify-between gap-2 text-xs">
                                <a href="{{ $asset->url }}" target="_blank" rel="noopener" class="text-indigo-600 hover:underline truncate">
                                    {{ $asset->label ?: 'Link tayang' }}
                                </a>
                                <form method="POST" action="{{ route('assets.destroy', $asset) }}">
                                    @csrf @method('DELETE')
                                    <button class="text-rose-500 hover:underline">hapus</button>
                                </form>
                            </li>
                        @empty
                            <li class="text-xs text-slate-400">Belum ada bukti/link.</li>
                        @endforelse
                    </ul>
                    <form method="POST" action="{{ route('assets.store', $item) }}" enctype="multipart/form-data" class="mt-2 space-y-2">
                        @csrf
                        <input name="url" placeholder="https://link tayang" class="w-full rounded border-slate-300 text-xs">
                        <input type="file" name="preview" accept="image/*" class="w-full text-xs">
                        <button class="w-full rounded bg-slate-900 px-2 py-1 text-xs text-white">Simpan bukti</button>
                    </form>
                </div>
            </details>
        </div>
    </td>
</tr>