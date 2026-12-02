<?php

namespace Tests\Feature;

use App\Models\Barangay;
use App\Models\Farmer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use ZipArchive;

/**
 * The formatted farmer records .xlsx export.
 *
 * There is no spreadsheet library installed, so the workbook is produced by
 * the app's own OOXML writer. These tests open the generated package with
 * ZipArchive and assert both the simplified column layout and the
 * database-to-column mapping.
 */
class MasterListExcelTest extends TestCase
{
    use RefreshDatabase;

    private const PARTY = 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';

    private function actingAsStaff(): User
    {
        return User::factory()->create(['role' => 'staff']);
    }

    public function test_data_export_maps_farmer_records_to_official_columns(): void
    {
        $barangay = Barangay::factory()->create(['name' => 'Vallehermoso']);

        $farmer = Farmer::factory()->create([
            'barangay_id' => $barangay->id,
            'first_name' => 'Juan',
            'middle_name' => 'Cruz',
            'last_name' => 'Dela Cruz',
            'suffix' => '',
            'rsbsa_number' => '07-0001-600001',
            'sex' => 'Male',
            'birthdate' => '1990-01-15',
            'farm_location' => 'Sitio Valle',
            'farm_area' => 1.5,
            'geotag' => '10.123, 124.456',
        ]);

        $this->actingAs($this->actingAsStaff());

        $sheet = $this->sheetOf(
            $this->get(route('reports.farmers.xlsx'))
                ->assertOk()
                ->assertHeader('content-type', self::PARTY)
                ->streamedContent()
        );

        $cells = $this->cells($sheet);

        $this->assertSame('1', $cells['A7']);
        $this->assertSame('Juan', $cells['B7']);
        $this->assertSame('Cruz', $cells['C7']);
        $this->assertSame('Dela Cruz', $cells['D7']);
        $this->assertSame('07-0001-600001', $cells['E7']);
        $this->assertSame('Vallehermoso', $cells['F7']);
        $this->assertSame('Sitio Valle', $cells['G7']);
        $this->assertSame($this->excelDate('1990-01-15'), $cells['H7']);
        $this->assertSame('1.5', $cells['I7']);
        $this->assertSame('10.123, 124.456', $cells['J7']);
    }

    public function test_data_export_leaves_missing_optional_fields_blank(): void
    {
        Farmer::factory()->create([
            'barangay_id' => Barangay::factory(),
            'birthdate' => null,
            'farm_location' => null,
            'farm_area' => null,
            'geotag' => null,
        ]);

        $this->actingAs($this->actingAsStaff());

        $cells = $this->cells($this->sheetOf(
            $this->get(route('reports.farmers.xlsx'))->assertOk()->streamedContent()
        ));

        // No fabricated values: absent address/birthdate/area/geotag stay empty.
        $this->assertArrayNotHasKey('G7', $cells);
        $this->assertArrayNotHasKey('H7', $cells);
        $this->assertArrayNotHasKey('I7', $cells);
        $this->assertArrayNotHasKey('J7', $cells);
    }

    public function test_data_export_uses_requested_title_and_municipality(): void
    {
        Farmer::factory()->create();

        $this->actingAs($this->actingAsStaff());

        $sheet = $this->sheetOf(
            $this->get(route('reports.farmers.xlsx', [
                'title' => 'INORGANIC FERTILIZER',
                'municipality' => 'CARMEN',
            ]))->assertOk()->streamedContent()
        );

        $this->assertStringContainsString('INORGANIC FERTILIZER', $sheet);
        $this->assertStringContainsString('MUNICIPALITY: CARMEN', $sheet);
    }

    // ── Helpers ──────────────────────────────────────────

    private function sheetOf(string $binary): string
    {
        return $this->entry($binary, 'xl/worksheets/sheet1.xml');
    }

    private function entry(string $binary, string $name): string
    {
        $path = tempnam(sys_get_temp_dir(), 'ml_xlsx_');
        file_put_contents($path, $binary);

        $zip = new ZipArchive;
        $zip->open($path);
        $contents = (string) $zip->getFromName($name);
        $zip->close();
        @unlink($path);

        return $contents;
    }

    /**
     * Map of cell reference => display value.
     *
     * @return array<string, string>
     */
    private function cells(string $sheetXml): array
    {
        $doc = new \DOMDocument;
        $doc->loadXML($sheetXml);

        $xpath = new \DOMXPath($doc);
        $xpath->registerNamespace('m', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');

        $cells = [];

        foreach ($xpath->query('//m:c') as $cell) {
            $ref = $cell->getAttribute('r');
            $text = $cell->getElementsByTagName('t')->item(0);
            $value = $cell->getElementsByTagName('v')->item(0);

            if ($text !== null) {
                $cells[$ref] = $text->nodeValue;
            } elseif ($value !== null) {
                $cells[$ref] = $value->nodeValue;
            }
        }

        return $cells;
    }

    private function excelDate(string $date): string
    {
        $value = new \DateTimeImmutable($date, new \DateTimeZone('UTC'));
        $epoch = new \DateTimeImmutable('1899-12-30', new \DateTimeZone('UTC'));

        return (string) (($value->getTimestamp() - $epoch->getTimestamp()) / 86400);
    }
}
