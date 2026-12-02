<?php

namespace Tests\Feature;

use App\Models\Barangay;
use App\Models\Farmer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;
use ZipArchive;

class FarmerRecordsToolbarTest extends TestCase
{
    use RefreshDatabase;

    private const XLSX = 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';

    private function actingAsAdmin(): User
    {
        return User::factory()->admin()->create();
    }

    private function actingAsStaff(): User
    {
        return User::factory()->create(['role' => 'staff']);
    }

    public function test_farmer_records_page_renders_the_action_toolbar(): void
    {
        $this->actingAs($this->actingAsAdmin())
            ->get(route('farmers.index'))
            ->assertOk()
            ->assertSee('Edit')
            ->assertSee('Columns')
            ->assertSee('Export')
            ->assertSee('Import')
            ->assertSee('Archive')
            ->assertSee('Delete')
            ->assertSee('Select all farmers on this page', false)
            ->assertSee('matchingTotal', false)
            ->assertSee('selectAllMatching', false);
    }

    public function test_export_uses_selected_farmers_only(): void
    {
        $selected = Farmer::factory()->create(['first_name' => 'SELECTEDFARMER']);
        $other = Farmer::factory()->create(['first_name' => 'OTHERFARMER']);

        $this->actingAs($this->actingAsAdmin());

        $sheet = $this->sheetOf(
            $this->get(route('farmers.export', ['ids' => [$selected->id]]))
                ->assertOk()
                ->assertHeader('content-type', self::XLSX)
                ->streamedContent()
        );

        $this->assertStringContainsString('SELECTEDFARMER', $sheet);
        $this->assertStringNotContainsString('OTHERFARMER', $sheet);
        $this->assertStringNotContainsString((string) $other->rsbsa_number, $sheet);
    }

    public function test_export_without_selection_uses_the_current_filter(): void
    {
        $barangay = Barangay::factory()->create(['name' => 'Filterville']);
        $matching = Farmer::factory()->create([
            'barangay_id' => $barangay->id,
            'first_name' => 'MATCHINGROW',
        ]);
        Farmer::factory()->create(['first_name' => 'UNRELATEDROW']);

        $this->actingAs($this->actingAsAdmin());

        $sheet = $this->sheetOf(
            $this->get(route('farmers.export', ['barangay_id' => $barangay->id]))
                ->assertOk()
                ->streamedContent()
        );

        $this->assertStringContainsString('MATCHINGROW', $sheet);
        $this->assertStringNotContainsString('UNRELATEDROW', $sheet);
        $this->assertSame($barangay->name, $this->cell($sheet, 'F7'));
        $this->assertSame('MATCHINGROW', $this->cell($sheet, 'B7'));
    }

    public function test_admin_can_archive_and_restore_selected_farmers(): void
    {
        $admin = $this->actingAsAdmin();
        $farmer = Farmer::factory()->create();

        $this->actingAs($admin)
            ->from(route('farmers.index'))
            ->patch(route('farmers.archive'), ['ids' => [$farmer->id]])
            ->assertRedirect(route('farmers.index'));

        $this->assertNotNull($farmer->refresh()->archived_at);

        $this->actingAs($admin)
            ->get(route('farmers.index'))
            ->assertDontSee($farmer->rsbsa_number);

        $this->actingAs($admin)
            ->get(route('farmers.index', ['archived' => 1]))
            ->assertSee($farmer->rsbsa_number);

        $this->actingAs($admin)
            ->from(route('farmers.index', ['archived' => 1]))
            ->patch(route('farmers.restore'), ['ids' => [$farmer->id]])
            ->assertRedirect(route('farmers.index', ['archived' => 1]));

        $this->assertNull($farmer->refresh()->archived_at);
    }

    public function test_staff_cannot_bulk_delete_farmers(): void
    {
        $staff = $this->actingAsStaff();
        $farmer = Farmer::factory()->create();

        $this->actingAs($staff)
            ->delete(route('farmers.destroy-selected'), ['ids' => [$farmer->id]])
            ->assertForbidden();

        $this->assertNotSoftDeleted('farmers', ['id' => $farmer->id]);
    }

    public function test_admin_can_bulk_delete_farmers_with_the_existing_trash_mechanism(): void
    {
        $admin = $this->actingAsAdmin();
        $first = Farmer::factory()->create();
        $second = Farmer::factory()->create();

        $this->actingAs($admin)
            ->from(route('farmers.index'))
            ->delete(route('farmers.destroy-selected'), [
                'ids' => [$first->id, $second->id],
            ])
            ->assertRedirect(route('farmers.index'));

        $this->assertSoftDeleted('farmers', ['id' => $first->id]);
        $this->assertSoftDeleted('farmers', ['id' => $second->id]);
        $this->assertDatabaseHas('farmers', ['id' => $first->id]);
    }

    public function test_import_creates_farmers_from_a_csv_file(): void
    {
        $admin = $this->actingAsAdmin();
        $barangay = Barangay::factory()->create(['name' => 'Poblacion']);

        $csv = implode("\n", [
            'First Name,Last Name,Barangay,Sex,Birthdate,Farm Area,RSBSA No.',
            'JUAN,CRUZ,Poblacion,Male,1990-01-02,1.5,07-12-12-007-000001',
            'MARIA,SANTOS,Poblacion,Female,,2,07-12-12-007-000002',
        ]);

        $this->actingAs($admin)
            ->post(route('farmers.import'), [
                'spreadsheet' => UploadedFile::fake()->createWithContent('farmers.csv', $csv),
            ])
            ->assertRedirect(route('farmers.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('farmers', [
            'first_name' => 'JUAN',
            'last_name' => 'CRUZ',
            'barangay_id' => $barangay->id,
            'sex' => 'Male',
            'rsbsa_number' => '07-12-12-007-000001',
        ]);

        $this->assertDatabaseHas('farmers', [
            'first_name' => 'MARIA',
            'last_name' => 'SANTOS',
            'sex' => 'Female',
            'rsbsa_number' => '07-12-12-007-000002',
        ]);
    }

    public function test_import_skips_duplicate_rsbsa_numbers_and_unknown_barangays(): void
    {
        $admin = $this->actingAsAdmin();
        $barangay = Barangay::factory()->create(['name' => 'Poblacion']);
        Farmer::factory()->create(['rsbsa_number' => '07-12-12-007-000009']);

        $csv = implode("\n", [
            'First Name,Last Name,Barangay,RSBSA No.',
            'DUPLICATE,ROW,Poblacion,07-12-12-007-000009',
            'UNKNOWN,PLACE,Nowhere,07-12-12-007-000010',
            'VALID,ROW,Poblacion,07-12-12-007-000011',
        ]);

        $this->actingAs($admin)
            ->post(route('farmers.import'), [
                'spreadsheet' => UploadedFile::fake()->createWithContent('farmers.csv', $csv),
            ])
            ->assertRedirect(route('farmers.index'));

        $this->assertDatabaseMissing('farmers', ['first_name' => 'DUPLICATE']);
        $this->assertDatabaseMissing('farmers', ['first_name' => 'UNKNOWN']);
        $this->assertDatabaseHas('farmers', [
            'first_name' => 'VALID',
            'barangay_id' => $barangay->id,
        ]);
    }

    public function test_export_can_select_all_records_matching_current_filter(): void
    {
        $barangay = Barangay::factory()->create(['name' => 'Matchtown']);
        Farmer::factory()->create(['barangay_id' => $barangay->id, 'first_name' => 'FILTEREDONE']);
        Farmer::factory()->create(['barangay_id' => $barangay->id, 'first_name' => 'FILTEREDTWO']);
        Farmer::factory()->create(['first_name' => 'OUTSIDEFILTER']);

        $this->actingAs($this->actingAsAdmin());

        $sheet = $this->sheetOf(
            $this->get(route('farmers.export', [
                'barangay_id' => $barangay->id,
                'select_all_matching' => 1,
            ]))->assertOk()->streamedContent()
        );

        $this->assertStringContainsString('FILTEREDONE', $sheet);
        $this->assertStringContainsString('FILTEREDTWO', $sheet);
        $this->assertStringNotContainsString('OUTSIDEFILTER', $sheet);
    }

    public function test_admin_can_bulk_delete_all_records_matching_current_filter(): void
    {
        $admin = $this->actingAsAdmin();
        $barangay = Barangay::factory()->create();
        $first = Farmer::factory()->create(['barangay_id' => $barangay->id]);
        $second = Farmer::factory()->create(['barangay_id' => $barangay->id]);
        $other = Farmer::factory()->create();

        $this->actingAs($admin)
            ->from(route('farmers.index', ['barangay_id' => $barangay->id]))
            ->delete(route('farmers.destroy-selected'), [
                'select_all_matching' => 1,
                'barangay_id' => $barangay->id,
            ])
            ->assertRedirect(route('farmers.index', ['barangay_id' => $barangay->id]));

        $this->assertSoftDeleted('farmers', ['id' => $first->id]);
        $this->assertSoftDeleted('farmers', ['id' => $second->id]);
        $this->assertNotSoftDeleted('farmers', ['id' => $other->id]);
    }

    public function test_admin_can_archive_all_records_matching_current_filter(): void
    {
        $admin = $this->actingAsAdmin();
        $barangay = Barangay::factory()->create();
        $first = Farmer::factory()->create(['barangay_id' => $barangay->id]);
        $other = Farmer::factory()->create();

        $this->actingAs($admin)
            ->patch(route('farmers.archive'), [
                'select_all_matching' => 1,
                'barangay_id' => $barangay->id,
            ])
            ->assertRedirect();

        $this->assertNotNull($first->refresh()->archived_at);
        $this->assertNull($other->refresh()->archived_at);
    }

    private function sheetOf(string $binary): string
    {
        $path = tempnam(sys_get_temp_dir(), 'farmer_xlsx_');
        file_put_contents($path, $binary);

        $zip = new ZipArchive;
        $this->assertTrue($zip->open($path) === true);
        $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();
        @unlink($path);

        $this->assertIsString($sheet);

        return $sheet;
    }

    private function cell(string $sheet, string $reference): ?string
    {
        if (! preg_match('/<c r="'.$reference.'"[^>]*>(.*?)<\/c>/s', $sheet, $matches)) {
            return null;
        }

        if (! preg_match('/<t[^>]*>(.*?)<\/t>/s', $matches[1], $text)) {
            return null;
        }

        return html_entity_decode($text[1], ENT_QUOTES | ENT_XML1, 'UTF-8');
    }
}
