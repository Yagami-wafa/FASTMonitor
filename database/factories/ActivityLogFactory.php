<?php

namespace Database\Factories;

use App\Models\ContentItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<\App\Models\ActivityLog> */
class ActivityLogFactory extends Factory
{
    public function definition(): array
    {
        return [
            'content_item_id' => ContentItem::factory(),
            'user_name' => fake()->randomElement(['Noval', 'Rafi', 'Keyla']),
            'action' => 'status_change',
            'column_name' => 'Status Desain Gambar',
            'old_value' => 'BELUM BUAT',
            'new_value' => 'SUDAH',
            'created_at' => now(),
        ];
    }
}