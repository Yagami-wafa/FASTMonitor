@extends('layouts.app')

@section('title', $item->exists ? 'Edit '.$type->shortLabel() : 'Tambah '.$type->shortLabel())

@section('content')
    <div class="mx-auto max-w-3xl">
        <h1 class="text-xl font-semibold">{{ $item->exists ? 'Edit' : 'Tambah' }} {{ $type->label() }}</h1>

        <form method="POST"
              action="{{ $item->exists ? route('schedule.update', [$type->value, $item]) : route('schedule.store', $type->value) }}"
              class="mt-4 space-y-4 rounded-xl border border-slate-200 bg-white p-5">
            @csrf
            @if ($item->exists) @method('PUT') @endif

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="block text-sm font-medium">Tanggal</label>
                    <input type="date" name="scheduled_date" required
                           value="{{ old('scheduled_date', $item->scheduled_date?->format('Y-m-d') ?? now()->format('Y-m-d')) }}"
                           class="mt-1 w-full rounded-lg border-slate-300 text-sm">
                    <p class="mt-1 text-xs text-slate-400">Hari terisi otomatis dari tanggal.</p>
                </div>
                <div>
                    <label class="block text-sm font-medium">PIC</label>
                    <input name="pic" list="pic-list" value="{{ old('pic', $item->pic) }}"
                           class="mt-1 w-full rounded-lg border-slate-300 text-sm">
                    <datalist id="pic-list">
                        @foreach ($pics as $pic)
                            <option value="{{ $pic->name }}"></option>
                        @endforeach
                    </datalist>
                </div>
                <div>
                    <label class="block text-sm font-medium">Tema konten</label>
                    <input name="theme" value="{{ old('theme', $item->theme) }}" class="mt-1 w-full rounded-lg border-slate-300 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium">Judul</label>
                    <input name="title" value="{{ old('title', $item->title) }}" class="mt-1 w-full rounded-lg border-slate-300 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium">Posisi gambar</label>
                    <select name="image_position" class="mt-1 w-full rounded-lg border-slate-300 text-sm">
                        <option value="">—</option>
                        @foreach (\App\Enums\ImagePosition::cases() as $position)
                            <option value="{{ $position->value }}" @selected(old('image_position', $item->image_position?->value) === $position->value)>
                                {{ $position->label() }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium">Sumber informasi</label>
                    <input name="source" value="{{ old('source', $item->source) }}" class="mt-1 w-full rounded-lg border-slate-300 text-sm">
                </div>
            </div>

            @if ($type === \App\Enums\ContentType::Video)
                <fieldset class="rounded-lg border border-slate-200 p-4">
                    <legend class="px-1 text-sm font-medium">Video</legend>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="block text-sm">Tanggal BUAT video</label>
                            <input type="date" name="build_date" value="{{ old('build_date', $item->build_date?->format('Y-m-d')) }}"
                                   class="mt-1 w-full rounded-lg border-slate-300 text-sm">
                        </div>
                        <div>
                            <label class="block text-sm">Tanggal EDITING video</label>
                            <input type="date" name="edit_date" value="{{ old('edit_date', $item->edit_date?->format('Y-m-d')) }}"
                                   class="mt-1 w-full rounded-lg border-slate-300 text-sm">
                        </div>
                        <div>
                            <label class="block text-sm">Jadwal UPLOAD</label>
                            <input type="date" name="upload_date" value="{{ old('upload_date', $item->upload_date?->format('Y-m-d')) }}"
                                   class="mt-1 w-full rounded-lg border-slate-300 text-sm">
                        </div>
                        <div>
                            <label class="block text-sm">Tahap produksi</label>
                            <select name="video_stage" class="mt-1 w-full rounded-lg border-slate-300 text-sm">
                                @foreach (\App\Enums\VideoStage::cases() as $stage)
                                    <option value="{{ $stage->value }}" @selected(old('video_stage', $item->video_stage?->value ?? 'ide') === $stage->value)>
                                        {{ $stage->label() }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-sm">Judul video final</label>
                            <input name="final_video_title" value="{{ old('final_video_title', $item->final_video_title) }}"
                                   class="mt-1 w-full rounded-lg border-slate-300 text-sm">
                        </div>
                    </div>
                </fieldset>
            @endif

            <div>
                <div class="flex items-center justify-between">
                    <label class="block text-sm font-medium">Catatan / prompt ChatGPT</label>
                    <button type="button" id="generate-prompt"
                            class="rounded border border-slate-300 px-2 py-1 text-xs hover:bg-slate-50">Generate prompt</button>
                </div>
                <textarea name="prompt_chatgpt" id="prompt" rows="5"
                          class="mt-1 w-full rounded-lg border-slate-300 text-sm font-mono text-xs">{{ old('prompt_chatgpt') }}</textarea>
            </div>

            <div>
                <label class="block text-sm font-medium">Keterangan</label>
                <textarea name="notes" rows="3" class="mt-1 w-full rounded-lg border-slate-300 text-sm">{{ old('notes', $item->notes) }}</textarea>
            </div>

            <div class="flex items-center justify-between">
                <a href="{{ route('schedule.index', $type->value) }}" class="text-sm text-slate-500 hover:underline">Batal</a>
                <div class="flex items-center gap-3">
                    @if ($item->exists)
                        <button type="submit" form="delete-form" class="text-sm text-rose-600 hover:underline">Hapus</button>
                    @endif
                    <button class="rounded-lg bg-slate-900 px-4 py-2 text-sm text-white hover:bg-slate-800">Simpan</button>
                </div>
            </div>
        </form>

        @if ($item->exists)
            <form id="delete-form" method="POST" action="{{ route('schedule.destroy', [$type->value, $item]) }}"
                  onsubmit="return confirm('Hapus jadwal ini?')">
                @csrf @method('DELETE')
            </form>

            @if ($item->assets->isNotEmpty())
                <div class="mt-6 rounded-xl border border-slate-200 bg-white p-4">
                    <h2 class="text-sm font-semibold">Bukti tayang</h2>
                    <ul class="mt-2 space-y-1 text-sm">
                        @foreach ($item->assets as $asset)
                            <li><a href="{{ $asset->url }}" target="_blank" rel="noopener" class="text-indigo-600 hover:underline">{{ $asset->label ?: $asset->url }}</a></li>
                        @endforeach
                    </ul>
                </div>
            @endif
        @endif
    </div>

    <script>
        document.getElementById('generate-prompt')?.addEventListener('click', async () => {
            const body = new URLSearchParams({
                theme: document.querySelector('[name=theme]').value,
                title: document.querySelector('[name=title]').value,
                type: @json($type->value),
                _token: @json(csrf_token()),
            });

            const response = await fetch(@json(route('keywords.prompt')), {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body,
            });

            if (response.ok) {
                document.getElementById('prompt').value = (await response.json()).prompt;
            }
        });
    </script>
@endsection