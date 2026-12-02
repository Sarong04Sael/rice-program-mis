<?php

namespace Database\Factories;

use App\Models\Complaint;
use Illuminate\Database\Eloquent\Factories\Factory;

class ComplaintFactory extends Factory
{
    protected $model = Complaint::class;

    public function definition(): array
    {
        return [
            'reference_number' => 'CMP-'.now()->format('Y').'-'
                .str_pad((string) fake()->unique()->numberBetween(1, 999999), 6, '0', STR_PAD_LEFT),
            'farmer_id' => null,
            'complainant_name' => fake()->name(),
            'complainant_rsbsa_number' => null,
            'barangay_id' => null,
            'contact_number' => '09'.fake()->numerify('#########'),
            'category' => fake()->randomElement([
                'Low Yield', 'Seeds', 'Fertilizer', 'Machinery',
                'Irrigation', 'Livestock', 'Fisheries',
                'Technical Support', 'Other',
            ]),
            'description' => fake()->sentence(12),
            'remarks' => null,
            'reported_at' => now()->subDays(fake()->numberBetween(0, 30)),
            'reported_by' => null,
            'assigned_to' => null,
            'investigator_assigned_at' => null,
            'verification_status' => 'Unverified',
            'verified_by' => null,
            'verified_at' => null,
            'status' => 'Pending',
            'resolution' => null,
            'resolution_date' => null,
            'resolution_remarks' => null,
            'referral_destination' => null,
            'referral_reason' => null,
        ];
    }
}
