<?php

namespace Tests\Unit\Import;

use App\Services\Import\BarangayResolver;
use Tests\TestCase;

class BarangayResolverTest extends TestCase
{
    private function resolver(): BarangayResolver
    {
        return new BarangayResolver([
            'Alegria' => 1,
            'Guadalupe' => 7,
            'La Libertad' => 10,
            'La Paz' => 11,
            'Matin-ao' => 14,
            'Montevideo' => 18,
            'Nueva Vida Norte' => 21,
            'Poblacion Sur' => 24,
            'Tambo-an' => 25,
        ]);
    }

    public function test_exact_match_is_resolved_case_and_space_insensitively(): void
    {
        $result = $this->resolver()->resolve('  gUaDaLuPe ');

        $this->assertSame('resolved', $result['status']);
        $this->assertSame(7, $result['barangay_id']);
        $this->assertSame('exact', $result['matched']);
    }

    public function test_verified_alias_is_resolved_to_the_canonical_barangay(): void
    {
        $resolver = $this->resolver();

        $this->assertSame(7, $resolver->resolve('Guadaupe')['barangay_id']);
        $this->assertSame(11, $resolver->resolve('LaPaz')['barangay_id']);
        $this->assertSame(21, $resolver->resolve('nueve vida norte')['barangay_id']);
        $this->assertSame('alias', $resolver->resolve('tamboan')['matched']);
    }

    public function test_review_value_is_never_auto_mapped(): void
    {
        $result = $this->resolver()->resolve('La Union');

        $this->assertSame('review', $result['status']);
        $this->assertNull($result['barangay_id']);
    }

    public function test_unknown_value_is_reported_as_unknown(): void
    {
        $result = $this->resolver()->resolve('Manila');

        $this->assertSame('unknown', $result['status']);
        $this->assertNull($result['barangay_id']);
    }

    public function test_empty_value_is_missing(): void
    {
        $this->assertSame('missing', $this->resolver()->resolve('')['status']);
        $this->assertSame('missing', $this->resolver()->resolve(null)['status']);
    }
}
