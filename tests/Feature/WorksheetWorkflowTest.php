<?php

namespace Tests\Feature;

use App\Models\Program;
use App\Models\User;
use App\Models\Worksheet;
use App\Models\WorksheetColumn;
use App\Models\WorksheetRecord;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorksheetWorkflowTest extends TestCase
{
    use RefreshDatabase;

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

    public function test_worksheets_are_saved_under_the_correct_program_and_persist_after_reload(): void
    {
        $admin = $this->admin();
        $program = Program::factory()->create();

        $this->post(route('worksheets.store', $program), ['name' => 'WALKTHROUGH A'])
            ->assertRedirect();

        $first = Worksheet::where('name', 'WALKTHROUGH A')->firstOrFail();
        $this->assertSame($program->id, $first->program_id);
        $this->assertSame($admin->id, $first->created_by);

        $this->post(route('worksheets.store', $program), ['name' => 'WALKTHROUGH B'])
            ->assertRedirect();

        $this->assertSame(2, $program->worksheets()->count());
        $this->assertDatabaseHas('worksheets', [
            'program_id' => $program->id,
            'name' => 'WALKTHROUGH A',
        ]);
        $this->assertDatabaseHas('worksheets', [
            'program_id' => $program->id,
            'name' => 'WALKTHROUGH B',
        ]);

        $this->get(route('programs.show', $program))
            ->assertOk()
            ->assertSee('WALKTHROUGH A')
            ->assertSee('WALKTHROUGH B');
    }

    public function test_blank_and_duplicate_worksheet_names_are_rejected(): void
    {
        $this->admin();
        $program = Program::factory()->create();

        $this->post(route('worksheets.store', $program), ['name' => '   '])
            ->assertSessionHasErrors('name');
        $this->assertSame(0, $program->worksheets()->count());

        $this->post(route('worksheets.store', $program), ['name' => 'DUPLICATE'])
            ->assertRedirect();
        $this->assertSame(1, $program->worksheets()->count());

        $this->post(route('worksheets.store', $program), ['name' => 'DUPLICATE'])
            ->assertSessionHasErrors('name');

        $this->post(route('worksheets.store', $program), ['name' => '   DUPLICATE   '])
            ->assertSessionHasErrors('name');

        $this->assertSame(1, $program->worksheets()->count());
    }

    public function test_worksheet_rename_persists_after_reload(): void
    {
        $this->admin();
        $program = Program::factory()->create();

        $this->post(route('worksheets.store', $program), ['name' => 'ORIGINAL NAME'])
            ->assertRedirect();
        $worksheet = Worksheet::firstOrFail();

        $this->patch(route('worksheets.update', $worksheet), ['name' => 'RENAMED WORKSHEET'])
            ->assertRedirect(route('programs.show', [
                'program' => $program,
                'worksheet' => $worksheet,
            ]));

        $this->assertSame('RENAMED WORKSHEET', $worksheet->fresh()->name);

        $this->get(route('programs.show', [
            'program' => $program,
            'worksheet' => $worksheet,
        ]))
            ->assertOk()
            ->assertSee('RENAMED WORKSHEET')
            ->assertDontSee('ORIGINAL NAME');
    }

    public function test_worksheet_document_details_are_saved_and_displayed(): void
    {
        $this->admin();
        $program = Program::factory()->create();

        $this->post(route('worksheets.store', $program), [
            'name' => 'DOCUMENT WORKSHEET',
            'document_title' => 'Hybrid Rice Seed Masterlist',
            'province' => 'Aklan',
            'municipality' => 'Kalibo',
            'document_date' => '2025-03-30',
            'revision_number' => 'Rev. 2',
            'prepared_by' => 'Maria Santos',
            'remarks' => 'Validated list.',
        ])->assertRedirect();

        $worksheet = Worksheet::firstOrFail();

        $this->assertDatabaseHas('worksheets', [
            'id' => $worksheet->id,
            'document_title' => 'Hybrid Rice Seed Masterlist',
            'province' => 'Aklan',
            'municipality' => 'Kalibo',
            'revision_number' => 'Rev. 2',
            'prepared_by' => 'Maria Santos',
            'remarks' => 'Validated list.',
        ]);
        $this->assertSame('2025-03-30', $worksheet->document_date?->toDateString());

        $this->get(route('programs.show', [
            'program' => $program,
            'worksheet' => $worksheet->id,
        ]))
            ->assertOk()
            ->assertSee('DOCUMENT DETAILS')
            ->assertSee('Hybrid Rice Seed Masterlist')
            ->assertSee('Aklan')
            ->assertSee('Kalibo')
            ->assertSee('March 30, 2025')
            ->assertSee('2025-03-30')
            ->assertSee('Rev. 2')
            ->assertSee('Maria Santos')
            ->assertSee('Validated list.');
    }

    public function test_worksheet_document_details_can_be_edited_and_are_loaded_in_the_form(): void
    {
        $this->admin();
        $program = Program::factory()->create();
        $worksheet = Worksheet::factory()->create([
            'program_id' => $program->id,
            'name' => 'ORIGINAL WORKSHEET',
            'document_title' => 'Original Masterlist',
            'province' => 'Aklan',
            'municipality' => 'Kalibo',
            'document_date' => '2025-12-01',
        ]);

        $this->get(route('programs.show', [
            'program' => $program,
            'worksheet' => $worksheet->id,
        ]))
            ->assertOk()
            ->assertSee('name="document_title"', false)
            ->assertSee('value="Original Masterlist"', false)
            ->assertSee('value="Aklan"', false)
            ->assertSee('value="2025-12-01"', false);

        $this->patch(route('worksheets.update', $worksheet), [
            'name' => 'UPDATED WORKSHEET',
            'document_title' => 'Updated Masterlist',
            'province' => 'Iloilo',
            'municipality' => 'Oton',
            'document_date' => '2026-01-15',
            'revision_number' => 'Rev. 3',
            'prepared_by' => 'Juan Dela Cruz',
            'remarks' => 'Updated remarks.',
        ])->assertRedirect(route('programs.show', [
            'program' => $program,
            'worksheet' => $worksheet,
        ]));

        $worksheet->refresh();

        $this->assertSame('UPDATED WORKSHEET', $worksheet->name);
        $this->assertSame('Updated Masterlist', $worksheet->document_title);
        $this->assertSame('Iloilo', $worksheet->province);
        $this->assertSame('Oton', $worksheet->municipality);
        $this->assertSame('2026-01-15', $worksheet->document_date?->toDateString());
        $this->assertSame('Rev. 3', $worksheet->revision_number);
        $this->assertSame('Juan Dela Cruz', $worksheet->prepared_by);
        $this->assertSame('Updated remarks.', $worksheet->remarks);

        $this->get(route('programs.show', [
            'program' => $program,
            'worksheet' => $worksheet->id,
        ]))
            ->assertOk()
            ->assertSee('Updated Masterlist')
            ->assertSee('Iloilo')
            ->assertSee('Oton')
            ->assertSee('January 15, 2026')
            ->assertDontSee('Original Masterlist')
            ->assertDontSee('Aklan')
            ->assertDontSee('Kalibo');
    }

    public function test_worksheet_document_details_are_optional_and_isolated_between_worksheets(): void
    {
        $this->admin();
        $program = Program::factory()->create();

        $this->post(route('worksheets.store', $program), [
            'name' => 'WITH DETAILS',
            'document_title' => 'First Worksheet Details',
            'province' => 'Aklan',
            'municipality' => 'Kalibo',
        ])->assertRedirect();

        $this->post(route('worksheets.store', $program), [
            'name' => 'WITHOUT DETAILS',
        ])->assertRedirect();

        $first = Worksheet::where('name', 'WITH DETAILS')->firstOrFail();
        $second = Worksheet::where('name', 'WITHOUT DETAILS')->firstOrFail();

        $this->assertNull($second->document_title);
        $this->assertNull($second->province);
        $this->assertNull($second->municipality);
        $this->assertNull($second->document_date);
        $this->assertNull($second->revision_number);
        $this->assertNull($second->prepared_by);
        $this->assertNull($second->remarks);

        $this->get(route('programs.show', [
            'program' => $program,
            'worksheet' => $first->id,
        ]))
            ->assertOk()
            ->assertSee('First Worksheet Details')
            ->assertSee('Aklan');

        $this->get(route('programs.show', [
            'program' => $program,
            'worksheet' => $second->id,
        ]))
            ->assertOk()
            ->assertSee('DOCUMENT DETAILS')
            ->assertDontSee('First Worksheet Details')
            ->assertDontSee('Aklan');

        $this->patch(route('worksheets.update', $second), [
            'province' => 'Capiz',
            'municipality' => 'Roxas City',
            'document_date' => '2026-02-14',
        ])->assertRedirect();

        $second->refresh();
        $first->refresh();

        $this->assertSame('WITHOUT DETAILS', $second->name);
        $this->assertSame('Aklan', $first->province);
        $this->assertSame('Capiz', $second->province);
        $this->assertSame('Roxas City', $second->municipality);
        $this->assertSame('2026-02-14', $second->document_date?->toDateString());
        $this->assertNull($second->document_title);
    }

    public function test_switching_worksheets_keeps_records_independent_after_reload(): void
    {
        $this->admin();
        $program = Program::factory()->create();
        $first = Worksheet::factory()->create(['program_id' => $program->id, 'name' => 'WALKTHROUGH A']);
        $second = Worksheet::factory()->create(['program_id' => $program->id, 'name' => 'WALKTHROUGH B']);

        $firstColumn = WorksheetColumn::factory()->create([
            'worksheet_id' => $first->id,
            'name' => 'Farmer Name',
        ]);
        $secondColumn = WorksheetColumn::factory()->create([
            'worksheet_id' => $second->id,
            'name' => 'Farmer Name',
        ]);

        $this->post(route('worksheet-records.store', $first), [
            'values' => [$firstColumn->id => 'Juan Dela Cruz'],
        ])->assertRedirect();

        $this->post(route('worksheet-records.store', $second), [
            'values' => [$secondColumn->id => 'Maria Santos'],
        ])->assertRedirect();

        $this->assertDatabaseHas('worksheet_records', ['worksheet_id' => $first->id]);
        $this->assertDatabaseHas('worksheet_records', ['worksheet_id' => $second->id]);

        $this->get(route('programs.show', ['program' => $program, 'worksheet' => $first->id]))
            ->assertOk()
            ->assertSee('Juan Dela Cruz')
            ->assertDontSee('Maria Santos');

        $this->get(route('programs.show', ['program' => $program, 'worksheet' => $second->id]))
            ->assertOk()
            ->assertSee('Maria Santos')
            ->assertDontSee('Juan Dela Cruz');

        $this->get(route('programs.show', ['program' => $program, 'worksheet' => $first->id]))
            ->assertOk()
            ->assertSee('Juan Dela Cruz');
    }

    public function test_text_number_and_date_columns_and_records_can_be_added_edited_and_deleted(): void
    {
        $this->admin();
        $program = Program::factory()->create();
        $worksheet = Worksheet::factory()->create(['program_id' => $program->id, 'name' => 'TYPES']);

        foreach ([
            ['name' => 'Farmer Name', 'type' => 'text'],
            ['name' => 'Farm Area', 'type' => 'number'],
            ['name' => 'Date Sown', 'type' => 'date'],
        ] as $column) {
            $this->post(route('worksheet-columns.store', $worksheet), $column)
                ->assertRedirect();
        }

        $columns = $worksheet->columns()->get();
        $this->assertSame(['Farmer Name', 'Farm Area', 'Date Sown'], $columns->pluck('name')->all());
        $this->assertSame(['text', 'number', 'date'], $columns->pluck('type')->all());

        $this->post(route('worksheet-records.store', $worksheet), [
            'values' => [
                $columns[0]->id => 'Pedro Reyes',
                $columns[1]->id => '1.75',
                $columns[2]->id => '2026-11-01',
            ],
        ])->assertRedirect();

        $record = WorksheetRecord::firstOrFail();
        $this->assertSame($worksheet->id, $record->worksheet_id);
        $this->assertSame(3, $record->cells()->count());
        $this->assertDatabaseHas('worksheet_cells', ['column_id' => $columns[0]->id, 'value' => 'Pedro Reyes']);
        $this->assertDatabaseHas('worksheet_cells', ['column_id' => $columns[1]->id, 'value' => '1.75']);
        $this->assertDatabaseHas('worksheet_cells', ['column_id' => $columns[2]->id, 'value' => '2026-11-01']);

        $this->get(route('programs.show', ['program' => $program, 'worksheet' => $worksheet->id]))
            ->assertOk()
            ->assertSeeInOrder(['Farmer Name', 'Farm Area', 'Date Sown'])
            ->assertSee('Pedro Reyes')
            ->assertSee('1.75')
            ->assertSee('2026-11-01');

        $this->patch(route('worksheet-records.update', $record), [
            'values' => [
                $columns[0]->id => 'Pedro Reyes Updated',
                $columns[1]->id => '2.50',
                $columns[2]->id => '',
            ],
        ])->assertRedirect();

        $this->assertDatabaseHas('worksheet_cells', ['column_id' => $columns[0]->id, 'value' => 'Pedro Reyes Updated']);
        $this->assertDatabaseHas('worksheet_cells', ['column_id' => $columns[1]->id, 'value' => '2.50']);
        $this->assertDatabaseMissing('worksheet_cells', ['column_id' => $columns[2]->id]);

        $this->get(route('programs.show', ['program' => $program, 'worksheet' => $worksheet->id]))
            ->assertOk()
            ->assertSee('Pedro Reyes Updated')
            ->assertSee('2.50')
            ->assertDontSee('1.75');

        $this->delete(route('worksheet-records.destroy', $record))->assertRedirect();

        $this->assertDatabaseCount('worksheet_records', 0);
        $this->assertDatabaseCount('worksheet_cells', 0);

        $this->get(route('programs.show', ['program' => $program, 'worksheet' => $worksheet->id]))
            ->assertOk()
            ->assertSee('No records yet');
    }

    public function test_columns_can_be_renamed_and_reordered_and_the_order_persists_after_reload(): void
    {
        $this->admin();
        $program = Program::factory()->create();
        $worksheet = Worksheet::factory()->create(['program_id' => $program->id]);

        $name = WorksheetColumn::factory()->create([
            'worksheet_id' => $worksheet->id,
            'name' => 'Farmer Name',
            'type' => 'text',
        ]);
        $area = WorksheetColumn::factory()->create([
            'worksheet_id' => $worksheet->id,
            'name' => 'Farm Area',
            'type' => 'number',
        ]);
        $date = WorksheetColumn::factory()->create([
            'worksheet_id' => $worksheet->id,
            'name' => 'Date Sown',
            'type' => 'date',
        ]);

        $this->patch(route('worksheet-columns.update', $area), [
            'name' => 'Area (ha)',
            'type' => 'number',
        ])->assertRedirect();

        $this->patch(route('worksheet-columns.move', $date), ['direction' => 'up'])
            ->assertRedirect();
        $this->patch(route('worksheet-columns.move', $name), ['direction' => 'down'])
            ->assertRedirect();

        $this->assertSame(
            ['Date Sown', 'Farmer Name', 'Area (ha)'],
            $worksheet->fresh()->columns()->pluck('name')->all()
        );

        $this->get(route('programs.show', ['program' => $program, 'worksheet' => $worksheet->id]))
            ->assertOk()
            ->assertSeeInOrder(['Date Sown', 'Farmer Name', 'Area (ha)']);
    }

    public function test_admin_and_staff_permissions_for_worksheet_management(): void
    {
        $program = Program::factory()->create();
        $worksheet = Worksheet::factory()->create(['program_id' => $program->id]);
        $column = WorksheetColumn::factory()->create(['worksheet_id' => $worksheet->id]);
        $record = WorksheetRecord::factory()->create(['worksheet_id' => $worksheet->id]);
        $record->cells()->create(['column_id' => $column->id, 'value' => 'Existing']);

        $this->get(route('programs.show', $program))->assertRedirect(route('login'));

        $this->staff();

        $this->post(route('worksheets.store', $program), ['name' => 'STAFF WORKSHEET'])
            ->assertRedirect();
        $this->assertDatabaseHas('worksheets', ['name' => 'STAFF WORKSHEET']);

        $this->post(route('worksheet-columns.store', $worksheet), [
            'name' => 'Staff Column',
            'type' => 'text',
        ])->assertRedirect();
        $this->assertDatabaseHas('worksheet_columns', ['name' => 'Staff Column']);

        $this->post(route('worksheet-records.store', $worksheet), [
            'values' => [$column->id => 'Staff Record'],
        ])->assertRedirect();

        $this->patch(route('worksheets.update', $worksheet), ['name' => 'STAFF RENAMED'])
            ->assertRedirect();
        $this->assertSame('STAFF RENAMED', $worksheet->fresh()->name);

        $this->patch(route('worksheet-records.update', $record), [
            'values' => [$column->id => 'Staff Updated'],
        ])->assertRedirect();

        $this->delete(route('worksheet-records.destroy', $record))->assertRedirect();
        $this->assertDatabaseMissing('worksheet_records', ['id' => $record->id]);

        $this->delete(route('worksheet-columns.destroy', $column))->assertForbidden();
        $this->patch(route('worksheets.archive', $worksheet))->assertForbidden();
        $this->delete(route('worksheets.destroy', $worksheet))->assertForbidden();

        $this->admin();

        $this->delete(route('worksheet-columns.destroy', $column))->assertRedirect();
        $this->patch(route('worksheets.archive', $worksheet))->assertRedirect();
        $this->assertNotNull($worksheet->fresh()->archived_at);

        $this->patch(route('worksheets.restore', $worksheet))->assertRedirect();
        $this->assertNull($worksheet->fresh()->archived_at);

        $this->delete(route('worksheets.destroy', $worksheet))->assertRedirect();
        $this->assertDatabaseMissing('worksheets', ['id' => $worksheet->id]);
    }
}
