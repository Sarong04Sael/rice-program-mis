<?php

namespace Tests\Feature;

use App\Models\Agency;
use App\Models\Barangay;
use App\Models\Farmer;
use App\Models\Intervention;
use App\Models\InterventionItem;
use App\Models\User;
use App\Services\FarmerNotificationService;
use Database\Seeders\AgencySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class InterventionManagementTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsStaff(): User
    {
        return User::factory()->create(['role' => 'staff']);
    }

    public function test_index_lists_interventions(): void
    {
        $user = $this->actingAsStaff();
        $intervention = Intervention::factory()->create();
        $this->actingAs($user)->get(route('interventions.index'))->assertOk();
    }

    public function test_store_creates_intervention_without_calling_nonexistent_method(): void
    {
        Mail::fake();

        $admin = User::factory()->create(['role' => 'admin']);
        $farmer = Farmer::factory()->create();
        $agency = Agency::factory()->create();

        $item = InterventionItem::create([
            'name' => 'Hybrid Seeds',
            'category' => 'Seeds',
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin)->post(route('interventions.store'), [
            'farmer_id' => $farmer->id,
            'agency_id' => $agency->id,
            'type' => 'Seeds',
            'intervention_item' => $item->name,
            'funding_source' => 'National',
            'distribution_date' => '2026-01-15',
            'cropping_season' => 'Dry Season',
            'cropping_year' => 2026,
            'quantity' => 12.5,
        ]);

        $response->assertRedirect(route('interventions.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('interventions', [
            'farmer_id' => $farmer->id,
            'distribution_date' => '2026-01-15 00:00:00',
            'cropping_season' => 'Dry Season',
            'cropping_year' => 2026,
            'quantity' => 12.5,
        ]);

        // notifyInterventionAdded() must run: a call to a nonexistent method
        // would abort before creating the admin notification.
        $this->assertDatabaseHas('farmer_notifications', [
            'user_id' => $admin->id,
            'type' => 'intervention_added',
        ]);
    }

    public function test_store_succeeds_even_when_notification_fails(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $farmer = Farmer::factory()->create();
        $agency = Agency::factory()->create();

        $item = InterventionItem::create([
            'name' => 'Hybrid Seeds',
            'category' => 'Seeds',
            'is_active' => true,
        ]);

        $this->mock(FarmerNotificationService::class, function ($mock) {
            $mock->shouldReceive('notifyInterventionAdded')
                ->once()
                ->andThrow(new \RuntimeException('mail service down'));
        });

        $response = $this->actingAs($admin)->post(route('interventions.store'), [
            'farmer_id' => $farmer->id,
            'agency_id' => $agency->id,
            'type' => 'Seeds',
            'intervention_item' => $item->name,
            'funding_source' => 'National',
            'distribution_date' => '2026-02-01',
            'cropping_season' => 'Wet Season',
            'cropping_year' => 2026,
            'quantity' => 3,
        ]);

        // A notification failure must not surface an HTTP 500 after the
        // intervention was already saved.
        $response->assertRedirect(route('interventions.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('interventions', [
            'farmer_id' => $farmer->id,
            'quantity' => 3,
        ]);
    }

    public function test_agency_seeder_adds_new_agencies_without_touching_existing_records(): void
    {
        $existing = Agency::factory()->create([
            'abbreviation' => 'CUSTOM',
            'name' => 'Custom Agency',
        ]);

        (new AgencySeeder)->run();

        $this->assertDatabaseHas('agencies', [
            'abbreviation' => 'BSWM',
            'name' => 'Bureau of Soils and Water Management',
        ]);
        $this->assertDatabaseHas('agencies', [
            'abbreviation' => 'PHILMECH',
            'name' => 'Philippine Center for Postharvest Development and Mechanization',
        ]);

        // Existing records are preserved untouched.
        $this->assertDatabaseHas('agencies', [
            'id' => $existing->id,
            'abbreviation' => 'CUSTOM',
            'name' => 'Custom Agency',
        ]);
    }

    public function test_agency_seeder_is_idempotent(): void
    {
        (new AgencySeeder)->run();
        (new AgencySeeder)->run();

        $this->assertSame(1, Agency::where('abbreviation', 'BSWM')->count());
        $this->assertSame(1, Agency::where('abbreviation', 'PHILMECH')->count());
        $this->assertSame(1, Agency::where('abbreviation', 'DA')->count());
    }

    public function test_create_form_hides_removed_agencies_and_provincial_funding(): void
    {
        (new AgencySeeder)->run();

        $user = $this->actingAsStaff();

        $response = $this->actingAs($user)->get(route('interventions.create'));

        $response->assertOk();

        // Remaining agencies and funding sources stay selectable.
        $response->assertSee('DA - Department of Agriculture');
        $response->assertSee('value="National"', false);
        $response->assertSee('value="Local"', false);

        // BSWM, PHILMECH and Provincial are no longer offered.
        $response->assertDontSee('Bureau of Soils and Water Management');
        $response->assertDontSee('PHILMECH');
        $response->assertDontSee('value="Provincial"', false);

        // Agency labels use a clean separator instead of mojibake.
        $response->assertDontSee("\xC3\xA2\xE2\x82\xAC", false);
    }

    public function test_historical_bswm_intervention_with_provincial_funding_stays_editable(): void
    {
        Mail::fake();
        (new AgencySeeder)->run();

        $admin = User::factory()->create(['role' => 'admin']);
        $farmer = Farmer::factory()->create();
        $agency = Agency::where('abbreviation', 'BSWM')->firstOrFail();

        $item = InterventionItem::create([
            'name' => 'Hybrid Seeds',
            'category' => 'Seeds',
            'is_active' => true,
        ]);

        $intervention = Intervention::factory()->create([
            'farmer_id' => $farmer->id,
            'agency_id' => $agency->id,
            'type' => 'Seeds',
            'funding_source' => 'Provincial',
            'cropping_season' => null,
            'cropping_year' => null,
        ]);

        // The historical record is still listed and viewable.
        $this->actingAs($admin)
            ->get(route('interventions.show', $intervention))
            ->assertOk()
            ->assertSee('BSWM');

        // The edit form keeps the removed agency and funding value selected.
        $edit = $this->actingAs($admin)->get(route('interventions.edit', $intervention));
        $edit->assertOk();
        $edit->assertSee('BSWM');
        $edit->assertSee('value="Provincial"', false);

        // Saving preserves the historical values and sets required cropping fields.
        $response = $this->actingAs($admin)->put(route('interventions.update', $intervention), [
            'farmer_id' => $farmer->id,
            'agency_id' => $agency->id,
            'type' => 'Seeds',
            'intervention_item' => $item->name,
            'funding_source' => 'Provincial',
            'distribution_date' => '2026-05-01',
            'cropping_season' => 'Dry Season',
            'cropping_year' => 2026,
        ]);

        $response->assertRedirect(route('interventions.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('interventions', [
            'id' => $intervention->id,
            'agency_id' => $agency->id,
            'funding_source' => 'Provincial',
        ]);
    }

    public function test_historical_philmech_intervention_is_still_listed_and_viewable(): void
    {
        Mail::fake();
        (new AgencySeeder)->run();

        $admin = User::factory()->create(['role' => 'admin']);
        $farmer = Farmer::factory()->create();
        $agency = Agency::where('abbreviation', 'PHILMECH')->firstOrFail();

        $intervention = Intervention::factory()->create([
            'farmer_id' => $farmer->id,
            'agency_id' => $agency->id,
            'type' => 'Machinery',
            'funding_source' => 'Local',
        ]);

        // The record keeps its agency on the show page and in the index list.
        $this->actingAs($admin)
            ->get(route('interventions.show', $intervention))
            ->assertOk()
            ->assertSee('PHILMECH');

        $this->actingAs($admin)
            ->get(route('interventions.index'))
            ->assertOk()
            ->assertSee('PHILMECH');

        // ...but it is no longer offered when creating a new intervention.
        $this->actingAs($admin)
            ->get(route('interventions.create'))
            ->assertOk()
            ->assertDontSee('PHILMECH');
    }

    public function test_historical_intervention_without_farmer_is_viewable_and_editable(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $agency = Agency::factory()->create();

        $item = InterventionItem::create([
            'name' => 'Hybrid Seeds',
            'category' => 'Seeds',
            'is_active' => true,
        ]);

        $intervention = Intervention::factory()->create([
            'farmer_id' => null,
            'agency_id' => $agency->id,
            'type' => 'Seeds',
            'intervention_item' => $item->name,
            'funding_source' => 'National',
            'distribution_date' => '2026-05-01',
            'cropping_season' => null,
            'cropping_year' => null,
        ]);

        $this->actingAs($admin)
            ->get(route('interventions.show', $intervention))
            ->assertOk()
            ->assertSee('No linked farmer')
            ->assertSee('Back to Interventions');

        $this->actingAs($admin)
            ->get(route('interventions.edit', $intervention))
            ->assertOk()
            ->assertSee('No farmer is linked to this historical record');

        $response = $this->actingAs($admin)->put(route('interventions.update', $intervention), [
            'farmer_id' => '',
            'agency_id' => $agency->id,
            'type' => 'Seeds',
            'intervention_item' => $item->name,
            'funding_source' => 'National',
            'distribution_date' => '2026-05-01',
            'cropping_season' => 'Wet Season',
            'cropping_year' => 2026,
        ]);

        $response->assertRedirect(route('interventions.index'));
        $response->assertSessionHas('success');

        $this->assertNull($intervention->refresh()->farmer_id);
    }

    public function test_update_intervention_accepts_local_funding_source(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $farmer = Farmer::factory()->create();
        $agency = Agency::factory()->create();
        $intervention = Intervention::factory()->create([
            'farmer_id' => $farmer->id,
            'agency_id' => $agency->id,
            'type' => 'Seeds',
            'funding_source' => 'National',
        ]);

        $item = InterventionItem::create([
            'name' => 'Certified Seeds',
            'category' => 'Seeds',
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin)->put(route('interventions.update', $intervention), [
            'farmer_id' => $farmer->id,
            'agency_id' => $agency->id,
            'type' => 'Seeds',
            'intervention_item' => $item->name,
            'funding_source' => 'Local',
            'distribution_date' => '2026-04-01',
            'cropping_season' => 'Dry Season',
            'cropping_year' => 2026,
        ]);

        $response->assertRedirect(route('interventions.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('interventions', [
            'id' => $intervention->id,
            'funding_source' => 'Local',
            'cropping_season' => 'Dry Season',
            'cropping_year' => 2026,
        ]);
    }

    public function test_store_rejects_unknown_funding_source(): void
    {
        Mail::fake();

        $admin = User::factory()->create(['role' => 'admin']);
        $farmer = Farmer::factory()->create();
        $agency = Agency::factory()->create();

        $item = InterventionItem::create([
            'name' => 'Hybrid Seeds',
            'category' => 'Seeds',
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin)->post(route('interventions.store'), [
            'farmer_id' => $farmer->id,
            'agency_id' => $agency->id,
            'type' => 'Seeds',
            'intervention_item' => $item->name,
            'funding_source' => 'Barangay',
            'distribution_date' => '2026-03-10',
            'cropping_season' => 'Dry Season',
            'cropping_year' => 2026,
        ]);

        $response->assertSessionHasErrors('funding_source');
        $this->assertDatabaseMissing('interventions', [
            'farmer_id' => $farmer->id,
        ]);
    }

    // ── Farmer search autocomplete (JSON) ──────────────────────────

    public function test_search_farmers_guest_is_redirected_to_login(): void
    {
        $this->get(route('interventions.farmers.search'))
            ->assertRedirect(route('login'));
    }

    public function test_search_farmers_returns_matching_farmers_as_json(): void
    {
        $user = $this->actingAsStaff();
        $farmer = Farmer::factory()->create(['first_name' => 'Bernardito']);
        Farmer::factory()->create(['first_name' => 'Unrelated']);

        $response = $this->actingAs($user)->getJson(
            route('interventions.farmers.search', ['q' => 'Bernardito'])
        );

        $response->assertOk()
            ->assertJsonStructure([
                'results' => [['id', 'name', 'rsbsa_number', 'barangay']],
            ]);

        $results = $response->json('results');
        $this->assertCount(1, $results);
        $this->assertSame($farmer->id, $results[0]['id']);
        $this->assertSame($farmer->full_name, $results[0]['name']);
        $this->assertSame($farmer->rsbsa_number, $results[0]['rsbsa_number']);
        $this->assertSame($farmer->barangay->name, $results[0]['barangay']);
    }

    public function test_search_farmers_matches_rsbsa_number_and_barangay_name(): void
    {
        $user = $this->actingAsStaff();

        $byRsbsa = Farmer::factory()->create([
            'rsbsa_number' => '07-12-12-999-888888',
            'first_name' => 'Ronaldo',
        ]);

        $barangay = Barangay::factory()->create(['name' => 'Sitio Verde']);
        $inBarangay = Farmer::factory()->create([
            'barangay_id' => $barangay->id,
            'first_name' => 'Corazon',
        ]);
        Farmer::factory()->create(['first_name' => 'Isko']);

        $rsbsaResults = $this->actingAs($user)
            ->getJson(route('interventions.farmers.search', ['q' => '999-888']))
            ->assertOk()
            ->json('results');

        $this->assertCount(1, $rsbsaResults);
        $this->assertSame($byRsbsa->id, $rsbsaResults[0]['id']);

        $barangayResults = $this->actingAs($user)
            ->getJson(route('interventions.farmers.search', ['q' => 'Sitio Verde']))
            ->assertOk()
            ->json('results');

        $this->assertCount(1, $barangayResults);
        $this->assertSame($inBarangay->id, $barangayResults[0]['id']);
        $this->assertSame('Sitio Verde', $barangayResults[0]['barangay']);
    }

    public function test_search_farmers_returns_empty_results_when_no_match(): void
    {
        $user = $this->actingAsStaff();
        Farmer::factory()->create(['first_name' => 'Benjamin']);

        $this->actingAs($user)
            ->getJson(route('interventions.farmers.search', ['q' => 'zzzzzz']))
            ->assertOk()
            ->assertExactJson(['results' => []]);
    }

    public function test_search_farmers_returns_empty_results_for_short_or_missing_query(): void
    {
        $user = $this->actingAsStaff();
        Farmer::factory()->create(['first_name' => 'Abelardo']);

        foreach ([null, '', 'a'] as $q) {
            $params = $q === null ? [] : ['q' => $q];

            $this->actingAs($user)
                ->getJson(route('interventions.farmers.search', $params))
                ->assertOk()
                ->assertExactJson(['results' => []]);
        }
    }

    public function test_search_farmers_excludes_soft_deleted_farmers(): void
    {
        $user = $this->actingAsStaff();

        $deleted = Farmer::factory()->create(['first_name' => 'Zyphos']);
        $deleted->delete();

        $active = Farmer::factory()->create(['first_name' => 'Zyphos']);

        $results = $this->actingAs($user)
            ->getJson(route('interventions.farmers.search', ['q' => 'Zyphos']))
            ->assertOk()
            ->json('results');

        $this->assertCount(1, $results);
        $this->assertSame($active->id, $results[0]['id']);
        $this->assertSoftDeleted($deleted);
    }

    public function test_search_farmers_caps_results_at_fifteen(): void
    {
        $user = $this->actingAsStaff();

        Farmer::factory()->count(20)->create(['first_name' => 'Twentyton']);

        $results = $this->actingAs($user)
            ->getJson(route('interventions.farmers.search', ['q' => 'Twentyton']))
            ->assertOk()
            ->json('results');

        $this->assertCount(15, $results);
    }

    public function test_search_farmers_returns_only_dropdown_fields_and_allows_admin(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        Farmer::factory()->create(['first_name' => 'Marites']);

        $response = $this->actingAs($admin)
            ->getJson(route('interventions.farmers.search', ['q' => 'Marites']))
            ->assertOk();

        $first = $response->json('results.0');
        $this->assertSame(
            ['id', 'name', 'rsbsa_number', 'barangay'],
            array_keys($first)
        );
    }
}
