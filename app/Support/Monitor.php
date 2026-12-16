<?php

namespace App\Support;

use App\Enums\ContentType;
use App\Enums\Role;
use App\Enums\WorkflowStatus;
use App\Models\ContentItem;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Read-only aggregation helpers shared by the dashboard, calendar and reports.
 * A task counts as "done" when every status column of its type is SUDAH.
 */
class Monitor
{
    /**
     * @param  Collection<int, ContentItem>  $items
     * @return array<string, array{total: int, done: int, pending: int, overdue: int, percent: int}>
     */
    public static function summarise(Collection $items): array
    {
        $row = ['total' => 0, 'done' => 0, 'pending' => 0, 'overdue' => 0, 'percent' => 0];
        $counts = [];

        foreach ($items as $item) {
            $key = $item->pic ?: '— belum ada PIC';
            $counts[$key] ??= $row;
            $counts[$key]['total']++;

            if ($item->isComplete()) {
                $counts[$key]['done']++;
            } else {
                $counts[$key]['pending']++;
            }

            if ($item->isOverdue()) {
                $counts[$key]['overdue']++;
            }
        }

        foreach ($counts as $key => $values) {
            $counts[$key]['percent'] = $values['total'] > 0
                ? (int) round($values['done'] / $values['total'] * 100)
                : 0;
        }

        ksort($counts);

        return $counts;
    }

    /**
     * Per-PIC, per-type completion used by the dashboard and the report export.
     *
     * @param  Collection<int, ContentItem>  $items
     * @return array<string, array<string, array{total: int, done: int, percent: int}>>
     */
    public static function perPicPerType(Collection $items): array
    {
        $out = [];

        foreach ($items as $item) {
            $pic = $item->pic ?: '— belum ada PIC';
            $type = $item->type->shortLabel();
            $out[$pic][$type] ??= ['total' => 0, 'done' => 0, 'percent' => 0];
            $out[$pic][$type]['total']++;
            $out[$pic][$type]['done'] += $item->isComplete() ? 1 : 0;
        }

        foreach ($out as $pic => $types) {
            foreach ($types as $type => $values) {
                $out[$pic][$type]['percent'] = (int) round($values['done'] / max($values['total'], 1) * 100);
            }
        }

        ksort($out);

        return $out;
    }

    /**
     * Data for the calendar page: date => list of items with their status colour.
     *
     * @param  Collection<int, ContentItem>  $items
     * @return array<string, list<array{time: string, type: ContentType, label: string, pic: string|null, alert: string}>>
     */
    public static function calendarMap(Collection $items): array
    {
        $map = [];

        foreach ($items as $item) {
            $map[$item->scheduled_date->toDateString()][] = [
                'time' => $item->deadline(),
                'type' => $item->type,
                'label' => $item->title ?: ($item->theme ?: $item->type->shortLabel()),
                'pic' => $item->pic,
                'alert' => $item->alertLevel(),
                'id' => $item->id,
            ];
        }

        ksort($map);

        return $map;
    }

    /**
     * Active accounts that may be assigned work, optionally narrowed to the
     * roles that own one content stream.
     *
     * @return Collection<int, User>
     */
    public static function assignableUsers(?ContentType $type = null): Collection
    {
        return User::query()
            ->where('active', true)
            ->when($type, fn ($q) => $q->whereIn('role', array_map(
                fn (Role $role) => $role->value,
                array_filter(Role::cases(), fn (Role $role) => in_array($type, $role->types(), true)),
            )))
            ->orderBy('name')
            ->get();
    }

    /**
     * Items a user may see. Managers see everything; a PIC only the content
     * streams their role owns (PIC Konten owns all three).
     *
     * @return Builder<ContentItem>
     */
    public static function visibleItems(User $user)
    {
        $query = ContentItem::query();

        if (! $user->seesAllContent()) {
            $query->whereIn('type', array_map(fn (ContentType $type) => $type->value, $user->role->types()));
        }

        return $query;
    }

    /** Percent of completed rows whose every column turned SUDAH before the deadline. */
    public static function onTimePercent(Collection $items): int
    {
        $done = $items->filter(fn (ContentItem $i) => $i->isComplete());

        if ($done->isEmpty()) {
            return 0;
        }

        $onTime = $done->filter(fn (ContentItem $i) => $i->completed_at
            && $i->completed_at->lessThanOrEqualTo($i->deadlineAt()))->count();

        return (int) round($onTime / $done->count() * 100);
    }

    public static function statusOf(?string $value): WorkflowStatus
    {
        return WorkflowStatus::tryFrom((string) $value) ?? WorkflowStatus::Belum;
    }
}
