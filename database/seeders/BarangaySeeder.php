<?php

namespace Database\Seeders;

use App\Models\Barangay;
use Illuminate\Database\Seeder;

class BarangaySeeder extends Seeder
{
    public function run(): void
    {
        $barangays = [
            'Alegria',
            'Bicao',
            'Buenavista',
            'Buenos Aires',
            'Calatrava',
            'El Progreso',
            'El Salvador',
            'Guadalupe',
            'Katipunan',
            'La Libertad',
            'La Paz',
            'La Salvacion',
            'La Victoria',
            'Matin-ao',
            'Montehermoso',
            'Montesuerte',
            'Montesunting',
            'Montevideo',
            'Nueva Fuerza',
            'Nueva Vida Este',
            'Nueva Vida Norte',
            'Nueva Vida Sur',
            'Poblacion Norte',
            'Poblacion Sur',
            'Tambo-an',
            'Vallehermoso',
            'Villaflor',
            'Villafuerte',
            'Villarcayo',
        ];

        foreach ($barangays as $name) {
            Barangay::create(['name' => $name]);
        }
    }
}