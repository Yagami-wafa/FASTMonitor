<?php

namespace App\Console\Commands;

use App\Models\ContentItem;
use App\Models\User;
use App\Notifications\TaskReminder;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;

class SendDeadlineReminders extends Command
{
    protected $signature = 'monitor:remind {--stage=auto : h1 | today | overdue | auto}';

    protected $description = 'Kirim reminder tugas konten yang belum selesai ke PIC dan Team Leader';

    public function handle(): int
    {
        $stage = $this->option('stage');
        $stage = $stage === 'auto' ? $this->guessStage() : $stage;
        $sent = 0;

        $items = match ($stage) {
            'h1' => ContentItem::query()->whereDate('scheduled_date', Carbon::tomorrow()->toDateString())->get(),
            'today' => ContentItem::query()->whereDate('scheduled_date', today()->toDateString())->get(),
            'overdue' => ContentItem::query()->whereDate('scheduled_date', '<=', today()->toDateString())->get(),
            default => collect(),
        };

        $leaders = User::query()->where('role', 'leader')->where('active', true)->get();

        foreach ($items as $item) {
            if ($item->isComplete()) {
                continue;
            }

            if ($stage === 'overdue' && ! $item->isOverdue()) {
                continue;
            }

            $pic = User::query()->where('name', $item->pic)->where('active', true)->first();
            $message = match ($stage) {
                'h1' => 'Tugas besok belum dibuat. Segera siapkan desain dan artikel/iklan/video.',
                'today' => 'Deadline hari ini pukul '.$item->deadline().' dan status masih BELUM BUAT.',
                default => 'Lewat deadline pukul '.$item->deadline().' dan belum upload. Eskalasi.',
            };

            $recipients = collect([$pic])->filter()->merge($stage === 'overdue' ? $leaders : [])->unique('id');

            Notification::send($recipients, new TaskReminder($item, $stage, $message));
            $sent += $recipients->count();
        }

        $this->info("Reminder terkirim: {$sent} notifikasi (stage: {$stage}).");

        return self::SUCCESS;
    }

    /** Picks the stage from the clock: before 10:00 → H-1, from 10:00 → today, after deadline → overdue. */
    private function guessStage(): string
    {
        $now = now();

        return match (true) {
            $now->hour >= 13 => 'overdue',
            $now->hour >= 10 => 'today',
            default => 'h1',
        };
    }
}