<?php

namespace Tests\Feature;

use App\Models\Intervention;
use App\Models\Program;
use App\Models\User;
use App\Models\Worksheet;
use App\Models\WorksheetColumn;
use App\Models\WorksheetRecord;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ProgramTrashManagementTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    private function staff(): User
    {
        return User::factory()->create(['role' => 'staff']);
    }

    private function programWithData(array $overrides = []): array
    {
        $admin = $this->admin();
        $program = Program::factory()->create(array_merge([
            'created_by' => $admin->id,
            'archived_at' => now(),
        ], $overrides));

        $worksheet = Worksheet::factory()->create(['program_id' => $program->id]);
        $column = WorksheetColumn::factory()->create(['worksheet_id' => $worksheet->id]);
        $record = WorksheetRecord::factory()->create(['worksheet_id' => $worksheet->id]);

        $interventionId = null;
        if (Schema::hasTable('interventions') && Schema::hasColumn('interventions', 'program_id')) {
            $intervention = Intervention::factory()->create([
                'program_id' => $program->id,
                'worksheet_id' => $worksheet->id,
            ]);
            $interventionId = $intervention->id;
        }

        return compact('admin', 'program', 'worksheet', 'column', 'record', 'interventionId');
    }

    public function test_archived_program_can_be_moved_to_trash_and_data_is_preserved(): void
    {
        $data = $this->programWithData();
        $this->actingAs($data['admin']);

        $this->patch(route('programs.move-to-trash', $data['program']))
            ->assertRedirect();

        $this->assertSoftDeleted('programs', ['id' => $data['program']->id]);
        $this->assertDatabaseHas('worksheets', ['id' => $data['worksheet']->id]);
        $this->assertDatabaseHas('worksheet_columns', ['id' => $data['column']->id]);
        $this->assertDatabaseHas('worksheet_records', ['id' => $data['record']->id]);
        if ($data['interventionId'] && Schema::hasColumn('interventions', 'program_id')) {
            $this->assertDatabaseHas('interventions', ['id' => $data['interventionId'], 'program_id' => $data['program']->id]);
        }
    }

    public function test_active_program_cannot_be_moved_to_trash(): void
    {
        $admin = $this->admin();
        $program = Program::factory()->create(['archived_at' => null, 'created_by' => $admin->id]);

        $this->actingAs($admin)
            ->patch(route('programs.move-to-trash', $program))
            ->assertRedirect();

        $this->assertDatabaseHas('programs', ['id' => $program->id, 'deleted_at' => null]);
    }

    public function test_admin_can_restore_trashed_program_to_archived_state(): void
    {
        $data = $this->programWithData();
        $this->actingAs($data['admin']);
        $this->patch(route('programs.move-to-trash', $data['program']));

        $this->post(route('programs.trash.restore', $data['program']->id))
            ->assertRedirect();

        $program = Program::findOrFail($data['program']->id);
        $this->assertNull($program->deleted_at);
        $this->assertNotNull($program->archived_at);
    }

    public function test_staff_cannot_move_restore_or_permanently_delete_program_trash(): void
    {
        $data = $this->programWithData();
        $staff = $this->staff();

        $this->actingAs($staff)->patch(route('programs.move-to-trash', $data['program']))->assertForbidden();
        $this->actingAs($data['admin'])->patch(route('programs.move-to-trash', $data['program']));
        $this->actingAs($staff)->post(route('programs.trash.restore', $data['program']->id))->assertForbidden();
        $this->actingAs($staff)->delete(route('programs.trash.force-delete', $data['program']->id), [
            'confirm_name' => $data['program']->name,
            'confirm_delete' => '1',
        ])->assertForbidden();
    }

    public function test_permanent_delete_requires_second_confirmation_and_preserves_detached_history(): void
    {
        $data = $this->programWithData();
        $this->actingAs($data['admin']);
        $this->patch(route('programs.move-to-trash', $data['program']));

        $this->delete(route('programs.trash.force-delete', $data['program']->id), [
            'confirm_name' => 'wrong',
            'confirm_delete' => '1',
        ])->assertRedirect(route('programs.trash'));
        $this->assertDatabaseHas('programs', ['id' => $data['program']->id]);

        $this->delete(route('programs.trash.force-delete', $data['program']->id), [
            'confirm_name' => $data['program']->name,
            'confirm_delete' => '1',
        ])->assertRedirect(route('programs.trash'));

        $this->assertDatabaseMissing('programs', ['id' => $data['program']->id]);
        $this->assertDatabaseMissing('worksheets', ['id' => $data['worksheet']->id]);
        $this->assertDatabaseMissing('worksheet_records', ['id' => $data['record']->id]);
        if ($data['interventionId'] && Schema::hasColumn('interventions', 'program_id')) {
            $row = DB::table('interventions')->where('id', $data['interventionId'])->first();
            $this->assertNotNull($row);
            $this->assertNull($row->program_id);
            $this->assertNull($row->worksheet_id);
        }
    }
}
