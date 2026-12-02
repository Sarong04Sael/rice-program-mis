<?php

namespace Tests\Unit;

use Tests\TestCase;

class BarangayAliasConfigTest extends TestCase
{
    /**
     * The exact barangay names seeded by BarangaySeeder (Carmen, Bohol).
     *
     * @return array<int, string>
     */
    private function seededBarangays(): array
    {
        return [
            'Alegria', 'Bicao', 'Buenavista', 'Buenos Aires', 'Calatrava',
            'El Progreso', 'El Salvador', 'Guadalupe', 'Katipunan',
            'La Libertad', 'La Paz', 'La Salvacion', 'La Victoria', 'Matin-ao',
            'Montehermoso', 'Montesuerte', 'Montesunting', 'Montevideo',
            'Nueva Fuerza', 'Nueva Vida Este', 'Nueva Vida Norte',
            'Nueva Vida Sur', 'Poblacion Norte', 'Poblacion Sur', 'Tambo-an',
            'Vallehermoso', 'Villaflor', 'Villafuerte', 'Villarcayo',
        ];
    }

    public function test_configured_aliases_are_not_empty(): void
    {
        $this->assertNotEmpty(config('rice.barangays.aliases'));
    }

    public function test_every_alias_target_is_a_seeded_barangay(): void
    {
        $seeded = $this->seededBarangays();

        foreach ((array) config('rice.barangays.aliases') as $source => $target) {
            $this->assertContains(
                $target,
                $seeded,
                "Alias '{$source}' points at unverified barangay '{$target}'."
            );
        }
    }

    public function test_alias_keys_are_already_normalized(): void
    {
        foreach (array_keys((array) config('rice.barangays.aliases')) as $key) {
            $normalized = preg_replace('/\s+/', ' ', strtolower(trim($key)));

            $this->assertSame($normalized, $key);
        }
    }

    public function test_alias_keys_do_not_reuse_an_exact_seeded_name(): void
    {
        $seeded = array_map('strtolower', $this->seededBarangays());

        foreach (array_keys((array) config('rice.barangays.aliases')) as $key) {
            $this->assertNotContains($key, $seeded);
        }
    }

    public function test_review_list_is_disjoint_from_the_verified_aliases(): void
    {
        $aliasKeys = array_keys((array) config('rice.barangays.aliases'));

        foreach ((array) config('rice.barangays.review') as $entry) {
            $this->assertNotContains($entry, $aliasKeys);
        }
    }
}
