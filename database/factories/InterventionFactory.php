<?php

namespace Database\Factories;

use App\Models\Agency;
use App\Models\Farmer;
use Illuminate\Database\Eloquent\Factories\Factory;

class InterventionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'farmer_id' => Farmer::factory(),
            'agency_id' => Agency::factory(),
            'type' => fake()->randomElement(
                ['Seeds', 'Fertilizer', 'Machinery', 'Training']),
            'funding_source' => fake()->randomElement(
                ['National', 'Provincial', 'Local']),
            'description' => fake()->sentence(),
            'distribution_date' => fake()->date(),
            'season' => fake()->randomElement(
                ['Wet 2024', 'Dry 2025']),
            'cropping_season' => fake()->randomElement(
                ['Dry Season', 'Wet Season', 'All Seasons']),
            'cropping_year' => fake()->numberBetween(2020, 2026),
        ];
    }
}
