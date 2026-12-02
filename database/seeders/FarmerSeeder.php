<?php

namespace Database\Seeders;

use App\Models\Barangay;
use App\Models\Farmer;
use Illuminate\Database\Seeder;

class FarmerSeeder extends Seeder
{
    public function run(): void
    {
        $barangayIds = Barangay::pluck('id')->toArray();

        for ($i = 1; $i <= 60; $i++) {

            $isMale = fake()->boolean();

            Farmer::create([
                'rsbsa_number'   => sprintf('07-12-12-007-%06d', $i),
                'first_name'     => fake()->firstName($isMale ? 'male' : 'female'),
                'middle_name'    => fake()->lastName(),
                'last_name'      => fake()->lastName(),
                'suffix'         => fake()->boolean(10)
                                        ? fake()->randomElement(['Jr.', 'Sr.', 'III'])
                                        : null,
                'sex'            => $isMale ? 'Male' : 'Female',
                'birthdate'      => fake()->dateTimeBetween(
                                        '-65 years',
                                        '-21 years'
                                     )->format('Y-m-d'),
                'contact_number' => '09' . fake()->numerify('#########'),
                'barangay_id'    => fake()->randomElement($barangayIds),
                'farm_location'  => null,
                'farm_area'      => fake()->randomFloat(2, 0.25, 5.00),
                'is_duplicate'   => false,
            ]);
        }

        // ── Inject a few intentional duplicates ─────────────
        $sample = Farmer::inRandomOrder()->first();

        if ($sample) {
            Farmer::create([
                'rsbsa_number'   => '07-12-12-007-999001',
                'first_name'     => $sample->first_name,
                'middle_name'    => $sample->middle_name,
                'last_name'      => $sample->last_name,
                'sex'            => $sample->sex,
                'birthdate'      => $sample->birthdate,
                'contact_number' => $sample->contact_number,
                'barangay_id'    => $sample->barangay_id,
                'farm_location'  => $sample->farm_location,
                'farm_area'      => $sample->farm_area,
                'is_duplicate'   => true,
            ]);
        }
    }
}