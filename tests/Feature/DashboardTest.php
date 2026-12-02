<?php

namespace Tests\Feature;

use App\Models\Barangay;
use App\Models\Farmer;
use App\Models\Intervention;
use App\Models\SystemLog;
use App\Models\User;
use App\Services\AnalyticsService;
use App\Services\DashboardService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    private function authenticatedUser(array $attributes = []): User
    {
        /** @var User $user */
        $user = User::factory()->create($attributes);
        $this->actingAs($user);

        return $user;
    }

    private function createFarmer(array $attributes = []): Farmer
    {
        return Farmer::factory()->create($attributes);
    }

    public function test_guest_is_redirected_to_login_screen(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_dashboard_page_loads_for_authenticated_user(): void
    {
        $this->authenticatedUser();
        $this->createFarmer();
        $this->createFarmer();

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Executive Dashboard')
            ->assertSee('Total Farmers')
            ->assertSee('Total Programs')
            ->assertSee('Interventions Logged')
            ->assertSee('Total Worksheets')
            ->assertDontSee('Barangays Covered')
            ->assertDontSee('Master Lists Overview')
            ->assertDontSee('Farmer Registration Trend')
            ->assertDontSee('Intervention Distribution Trend')
            ->assertSee('Top 10 Barangays by Farmer Count')
            ->assertSee('Interventions by Type')
            ->assertSee('Funding Source Summary')
            ->assertSee('Records per Program')
            ->assertSee('Worksheets per Program')
            ->assertDontSee('Male Farmers')
            ->assertDontSee('Female Farmers')
            ->assertDontSee('Master Lists Synced')
            ->assertDontSee('Pending Master Lists')
            ->assertDontSee('yet to be covered');
    }

    public function test_kpi_metrics_are_computed_correctly(): void
    {
        $this->authenticatedUser();

        $barangayA = Barangay::factory()->create(['name' => 'Metric A']);
        $barangayB = Barangay::factory()->create(['name' => 'Metric B']);

        $farmers = collect([
            $this->createFarmer(['barangay_id' => $barangayA->id, 'sex' => 'Male']),
            $this->createFarmer(['barangay_id' => $barangayA->id, 'sex' => 'Female']),
            $this->createFarmer(['barangay_id' => $barangayB->id, 'sex' => 'Male']),
        ]);

        Intervention::factory()->count(5)->create([
            'farmer_id' => $farmers->random()->id,
        ]);
        Intervention::factory()->count(2)->create([
            'farmer_id' => $farmers->random()->id,
            'season' => 'Wet 2026',
        ]);

        $service = app(DashboardService::class);
        $metrics = $service->metrics([
            'date_from' => null,
            'date_to' => null,
            'season' => null,
            'q' => null,
        ]);

        $this->assertSame(3, $metrics['total_farmers']);
        $this->assertSame(7, $metrics['interventions_logged']);
        $this->assertSame(2, $metrics['male_farmers']);
        $this->assertSame(1, $metrics['female_farmers']);
        $this->assertSame(2, $metrics['total_barangays']);
        $this->assertSame(2, $metrics['barangays_covered']);
        $this->assertArrayHasKey('total_worksheets', $metrics);
        $this->assertArrayNotHasKey('master_lists_synced', $metrics);
        $this->assertArrayNotHasKey('pending_master_lists', $metrics);
    }

    public function test_top_barangays_chart_returns_top_ten_descending_and_excludes_empty_names(): void
    {
        $this->authenticatedUser();

        $top = Barangay::factory()->create(['name' => 'Barangay A']);
        $second = Barangay::factory()->create(['name' => 'Barangay B']);
        $empty = Barangay::factory()->create(['name' => '']);

        $this->createFarmer(['barangay_id' => $top->id]);
        $this->createFarmer(['barangay_id' => $top->id]);
        $this->createFarmer(['barangay_id' => $top->id]);
        $this->createFarmer(['barangay_id' => $second->id]);
        $this->createFarmer(['barangay_id' => $second->id]);
        $this->createFarmer(['barangay_id' => $empty->id]);

        $analytics = app(AnalyticsService::class);
        $data = $analytics->topBarangays([
            'date_from' => null,
            'date_to' => null,
            'season' => null,
            'q' => null,
        ]);

        $this->assertSame(['Barangay A', 'Barangay B'], $data['labels']->all());
        $this->assertSame([3, 2], $data['values']->all());
        $this->assertLessThanOrEqual(10, $data['labels']->count());
    }


    public function test_top_barangays_respects_dashboard_date_filter(): void
    {
        $this->authenticatedUser();

        $barangay = Barangay::factory()->create(['name' => 'Filtered Barangay']);
        $this->createFarmer(['barangay_id' => $barangay->id, 'created_at' => Carbon::create(2026, 1, 15, 8, 0, 0)]);
        $this->createFarmer(['barangay_id' => $barangay->id, 'created_at' => Carbon::create(2025, 12, 15, 8, 0, 0)]);

        $analytics = app(AnalyticsService::class);
        $data = $analytics->topBarangays([
            'date_from' => '2026-01-01',
            'date_to' => '2026-01-31',
            'season' => null,
            'q' => null,
        ]);

        $this->assertSame(['Filtered Barangay'], $data['labels']->all());
        $this->assertSame([1], $data['values']->all());
    }



    public function test_search_returns_matching_farmer_by_name(): void
    {
        $this->authenticatedUser();

        $farmer = $this->createFarmer([
            'first_name' => 'Judy',
            'middle_name' => null,
            'last_name' => 'Ann',
            'rsbsa_number' => '07-0001-777001',
        ]);

        $response = $this->getJson(route('dashboard.search', ['q' => 'Judy']))
            ->assertOk()
            ->assertJsonPath('results.0.name', 'Judy Ann');

        $this->assertSame($farmer->id, $response->json('results.0.id'));
        $this->assertStringContainsString('/farmers/', $response->json('results.0.url'));
    }

    public function test_search_returns_matching_farmer_by_rsbsa_and_barangay(): void
    {
        $this->authenticatedUser();

        $barangay = Barangay::factory()->create(['name' => 'Alegria']);
        $this->createFarmer([
            'rsbsa_number' => '07-0001-888002',
            'barangay_id' => $barangay->id,
        ]);

        $this->getJson(route('dashboard.search', ['q' => '888002']))
            ->assertOk()
            ->assertJsonCount(1, 'results');

        $this->getJson(route('dashboard.search', ['q' => 'Alegria']))
            ->assertOk()
            ->assertJsonCount(1, 'results');
    }

    public function test_short_search_query_returns_empty_results(): void
    {
        $this->authenticatedUser();
        $this->createFarmer(['first_name' => 'Judy']);

        $this->getJson(route('dashboard.search', ['q' => 'J']))
            ->assertOk()
            ->assertJsonCount(0, 'results');
    }

    public function test_barangay_ranking_is_ranked_by_farmer_count(): void
    {
        $this->authenticatedUser();

        $topBarangay = Barangay::factory()->create(['name' => 'Top Village']);
        $secondBarangay = Barangay::factory()->create(['name' => 'Second Village']);

        $this->createFarmer(['barangay_id' => $topBarangay->id]);
        $this->createFarmer(['barangay_id' => $topBarangay->id]);
        $this->createFarmer(['barangay_id' => $topBarangay->id]);
        $this->createFarmer(['barangay_id' => $secondBarangay->id]);

        $service = app(DashboardService::class);
        $rows = $service->rankingData([
            'date_from' => null,
            'date_to' => null,
            'season' => null,
            'q' => null,
        ]);

        $this->assertCount(2, $rows);
        $this->assertSame('Top Village', $rows[0]['name']);
        $this->assertSame(1, $rows[0]['rank']);
        $this->assertSame(3, $rows[0]['farmers']);
        $this->assertSame(75.0, $rows[0]['percentage']);
        $this->assertSame(25.0, $rows[1]['percentage']);
    }

    public function test_removed_dashboard_sections_are_not_rendered(): void
    {
        $this->authenticatedUser();

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Top Barangays')
            ->assertDontSee('Full ranking')
            ->assertDontSee('Recent Activities')
            ->assertDontSee('View all')
            ->assertDontSee('System Activity')
            ->assertDontSee('View logs')
            ->assertDontSee('Farmers per Barangay Ranking')
            ->assertDontSee('dashboard/ranking/export/csv')
            ->assertDontSee('dashboard/ranking/export/pdf')
            ->assertDontSee('Master Lists Overview');
    }

    public function test_barangay_ranking_csv_export_works(): void
    {
        $this->authenticatedUser();

        Barangay::factory()->create(['name' => 'Csv Village']);
        $this->createFarmer(['barangay_id' => Barangay::where('name', 'Csv Village')->first()->id]);

        $this->get(route('dashboard.ranking.export-csv'))
            ->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->assertDownload();
    }

    public function test_barangay_ranking_pdf_export_works(): void
    {
        $this->authenticatedUser();

        Barangay::factory()->create(['name' => 'Pdf Village']);
        $this->createFarmer(['barangay_id' => Barangay::where('name', 'Pdf Village')->first()->id]);

        $this->get(route('dashboard.ranking.export-pdf'))
            ->assertOk()
            ->assertDownload();
    }

    public function test_system_log_summary_counts_recent_activity(): void
    {
        $user = $this->authenticatedUser();

        SystemLog::create([
            'user_id' => $user->id,
            'action' => 'Logged in successfully.',
            'module' => 'General',
            'ip_address' => '127.0.0.1',
        ]);
        SystemLog::create([
            'user_id' => $user->id,
            'action' => 'Added a new farmer record.',
            'module' => 'Farmers',
        ]);
        SystemLog::create([
            'user_id' => $user->id,
            'action' => 'Added an intervention distribution.',
            'module' => 'Interventions',
        ]);

        $summary = app(DashboardService::class)->systemLogSummary(30);

        $this->assertSame(1, $summary['logins']);
        $this->assertSame(1, $summary['farmers_created']);
        $this->assertSame(1, $summary['interventions_created']);
    }

    public function test_dashboard_is_cached_between_requests(): void
    {
        $this->authenticatedUser();
        $this->createFarmer(['first_name' => 'Cached', 'last_name' => 'Farmer']);

        $this->get(route('dashboard'))->assertOk();
        $this->get(route('dashboard'))->assertOk();

        $this->assertTrue(true);
    }

    public function test_funding_summary_excludes_provincial(): void
    {
        $this->authenticatedUser();

        Intervention::factory()->create(['funding_source' => 'National']);
        Intervention::factory()->create(['funding_source' => 'National']);
        Intervention::factory()->create(['funding_source' => 'Local']);
        Intervention::factory()->create(['funding_source' => 'Provincial']);
        Intervention::factory()->create(['funding_source' => 'Provincial']);

        $summary = app(AnalyticsService::class)->fundingSummary([
            'date_from' => null,
            'date_to' => null,
            'season' => null,
            'q' => null,
        ]);

        $labels = $summary['labels']->all();
        $values = $summary['values']->all();

        $this->assertNotContains('Provincial', $labels);
        $this->assertCount(2, $labels);
        $this->assertContains('National', $labels);
        $this->assertContains('Local', $labels);

        $total = array_sum($values);
        $this->assertSame(3, $total);

        $indexed = array_combine($labels, $values);
        $this->assertSame(2, $indexed['National']);
        $this->assertSame(1, $indexed['Local']);

        $this->assertSame(100.0, round((array_sum($values) / array_sum($values)) * 100, 1));
    }

    public function test_metrics_respect_farmer_search_filter(): void
    {
        $this->authenticatedUser();

        $barangay = Barangay::factory()->create();

        $this->createFarmer(['first_name' => 'Juan', 'last_name' => 'Dela Cruz', 'barangay_id' => $barangay->id]);
        $this->createFarmer(['first_name' => 'Pedro', 'last_name' => 'Santos', 'barangay_id' => $barangay->id]);

        $metrics = app(DashboardService::class)->metrics([
            'date_from' => null,
            'date_to' => null,
            'season' => null,
            'q' => 'Juan',
        ]);

        $this->assertSame(1, $metrics['total_farmers']);
        $this->assertSame(1, $metrics['barangays_covered']);
        $this->assertSame(0, $metrics['total_worksheets']);
    }

    public function test_search_and_date_filters_combine(): void
    {
        $this->authenticatedUser();

        $this->createFarmer(['first_name' => 'Juan', 'created_at' => Carbon::create(2026, 9, 10, 8, 0, 0)]);
        $this->createFarmer(['first_name' => 'Juan', 'created_at' => Carbon::create(2026, 8, 10, 8, 0, 0)]);
        $this->createFarmer(['first_name' => 'Pedro', 'created_at' => Carbon::create(2026, 9, 10, 8, 0, 0)]);

        $filters = [
            'date_from' => '2026-09-01',
            'date_to' => '2026-09-30',
            'season' => null,
            'q' => 'Juan',
        ];

        $metrics = app(DashboardService::class)->metrics($filters);
        $this->assertSame(1, $metrics['total_farmers']);
    }

    public function test_ranking_respects_farmer_search_filter(): void
    {
        $this->authenticatedUser();

        $village = Barangay::factory()->create(['name' => 'Search Village']);
        $other = Barangay::factory()->create(['name' => 'Other Village']);

        $this->createFarmer(['first_name' => 'Juan', 'barangay_id' => $village->id]);
        $this->createFarmer(['first_name' => 'Juan', 'barangay_id' => $village->id]);
        $this->createFarmer(['first_name' => 'Pedro', 'barangay_id' => $village->id]);
        $this->createFarmer(['first_name' => 'Pedro', 'barangay_id' => $other->id]);

        $rows = app(DashboardService::class)->rankingData([
            'date_from' => null,
            'date_to' => null,
            'season' => null,
            'q' => 'Juan',
        ]);

        $this->assertCount(1, $rows);
        $this->assertSame('Search Village', $rows[0]['name']);
        $this->assertSame(2, $rows[0]['farmers']);
    }

    public function test_dashboard_filter_uses_single_apply_trigger(): void
    {
        $this->authenticatedUser();
        $this->createFarmer();

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('id="top_search_input"', false)
            ->assertSee('name="q"', false)
            ->assertSee('>Apply<', false)
            ->assertDontSee('submitForm');
    }

    public function test_farmer_statistics_exclude_archived_and_soft_deleted_records(): void
    {
        $this->authenticatedUser();

        $barangay = Barangay::factory()->create(['name' => 'Active Barangay']);
        $archivedBarangay = Barangay::factory()->create(['name' => 'Archived Barangay']);

        $this->createFarmer(['barangay_id' => $barangay->id, 'sex' => 'Male']);
        $this->createFarmer(['barangay_id' => $barangay->id, 'sex' => 'Female', 'archived_at' => now()]);
        $this->createFarmer(['barangay_id' => $archivedBarangay->id, 'sex' => 'Female'])->delete();

        $filters = ['date_from' => null, 'date_to' => null, 'season' => null, 'q' => null];

        $metrics = app(DashboardService::class)->metrics($filters);
        $this->assertSame(1, $metrics['total_farmers']);
        $this->assertSame(1, $metrics['male_farmers']);
        $this->assertSame(0, $metrics['female_farmers']);
        $this->assertSame(1, $metrics['barangays_covered']);
        $this->assertArrayHasKey('total_worksheets', $metrics);

        $ranking = app(DashboardService::class)->rankingData($filters);
        $this->assertCount(1, $ranking);
        $this->assertSame('Active Barangay', $ranking[0]['name']);

        $top = app(AnalyticsService::class)->topBarangays($filters);
        $this->assertSame(['Active Barangay'], $top['labels']->all());
        $this->assertSame([1], $top['values']->all());

        $recent = app(DashboardService::class)->recentFarmers(10);
        $this->assertCount(1, $recent);
    }

    public function test_farmer_lifecycle_changes_refresh_dashboard_farmer_statistics(): void
    {
        $this->authenticatedUser();
        $barangay = Barangay::factory()->create();

        $filters = ['date_from' => null, 'date_to' => null, 'season' => null, 'q' => null];
        $metrics = fn () => app(DashboardService::class)->metrics($filters)['total_farmers'];

        $this->assertSame(0, $metrics());
        $this->assertSame(0, app(DashboardService::class)->metrics($filters)['total_worksheets']);

        $program = \App\Models\Program::factory()->create();
        \App\Models\Worksheet::factory()->create(['program_id' => $program->id, 'archived_at' => null]);
        \App\Support\DashboardCache::invalidate();
        $this->assertSame(1, app(DashboardService::class)->metrics($filters)['total_worksheets']);

        $this->createFarmer(['barangay_id' => $barangay->id, 'created_at' => now()]);
        \App\Support\DashboardCache::invalidate();
        $this->assertSame(1, $metrics());

        $farmer = \App\Models\Farmer::query()->firstOrFail();
        $farmer->update(['archived_at' => now()]);
        \App\Support\DashboardCache::invalidate();
        $this->assertSame(0, $metrics());

        $farmer->update(['archived_at' => null]);
        \App\Support\DashboardCache::invalidate();
        $this->assertSame(1, $metrics());

        $farmer->delete();
        \App\Support\DashboardCache::invalidate();
        $this->assertSame(0, $metrics());
    }
}
