<?php

namespace Database\Factories;

use App\Models\Worksheet;
use Illuminate\Database\Eloquent\Factories\Factory;

class WorksheetColumnFactory extends Factory
{
    public function definition(): array
    {
        return [
            'worksheet_id' => Worksheet::factory(),
            'name' => fake()->unique()->words(2, true),
            'type' => 'text',
            'position' => 0,
        ];
    }
}
