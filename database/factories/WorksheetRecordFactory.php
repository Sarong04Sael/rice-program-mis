<?php

namespace Database\Factories;

use App\Models\Worksheet;
use Illuminate\Database\Eloquent\Factories\Factory;

class WorksheetRecordFactory extends Factory
{
    public function definition(): array
    {
        return [
            'worksheet_id' => Worksheet::factory(),
            'position' => 0,
        ];
    }
}
