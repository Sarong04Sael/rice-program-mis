<?php

namespace Database\Seeders;

use App\Models\Agency;
use App\Models\Farmer;
use App\Models\Intervention;
use Illuminate\Database\Seeder;

class InterventionSeeder extends Seeder
{
    public function run(): void
    {
        $farmerIds = Farmer::pluck('id')->toArray();
        $agencyIds = Agency::pluck('id')->toArray();
        $types = ['Seeds', 'Fertilizer', 'Machinery', 'Training'];
        $funding = ['National', 'Provincial', 'Local'];
        $seasons = ['Wet 2024', 'Dry 2025', 'Wet 2025'];

        $descriptions = [
            'Seeds' => [
                '10 bags inbred rice seeds',
                '5 bags hybrid rice seeds',
                '8 bags certified seeds',
            ],
            'Fertilizer' => [
                '2 sacks urea fertilizer',
                '3 sacks complete fertilizer (14-14-14)',
                '1 sack potash fertilizer',
            ],
            'Machinery' => [
                'Hand tractor allocation',
                'Rice thresher unit',
                'Water pump unit',
            ],
            'Training' => [
                'Good Agricultural Practices seminar',
                'Pest management training',
                'Organic farming workshop',
            ],
        ];

        // Create 150 random interventions
        for ($i = 1; $i <= 150; $i++) {
            $type = fake()->randomElement($types);

            Intervention::create([
                'farmer_id' => fake()->randomElement($farmerIds),
                'agency_id' => fake()->randomElement($agencyIds),
                'type' => $type,
                'funding_source' => fake()->randomElement($funding),
                'description' => fake()->randomElement(
                    $descriptions[$type]),
                'distribution_date' => fake()->dateTimeBetween(
                    '-1 year', 'now')
                    ->format('Y-m-d'),
                'season' => fake()->randomElement($seasons),
            ]);
        }
    }
}
