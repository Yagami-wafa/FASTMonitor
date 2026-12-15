<?php

namespace App\Channels;

use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Sends a notification through the Telegram Bot API.
 * Requires TELEGRAM_BOT_TOKEN in .env; silently skips when unset or when
 * the notifiable has no telegram_chat_id.
 */
class TelegramChannel
{
    public function send(object $notifiable, Notification $notification): void
    {
        $token = config('services.telegram.bot_token');
        $chatId = $notifiable->telegram_chat_id ?? null;

        if (! $token || ! $chatId) {
            return;
        }

        $text = method_exists($notification, 'toTelegram')
            ? $notification->toTelegram($notifiable)
            : $notification->toArray($notifiable)['message'] ?? 'Notifikasi';

        $response = Http::asJson()->post("https://api.telegram.org/bot{$token}/sendMessage", [
            'chat_id' => $chatId,
            'text' => is_string($text) ? $text : ($text['content'] ?? 'Notifikasi'),
            'parse_mode' => 'Markdown',
        ]);

        if ($response->failed()) {
            Log::warning('Telegram notification failed', ['status' => $response->status(), 'body' => $response->body()]);
        }
    }
}