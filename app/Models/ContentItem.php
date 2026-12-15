<?php

namespace App\Models;

use App\Enums\ContentType;
use App\Enums\VideoStage;
use App\Enums\WorkflowStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ContentItem extends Model
{
    /** @use HasFactory<\Database\Factories\ContentItemFactory> */
    use HasFactory;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'type' => ContentType::class,
            'video_stage' => VideoStage::class,
            'image_position' => \App\Enums\ImagePosition::class,
            'scheduled_date' => 'date',
            'build_date' => 'date',
            'edit_date' => 'date',
            'upload_date' => 'date',
            'completed_at' => 'datetime',
        ];
    }

    public function assets(): HasMany
    {
        return $this->hasMany(AssetLink::class);
    }

    /** Auto PO number: VD0001 for video, AR0001 for artikel, IK0001 for iklan. */
    protected static function booted(): void
    {
        static::creating(function (ContentItem $item) {
            if ($item->code) {
                return;
            }

            $prefix = match ($item->type) {
                ContentType::Video => 'VD',
                ContentType::Artikel => 'AR',
                ContentType::Iklan => 'IK',
            };

            $last = static::query()->where('type', $item->type)->whereNotNull('code')->count();
            $item->code = $prefix.str_pad((string) ($last + 1), 4, '0', STR_PAD_LEFT);
        });
    }

    /** Keep the production stage in step with the three video status columns. */
    public function syncVideoStageFromStatuses(): void
    {
        $this->video_stage = match (true) {
            $this->statusFor('upload_status')->isDone() => VideoStage::Tayang,
            $this->statusFor('video_edit_status')->isDone() => VideoStage::Upload,
            $this->statusFor('video_edit_status') === WorkflowStatus::Proses => VideoStage::Editing,
            $this->statusFor('video_build_status')->isDone() => VideoStage::Editing,
            $this->statusFor('video_build_status') === WorkflowStatus::Proses => VideoStage::Shooting,
            default => VideoStage::Ide,
        };
    }

    public function logs(): HasMany
    {
        return $this->hasMany(ActivityLog::class)->latest('id');
    }

    public function picUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pic', 'name');
    }

    public function scopeType(Builder $query, ContentType|string|null $type): Builder
    {
        $type = $type instanceof ContentType ? $type->value : $type;

        return $query->when($type, fn (Builder $q) => $q->where('type', $type));
    }

    public function scopeBetween(Builder $query, string $from, string $to): Builder
    {
        return $query->whereBetween('scheduled_date', [$from, $to]);
    }

    /** Every status column defined for this row's type, in display order. */
    public function statusMap(): array
    {
        return $this->type->statusColumns();
    }

    public function statusFor(string $column): WorkflowStatus
    {
        return WorkflowStatus::tryFrom((string) $this->{$column}) ?? WorkflowStatus::Belum;
    }

    /** @return array<string, WorkflowStatus> */
    public function statuses(): array
    {
        $out = [];

        foreach (array_keys($this->statusMap()) as $column) {
            $out[$column] = $this->statusFor($column);
        }

        return $out;
    }

    public function isComplete(): bool
    {
        foreach ($this->statuses() as $status) {
            if (! $status->isDone()) {
                return false;
            }
        }

        return true;
    }

    public function doneCount(): int
    {
        return count(array_filter($this->statuses(), fn (WorkflowStatus $s) => $s->isDone()));
    }

    public function statusCount(): int
    {
        return count($this->statusMap());
    }

    public function deadline(): string
    {
        return $this->type->deadline();
    }

    /** Deadline as a Carbon instance on the scheduled date (or the upload_date for video). */
    public function deadlineAt(): \Carbon\Carbon
    {
        $date = $this->type === ContentType::Video && $this->upload_date
            ? $this->upload_date
            : $this->scheduled_date;

        return $date->copy()->setTimeFromTimeString($this->deadline().':00');
    }

    public function isOverdue(): bool
    {
        return ! $this->isComplete() && $this->deadlineAt()->isPast();
    }

    public function isDueSoon(int $minutes = 120): bool
    {
        return ! $this->isComplete() && $this->deadlineAt()->isBetween(now(), now()->addMinutes($minutes));
    }

    /** Red/pink highlight token consumed by the views. */
    public function alertLevel(): string
    {
        if ($this->isComplete()) {
            return 'done';
        }

        return match (true) {
            $this->isOverdue() => 'overdue',
            $this->isDueSoon() => 'soon',
            default => 'idle',
        };
    }
}
