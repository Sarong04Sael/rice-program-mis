<?php

namespace Tests\Unit;

use App\Models\Barangay;
use App\Models\Farmer;
use App\Services\DuplicateDetectionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DuplicateDetectionTest extends TestCase
{
    use RefreshDatabase;

    private function service(): DuplicateDetectionService
    {
        return app(DuplicateDetectionService::class);
    }

    private function row(array $overrides = []): array
    {
        return array_merge([
            'rsbsa_number' => null,
            'first_name' => 'Juan',
            'middle_name' => 'Dela',
            'last_name' => 'Cruz',
            'suffix' => null,
            'sex' => 'Male',
            'birthdate' => '1990-05-21',
            'contact_number' => null,
            'barangay_id' => 1,
            'farm_location' => null,
            'farm_area' => 1.5,
        ], $overrides);
    }

    public function test_clean_rows_are_returned_for_insertion(): void
    {
        $barangay = Barangay::factory()->create();
        $rows = [
            $this->row(['barangay_id' => $barangay->id]),
            $this->row([
                'first_name' => 'Maria',
                'last_name' => 'Santos',
                'barangay_id' => $barangay->id,
            ]),
        ];

        $result = $this->service()->classifyBatch($rows);

        $this->assertCount(2, $result['to_create']);
        $this->assertEmpty($result['duplicates']);
    }

    public function test_exact_marketing_identity_match_is_flagged_as_duplicate(): void
    {
        $barangay = Barangay::factory()->create();
        Farmer::factory()->create([
            'first_name' => 'Juan',
            'last_name' => 'Cruz',
            'birthdate' => '1990-05-21',
            'barangay_id' => $barangay->id,
            'is_duplicate' => false,
        ]);

        $result = $this->service()->classifyBatch([
            $this->row(['barangay_id' => $barangay->id]),
        ]);

        $this->assertCount(1, $result['to_create']);
        $this->assertSame(1, $result['duplicates']);
        $this->assertTrue($result['to_create'][0]['is_duplicate']);
    }

    public function test_matching_rsbsa_number_is_skipped_as_duplicate(): void
    {
        $barangay = Barangay::factory()->create();
        Farmer::factory()->create([
            'rsbsa_number' => '07-0001-123456',
            'barangay_id' => $barangay->id,
        ]);

        $result = $this->service()->classifyBatch([
            $this->row([
                'rsbsa_number' => '07-0001-123456',
                'barangay_id' => $barangay->id,
            ]),
        ]);

        $this->assertEmpty($result['to_create']);
        $this->assertSame(1, $result['duplicates']);
    }

    public function test_normalization_makes_duplicate_detection_case_insensitive(): void
    {
        $barangay = Barangay::factory()->create();
        Farmer::factory()->create([
            'first_name' => 'juan',
            'last_name' => 'CRUZ',
            'birthdate' => '1990-05-21',
            'barangay_id' => $barangay->id,
        ]);

        $result = $this->service()->classifyBatch([
            $this->row(['barangay_id' => $barangay->id]),
        ]);

        $this->assertCount(1, $result['to_create']);
        $this->assertSame(1, $result['duplicates']);
        $this->assertTrue($result['to_create'][0]['is_duplicate']);
    }

    public function test_duplicates_within_the_same_batch_are_only_inserted_once(): void
    {
        $barangay = Barangay::factory()->create();
        $rows = [
            $this->row(['barangay_id' => $barangay->id]),
            $this->row(['barangay_id' => $barangay->id]),
        ];

        $result = $this->service()->classifyBatch($rows);

        $this->assertCount(2, $result['to_create']);
        $this->assertSame(1, $result['duplicates']);
        $this->assertFalse($result['to_create'][0]['is_duplicate']);
        $this->assertTrue($result['to_create'][1]['is_duplicate']);
    }

    public function test_same_identity_in_different_barangay_is_not_a_duplicate(): void
    {
        $barangayA = Barangay::factory()->create();
        $barangayB = Barangay::factory()->create();

        $result = $this->service()->classifyBatch([
            $this->row(['barangay_id' => $barangayA->id]),
            $this->row(['barangay_id' => $barangayB->id]),
        ]);

        $this->assertCount(2, $result['to_create']);
        $this->assertEmpty($result['duplicates']);
    }
}
