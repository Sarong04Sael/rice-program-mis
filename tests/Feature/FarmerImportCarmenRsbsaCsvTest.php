<?php

namespace Tests\Feature;

use App\Models\Barangay;
use App\Models\Farmer;
use App\Models\User;
use App\Services\FarmerImportService;
use App\Support\WorksheetSpreadsheetReader;
use Database\Seeders\BarangaySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class FarmerImportCarmenRsbsaCsvTest extends TestCase
{
    use RefreshDatabase;

    private function carmenCsvPath(): string
    {
        return base_path('reference-files/CARMEN RSBSA -as-of-Oct 8, 2025  (Autosaved).csv');
    }

    private function seedCarmenBarangays(): void
    {
        $this->seed(BarangaySeeder::class);
    }

    public function test_it_maps_the_actual_carmen_rsbsa_csv_headers_case_and_whitespace_tolerant(): void
    {
        $this->seedCarmenBarangays();

        $service = app(FarmerImportService::class);
        $rows = app(WorksheetSpreadsheetReader::class)->rowsFromPath($this->carmenCsvPath(), 'csv');

        $analysis = $service->analyze($rows);

        $this->assertNotNull($analysis['header_row']);
        $this->assertArrayHasKey('first_name', $analysis['headers']);
        $this->assertArrayHasKey('middle_name', $analysis['headers']);
        $this->assertArrayHasKey('last_name', $analysis['headers']);
        $this->assertArrayHasKey('rsbsa_number', $analysis['headers']);
        $this->assertArrayHasKey('barangay', $analysis['headers']);
        $this->assertArrayHasKey('farm_location', $analysis['headers']);
        $this->assertArrayHasKey('birthdate', $analysis['headers']);
        $this->assertArrayHasKey('farm_area', $analysis['headers']);
        $this->assertArrayHasKey('geotag', $analysis['headers']);
    }

    public function test_it_maps_farmer_address_1_and_required_name_fields_from_actual_csv(): void
    {
        $this->seedCarmenBarangays();

        $rows = app(WorksheetSpreadsheetReader::class)->rowsFromPath($this->carmenCsvPath(), 'csv');
        $result = app(FarmerImportService::class)->import($rows);

        $this->assertDatabaseHas('farmers', [
            'first_name' => 'ALMERTO',
            'middle_name' => 'MERTO',
            'last_name' => 'ABELLA',
            'rsbsa_number' => '07-12-12-007-000049',
            'farm_location' => 'EL SALVADOR',
        ]);

        $farmer = Farmer::where('rsbsa_number', '07-12-12-007-000049')->firstOrFail();
        $this->assertSame('El Salvador', $farmer->barangay?->name);
        $this->assertEqualsWithDelta(0.1, (float) $farmer->farm_area, 0.0001);
        $this->assertSame(526, $result['imported']);
    }

    public function test_actual_carmen_csv_preview_reports_totals_invalid_barangays_and_missing_fields(): void
    {
        $this->seedCarmenBarangays();
        $admin = User::factory()->admin()->create();

        $csv = file_get_contents($this->carmenCsvPath());

        $response = $this->actingAs($admin)->postJson(route('farmers.import.preview'), [
            'spreadsheet' => UploadedFile::fake()->createWithContent('carmen.csv', $csv),
        ]);

        $response->assertOk()->assertJson(['ok' => true]);

        $data = $response->json();
        // 533 lines total including header: 526 non-blank data rows are valid;
        // 6 lines are fully blank and are ignored (not treated as invalid records).
        $this->assertSame(526, $data['total_rows']);
        $this->assertSame(526, $data['valid_records']);
        $this->assertSame(0, $data['invalid_records']);
        $this->assertSame([], $data['invalid_barangays']);
        $this->assertSame([], $data['missing_required_fields']);

        foreach ($data['missing_required_fields'] as $item) {
            $this->assertArrayHasKey('row', $item);
            $this->assertArrayHasKey('fields', $item);
        }

        $this->assertDatabaseCount('farmers', 0);
    }

    public function test_actual_carmen_csv_import_creates_only_valid_records_without_duplicates_and_preserves_transaction_safety(): void
    {
        $this->seedCarmenBarangays();
        $admin = User::factory()->admin()->create();

        Farmer::factory()->create([
            'rsbsa_number' => '07-12-12-007-000049',
            'barangay_id' => Barangay::where('name', 'El Salvador')->value('id'),
        ]);

        $csv = file_get_contents($this->carmenCsvPath());

        $this->actingAs($admin)
            ->post(route('farmers.import'), [
                'spreadsheet' => UploadedFile::fake()->createWithContent('carmen.csv', $csv),
            ])
            ->assertRedirect(route('farmers.index'));

        $this->assertDatabaseCount('farmers', 526);
        $this->assertSame(1, Farmer::withTrashed()->where('rsbsa_number', '07-12-12-007-000049')->count());
    }

    public function test_corrupt_xlsx_preview_returns_a_validation_error_instead_of_a_server_error(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->postJson(route('farmers.import.preview'), [
            'spreadsheet' => UploadedFile::fake()->createWithContent('broken.xlsx', 'not a valid workbook'),
        ]);

        $response->assertStatus(422)->assertJson(['ok' => false]);
        $this->assertStringContainsString(
            'could not be opened as an Excel workbook',
            (string) $response->json('message')
        );
    }

    public function test_corrupt_xlsx_import_redirects_with_an_error_and_creates_nothing(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('farmers.import'), [
                'spreadsheet' => UploadedFile::fake()->createWithContent('broken.xlsx', 'not a valid workbook'),
            ])
            ->assertRedirect(route('farmers.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseCount('farmers', 0);
    }

    public function test_preview_reports_exact_invalid_barangay_and_row_number(): void
    {
        $this->seedCarmenBarangays();
        $admin = User::factory()->admin()->create();

        $csv = implode("\n", [
            'FIRST NAME,MIDDLE NAME,LAST NAME,SYSTEM_GENERATED_RSBSA_NUMBER,FARMER ADDRESS 1,FARM ADDRESS 1,BIRTHDATE,FARM AREA,GEOTAG',
            'JUAN,,CRUZ,07-12-12-999-000001,UNKNOWN PLACE,UNKNOWN PLACE,1/1/1990,1,',
        ]);

        $response = $this->actingAs($admin)->postJson(route('farmers.import.preview'), [
            'spreadsheet' => UploadedFile::fake()->createWithContent('bad_barangay.csv', $csv),
        ]);

        $response->assertOk();
        $data = $response->json();
        $this->assertSame(1, $data['total_rows']);
        $this->assertSame(0, $data['valid_records']);
        $this->assertSame(1, $data['invalid_records']);
        $this->assertSame([['row' => 2, 'value' => 'UNKNOWN PLACE', 'status' => 'unknown']], $data['invalid_barangays']);
        $this->assertStringContainsString('Row 2', $data['errors'][0] ?? '');
        $this->assertStringContainsString('UNKNOWN PLACE', $data['errors'][0] ?? '');
    }
}