<?php

namespace Database\Factories;

use App\Models\WorksheetColumn;
use App\Models\WorksheetRecord;
use Illuminate\Database\Eloquent\Factories\Factory;

class WorksheetCellFactory extends Factory
{
    public function definition(): array
    {
        return [
            'record_id' => WorksheetRecord::factory(),
            'column_id' => WorksheetColumn::factory(),
            'value' => fake()->word(),
        ];
    }
}
