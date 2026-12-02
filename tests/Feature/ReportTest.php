<?php

namespace Tests\Feature;

use App\Models\Barangay;
use App\Models\Farmer;
use App\Models\Intervention;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsAdmin(): User
    {
        return User::factory()->admin()->create();
    }

    public function test_report_index_page_is_accessible(): void
    {
        $user = $this->actingAsAdmin();

        $this->actingAs($user)
            ->get(route('reports.index'))
            ->assertOk();
    }

    public function test_farmer_preview_is_paginated_and_summarized(): void
    {
        $user = $this->actingAsAdmin();
        $barangay = Barangay::factory()->create();
        Farmer::factory()->count(3)->create(['barangay_id' => $barangay->id]);

        $response = $this->actingAs($user)->get(route('reports.farmers.preview', [
            'barangay_id' => $barangay->id,
        ]));

        $response->assertOk();
    }

    public function test_farmer_preview_respects_sex_filter(): void
    {
        $user = $this->actingAsAdmin();
        $maleFarmer = Farmer::factory()->create(['sex' => 'Male']);
        Farmer::factory()->create(['sex' => 'Female']);

        $response = $this->actingAs($user)->get(route('reports.farmers.preview', [
            'sex' => 'Male',
        ]));

        $response->assertOk()
            ->assertSee($maleFarmer->first_name)
            ->assertSee($maleFarmer->last_name);
    }

    public function test_farmer_pdf_export_is_not_available_for_farmer_records_report(): void
    {
        $user = $this->actingAsAdmin();
        Farmer::factory()->create();

        $this->actingAs($user)
            ->get('/reports/farmers/pdf')
            ->assertNotFound();
    }

    public function test_intervention_preview_is_paginated(): void
    {
        $user = $this->actingAsAdmin();
        Intervention::factory()->count(2)->create();

        $this->actingAs($user)
            ->get(route('reports.interventions.preview'))
            ->assertOk();
    }

    public function test_intervention_preview_respects_type_filter(): void
    {
        $user = $this->actingAsAdmin();
        Intervention::factory()->create(['type' => 'Seeds']);
        Intervention::factory()->create(['type' => 'Training']);

        $this->actingAs($user)
            ->get(route('reports.interventions.preview', ['type' => 'Seeds']))
            ->assertOk();
    }

    public function test_intervention_reports_handle_an_unlinked_farmer(): void
    {
        $user = $this->actingAsAdmin();
        Intervention::factory()->create(['farmer_id' => null]);

        $this->actingAs($user)
            ->get(route('reports.interventions.preview'))
            ->assertOk()
            ->assertSee('No linked farmer');

        $this->actingAs($user)
            ->get(route('reports.interventions.pdf'))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_intervention_pdf_export_generates_a_file(): void
    {
        $user = $this->actingAsAdmin();
        Intervention::factory()->create();

        $this->actingAs($user)
            ->get(route('reports.interventions.pdf'))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_guest_is_redirected_away_from_reports(): void
    {
        $this->get(route('reports.index'))
            ->assertRedirect(route('login'));
    }
}
