<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<\App\Models\Keyword> */
class KeywordFactory extends Factory
{
    public function definition(): array
    {
        return [
            'bank' => 'RN001',
            'keyword' => fake()->unique()->words(2, true),
            'theme' => fake()->randomElement(['Perpajakan dan KUP', 'Jasa Hukum']),
        ];
    }
}