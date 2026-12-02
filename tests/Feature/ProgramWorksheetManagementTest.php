<?php

namespace Tests\Feature;

use App\Models\Program;
use App\Models\User;
use App\Models\Worksheet;
use App\Models\WorksheetColumn;
use App\Models\WorksheetRecord;
use App\Support\WorksheetExcel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;
use ZipArchive;

class ProgramWorksheetManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    private function admin(): User
    {
        $user = User::factory()->admin()->create();
        $this->actingAs($user);

        return $user;
    }

    private function staff(): User
    {
        $user = User::factory()->create(['role' => 'staff']);
        $this->actingAs($user);

        return $user;
    }

    private function importToken(TestResponse $response): string
    {
        $location = (string) $response->headers->get('Location');
        $path = (string) parse_url($location, PHP_URL_PATH);
        $segments = explode('/', trim($path, '/'));

        return (string) end($segments);
    }

    public function test_guest_cannot_access_programs(): void
    {
        $this->get(route('programs.index'))->assertRedirect(route('login'));
    }

    public function test_program_pages_render_without_errors(): void
    {
        $this->admin();

        $program = Program::factory()->create(['name' => 'Hybrid Rice Seeds']);

        $this->get(route('programs.index'))
            ->assertOk()
            ->assertSee('Hybrid Rice Seeds')
            ->assertSee('Programs')
            ->assertDontSee('CSV Uploads')
            ->assertDontSee('Legacy CSV uploads');
        $this->get(route('programs.create'))->assertOk();
        $this->get(route('programs.show', $program))->assertOk();
        $this->get(route('programs.edit', $program))->assertOk();
    }

    public function test_program_show_page_provides_alpine_scope_for_worksheet_actions(): void
    {
        $this->admin();

        $program = Program::factory()->create(['name' => 'Carmen RSBSA Masterlist']);

        $response = $this->get(route('programs.show', $program));
        $response->assertOk();

        $dom = new \DOMDocument;
        libxml_use_internal_errors(true);
        $dom->loadHTML($response->getContent());
        libxml_clear_errors();

        $xpath = new \DOMXPath($dom);

        $trigger = $xpath->query('//button[contains(normalize-space(.), "+ Add Worksheet")]')->item(0);
        $this->assertNotNull($trigger, 'The Add Worksheet trigger is missing.');

        $hasScope = false;
        $node = $trigger;

        while ($node instanceof \DOMElement) {
            if ($node->hasAttribute('x-data')) {
                $hasScope = true;
                break;
            }

            $node = $node->parentNode;
        }

        $this->assertTrue($hasScope, 'The Add Worksheet trigger must be inside an Alpine x-data scope.');

        $form = $xpath->query('//form[.//input[@name="_form" and @value="add-worksheet"]]')->item(0);
        $this->assertNotNull($form, 'The Add Worksheet form is missing.');
        $this->assertStringContainsString(route('worksheets.store', $program), $form->getAttribute('action'));
    }

    public function test_staff_can_create_program_and_it_persists(): void
    {
        $staff = $this->staff();

        $response = $this->post(route('programs.store'), [
            'name' => 'Hybrid Rice Seeds',
            'description' => 'Seed distribution program',
        ]);

        $program = Program::firstOrFail();

        $response->assertRedirect(route('programs.show', $program));
        $this->assertSame('Hybrid Rice Seeds', $program->name);
        $this->assertSame($staff->id, $program->created_by);
        $this->assertDatabaseHas('programs', ['name' => 'Hybrid Rice Seeds']);
    }

    public function test_program_names_must_be_unique_and_not_blank(): void
    {
        $this->admin();

        Program::factory()->create(['name' => 'Inorganic Fertilizer']);

        $this->post(route('programs.store'), ['name' => 'Inorganic Fertilizer'])
            ->assertSessionHasErrors('name');

        $this->post(route('programs.store'), ['name' => '   '])
            ->assertSessionHasErrors('name');

        $this->assertSame(1, Program::count());
    }

    public function test_only_admin_can_archive_and_restore_programs(): void
    {
        $program = Program::factory()->create();

        $this->staff();
        $this->patch(route('programs.archive', $program))->assertForbidden();

        $this->admin();
        $this->patch(route('programs.archive', $program))->assertRedirect(route('programs.index'));

        $this->assertNotNull($program->fresh()->archived_at);

        $this->patch(route('programs.restore', $program))->assertRedirect(route('programs.show', $program));
        $this->assertNull($program->fresh()->archived_at);
    }

    public function test_worksheet_names_are_unique_within_a_program_but_not_across_programs(): void
    {
        $this->admin();

        $program = Program::factory()->create(['name' => 'Hybrid Rice Seeds']);
        $otherProgram = Program::factory()->create(['name' => 'Inorganic Fertilizer']);

        $this->post(route('worksheets.store', $program), ['name' => 'BIGANTE'])
            ->assertRedirect();

        $worksheet = Worksheet::firstOrFail();

        $this->post(route('worksheets.store', $program), ['name' => 'BIGANTE'])
            ->assertSessionHasErrors('name');

        $this->post(route('worksheets.store', $program), ['name' => '   '])
            ->assertSessionHasErrors('name');

        $this->post(route('worksheets.store', $otherProgram), ['name' => 'BIGANTE'])
            ->assertRedirect();

        $this->assertSame(2, Worksheet::count());
        $this->assertSame($program->id, $worksheet->program_id);
    }

    public function test_worksheet_can_be_renamed_and_columns_added_and_reordered(): void
    {
        $this->admin();

        $program = Program::factory()->create();
        $worksheet = Worksheet::factory()->create(['program_id' => $program->id]);

        $this->patch(route('worksheets.update', $worksheet), ['name' => 'JACKPOT 102'])
            ->assertRedirect(route('programs.show', ['program' => $program, 'worksheet' => $worksheet]));

        $this->assertSame('JACKPOT 102', $worksheet->fresh()->name);

        $this->post(route('worksheet-columns.store', $worksheet), [
            'name' => 'Farmer Name',
            'type' => 'text',
        ]);

        $this->post(route('worksheet-columns.store', $worksheet), [
            'name' => 'Farm Area',
            'type' => 'number',
        ]);

        $columns = $worksheet->columns()->get();
        $this->assertSame(['Farmer Name', 'Farm Area'], $columns->pluck('name')->all());

        $this->patch(route('worksheet-columns.move', $columns[1]), ['direction' => 'up'])
            ->assertRedirect();

        $this->assertSame(
            ['Farm Area', 'Farmer Name'],
            $worksheet->fresh()->columns()->pluck('name')->all()
        );
    }

    public function test_records_are_isolated_per_worksheet_and_persist(): void
    {
        $this->admin();

        $program = Program::factory()->create();
        $first = Worksheet::factory()->create(['program_id' => $program->id, 'name' => 'BIGANTE']);
        $second = Worksheet::factory()->create(['program_id' => $program->id, 'name' => 'SL 19']);

        $nameColumn = WorksheetColumn::factory()->create([
            'worksheet_id' => $first->id,
            'name' => 'Farmer Name',
        ]);

        WorksheetColumn::factory()->create([
            'worksheet_id' => $second->id,
            'name' => 'Farmer Name',
        ]);

        $this->post(route('worksheet-records.store', $first), [
            'values' => [$nameColumn->id => 'Juan Dela Cruz'],
        ])->assertRedirect();

        $record = WorksheetRecord::firstOrFail();

        $this->assertSame($first->id, $record->worksheet_id);
        $this->assertSame('Juan Dela Cruz', $record->cells()->first()->value);

        $this->get(route('programs.show', ['program' => $program, 'worksheet' => $first->id]))
            ->assertOk()
            ->assertSee('Juan Dela Cruz');

        $this->get(route('programs.show', ['program' => $program, 'worksheet' => $second->id]))
            ->assertOk()
            ->assertDontSee('Juan Dela Cruz');
    }

    public function test_record_can_be_updated_and_deleted(): void
    {
        $this->admin();

        $worksheet = Worksheet::factory()->create();
        $column = WorksheetColumn::factory()->create([
            'worksheet_id' => $worksheet->id,
            'name' => 'Farmer Name',
        ]);

        $this->post(route('worksheet-records.store', $worksheet), [
            'values' => [$column->id => 'Juan'],
        ]);

        $record = WorksheetRecord::firstOrFail();

        $this->patch(route('worksheet-records.update', $record), [
            'values' => [$column->id => 'Maria'],
        ])->assertRedirect();

        $this->assertSame('Maria', $record->fresh()->cells()->first()->value);

        $this->delete(route('worksheet-records.destroy', $record))->assertRedirect();

        $this->assertDatabaseCount('worksheet_records', 0);
        $this->assertDatabaseCount('worksheet_cells', 0);
    }

    public function test_search_and_column_filter_only_return_matching_records(): void
    {
        $this->admin();

        $program = Program::factory()->create();
        $worksheet = Worksheet::factory()->create(['program_id' => $program->id]);

        $name = WorksheetColumn::factory()->create([
            'worksheet_id' => $worksheet->id,
            'name' => 'Farmer Name',
        ]);
        $barangay = WorksheetColumn::factory()->create([
            'worksheet_id' => $worksheet->id,
            'name' => 'Barangay',
        ]);

        foreach ([
            ['Juan Dela Cruz', 'Alegria'],
            ['Maria Santos', 'Bicao'],
        ] as [$farmer, $place]) {
            $this->post(route('worksheet-records.store', $worksheet), [
                'values' => [$name->id => $farmer, $barangay->id => $place],
            ]);
        }

        $this->get(route('programs.show', [
            'program' => $program,
            'worksheet' => $worksheet->id,
            'q' => 'Juan',
        ]))
            ->assertOk()
            ->assertSee('Juan Dela Cruz')
            ->assertDontSee('Maria Santos');

        $this->get(route('programs.show', [
            'program' => $program,
            'worksheet' => $worksheet->id,
            'filters' => [$barangay->id => 'Bicao'],
        ]))
            ->assertOk()
            ->assertSee('Maria Santos')
            ->assertDontSee('Juan Dela Cruz');
    }

    public function test_worksheet_exports_to_xlsx(): void
    {
        $this->admin();

        $worksheet = Worksheet::factory()->create(['name' => 'TH82']);
        $column = WorksheetColumn::factory()->create([
            'worksheet_id' => $worksheet->id,
            'name' => 'Farmer Name',
        ]);
        WorksheetRecord::factory()->create(['worksheet_id' => $worksheet->id])
            ->cells()->create(['column_id' => $column->id, 'value' => 'Juan']);

        $response = $this->get(route('worksheets.export', $worksheet));

        $response->assertOk();
        $response->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $this->assertStringContainsString('.xlsx', $response->headers->get('content-disposition'));

        $binary = $response->streamedContent();
        $path = tempnam(sys_get_temp_dir(), 'worksheet_export_').'.xlsx';
        file_put_contents($path, $binary);

        $zip = new ZipArchive;
        $this->assertTrue($zip->open($path) === true);

        $entries = [];

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $entries[] = $zip->getNameIndex($i);
        }

        $this->assertContains('xl/workbook.xml', $entries);
        $this->assertContains('xl/styles.xml', $entries);
        $this->assertContains('xl/worksheets/sheet1.xml', $entries);

        $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();
        unlink($path);

        $this->assertStringContainsString('Farmer Name', $sheet);
        $this->assertStringContainsString('Juan', $sheet);
    }

    public function test_xlsx_export_can_be_imported_back_into_another_worksheet(): void
    {
        $this->admin();

        $source = Worksheet::factory()->create(['name' => 'TH82']);
        $sourceColumn = WorksheetColumn::factory()->create([
            'worksheet_id' => $source->id,
            'name' => 'Farmer Name',
        ]);
        WorksheetRecord::factory()->create(['worksheet_id' => $source->id])
            ->cells()->create(['column_id' => $sourceColumn->id, 'value' => 'Juan Dela Cruz']);

        $binary = app(WorksheetExcel::class)->export($source);
        $path = tempnam(sys_get_temp_dir(), 'worksheet_import_').'.xlsx';
        file_put_contents($path, $binary);

        $target = Worksheet::factory()->create(['name' => 'SL 19']);
        WorksheetColumn::factory()->create([
            'worksheet_id' => $target->id,
            'name' => 'Farmer Name',
        ]);

        $file = new UploadedFile(
            $path,
            'records.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true
        );

        $upload = $this->post(route('worksheets.import', $target), ['spreadsheet' => $file]);

        $upload->assertRedirect();
        $token = $this->importToken($upload);

        $this->get(route('worksheets.import.preview', $token))
            ->assertOk()
            ->assertSee('Farmer Name')
            ->assertSee('Juan Dela Cruz');

        unlink($path);

        $this->post(route('worksheets.import.commit', $token))
            ->assertRedirect(route('programs.show', [
                'program' => $target->program_id,
                'worksheet' => $target->id,
            ]))
            ->assertSessionHas('success');

        $this->assertDatabaseCount('worksheet_records', 2);
        $this->assertDatabaseHas('worksheet_cells', [
            'column_id' => $target->columns()->first()->id,
            'value' => 'Juan Dela Cruz',
        ]);
    }

    public function test_csv_import_maps_existing_headers_and_ignores_unknown_ones(): void
    {
        $this->admin();

        $worksheet = Worksheet::factory()->create();
        WorksheetColumn::factory()->create([
            'worksheet_id' => $worksheet->id,
            'name' => 'Farmer Name',
        ]);
        WorksheetColumn::factory()->create([
            'worksheet_id' => $worksheet->id,
            'name' => 'Farm Area',
            'type' => 'number',
        ]);

        $csv = "Farmer Name,Farm Area,Unused Header\n"
            ."Juan Dela Cruz,1.50,ignored\n"
            ."Maria Santos,2.25,ignored\n";

        $file = UploadedFile::fake()->createWithContent('records.csv', $csv);

        $upload = $this->post(route('worksheets.import', $worksheet), ['spreadsheet' => $file]);
        $upload->assertRedirect();

        $token = $this->importToken($upload);

        $this->get(route('worksheets.import.preview', $token))
            ->assertOk()
            ->assertSee('Unused Header')
            ->assertSee('Ignore this header');

        $this->post(route('worksheets.import.commit', $token))
            ->assertRedirect(route('programs.show', [
                'program' => $worksheet->program_id,
                'worksheet' => $worksheet->id,
            ]))
            ->assertSessionHas('success');

        $this->assertDatabaseCount('worksheet_records', 2);
        $this->assertDatabaseCount('worksheet_cells', 4);
        $this->assertDatabaseHas('worksheet_cells', ['value' => 'Juan Dela Cruz']);
        $this->assertDatabaseHas('worksheet_cells', ['value' => '2.25']);
    }

    public function test_import_preview_ignores_unmatched_headers_and_blocks_empty_commit(): void
    {
        $this->admin();

        $worksheet = Worksheet::factory()->create();
        WorksheetColumn::factory()->create([
            'worksheet_id' => $worksheet->id,
            'name' => 'Farmer Name',
        ]);

        $file = UploadedFile::fake()->createWithContent(
            'records.csv',
            "Unknown,Headers\nvalue,value\n"
        );

        $upload = $this->post(route('worksheets.import', $worksheet), ['spreadsheet' => $file]);
        $upload->assertRedirect();

        $token = $this->importToken($upload);

        $this->get(route('worksheets.import.preview', $token))
            ->assertOk()
            ->assertSee('Unknown')
            ->assertSee('Ignored');

        $this->post(route('worksheets.import.commit', $token))
            ->assertSessionHasErrors('mapping');

        $this->assertDatabaseCount('worksheet_records', 0);
        $this->assertDatabaseCount('worksheet_columns', 1);
    }

    public function test_preview_import_creates_columns_and_preserves_text_dates_and_leading_zeros(): void
    {
        $this->admin();

        $worksheet = Worksheet::factory()->create();

        $csv = "RSBSA Number,Farmer Name,Date Sown,Farm Area\n"
            ."0012345678,Juan Dela Cruz,45292,1.50\n"
            ."9876543210,Maria Santos,45293,2.25\n";

        $file = UploadedFile::fake()->createWithContent('records.csv', $csv);
        $upload = $this->post(route('worksheets.import', $worksheet), ['spreadsheet' => $file]);
        $upload->assertRedirect();

        $token = $this->importToken($upload);

        $this->get(route('worksheets.import.preview', $token))
            ->assertOk()
            ->assertSee('Create a new column')
            ->assertSee('RSBSA Number');

        $this->assertDatabaseCount('worksheet_columns', 0);
        $this->assertDatabaseCount('worksheet_records', 0);

        $this->post(route('worksheets.import.commit', $token))
            ->assertRedirect(route('programs.show', [
                'program' => $worksheet->program_id,
                'worksheet' => $worksheet->id,
            ]))
            ->assertSessionHas('success');

        $this->assertDatabaseCount('worksheet_columns', 4);
        $this->assertDatabaseCount('worksheet_records', 2);
        $this->assertDatabaseHas('worksheet_cells', ['value' => '0012345678']);
        $this->assertDatabaseHas('worksheet_cells', ['value' => '9876543210']);
        $this->assertDatabaseHas('worksheet_cells', ['value' => '2024-01-01']);
        $this->assertDatabaseHas('worksheet_cells', ['value' => '2024-01-02']);
    }

    public function test_import_skips_duplicates_against_existing_records_and_within_file(): void
    {
        $this->admin();

        $worksheet = Worksheet::factory()->create();
        $column = WorksheetColumn::factory()->create([
            'worksheet_id' => $worksheet->id,
            'name' => 'Farmer Name',
        ]);
        $record = WorksheetRecord::factory()->create(['worksheet_id' => $worksheet->id]);
        $record->cells()->create(['column_id' => $column->id, 'value' => 'Juan Dela Cruz']);

        $csv = "Farmer Name\n"
            ."Juan Dela Cruz\n"
            ."Maria Santos\n"
            ."Juan Dela Cruz\n";

        $file = UploadedFile::fake()->createWithContent('records.csv', $csv);
        $upload = $this->post(route('worksheets.import', $worksheet), ['spreadsheet' => $file]);
        $upload->assertRedirect();

        $token = $this->importToken($upload);

        $this->get(route('worksheets.import.preview', $token))
            ->assertOk()
            ->assertSee('Duplicates');

        $this->post(route('worksheets.import.commit', $token))
            ->assertSessionHas('success')
            ->assertSessionHas('warning', '2 duplicate record(s) were skipped.');

        $this->assertDatabaseCount('worksheet_records', 2);
        $this->assertDatabaseCount('worksheet_cells', 2);
        $this->assertDatabaseHas('worksheet_cells', ['value' => 'Maria Santos']);
    }

    public function test_import_uses_explicit_mapping_for_unmatched_headers(): void
    {
        $this->admin();

        $worksheet = Worksheet::factory()->create();
        $name = WorksheetColumn::factory()->create([
            'worksheet_id' => $worksheet->id,
            'name' => 'Farmer Name',
        ]);
        $barangay = WorksheetColumn::factory()->create([
            'worksheet_id' => $worksheet->id,
            'name' => 'Barangay',
        ]);

        $file = UploadedFile::fake()->createWithContent(
            'records.csv',
            "Name,Location\nJuan Dela Cruz,Poblacion\n"
        );

        $upload = $this->post(route('worksheets.import', $worksheet), ['spreadsheet' => $file]);
        $upload->assertRedirect();

        $token = $this->importToken($upload);

        $this->post(route('worksheets.import.commit', $token), [
            'mapping' => [
                0 => 'existing:'.$name->id,
                1 => 'existing:'.$barangay->id,
            ],
        ])->assertSessionHas('success');

        $this->assertDatabaseCount('worksheet_records', 1);
        $this->assertDatabaseHas('worksheet_cells', [
            'column_id' => $name->id,
            'value' => 'Juan Dela Cruz',
        ]);
        $this->assertDatabaseHas('worksheet_cells', [
            'column_id' => $barangay->id,
            'value' => 'Poblacion',
        ]);
    }

    public function test_import_handles_headers_with_empty_middle_columns_and_short_rows(): void
    {
        $this->admin();

        $worksheet = Worksheet::factory()->create();

        $csv = "No.,Farmer Name,,,RSBSA No.,Barangay,FCA,Birthdate,Farm Area,Sex,4Ps,IP,ARB,PWD,SC\n"
            ."1,Juan Dela Cruz,,,0012345678,Poblacion,SIDFA,01/02/1980,1.50,M,N,N,N,PWD-YES,SC-NO\n"
            ."2,Maria Santos,,,9876543210,Nueva Vida,KAPARO,02/03/1981,2.25,F,Y,N,N,PWD-NO,SC-YES\n"
            ."3,Pedro Reyes,,,0011223344\n";

        $file = UploadedFile::fake()->createWithContent('records.csv', $csv);
        $upload = $this->post(route('worksheets.import', $worksheet), ['spreadsheet' => $file]);
        $upload->assertRedirect();

        $token = $this->importToken($upload);

        $this->get(route('worksheets.import.preview', $token))
            ->assertOk()
            ->assertSee('PWD')
            ->assertSee('SC');

        $this->post(route('worksheets.import.commit', $token))
            ->assertRedirect(route('programs.show', [
                'program' => $worksheet->program_id,
                'worksheet' => $worksheet->id,
            ]))
            ->assertSessionHas('success');

        $pwd = WorksheetColumn::where('worksheet_id', $worksheet->id)->where('name', 'PWD')->firstOrFail();
        $sc = WorksheetColumn::where('worksheet_id', $worksheet->id)->where('name', 'SC')->firstOrFail();

        $this->assertDatabaseCount('worksheet_columns', 13);
        $this->assertDatabaseCount('worksheet_records', 3);
        $this->assertDatabaseCount('worksheet_cells', 29);
        $this->assertDatabaseHas('worksheet_cells', ['column_id' => $pwd->id, 'value' => 'PWD-YES']);
        $this->assertDatabaseHas('worksheet_cells', ['column_id' => $sc->id, 'value' => 'SC-NO']);
    }

    public function test_import_preview_reads_multiple_xlsx_sheets_and_imports_selected_sheet(): void
    {
        $this->admin();

        $worksheet = Worksheet::factory()->create();
        $path = $this->multiSheetXlsxPath();

        $file = new UploadedFile(
            $path,
            'multi-sheet.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true
        );

        $upload = $this->post(route('worksheets.import', $worksheet), ['spreadsheet' => $file]);
        $upload->assertRedirect();

        $token = $this->importToken($upload);

        $this->get(route('worksheets.import.preview', [
            'token' => $token,
            'sheet' => 1,
        ]))
            ->assertOk()
            ->assertSee('Second Sheet')
            ->assertSee('Barangay');

        $this->post(route('worksheets.import.commit', $token), ['sheet' => 1])
            ->assertSessionHas('success');

        $this->assertDatabaseHas('worksheet_cells', ['value' => 'Poblacion']);
        $this->assertDatabaseMissing('worksheet_cells', ['value' => 'Juan Dela Cruz']);

        unlink($path);
    }

    public function test_xlsx_import_restores_zero_padded_identifiers_from_number_format(): void
    {
        $this->admin();

        $worksheet = Worksheet::factory()->create();
        $path = $this->zeroPaddedXlsxPath();

        $file = new UploadedFile(
            $path,
            'zero-padded.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true
        );

        $upload = $this->post(route('worksheets.import', $worksheet), ['spreadsheet' => $file]);
        $upload->assertRedirect();

        $token = $this->importToken($upload);

        $this->post(route('worksheets.import.commit', $token))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('worksheet_cells', ['value' => '0123456789']);

        unlink($path);
    }

    public function test_only_admin_can_archive_and_restore_worksheets(): void
    {
        $worksheet = Worksheet::factory()->create();

        $this->staff();
        $this->patch(route('worksheets.archive', $worksheet))->assertForbidden();

        $this->admin();
        $this->patch(route('worksheets.archive', $worksheet))->assertRedirect();
        $this->assertNotNull($worksheet->fresh()->archived_at);

        $this->patch(route('worksheets.restore', $worksheet))
            ->assertRedirect(route('programs.show', [
                'program' => $worksheet->program_id,
                'worksheet' => $worksheet->id,
            ]));

        $this->assertNull($worksheet->fresh()->archived_at);
    }

    public function test_only_admin_can_delete_worksheets_and_columns(): void
    {
        $worksheet = Worksheet::factory()->create();
        $column = WorksheetColumn::factory()->create(['worksheet_id' => $worksheet->id]);

        $this->staff();
        $this->delete(route('worksheets.destroy', $worksheet))->assertForbidden();
        $this->delete(route('worksheet-columns.destroy', $column))->assertForbidden();

        $this->admin();
        $this->delete(route('worksheet-columns.destroy', $column))->assertRedirect();
        $this->delete(route('worksheets.destroy', $worksheet))->assertRedirect();

        $this->assertDatabaseCount('worksheet_columns', 0);
        $this->assertDatabaseCount('worksheets', 0);
    }

    private function multiSheetXlsxPath(): string
    {
        $path = tempnam(sys_get_temp_dir(), 'worksheet_multi_').'.xlsx';
        $zip = new ZipArchive;

        $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);

        $zip->addFromString('xl/workbook.xml',
            '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"'
            .' xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheets>'
            .'<sheet name="First Sheet" sheetId="1" r:id="rId1"/>'
            .'<sheet name="Second Sheet" sheetId="2" r:id="rId2"/>'
            .'</sheets></workbook>'
        );

        $zip->addFromString('xl/_rels/workbook.xml.rels',
            '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            .'<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet2.xml"/>'
            .'</Relationships>'
        );

        $zip->addFromString('xl/worksheets/sheet1.xml', $this->sheetXml([
            ['Farmer Name'],
            ['Juan Dela Cruz'],
        ]));

        $zip->addFromString('xl/worksheets/sheet2.xml', $this->sheetXml([
            ['Barangay'],
            ['Poblacion'],
        ]));

        $zip->close();

        return $path;
    }

    private function zeroPaddedXlsxPath(): string
    {
        $path = tempnam(sys_get_temp_dir(), 'worksheet_zero_').'.xlsx';
        $zip = new ZipArchive;

        $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);

        $zip->addFromString('xl/worksheets/sheet1.xml',
            '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<sheetData>'
            .'<row r="1"><c r="A1" t="inlineStr"><is><t>RSBSA Number</t></is></c></row>'
            .'<row r="2"><c r="A2" s="1"><v>123456789</v></c></row>'
            .'</sheetData></worksheet>'
        );

        $zip->addFromString('xl/styles.xml',
            '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<numFmts count="1"><numFmt numFmtId="164" formatCode="0000000000"/></numFmts>'
            .'<cellXfs count="2">'
            .'<xf numFmtId="0"/>'
            .'<xf numFmtId="164" applyNumberFormat="1"/>'
            .'</cellXfs></styleSheet>'
        );

        $zip->close();

        return $path;
    }

    /**
     * @param  array<int, array<int, string>>  $rows
     */
    private function sheetXml(array $rows): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<sheetData>';

        foreach ($rows as $rowIndex => $row) {
            $xml .= '<row r="'.($rowIndex + 1).'">';

            foreach ($row as $columnIndex => $value) {
                $reference = chr(65 + $columnIndex).($rowIndex + 1);
                $xml .= '<c r="'.$reference.'" t="inlineStr"><is><t xml:space="preserve">'
                    .htmlspecialchars($value, ENT_QUOTES | ENT_XML1, 'UTF-8')
                    .'</t></is></c>';
            }

            $xml .= '</row>';
        }

        return $xml.'</sheetData></worksheet>';
    }
}
