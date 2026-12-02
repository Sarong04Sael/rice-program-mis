<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Reference data (order matters)
        $this->call([
            AgencySeeder::class,
            BarangaySeeder::class,
            InterventionItemSeeder::class,
        ]);

        // Default accounts. Passwords come from the environment so a fresh
        // install never ships with a known/default credential. Set
        // SEED_ADMIN_PASSWORD / SEED_STAFF_PASSWORD explicitly, otherwise a
        // cryptographically-random password is generated and printed once.
        $adminPassword = env('SEED_ADMIN_PASSWORD', Str::password(16));
        $staffPassword = env('SEED_STAFF_PASSWORD', Str::password(16));

        User::updateOrCreate(
            ['email' => 'admin@da.gov.ph'],
            [
                'name'      => 'DA Admin',
                'password'  => Hash::make($adminPassword),
                'role'      => 'admin',
                'agency_id' => 1,
            ]
        );

        User::updateOrCreate(
            ['email' => 'staff@da.gov.ph'],
            [
                'name'      => 'DA Staff',
                'password'  => Hash::make($staffPassword),
                'role'      => 'staff',
                'agency_id' => 1,
            ]
        );

        if (! env('SEED_ADMIN_PASSWORD')) {
            $this->command->warn('Generated admin password (admin@da.gov.ph): '.$adminPassword);
        }
        if (! env('SEED_STAFF_PASSWORD')) {
            $this->command->warn('Generated staff password (staff@da.gov.ph): '.$staffPassword);
        }

        // Transactional data
        $this->call([
            FarmerSeeder::class,
            InterventionSeeder::class,
        ]);
    }
}