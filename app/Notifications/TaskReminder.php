<?php

namespace App\Notifications;

use App\Channels\TelegramChannel;
use App\Models\ContentItem;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TaskReminder extends Notification
{
    use Queueable;

    /**
     * @param  string  $stage  h1 | today | overdue
     */
    public function __construct(
        public ContentItem $item,
        public string $stage,
        public string $message,
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        // Email out of the box; Telegram when the user has a chat id and a bot token is set.
        $channels = ['mail'];

        if ($notifiable->telegram_chat_id && config('services.telegram.bot_token')) {
            $channels[] = TelegramChannel::class;
        }

        return $channels;
    }

    public function toMail(object $notifiable): MailMessage
    {
        $label = $this->stage === 'overdue' ? 'TERLAMBAT' : ($this->stage === 'today' ? 'HARI INI' : 'BESOK');

        return (new MailMessage)
            ->subject('['.config('app.name').'] '.$label.' — '.$this->item->type->shortLabel().' '.$this->item->title)
            ->greeting('Halo '.$notifiable->name.',')
            ->line($this->message)
            ->line('Jadwal: '.$this->item->scheduled_date->translatedFormat('l, d F Y').' pukul '.$this->item->deadline())
            ->line('Tema: '.($this->item->theme ?: '-'))
            ->action('Buka jadwal', route('schedule.index', $this->item->type->value))
            ->line('Status saat ini: '.collect($this->item->statusMap())
                ->map(fn ($label, $column) => $label.' = '.$this->item->statusFor($column)->value)
                ->implode(' | '));
    }

    public function toTelegram(object $notifiable): string
    {
        return '*'.$this->stage.'* '.$this->item->type->shortLabel()."\n".$this->message;
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'item_id' => $this->item->id,
            'stage' => $this->stage,
            'message' => $this->message,
        ];
    }
}