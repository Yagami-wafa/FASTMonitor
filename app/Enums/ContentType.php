<?php

namespace App\Enums;

/**
 * We use $statusColumns (not $statuses) because a PHP enum cannot declare a static
 * property and an enum case of the same name.
 */
enum ContentType: string
{
    case Artikel = 'artikel';
    case Iklan = 'iklan';
    case Video = 'video';

    public function label(): string
    {
        return match ($this) {
            self::Artikel => 'Jadwal Artikel',
            self::Iklan => 'Jadwal Iklan',
            self::Video => 'Jadwal Video',
        };
    }

    public function shortLabel(): string
    {
        return match ($this) {
            self::Artikel => 'Artikel',
            self::Iklan => 'Iklan',
            self::Video => 'Video',
        };
    }

    public function deadline(): string
    {
        return match ($this) {
            self::Artikel => '18:00',
            self::Iklan => '12:00',
            self::Video => '12:00',
        };
    }

    /** @return array<string, string> */
    public function statusColumns(): array
    {
        return match ($this) {
            self::Artikel => [
                'design_status' => 'Status Desain Gambar',
                'upload_status' => 'Status Upload Artikel',
            ],
            self::Iklan => [
                'upload_status' => 'Status Upload Posting',
                'story_status' => 'Status Upload Cerita/Story',
            ],
            self::Video => [
                'video_build_status' => 'Status Buat Video',
                'video_edit_status' => 'Status Editing Video',
                'upload_status' => 'Status Upload Video',
            ],
        };
    }
}
