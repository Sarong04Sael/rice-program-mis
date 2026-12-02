<?php

namespace Database\Factories;

use App\Models\Barangay;
use Illuminate\Database\Eloquent\Factories\Factory;

class FarmerFactory extends Factory
{
    public function definition(): array
    {
        return [
            'rsbsa_number'   => fake()->unique()->numerify(
                                    '07-12-12-###-######'),
            'first_name'     => fake()->firstName(),
            'middle_name'    => fake()->lastName(),
            'last_name'      => fake()->lastName(),
            'suffix'         => null,
            'sex'            => fake()->randomElement(
                                    ['Male', 'Female']),
            'birthdate'      => fake()->date('Y-m-d', '-21 years'),
            'contact_number' => '09' . fake()->numerify('#########'),
            'barangay_id'    => Barangay::factory(),
            'farm_location'  => fake()->streetName(),
            'farm_area'      => fake()->randomFloat(2, 0.5, 5),
            'is_duplicate'   => false,
        ];
    }
}