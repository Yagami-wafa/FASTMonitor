<?php

namespace Database\Factories;

use App\Enums\ContentType;
use App\Enums\ImagePosition;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<\App\Models\ContentItem> */
class ContentItemFactory extends Factory
{
    public function definition(): array
    {
        $date = fake()->dateTimeBetween('-1 week', '+2 weeks');

        return [
            'type' => ContentType::Artikel,
            'scheduled_date' => $date,
            'day_name' => $date->format('l'),
            'theme' => fake()->randomElement(['Perpajakan dan KUP', 'Jasa Fotografi', 'Jasa Hukum', 'Jasa Foto Kopi']),
            'title' => fake()->sentence(4),
            'source' => fake()->url(),
            'image_position' => fake()->randomElement(ImagePosition::cases())->value,
            'pic' => fake()->randomElement(['Noval', 'Rafi', 'Keyla']),
            'notes' => fake()->sentence(),
        ];
    }

    public function ofType(ContentType $type): static
    {
        return $this->state(fn () => ['type' => $type]);
    }

    public function done(): static
    {
        return $this->state(function (array $attributes) {
            $type = $attributes['type'] instanceof ContentType ? $attributes['type'] : ContentType::from($attributes['type']);

            return collect(array_keys($type->statusColumns()))
                ->mapWithKeys(fn (string $column) => [$column => 'SUDAH'])
                ->all() + ['completed_at' => now()];
        });
    }
}