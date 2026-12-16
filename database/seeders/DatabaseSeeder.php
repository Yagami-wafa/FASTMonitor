<?php

namespace Database\Seeders;

use App\Enums\ContentType;
use App\Enums\ImagePosition;
use App\Enums\VideoStage;
use App\Models\ContentItem;
use App\Models\Keyword;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $users = [
            ['name' => 'Admin', 'email' => 'admin@fastmonitor.test', 'role' => 'admin'],
            ['name' => 'Keyla', 'email' => 'keyla@fastmonitor.test', 'role' => 'leader'],
            ['name' => 'Rafi', 'email' => 'rafi@fastmonitor.test', 'role' => 'leader'],
            ['name' => 'Noval', 'email' => 'noval@fastmonitor.test', 'role' => 'pic_konten'],
            ['name' => 'Dewi', 'email' => 'dewi@fastmonitor.test', 'role' => 'pic_artikel'],
            ['name' => 'Bagas', 'email' => 'bagas@fastmonitor.test', 'role' => 'pic_iklan'],
            ['name' => 'Sari', 'email' => 'sari@fastmonitor.test', 'role' => 'pic_video'],
        ];

        foreach ($users as $user) {
            User::query()->updateOrCreate(
                ['email' => $user['email']],
                $user + ['password' => 'password', 'active' => true]
            );
        }

        foreach ([['RN001', 'pajak'], ['RN001', 'perpajakan'], ['KW002', 'jasa foto kopi'], ['KW002', 'jasa fotografi']] as [$bank, $keyword]) {
            Keyword::query()->firstOrCreate(['bank' => $bank, 'keyword' => $keyword]);
        }

        if (ContentItem::query()->exists()) {
            return;
        }

        $start = Carbon::today()->startOfWeek(Carbon::MONDAY);

        for ($day = 0; $day < 14; $day++) {
            $date = $start->copy()->addDays($day);

            ContentItem::create([
                'type' => ContentType::Artikel->value,
                'scheduled_date' => $date,
                'theme' => 'Perpajakan dan KUP',
                'title' => 'Panduan '.$date->translatedFormat('d F'),
                'source' => 'https://pajak.go.id',
                'image_position' => ImagePosition::Bawah->value,
                'pic' => 'Noval',
                'notes' => 'PROMPT CHAT GPT: buat artikel perpajakan,.',
            ]);

            ContentItem::create([
                'type' => ContentType::Iklan->value,
                'scheduled_date' => $date,
                'theme' => 'Jasa Foto Kopi',
                'title' => 'Promo fotokopi '.$date->translatedFormat('d/m'),
                'image_position' => ImagePosition::Kanan->value,
                'pic' => 'Rafi',
            ]);

            if ($day % 2 === 0) {
                ContentItem::create([
                    'type' => ContentType::Video->value,
                    'scheduled_date' => $date,
                    'upload_date' => $date->copy()->addDays(2),
                    'build_date' => $date,
                    'edit_date' => $date->copy()->addDay(),
                    'theme' => 'Jasa Fotografi',
                    'title' => 'Video pendek '.$date->translatedFormat('d/m'),
                    'final_video_title' => 'Video pendek '.$date->translatedFormat('d/m'),
                    'video_stage' => VideoStage::Script->value,
                    'pic' => 'Keyla',
                ]);
            }
        }
    }
}
