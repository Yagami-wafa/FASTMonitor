<?php

namespace App\Http\Controllers;

use App\Enums\ContentType;
use App\Enums\ImagePosition;
use App\Enums\VideoStage;
use App\Enums\WorkflowStatus;
use App\Models\ActivityLog;
use App\Models\ContentItem;
use App\Models\Keyword;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ScheduleController extends Controller
{
    public function index(Request $request, string $type): View
    {
        $contentType = ContentType::from($type);
        $period = $request->string('periode', 'minggu')->toString();
        [$from, $to] = $this->periodBounds($request, $period);

        $items = ContentItem::query()
            ->type($contentType)
            ->between($from, $to)
            ->when(! $request->user()->seesAllContent(), fn ($q) => $q->where('pic', $request->user()->name))
            ->when($request->filled('pic'), fn ($q) => $q->where('pic', $request->string('pic')))
            ->orderBy('scheduled_date')
            ->orderBy('id')
            ->get();

        return view('schedule.index', [
            'type' => $contentType,
            'items' => $items,
            'from' => $from,
            'to' => $to,
            'period' => $period,
            'pics' => ContentItem::query()->whereNotNull('pic')->distinct()->orderBy('pic')->pluck('pic'),
            'summary' => \App\Support\Monitor::summarise($items),
        ]);
    }

    public function create(string $type): View
    {
        return view('schedule.form', [
            'type' => ContentType::from($type),
            'item' => new ContentItem(['type' => $type, 'scheduled_date' => now()]),
            'pics' => \App\Support\Monitor::assignableUsers(),
        ]);
    }

    public function store(Request $request, string $type): RedirectResponse
    {
        $contentType = ContentType::from($type);
        $item = ContentItem::create($this->validated($request, $contentType));

        ActivityLog::create([
            'user_id' => $request->user()->id,
            'user_name' => $request->user()->name,
            'content_item_id' => $item->id,
            'action' => 'created',
            'new_value' => $contentType->shortLabel().' '.$item->scheduled_date->translatedFormat('d/m/Y'),
        ]);

        return redirect()->route('schedule.index', $type)->with('ok', 'Jadwal ditambahkan.');
    }

    public function edit(string $type, ContentItem $item): View
    {
        $this->ensureType($type, $item);

        return view('schedule.form', [
            'type' => ContentType::from($type),
            'item' => $item,
            'pics' => \App\Support\Monitor::assignableUsers(),
        ]);
    }

    public function update(Request $request, string $type, ContentItem $item): RedirectResponse
    {
        $this->ensureType($type, $item);
        $item->update($this->validated($request, ContentType::from($type)));

        if ($item->isComplete() && $item->completed_at === null) {
            $item->update(['completed_at' => now()]);
        } elseif (! $item->isComplete()) {
            $item->update(['completed_at' => null]);
        }

        return redirect()->route('schedule.index', $type)->with('ok', 'Jadwal diperbarui.');
    }

    public function destroy(Request $request, string $type, ContentItem $item): RedirectResponse
    {
        $this->ensureType($type, $item);
        $item->delete();

        return redirect()->route('schedule.index', $type)->with('ok', 'Jadwal dihapus.');
    }

    /** Single-click status flip used by the table badges. */
    public function updateStatus(Request $request, ContentItem $item): RedirectResponse
    {
        $data = $request->validate([
            'column' => ['required', Rule::in(array_keys($item->statusMap()))],
            'status' => ['required', Rule::enum(WorkflowStatus::class)],
        ]);

        $this->authorizeItem($request, $item);

        $column = $data['column'];
        $old = $item->statusFor($column);
        $new = WorkflowStatus::from($data['status']);

        if ($old === $new) {
            return back();
        }

        $item->{$column} = $new->value;

        if ($item->type === ContentType::Video) {
            $item->syncVideoStageFromStatuses();
        }

        $item->isComplete()
            ? $item->completed_at ??= now()
            : $item->completed_at = null;

        $item->save();

        ActivityLog::create([
            'user_id' => $request->user()->id,
            'user_name' => $request->user()->name,
            'content_item_id' => $item->id,
            'action' => 'status_change',
            'column_name' => $item->statusMap()[$column],
            'old_value' => $old->value,
            'new_value' => $new->value,
        ]);

        return back()->with('ok', $item->statusMap()[$column].': '.$new->value);
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ContentType $type): array
    {
        $data = $request->validate([
            'scheduled_date' => ['required', 'date'],
            'theme' => ['nullable', 'string', 'max:255'],
            'title' => ['nullable', 'string', 'max:255'],
            'source' => ['nullable', 'string'],
            'image_position' => ['nullable', Rule::enum(ImagePosition::class)],
            'pic' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string'],
            'prompt_chatgpt' => ['nullable', 'string'],
            'build_date' => ['nullable', 'date'],
            'edit_date' => ['nullable', 'date'],
            'upload_date' => ['nullable', 'date'],
            'final_video_title' => ['nullable', 'string', 'max:255'],
            'video_stage' => ['nullable', Rule::enum(VideoStage::class)],
        ]);

        $date = Carbon::parse($data['scheduled_date']);
        $data['type'] = $type->value;
        $data['day_name'] = $date->translatedFormat('l');
        $data['code'] ??= null;

        return $data;
    }

    /** @return array{0: string, 1: string} */
    private function periodBounds(Request $request, string $period): array
    {
        $anchor = Carbon::parse($request->string('tanggal')->toString() ?: 'today');

        return match ($period) {
            'hari' => [$anchor->toDateString(), $anchor->toDateString()],
            'bulan' => [$anchor->copy()->startOfMonth()->toDateString(), $anchor->copy()->endOfMonth()->toDateString()],
            default => [$anchor->copy()->startOfWeek(Carbon::MONDAY)->toDateString(), $anchor->copy()->endOfWeek(Carbon::SUNDAY)->toDateString()],
        };
    }

    private function ensureType(string $type, ContentItem $item): void
    {
        abort_unless($item->type->value === $type, 404);
    }

    private function authorizeItem(Request $request, ContentItem $item): void
    {
        $user = $request->user();
        abort_unless($user->seesAllContent() || $item->pic === $user->name, 403);
    }
}