<?php

namespace Database\Factories;

use App\Models\ContentItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<\App\Models\AssetLink> */
class AssetLinkFactory extends Factory
{
    public function definition(): array
    {
        return [
            'content_item_id' => ContentItem::factory(),
            'label' => 'Link tayang',
            'url' => fake()->url(),
        ];
    }
}