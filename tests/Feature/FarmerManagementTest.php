<?php

namespace Tests\Feature;

use App\Models\Barangay;
use App\Models\Farmer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FarmerManagementTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsStaff(): User
    {
        return User::factory()->create(['role' => 'staff']);
    }

    public function test_index_lists_farmers(): void
    {
        $user = $this->actingAsStaff();
        $farmer = Farmer::factory()->create();

        $this->actingAs($user)
            ->get(route('farmers.index'))
            ->assertOk()
            ->assertSee($farmer->first_name)
            ->assertSee($farmer->last_name);
    }

    public function test_staff_can_create_a_farmer(): void
    {
        $user = $this->actingAsStaff();
        $barangay = Barangay::factory()->create();

        $response = $this->actingAs($user)->post(route('farmers.store'), [
            'first_name' => 'Juan',
            'middle_name' => 'Dela',
            'last_name' => 'Cruz',
            'sex' => 'Male',
            'barangay_id' => $barangay->id,
            'birthdate' => '1990-05-21',
            'farm_area' => 1.5,
        ]);

        $response->assertRedirect(route('farmers.index'));

        $this->assertDatabaseHas('farmers', [
            'first_name' => 'JUAN',
            'last_name' => 'CRUZ',
            'sex' => 'Male',
            'barangay_id' => $barangay->id,
        ]);
    }

    public function test_selected_barangay_filter_is_scoped(): void
    {
        $user = $this->actingAsStaff();

        $keepBarangay = Barangay::factory()->create(['name' => 'Keepville']);
        $otherBarangay = Barangay::factory()->create(['name' => 'Elsewhere']);

        $kept = Farmer::factory()->create(['barangay_id' => $keepBarangay->id]);
        Farmer::factory()->create(['barangay_id' => $otherBarangay->id]);

        $this->actingAs($user)
            ->get(route('farmers.index', ['barangay_id' => $keepBarangay->id]))
            ->assertOk()
            ->assertSee($kept->first_name)
            ->assertSee($kept->last_name);
    }

    public function test_staff_can_update_a_farmer(): void
    {
        $user = $this->actingAsStaff();
        $farmer = Farmer::factory()->create();

        $this->actingAs($user)
            ->put(route('farmers.update', $farmer), [
                'first_name' => 'Maria',
                'middle_name' => '',
                'last_name' => $farmer->last_name,
                'sex' => 'Female',
                'barangay_id' => $farmer->barangay_id,
                'birthdate' => '1988-03-12',
            ])
            ->assertRedirect(route('farmers.show', $farmer));

        $this->assertDatabaseHas('farmers', [
            'id' => $farmer->id,
            'first_name' => 'MARIA',
        ]);
    }

    public function test_staff_cannot_destroy_a_farmer(): void
    {
        $user = $this->actingAsStaff();
        $farmer = Farmer::factory()->create();

        $this->actingAs($user)
            ->delete(route('farmers.destroy', $farmer))
            ->assertForbidden();

        $this->assertDatabaseHas('farmers', ['id' => $farmer->id]);
    }

    public function test_admin_can_destroy_a_farmer(): void
    {
        $admin = User::factory()->admin()->create();
        $farmer = Farmer::factory()->create();

        $this->actingAs($admin)
            ->delete(route('farmers.destroy', $farmer))
            ->assertRedirect(route('farmers.index'))
            ->assertSessionHas('trash_undo');

        // Deletion now moves the record to the Trash (soft delete) instead of
        // destroying the row, so it can be undone/restored later.
        $this->assertSoftDeleted('farmers', ['id' => $farmer->id]);
        $this->assertDatabaseHas('farmers', ['id' => $farmer->id]);
    }

    public function test_staff_can_resolve_duplicate_flag(): void
    {
        $user = $this->actingAsStaff();
        $farmer = Farmer::factory()->create(['is_duplicate' => true]);

        $this->actingAs($user)
            ->patch(route('farmers.resolve-duplicate', $farmer))
            ->assertRedirect();

        $this->assertDatabaseHas('farmers', [
            'id' => $farmer->id,
            'is_duplicate' => false,
        ]);
    }

    public function test_duplicate_filter_on_index(): void
    {
        $user = $this->actingAsStaff();
        $dup = Farmer::factory()->create(['is_duplicate' => true]);
        Farmer::factory()->create(['is_duplicate' => false]);

        $this->actingAs($user)
            ->get(route('farmers.index', ['duplicate' => 1]))
            ->assertOk()
            ->assertSee($dup->first_name)
            ->assertSee($dup->last_name);
    }
}
