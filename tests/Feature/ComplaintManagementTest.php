<?php

namespace Tests\Feature;

use App\Models\Agency;
use App\Models\Barangay;
use App\Models\Complaint;
use App\Models\ComplaintUpdate;
use App\Models\Farmer;
use App\Models\Intervention;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ComplaintManagementTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsStaff(): User
    {
        return User::factory()->create(['role' => 'staff']);
    }

    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'complainant_name' => 'Juan Dela Cruz',
            'category' => 'Seeds',
            'description' => 'Rice plants showing stunted growth.',
            'reported_at' => now()->format('Y-m-d H:i:s'),
            'status' => 'Pending',
        ], $overrides);
    }

    // ── Listing / access ─────────────────────────────

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('complaints.index'))->assertRedirect(route('login'));
    }

    public function test_index_lists_complaints(): void
    {
        $user = $this->actingAsStaff();
        $complaint = Complaint::factory()->create(['complainant_name' => 'Maria Santos']);

        $this->actingAs($user)
            ->get(route('complaints.index'))
            ->assertOk()
            ->assertSee($complaint->reference_number)
            ->assertSee('Maria Santos');
    }

    public function test_create_page_renders_registered_farmer_search_and_categories(): void
    {
        $user = $this->actingAsStaff();

        $this->actingAs($user)
            ->get(route('complaints.create'))
            ->assertOk()
            ->assertDontSee('Manual Entry', escape: false)
            ->assertDontSee('COMPLAINT REFERENCE NO', escape: false)
            ->assertSee('Select Registered Farmer', escape: false)
            ->assertSee('Select registered farmer', escape: false)
            ->assertSee('category_other')
            ->assertSee($user->name);
    }

    public function test_edit_page_renders_selected_category_and_others_specification(): void
    {
        $user = $this->actingAsStaff();
        $complaint = Complaint::factory()->create([
            'category' => 'Others',
            'category_other' => 'Pest Control',
            'complainant_name' => 'Edit Me',
        ]);

        $this->actingAs($user)
            ->get(route('complaints.edit', $complaint))
            ->assertOk()
            ->assertSee('Pest Control')
            ->assertSee('category_other');
    }

    // ── Registration ─────────────────────────────────

    public function test_staff_can_register_an_unverified_complaint_without_a_farmer(): void
    {
        $user = $this->actingAsStaff();

        $response = $this->actingAs($user)->post(route('complaints.store'), $this->validPayload());

        $complaint = Complaint::firstOrFail();

        $response->assertRedirect(route('complaints.show', $complaint));

        $this->assertMatchesRegularExpression('/^CMP-\d{4}-\d{6}$/', $complaint->reference_number);
        $this->assertSame('Unverified', $complaint->verification_status);
        $this->assertNull($complaint->farmer_id);
        $this->assertSame($user->id, $complaint->reported_by);

        // The first timeline entry is always the registration status change.
        $this->assertDatabaseHas('complaint_updates', [
            'complaint_id' => $complaint->id,
            'type' => 'status_change',
            'status_to' => 'Pending',
        ]);
    }

    public function test_registering_a_known_farmer_auto_verifies_the_complaint(): void
    {
        $user = $this->actingAsStaff();
        $farmer = Farmer::factory()->create();

        $this->actingAs($user)->post(route('complaints.store'), $this->validPayload([
            'farmer_id' => $farmer->id,
            'complainant_name' => null,
        ]))->assertRedirect();

        $complaint = Complaint::firstOrFail();

        $this->assertSame($farmer->id, $complaint->farmer_id);
        $this->assertSame('Verified', $complaint->verification_status);
        $this->assertNotNull($complaint->verified_at);
        $this->assertSame($farmer->full_name, $complaint->complainant_name);
        $this->assertDatabaseHas('complaint_updates', [
            'complaint_id' => $complaint->id,
            'type' => 'verification',
        ]);
    }

    public function test_registration_requires_a_complainant_or_farmer(): void
    {
        $user = $this->actingAsStaff();

        $this->actingAs($user)->post(route('complaints.store'), $this->validPayload([
            'complainant_name' => null,
        ]))->assertSessionHasErrors('complainant_name');

        $this->assertDatabaseCount('complaints', 0);
    }

    public function test_registration_requires_a_description(): void
    {
        $user = $this->actingAsStaff();

        $payload = $this->validPayload();
        unset($payload['description']);

        $this->actingAs($user)->post(route('complaints.store'), $payload)
            ->assertSessionHasErrors('description');
    }

    public function test_registration_rejects_a_future_reported_date(): void
    {
        $user = $this->actingAsStaff();

        $this->actingAs($user)->post(route('complaints.store'), $this->validPayload([
            'reported_at' => now()->addDay()->format('Y-m-d H:i:s'),
        ]))->assertSessionHasErrors('reported_at');
    }

    public function test_reference_numbers_are_unique(): void
    {
        $user = $this->actingAsStaff();

        $this->actingAs($user)->post(route('complaints.store'), $this->validPayload([
            'complainant_name' => 'First Farmer',
        ]));
        $this->actingAs($user)->post(route('complaints.store'), $this->validPayload([
            'complainant_name' => 'Second Farmer',
        ]));

        $references = Complaint::pluck('reference_number');

        $this->assertCount(2, $references);
        $this->assertCount(2, $references->unique());
    }

    // ── Farmer lookup + verification ─────────────────

    public function test_farmer_lookup_returns_verification_and_intervention_history(): void
    {
        $user = $this->actingAsStaff();
        $farmer = Farmer::factory()->create();
        Intervention::factory()->create([
            'farmer_id' => $farmer->id,
            'agency_id' => Agency::factory()->create()->id,
        ]);

        $this->actingAs($user)
            ->get(route('complaints.farmer-lookup', ['farmer_id' => $farmer->id]))
            ->assertOk()
            ->assertJsonPath('found', true)
            ->assertJsonPath('verified', true)
            ->assertJsonPath('farmer.id', $farmer->id)
            ->assertJsonPath('interventions.total', 1);
    }

    public function test_farmer_lookup_returns_not_found_for_unknown_id(): void
    {
        $user = $this->actingAsStaff();

        $this->actingAs($user)
            ->get(route('complaints.farmer-lookup', ['farmer_id' => 999999]))
            ->assertNotFound()
            ->assertJsonPath('found', false);
    }

    public function test_complaint_can_be_verified_against_a_farmer(): void
    {
        $user = $this->actingAsStaff();
        $farmer = Farmer::factory()->create();
        $complaint = Complaint::factory()->create([
            'farmer_id' => null,
            'verification_status' => 'Unverified',
        ]);

        $this->actingAs($user)->post(route('complaints.verify', $complaint), [
            'farmer_id' => $farmer->id,
        ])->assertRedirect(route('complaints.show', $complaint));

        $complaint->refresh();

        $this->assertSame($farmer->id, $complaint->farmer_id);
        $this->assertSame('Verified', $complaint->verification_status);
        $this->assertNotNull($complaint->verified_at);
        $this->assertDatabaseHas('complaint_updates', [
            'complaint_id' => $complaint->id,
            'type' => 'verification',
        ]);
    }

    public function test_verification_without_a_farmer_is_refused(): void
    {
        $user = $this->actingAsStaff();
        $complaint = Complaint::factory()->create([
            'farmer_id' => null,
            'verification_status' => 'Unverified',
        ]);

        $this->actingAs($user)->post(route('complaints.verify', $complaint), [])
            ->assertSessionHasErrors('farmer_id');

        // A complaint must never be falsely marked verified without a match.
        $this->assertSame('Unverified', $complaint->fresh()->verification_status);
    }

    // ── Status transitions + resolution ──────────────

    public function test_case_can_move_to_under_investigation(): void
    {
        $user = $this->actingAsStaff();
        $complaint = Complaint::factory()->create(['status' => 'Pending']);

        $this->actingAs($user)->patch(route('complaints.status.update', $complaint), [
            'status' => 'Under Investigation',
            'remarks' => 'Assigned for field validation.',
        ])->assertRedirect(route('complaints.show', $complaint));

        $this->assertSame('Under Investigation', $complaint->fresh()->status);

        $this->assertDatabaseHas('complaint_updates', [
            'complaint_id' => $complaint->id,
            'type' => 'status_change',
            'status_from' => 'Pending',
            'status_to' => 'Under Investigation',
        ]);
    }

    public function test_status_endpoint_rejects_terminal_status(): void
    {
        $user = $this->actingAsStaff();
        $complaint = Complaint::factory()->create(['status' => 'Pending']);

        $this->actingAs($user)->patch(route('complaints.status.update', $complaint), [
            'status' => 'Resolved',
            'remarks' => 'Done.',
        ])->assertSessionHasErrors('status');

        $this->assertSame('Pending', $complaint->fresh()->status);
    }

    public function test_under_investigation_case_can_be_resolved_with_findings(): void
    {
        $user = $this->actingAsStaff();
        $complaint = Complaint::factory()->create(['status' => 'Under Investigation']);

        $this->actingAs($user)->post(route('complaints.resolve', $complaint), [
            'status' => 'Resolved',
            'resolution' => 'Seeds were re-issued to the affected farmer.',
            'resolution_date' => now()->toDateString(),
        ])->assertRedirect(route('complaints.show', $complaint));

        $complaint->refresh();

        $this->assertSame('Resolved', $complaint->status);
        $this->assertNotNull($complaint->resolution);
        $this->assertDatabaseHas('complaint_updates', [
            'complaint_id' => $complaint->id,
            'type' => 'resolution',
        ]);
    }

    public function test_resolution_requires_findings_and_a_date(): void
    {
        $user = $this->actingAsStaff();
        $complaint = Complaint::factory()->create(['status' => 'Under Investigation']);

        $this->actingAs($user)->post(route('complaints.resolve', $complaint), [
            'status' => 'Resolved',
        ])->assertSessionHasErrors(['resolution', 'resolution_date']);

        $this->assertSame('Under Investigation', $complaint->fresh()->status);
    }

    public function test_referral_requires_destination_and_reason(): void
    {
        $user = $this->actingAsStaff();
        $complaint = Complaint::factory()->create(['status' => 'Under Investigation']);

        $this->actingAs($user)->post(route('complaints.resolve', $complaint), [
            'status' => 'Referred',
            'resolution' => 'Outside DA mandate.',
        ])->assertSessionHasErrors(['referral_destination', 'referral_reason']);

        $this->assertSame('Under Investigation', $complaint->fresh()->status);
    }

    public function test_pending_case_cannot_jump_straight_to_resolved(): void
    {
        $user = $this->actingAsStaff();
        $complaint = Complaint::factory()->create(['status' => 'Pending']);

        $this->actingAs($user)->post(route('complaints.resolve', $complaint), [
            'status' => 'Resolved',
            'resolution' => 'Closed early.',
            'resolution_date' => now()->toDateString(),
        ])->assertSessionHasErrors('status');

        $this->assertSame('Pending', $complaint->fresh()->status);
    }

    // ── Assignment + investigation updates ───────────

    public function test_staff_can_assign_an_investigator(): void
    {
        $user = $this->actingAsStaff();
        $investigator = User::factory()->create(['role' => 'staff']);
        $complaint = Complaint::factory()->create();

        $this->actingAs($user)->post(route('complaints.assign', $complaint), [
            'assigned_to' => $investigator->id,
            'notes' => 'Please validate in the field.',
        ])->assertRedirect(route('complaints.show', $complaint));

        $complaint->refresh();

        $this->assertSame($investigator->id, $complaint->assigned_to);
        $this->assertNotNull($complaint->investigator_assigned_at);

        $this->assertDatabaseHas('complaint_updates', [
            'complaint_id' => $complaint->id,
            'type' => 'assignment',
        ]);
    }

    public function test_staff_can_append_an_investigation_update(): void
    {
        $user = $this->actingAsStaff();
        $complaint = Complaint::factory()->create();

        $this->actingAs($user)->post(route('complaints.updates.store', $complaint), [
            'type' => 'finding',
            'notes' => 'Verified the complaint at the barangay hall.',
        ])->assertRedirect(route('complaints.show', $complaint));

        $this->assertDatabaseHas('complaint_updates', [
            'complaint_id' => $complaint->id,
            'type' => 'finding',
            'notes' => 'Verified the complaint at the barangay hall.',
        ]);
    }

    // ── Editing ──────────────────────────────────────

    public function test_staff_can_update_complaint_details(): void
    {
        $user = $this->actingAsStaff();
        $complaint = Complaint::factory()->create(['category' => 'Low Yield']);

        $this->actingAs($user)->put(route('complaints.update', $complaint), [
            'complainant_name' => $complaint->complainant_name,
            'category' => 'Fertilizer',
            'description' => 'Updated description of the complaint.',
            'reported_at' => $complaint->reported_at->format('Y-m-d H:i:s'),
        ])->assertRedirect(route('complaints.show', $complaint));

        $complaint->refresh();

        $this->assertSame('Fertilizer', $complaint->category);
        $this->assertSame('Updated description of the complaint.', $complaint->description);
    }

    // ── Archiving / permissions ──────────────────────

    public function test_staff_cannot_archive_a_complaint(): void
    {
        $user = $this->actingAsStaff();
        $complaint = Complaint::factory()->create();

        $this->actingAs($user)
            ->delete(route('complaints.destroy', $complaint))
            ->assertForbidden();

        $this->assertNotSoftDeleted($complaint);
    }

    public function test_admin_can_archive_a_complaint_and_history_is_preserved(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('complaints.store'), $this->validPayload());
        $complaint = Complaint::firstOrFail();

        $historyCount = ComplaintUpdate::where('complaint_id', $complaint->id)->count();
        $this->assertGreaterThan(0, $historyCount);

        $this->actingAs($admin)
            ->delete(route('complaints.destroy', $complaint))
            ->assertRedirect(route('complaints.index'));

        $this->assertSoftDeleted('complaints', ['id' => $complaint->id]);

        // The append-only investigation history survives archiving.
        $this->assertSame(
            $historyCount,
            ComplaintUpdate::where('complaint_id', $complaint->id)->count()
        );
    }

    // ── Dashboard metrics + filters ──────────────────

    public function test_index_reports_real_status_counts(): void
    {
        $user = $this->actingAsStaff();

        Complaint::factory()->create(['status' => 'Pending']);
        Complaint::factory()->count(2)->create(['status' => 'Under Investigation']);
        Complaint::factory()->create(['status' => 'Resolved']);

        $response = $this->actingAs($user)->get(route('complaints.index'))->assertOk();

        $metrics = $response->viewData('metrics');

        $this->assertSame(4, $metrics['total']);
        $this->assertSame(1, $metrics['pending']);
        $this->assertSame(2, $metrics['under_investigation']);
        $this->assertSame(1, $metrics['resolved']);
    }

    public function test_index_filters_by_status_and_category(): void
    {
        $user = $this->actingAsStaff();

        $match = Complaint::factory()->create(['status' => 'Resolved', 'category' => 'Seeds']);
        $other = Complaint::factory()->create(['status' => 'Pending', 'category' => 'Fertilizer']);

        $this->actingAs($user)
            ->get(route('complaints.index', ['status' => 'Resolved', 'category' => 'Seeds']))
            ->assertOk()
            ->assertSee($match->reference_number)
            ->assertDontSee($other->reference_number);
    }

    // ── View rendering ───────────────────────────────

    public function test_registration_form_renders(): void
    {
        $user = $this->actingAsStaff();

        $this->actingAs($user)
            ->get(route('complaints.create'))
            ->assertOk()
            ->assertSee('Register Farmer Complaint');
    }

    public function test_show_page_renders_details_and_history(): void
    {
        $user = $this->actingAsStaff();
        $farmer = Farmer::factory()->create();
        $complaint = Complaint::factory()->create([
            'farmer_id' => $farmer->id,
            'verification_status' => 'Verified',
            'verified_by' => $user->id,
            'verified_at' => now(),
        ]);
        $complaint->updates()->create([
            'user_id' => $user->id,
            'type' => 'status_change',
            'status_from' => null,
            'status_to' => 'Pending',
            'notes' => 'Complaint registered.',
            'occurred_at' => now(),
        ]);

        $this->actingAs($user)
            ->get(route('complaints.show', $complaint))
            ->assertOk()
            ->assertSee($complaint->reference_number)
            ->assertSee('Investigation Timeline');
    }

    public function test_edit_form_renders(): void
    {
        $user = $this->actingAsStaff();
        $complaint = Complaint::factory()->create();

        $this->actingAs($user)
            ->get(route('complaints.edit', $complaint))
            ->assertOk()
            ->assertSee($complaint->reference_number);
    }

    // ── Audit logging ────────────────────────────────

    public function test_complaint_activity_is_logged_under_its_module(): void
    {
        $user = $this->actingAsStaff();

        $this->actingAs($user)->post(route('complaints.store'), $this->validPayload());

        $this->assertDatabaseHas('system_logs', [
            'user_id' => $user->id,
            'module' => 'Farmer Complaints',
        ]);
    }

    // ── Farmer selection + auto-fill integrity ──────

    public function test_registered_farmer_selection_forces_authoritative_details(): void
    {
        $user = $this->actingAsStaff();
        $farmer = Farmer::factory()->create(['rsbsa_number' => '07-0001-123456']);

        $this->actingAs($user)->post(route('complaints.store'), $this->validPayload([
            'farmer_id' => $farmer->id,
            'complainant_name' => 'Tampered Name',
            'complainant_rsbsa_number' => 'FAKE-000',
        ]))->assertRedirect();

        $complaint = Complaint::firstOrFail();

        $this->assertSame($farmer->id, $complaint->farmer_id);
        $this->assertSame($farmer->full_name, $complaint->complainant_name);
        $this->assertSame('07-0001-123456', $complaint->complainant_rsbsa_number);
    }

    public function test_manual_entry_complaint_saves_without_a_farmer(): void
    {
        $user = $this->actingAsStaff();

        $this->actingAs($user)->post(route('complaints.store'), $this->validPayload([
            'farmer_id' => null,
            'complainant_name' => 'Walk-in Complainant',
            'complainant_rsbsa_number' => '07-0001-999999',
            'category' => 'Others',
            'category_other' => 'Pest Control',
        ]))->assertRedirect();

        $complaint = Complaint::firstOrFail();

        $this->assertNull($complaint->farmer_id);
        $this->assertSame('Unverified', $complaint->verification_status);
        $this->assertSame('Walk-in Complainant', $complaint->complainant_name);
        $this->assertSame('07-0001-999999', $complaint->complainant_rsbsa_number);
        $this->assertSame('Others', $complaint->category);
        $this->assertSame('Pest Control', $complaint->category_other);
    }

    public function test_submission_requires_a_registered_farmer_or_manual_entry(): void
    {
        $user = $this->actingAsStaff();

        $this->actingAs($user)->post(route('complaints.store'), $this->validPayload([
            'farmer_id' => null,
            'complainant_name' => null,
        ]))->assertSessionHasErrors('complainant_name');

        $this->assertDatabaseCount('complaints', 0);
    }

    // ── Category validation ─────────────────────────

    public function test_invalid_complaint_category_is_rejected(): void
    {
        $user = $this->actingAsStaff();

        $this->actingAs($user)->post(route('complaints.store'), $this->validPayload([
            'category' => 'Low Yield',
        ]))->assertSessionHasErrors('category');

        $this->assertDatabaseCount('complaints', 0);
    }

    public function test_others_category_requires_a_specification(): void
    {
        $user = $this->actingAsStaff();

        $this->actingAs($user)->post(route('complaints.store'), $this->validPayload([
            'category' => 'Others',
            'category_other' => null,
        ]))->assertSessionHasErrors('category_other');

        $this->assertDatabaseCount('complaints', 0);
    }

    public function test_others_category_persists_the_specification(): void
    {
        $user = $this->actingAsStaff();

        $this->actingAs($user)->post(route('complaints.store'), $this->validPayload([
            'complainant_name' => 'Maria Clara',
            'category' => 'Others',
            'category_other' => 'Pest Control Advisory',
        ]))->assertRedirect();

        $complaint = Complaint::firstOrFail();

        $this->assertSame('Others', $complaint->category);
        $this->assertSame('Pest Control Advisory', $complaint->category_other);
        $this->assertStringContainsString('Pest Control Advisory', $complaint->displayCategory());

        $this->actingAs($user)
            ->get(route('complaints.show', $complaint))
            ->assertOk()
            ->assertSee('Pest Control Advisory');
    }

    public function test_non_others_category_does_not_store_a_specification(): void
    {
        $user = $this->actingAsStaff();

        $this->actingAs($user)->post(route('complaints.store'), $this->validPayload([
            'complainant_name' => 'Juan Dela Cruz',
            'category' => 'Fertilizer',
            'category_other' => 'Should be ignored',
        ]))->assertRedirect();

        $this->assertNull(Complaint::firstOrFail()->category_other);
    }

    public function test_editing_switches_others_specification_and_clears_on_change(): void
    {
        $user = $this->actingAsStaff();
        $complaint = Complaint::factory()->create([
            'category' => 'Others',
            'category_other' => 'Old Detail',
        ]);

        $this->actingAs($user)->put(route('complaints.update', $complaint), [
            'complainant_name' => $complaint->complainant_name,
            'category' => 'Others',
            'category_other' => 'New Detail',
            'description' => $complaint->description,
            'reported_at' => $complaint->reported_at->format('Y-m-d H:i:s'),
        ])->assertRedirect();

        $this->assertSame('Others', $complaint->fresh()->category);
        $this->assertSame('New Detail', $complaint->fresh()->category_other);

        $this->actingAs($user)->put(route('complaints.update', $complaint), [
            'complainant_name' => $complaint->complainant_name,
            'category' => 'Seeds',
            'description' => $complaint->description,
            'reported_at' => $complaint->reported_at->format('Y-m-d H:i:s'),
        ])->assertRedirect();

        $this->assertSame('Seeds', $complaint->fresh()->category);
        $this->assertNull($complaint->fresh()->category_other);
    }

    // ── Search + filters ────────────────────────────

    public function test_search_matches_reference_name_and_rsbsa(): void
    {
        $user = $this->actingAsStaff();
        $farmer = Farmer::factory()->create([
            'first_name' => 'Pedro',
            'last_name' => 'Penduko',
            'rsbsa_number' => '07-0001-555555',
        ]);

        $farmerComplaint = Complaint::factory()->create([
            'farmer_id' => $farmer->id,
            'complainant_name' => $farmer->full_name,
            'complainant_rsbsa_number' => $farmer->rsbsa_number,
        ]);
        $manualComplaint = Complaint::factory()->create([
            'complainant_name' => 'Ana Cruz',
            'complainant_rsbsa_number' => '07-0001-777777',
        ]);
        $other = Complaint::factory()->create([
            'complainant_name' => 'Nena Magandang',
            'complainant_rsbsa_number' => '07-0001-888888',
        ]);

        $this->actingAs($user)
            ->get(route('complaints.index', ['search' => $farmerComplaint->reference_number]))
            ->assertOk()
            ->assertSee($farmerComplaint->reference_number)
            ->assertDontSee($other->reference_number);

        $this->actingAs($user)
            ->get(route('complaints.index', ['search' => 'Ana Cruz']))
            ->assertOk()
            ->assertSee($manualComplaint->reference_number)
            ->assertDontSee($other->reference_number);

        $this->actingAs($user)
            ->get(route('complaints.index', ['search' => '07-0001-777777']))
            ->assertOk()
            ->assertSee($manualComplaint->reference_number);

        $this->actingAs($user)
            ->get(route('complaints.index', ['search' => 'Penduko']))
            ->assertOk()
            ->assertSee($farmerComplaint->reference_number);
    }

    public function test_others_filter_includes_legacy_other_records(): void
    {
        $user = $this->actingAsStaff();

        $newOthers = Complaint::factory()->create([
            'category' => 'Others',
            'category_other' => 'Custom Item',
            'complainant_name' => 'New Others',
        ]);
        $legacyOther = Complaint::factory()->create([
            'category' => 'Other',
            'complainant_name' => 'Legacy Other',
        ]);
        $seeds = Complaint::factory()->create([
            'category' => 'Seeds',
            'complainant_name' => 'Seed Record',
        ]);

        $this->actingAs($user)
            ->get(route('complaints.index', ['category' => 'Others']))
            ->assertOk()
            ->assertSee($newOthers->reference_number)
            ->assertSee($legacyOther->reference_number)
            ->assertDontSee($seeds->reference_number);
    }

    public function test_date_range_filter_includes_the_complete_end_date(): void
    {
        $user = $this->actingAsStaff();

        Complaint::factory()->create([
            'complainant_name' => 'Late Day Filing',
            'reported_at' => now()->setTime(23, 59, 0),
        ]);
        Complaint::factory()->create([
            'complainant_name' => 'Older Filing',
            'reported_at' => now()->subDays(3)->setTime(9, 0, 0),
        ]);

        $this->actingAs($user)
            ->get(route('complaints.index', [
                'date_from' => now()->subDays(1)->toDateString(),
                'date_to' => now()->toDateString(),
            ]))
            ->assertOk()
            ->assertSee('Late Day Filing')
            ->assertDontSee('Older Filing');
    }

    public function test_date_range_with_from_after_to_is_rejected(): void
    {
        $user = $this->actingAsStaff();

        $this->actingAs($user)
            ->get(route('complaints.index', [
                'date_from' => now()->toDateString(),
                'date_to' => now()->subDays(1)->toDateString(),
            ]))
            ->assertRedirect(route('complaints.index'))
            ->assertSessionHas('error');
    }

    public function test_combined_filters_apply_together_and_clear_resets(): void
    {
        $user = $this->actingAsStaff();

        $match = Complaint::factory()->create([
            'status' => 'Pending',
            'category' => 'Seeds',
            'complainant_name' => 'Target Complaint',
            'reported_at' => now()->subDay()->setTime(12, 0),
        ]);
        Complaint::factory()->create([
            'status' => 'Under Verification',
            'category' => 'Seeds',
            'complainant_name' => 'Wrong Status',
        ]);
        Complaint::factory()->create([
            'status' => 'Pending',
            'category' => 'Fertilizer',
            'complainant_name' => 'Wrong Category',
        ]);

        $this->actingAs($user)
            ->get(route('complaints.index', [
                'status' => 'Pending',
                'category' => 'Seeds',
                'date_from' => now()->subDays(2)->toDateString(),
                'date_to' => now()->toDateString(),
            ]))
            ->assertOk()
            ->assertSee('Target Complaint')
            ->assertDontSee('Wrong Status')
            ->assertDontSee('Wrong Category');

        $this->actingAs($user)
            ->get(route('complaints.index'))
            ->assertOk()
            ->assertSee($match->reference_number)
            ->assertSee('Wrong Status')
            ->assertSee('Wrong Category');
    }

    // ── Existing records + workflow preserved ───────

    public function test_status_workflow_values_are_preserved(): void
    {
        $this->assertSame([
            'Pending',
            'Under Verification',
            'Under Investigation',
            'Resolved',
            'Referred',
            'Closed',
        ], \App\Support\ComplaintStatus::all());
    }

    public function test_legacy_categories_remain_accesible_under_all(): void
    {
        $user = $this->actingAsStaff();
        $legacy = Complaint::factory()->create([
            'category' => 'Low Yield',
            'complainant_name' => 'Legacy Complaint',
        ]);

        $this->actingAs($user)
            ->get(route('complaints.index'))
            ->assertOk()
            ->assertSee($legacy->reference_number)
            ->assertDontSee('No complaints');
    }

    public function test_reference_generator_first_reference_when_no_complaints_exist(): void
    {
        $generator = app(\App\Services\ComplaintReferenceGenerator::class);
        $year = (int) now()->format('Y');

        $this->assertSame('CMP-'.$year.'-000001', $generator->preview($year));
    }

    public function test_reference_generator_next_after_existing_records(): void
    {
        $year = (int) now()->format('Y');
        Complaint::factory()->create(['reference_number' => 'CMP-'.$year.'-000005']);

        $generator = app(\App\Services\ComplaintReferenceGenerator::class);

        $this->assertSame('CMP-'.$year.'-000006', $generator->preview($year));
    }

    public function test_reference_generator_ignores_gaps_and_uses_highest(): void
    {
        $year = (int) now()->format('Y');
        Complaint::factory()->create(['reference_number' => 'CMP-'.$year.'-000001']);
        Complaint::factory()->create(['reference_number' => 'CMP-'.$year.'-000010']);

        $generator = app(\App\Services\ComplaintReferenceGenerator::class);

        $this->assertSame('CMP-'.$year.'-000011', $generator->preview($year));
    }

    public function test_allocate_ignores_passed_reference_number_and_keeps_unique(): void
    {
        $generator = app(\App\Services\ComplaintReferenceGenerator::class);
        $year = (int) now()->format('Y');

        $complaint = $generator->allocate($this->validPayload([
            'reference_number' => 'CMP-'.$year.'-999999',
        ]));

        $this->assertNotSame('CMP-'.$year.'-999999', $complaint->reference_number);
        $this->assertMatchesRegularExpression('/^CMP-\d{4}-\d{6}$/', $complaint->reference_number);

        $second = $generator->allocate($this->validPayload());
        $this->assertNotSame($complaint->reference_number, $second->reference_number);
    }

    public function test_soft_deleted_complaints_do_not_reuse_reference_numbers(): void
    {
        $year = (int) now()->format('Y');
        $complaint = Complaint::factory()->create(['reference_number' => 'CMP-'.$year.'-000003']);
        $complaint->delete();

        $generator = app(\App\Services\ComplaintReferenceGenerator::class);
        $this->assertSame('CMP-'.$year.'-000004', $generator->preview($year));

        $new = $generator->allocate($this->validPayload());
        $this->assertSame('CMP-'.$year.'-000004', $new->reference_number);
        $this->assertTrue(Complaint::withTrashed()->where('reference_number', 'CMP-'.$year.'-000003')->exists());
    }

    public function test_allocate_retries_on_reference_conflict(): void
    {
        $year = (int) now()->format('Y');
        $generator = app(\App\Services\ComplaintReferenceGenerator::class);

        $first = $generator->allocate($this->validPayload());
        $this->assertSame('CMP-'.$year.'-000001', $first->reference_number);

        // Simulate a race: another process inserts the next number first
        Complaint::factory()->create(['reference_number' => 'CMP-'.$year.'-000002']);

        $second = $generator->allocate($this->validPayload());
        $this->assertSame('CMP-'.$year.'-000003', $second->reference_number);
    }

    public function test_allocate_works_inside_existing_transaction(): void
    {
        $year = (int) now()->format('Y');
        $generator = app(\App\Services\ComplaintReferenceGenerator::class);

        $complaint = \Illuminate\Support\Facades\DB::transaction(function () use ($generator) {
            return $generator->allocate($this->validPayload());
        });

        $this->assertSame('CMP-'.$year.'-000001', $complaint->reference_number);
        $this->assertDatabaseHas('complaints', ['id' => $complaint->id, 'reference_number' => $complaint->reference_number]);
    }
}
