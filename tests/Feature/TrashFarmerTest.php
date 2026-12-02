<?php

namespace Tests\Feature;

use App\Models\Complaint;
use App\Models\Farmer;
use App\Models\Intervention;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Farmer Records Trash / Recycle Bin.
 *
 * Deletion is a soft delete into the Trash (undoable for 10 seconds, restorable
 * for 30 days), permanent deletion is dependency-checked, and the purge command
 * only removes records older than 30 days that have no related history.
 */
class TrashFarmerTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsAdmin(): User
    {
        return User::factory()->admin()->create();
    }

    private function actingAsStaff(): User
    {
        return User::factory()->create(['role' => 'staff']);
    }

    private function moveToTrash(int $id, int $daysAgo): void
    {
        DB::table('farmers')
            ->where('id', $id)
            ->update(['deleted_at' => now()->subDays($daysAgo)]);
    }

    // ── Soft delete moves a farmer to the Trash ─────────────────────────

    public function test_admin_can_move_a_farmer_to_trash(): void
    {
        $admin = $this->actingAsAdmin();
        $farmer = Farmer::factory()->create();

        $this->actingAs($admin)
            ->delete(route('farmers.destroy', $farmer))
            ->assertRedirect(route('farmers.index'));

        $this->assertSoftDeleted('farmers', ['id' => $farmer->id]);
        $this->assertDatabaseHas('farmers', ['id' => $farmer->id]);
    }

    public function test_trashed_farmers_are_excluded_from_the_active_registry(): void
    {
        $admin = $this->actingAsAdmin();
        $active = Farmer::factory()->create();
        $trashed = Farmer::factory()->create();

        $this->moveToTrash($trashed->id, 2);

        // Listing, model counting and generic lookups all exclude the trashed
        // record through the soft-delete global scope.
        $this->actingAs($admin)
            ->get(route('farmers.index'))
            ->assertOk()
            ->assertSee($active->rsbsa_number)
            ->assertDontSee($trashed->rsbsa_number);

        $this->assertSame(1, Farmer::count());
        $this->assertNull(Farmer::find($trashed->id));
    }

    // ── Trash listing ───────────────────────────────────────────────────

    public function test_trash_index_lists_only_trashed_farmers(): void
    {
        $admin = $this->actingAsAdmin();
        $active = Farmer::factory()->create();
        $trashed = Farmer::factory()->create();

        $this->moveToTrash($trashed->id, 3);

        $this->actingAs($admin)
            ->get(route('trash.index'))
            ->assertOk()
            ->assertSee($trashed->full_name)
            ->assertDontSee($active->full_name);
    }

    public function test_trash_index_can_search_by_name_and_rsbsa(): void
    {
        $admin = $this->actingAsAdmin();
        $needle = Farmer::factory()->create(['first_name' => 'Undoable']);
        $other = Farmer::factory()->create(['first_name' => 'Irrelevant']);

        $this->moveToTrash($needle->id, 1);
        $this->moveToTrash($other->id, 1);

        $this->actingAs($admin)
            ->get(route('trash.index', ['search' => 'Undoable']))
            ->assertOk()
            ->assertSee($needle->full_name)
            ->assertDontSee($other->full_name);

        $this->actingAs($admin)
            ->get(route('trash.index', ['search' => $needle->rsbsa_number]))
            ->assertOk()
            ->assertSee($needle->full_name)
            ->assertDontSee($other->full_name);
    }

    public function test_trash_shows_the_expiry_date_and_pending_deletion_state(): void
    {
        $admin = $this->actingAsAdmin();
        $expired = Farmer::factory()->create(['first_name' => 'EXPIREDONE']);

        $this->moveToTrash($expired->id, 31);

        $this->actingAs($admin)
            ->get(route('trash.index'))
            ->assertOk()
            ->assertSee('EXPIREDONE')
            ->assertSee('Expired — pending deletion');
    }

    // ── Restore ─────────────────────────────────────────────────────────

    public function test_admin_can_restore_a_farmer_from_the_trash(): void
    {
        $admin = $this->actingAsAdmin();
        $farmer = Farmer::factory()->create();

        $this->moveToTrash($farmer->id, 4);

        $this->actingAs($admin)
            ->post(route('trash.restore', $farmer->id))
            ->assertRedirect(route('trash.index'));

        $this->assertNotSoftDeleted('farmers', ['id' => $farmer->id]);

        $this->actingAs($admin)
            ->get(route('farmers.index'))
            ->assertSee($farmer->rsbsa_number);
    }

    public function test_restore_of_an_active_farmer_is_not_found(): void
    {
        $admin = $this->actingAsAdmin();
        $farmer = Farmer::factory()->create();

        $this->actingAs($admin)
            ->post(route('trash.restore', $farmer->id))
            ->assertNotFound();
    }

    public function test_undo_restores_the_most_recent_deletion(): void
    {
        $admin = $this->actingAsAdmin();
        $farmer = Farmer::factory()->create();

        $this->actingAs($admin)
            ->delete(route('farmers.destroy', $farmer));

        $undo = session('trash_undo');

        $this->assertNotNull($undo);
        $this->assertSame($farmer->id, (int) $undo['id']);

        $this->actingAs($admin)
            ->post(route('trash.undo'), [
                'farmer_id' => $farmer->id,
                'token' => $undo['token'],
            ])
            ->assertRedirect(route('farmers.index'))
            ->assertSessionHas('success');

        $this->assertNotSoftDeleted('farmers', ['id' => $farmer->id]);
    }

    public function test_undo_rejects_a_mismatched_token(): void
    {
        $admin = $this->actingAsAdmin();
        $farmer = Farmer::factory()->create();

        $this->actingAs($admin)->delete(route('farmers.destroy', $farmer));

        $this->actingAs($admin)
            ->post(route('trash.undo'), [
                'farmer_id' => $farmer->id,
                'token' => 'forged-token',
            ])
            ->assertRedirect(route('farmers.index'))
            ->assertSessionHas('error');

        $this->assertSoftDeleted('farmers', ['id' => $farmer->id]);
    }

    public function test_undo_rejects_an_expired_payload_and_never_deletes(): void
    {
        $admin = $this->actingAsAdmin();
        $farmer = Farmer::factory()->create();

        $this->actingAs($admin)->delete(route('farmers.destroy', $farmer));

        $undo = session('trash_undo');

        $this->travel(11)->seconds();

        $this->actingAs($admin)
            ->post(route('trash.undo'), [
                'farmer_id' => $farmer->id,
                'token' => $undo['token'],
            ])
            ->assertRedirect(route('farmers.index'))
            ->assertSessionHas('error');

        // Expiry only dismisses the notice; the record must still be intact.
        $this->assertSoftDeleted('farmers', ['id' => $farmer->id]);
    }

    public function test_undo_is_single_use(): void
    {
        $admin = $this->actingAsAdmin();
        $farmer = Farmer::factory()->create();

        $this->actingAs($admin)->delete(route('farmers.destroy', $farmer));
        $undo = session('trash_undo');

        $this->actingAs($admin)->post(route('trash.undo'), [
            'farmer_id' => $farmer->id,
            'token' => $undo['token'],
        ]);

        // Consumed on the first request — a replay must be refused.
        $this->actingAs($admin)
            ->post(route('trash.undo'), [
                'farmer_id' => $farmer->id,
                'token' => $undo['token'],
            ])
            ->assertSessionHas('error');

        $this->assertNotSoftDeleted('farmers', ['id' => $farmer->id]);
        $this->assertNull(session('trash_undo'));
    }

    public function test_undo_of_a_force_deleted_farmer_is_rejected_gracefully(): void
    {
        $admin = $this->actingAsAdmin();
        $farmer = Farmer::factory()->create();

        $this->actingAs($admin)->delete(route('farmers.destroy', $farmer));
        $undo = session('trash_undo');

        $farmer->forceDelete();

        $this->actingAs($admin)
            ->post(route('trash.undo'), [
                'farmer_id' => $farmer->id,
                'token' => $undo['token'],
            ])
            ->assertRedirect(route('farmers.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseMissing('farmers', ['id' => $farmer->id]);
    }

    // ── Permanent delete (force delete) ─────────────────────────────────

    public function test_admin_can_permanently_delete_a_dependency_free_farmer(): void
    {
        $admin = $this->actingAsAdmin();
        $farmer = Farmer::factory()->create();

        $this->moveToTrash($farmer->id, 2);

        $this->actingAs($admin)
            ->delete(route('trash.force-delete', $farmer->id))
            ->assertRedirect(route('trash.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('farmers', ['id' => $farmer->id]);
    }

    public function test_permanent_delete_detaches_interventions_and_preserves_them(): void
    {
        $admin = $this->actingAsAdmin();
        $farmer = Farmer::factory()->create();
        $intervention = Intervention::factory()->create(['farmer_id' => $farmer->id]);

        $this->moveToTrash($farmer->id, 2);

        $this->actingAs($admin)
            ->get(route('trash.index'))
            ->assertOk()
            ->assertSee('Intervention history will be kept and detached from this farmer.');

        $this->actingAs($admin)
            ->delete(route('trash.force-delete', $farmer->id))
            ->assertRedirect(route('trash.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('farmers', ['id' => $farmer->id]);
        $this->assertDatabaseHas('interventions', [
            'id' => $intervention->id,
            'farmer_id' => null,
        ]);
        $this->assertSame(1, Intervention::count());
    }

    public function test_permanent_delete_is_blocked_when_complaints_exist(): void
    {
        $admin = $this->actingAsAdmin();
        $farmer = Farmer::factory()->create();
        Complaint::factory()->create(['farmer_id' => $farmer->id]);

        $this->moveToTrash($farmer->id, 2);

        $this->actingAs($admin)
            ->delete(route('trash.force-delete', $farmer->id))
            ->assertRedirect(route('trash.index'))
            ->assertSessionHas('error');

        $this->assertSoftDeleted('farmers', ['id' => $farmer->id]);
        $this->assertSame(1, Complaint::count());
    }

    // ── Purge command (30-day scheduled cleanup) ────────────────────────

    public function test_purge_only_deletes_trashed_farmers_older_than_30_days(): void
    {
        $this->actingAsAdmin();

        $old = Farmer::factory()->create();
        $fresh = Farmer::factory()->create();

        $this->moveToTrash($old->id, 31);
        $this->moveToTrash($fresh->id, 5);

        $this->artisan('farmers:purge-trashed')->assertSuccessful();

        $this->assertDatabaseMissing('farmers', ['id' => $old->id]);
        $this->assertSoftDeleted('farmers', ['id' => $fresh->id]);
    }

    public function test_purge_detaches_interventions_from_deleted_farmers(): void
    {
        $this->actingAsAdmin();

        $farmer = Farmer::factory()->create();
        $intervention = Intervention::factory()->create(['farmer_id' => $farmer->id]);

        $this->moveToTrash($farmer->id, 40);

        $this->artisan('farmers:purge-trashed')
            ->assertSuccessful()
            ->expectsOutputToContain('Permanently deleted 1');

        $this->assertDatabaseMissing('farmers', ['id' => $farmer->id]);
        $this->assertDatabaseHas('interventions', [
            'id' => $intervention->id,
            'farmer_id' => null,
        ]);
    }

    public function test_purge_preserves_expired_farmers_with_complaints(): void
    {
        $this->actingAsAdmin();

        $farmer = Farmer::factory()->create();
        $complaint = Complaint::factory()->create(['farmer_id' => $farmer->id]);

        $this->moveToTrash($farmer->id, 40);

        $this->artisan('farmers:purge-trashed')
            ->assertSuccessful()
            ->expectsOutputToContain('Permanently deleted 0');

        $this->assertSoftDeleted('farmers', ['id' => $farmer->id]);
        $this->assertDatabaseHas('complaints', [
            'id' => $complaint->id,
            'farmer_id' => $farmer->id,
        ]);
    }

    public function test_purge_is_idempotent(): void
    {
        $this->actingAsAdmin();

        $old = Farmer::factory()->create();
        $this->moveToTrash($old->id, 45);

        $this->artisan('farmers:purge-trashed')->assertSuccessful();
        $this->assertDatabaseMissing('farmers', ['id' => $old->id]);

        $this->artisan('farmers:purge-trashed')
            ->assertSuccessful()
            ->expectsOutput('No farmer records are due for permanent deletion yet.');
    }

    public function test_purge_respects_the_limit_option(): void
    {
        $this->actingAsAdmin();

        $first = Farmer::factory()->create();
        $second = Farmer::factory()->create();

        $this->moveToTrash($first->id, 40);
        $this->moveToTrash($second->id, 40);

        $this->artisan('farmers:purge-trashed', ['--limit' => 1])->assertSuccessful();

        // Exactly one of the two records is gone; the other stays for a
        // subsequent run.
        $remaining = Farmer::onlyTrashed()->count();
        $this->assertSame(1, $remaining);
    }

    // ── Role enforcement ────────────────────────────────────────────────

    public function test_trash_pages_are_admin_only(): void
    {
        $staff = $this->actingAsStaff();
        $admin = $this->actingAsAdmin();
        $farmer = Farmer::factory()->create();

        $this->actingAs($staff)
            ->get(route('trash.index'))
            ->assertForbidden();

        $this->moveToTrash($farmer->id, 1);

        $this->actingAs($staff)
            ->post(route('trash.restore', $farmer->id))
            ->assertForbidden();

        $this->actingAs($staff)
            ->post(route('trash.undo'), ['farmer_id' => 1, 'token' => 'x'])
            ->assertForbidden();

        $this->actingAs($staff)
            ->delete(route('trash.force-delete', $farmer->id))
            ->assertForbidden();

        // Admin is allowed
        $this->actingAs($admin)
            ->get(route('trash.index'))
            ->assertOk();
    }
}
