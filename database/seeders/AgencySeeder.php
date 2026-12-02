<?php

namespace Database\Seeders;

use App\Models\Agency;
use Illuminate\Database\Seeder;

class AgencySeeder extends Seeder
{
    public function run(): void
    {
        $agencies = [
            ['name' => 'Department of Agriculture',
                'abbreviation' => 'DA'],
            ['name' => 'Office of the Provincial Agriculturist',
                'abbreviation' => 'OPA'],
            ['name' => 'Local Government Unit',
                'abbreviation' => 'LGU'],
            ['name' => 'Rice Competitiveness Enhancement Fund',
                'abbreviation' => 'RCEF'],
            ['name' => 'Bureau of Soils and Water Management',
                'abbreviation' => 'BSWM'],
            ['name' => 'Philippine Center for Postharvest Development and Mechanization',
                'abbreviation' => 'PHILMECH'],
        ];

        // firstOrCreate keeps re-runs idempotent: existing agencies are never
        // duplicated or overwritten.
        foreach ($agencies as $agency) {
            Agency::firstOrCreate(
                ['abbreviation' => $agency['abbreviation']],
                ['name' => $agency['name']]
            );
        }
    }
}
