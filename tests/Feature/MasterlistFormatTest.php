<?php

namespace Tests\Feature;

use App\Models\Barangay;
use App\Models\Farmer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Farmer records report format.
 *
 * The Add Farmer form, the farmer list and the report preview must expose the
 * simplified farmer records columns and split the farmer name into
 * First/Middle/Last.
 */
class MasterlistFormatTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsStaff(): User
    {
        return User::factory()->create(['role' => 'staff']);
    }

    public function test_add_farmer_form_contains_only_core_masterlist_fields(): void
    {
        $this->actingAs($this->actingAsStaff())
            ->get(route('farmers.create'))
            ->assertOk()
            ->assertSee('1. First Name')
            ->assertSee('2. Middle Name')
            ->assertSee('3. Last Name')
            ->assertSee('4. RSBSA Number')
            ->assertSee('5. Farmer Address')
            ->assertSee('6. Farm Address')
            ->assertSee('7. Birthdate')
            ->assertSee('8. Farm Area')
            ->assertSee('9. Geotag')
            ->assertDontSee('Name of FCA')
            ->assertDontSee('Beneficiary Classification')
            ->assertDontSee('+ Additional / Beneficiary Information');
    }

    public function test_store_persists_beneficiary_classification(): void
    {
        $barangay = Barangay::factory()->create();

        $this->actingAs($this->actingAsStaff())
            ->post(route('farmers.store'), [
                'first_name' => 'Juan',
                'last_name' => 'Cruz',
                'sex' => 'Male',
                'barangay_id' => $barangay->id,
                'fca' => 'La Paz Farmers Association',
                'is_4ps' => '1',
                'is_arb' => '1',
                'is_ip' => '0',
            ])
            ->assertRedirect(route('farmers.index'));

        $this->assertDatabaseHas('farmers', [
            'first_name' => 'JUAN',
            'fca' => 'La Paz Farmers Association',
            'is_4ps' => true,
            'is_arb' => true,
            'is_ip' => false,
        ]);
    }

    public function test_farmer_records_index_shows_simplified_masterlist_columns(): void
    {
        $farmer = Farmer::factory()->create([
            'barangay_id' => Barangay::factory(),
            'farm_area' => 1.25,
            'fca' => 'Buenavista FCA',
        ]);

        $this->actingAs($this->actingAsStaff())
            ->get(route('farmers.index'))
            ->assertOk()
            ->assertSee('RSBSA No.')
            ->assertSee('Farmer Address')
            ->assertSee('Farm Address')
            ->assertSee('Farm Area')
            ->assertSee('Geotag')
            ->assertDontSee('Name of FCA')
            ->assertDontSee('Date Received');
    }

    public function test_masterlist_preview_uses_default_title_and_municipality(): void
    {
        Farmer::factory()->create();

        $this->actingAs($this->actingAsStaff())
            ->get(route('reports.farmers.preview'))
            ->assertOk()
            ->assertSee('FARMER RECORDS REPORT')
            ->assertSee('CARMEN');
    }

    public function test_masterlist_preview_uses_custom_title_and_municipality(): void
    {
        Farmer::factory()->create();

        $this->actingAs($this->actingAsStaff())
            ->get(route('reports.farmers.preview', [
                'title' => 'HYBRID RICE SEEDS 2026',
                'municipality' => 'TAGBILARAN',
            ]))
            ->assertOk()
            ->assertSee('HYBRID RICE SEEDS 2026')
            ->assertSee('TAGBILARAN')
            ->assertDontSee('RICE PROGRAM BENEFICIARIES');
    }

    public function test_pdf_masterlist_renders_custom_title_and_municipality(): void
    {
        $html = view('reports.pdf.farmers', [
            'farmers' => collect(),
            'filters' => [
                'title' => 'INORGANIC FERTILIZER',
                'municipality' => 'tagbilaran',
            ],
        ])->render();

        $this->assertStringContainsString('INORGANIC FERTILIZER', $html);
        $this->assertStringContainsString('MUNICIPALITY: TAGBILARAN', $html);
        $this->assertStringContainsString('PROVINCE: BOHOL', $html);
    }

    public function test_pdf_masterlist_falls_back_to_defaults_when_blank(): void
    {
        $html = view('reports.pdf.farmers', [
            'farmers' => collect(),
            'filters' => [
                'title' => '',
                'municipality' => '',
            ],
        ])->render();

        $this->assertStringContainsString('FARMER RECORDS REPORT', $html);
        $this->assertStringContainsString('MUNICIPALITY: CARMEN', $html);
    }

    public function test_masterlist_preview_falls_back_when_values_are_blank(): void
    {
        Farmer::factory()->create();

        $this->actingAs($this->actingAsStaff())
            ->get(route('reports.farmers.preview', [
                'title' => '',
                'municipality' => '',
            ]))
            ->assertOk()
            ->assertSee('FARMER RECORDS REPORT')
            ->assertSee('CARMEN');
    }

    public function test_preview_column_order_matches_the_simplified_report(): void
    {
        Farmer::factory()->create();

        $html = $this->actingAs($this->actingAsStaff())
            ->get(route('reports.farmers.preview'))
            ->assertOk()
            ->getContent();

        $this->assertSame([
            'No.', 'First Name', 'Middle Name', 'Last Name', 'RSBSA No.',
            'Farmer Address', 'Farm Address', 'Birthdate', 'Farm Area', 'Geotag',
        ], $this->tableHeaders($html));
    }

    public function test_pdf_column_order_matches_the_simplified_report(): void
    {
        $html = view('reports.pdf.farmers', [
            'farmers' => collect(),
            'filters' => [],
        ])->render();

        $this->assertSame([
            'No.', 'First Name', 'Middle Name', 'Last Name', 'RSBSA No.',
            'Farmer Address', 'Farm Address', 'Birthdate', 'Farm Area', 'Geotag',
        ], $this->tableHeaders($html));
    }

    public function test_pdf_view_does_not_include_obsolete_signature_sections(): void
    {
        $html = view('reports.pdf.farmers', [
            'farmers' => collect(),
            'filters' => [],
        ])->render();

        $this->assertStringNotContainsString('Prepared by', $html);
        $this->assertStringNotContainsString('Noted by', $html);
        $this->assertStringNotContainsString('Certified Correct by', $html);
        $this->assertStringNotContainsString('VENICE MERILYN J. ADLAON', $html);
        $this->assertStringNotContainsString('ARLENE D. CABUSAO', $html);
        $this->assertStringNotContainsString('DA 7 Program Representative', $html);
    }

    public function test_legacy_farmer_pdf_export_route_is_not_registered(): void
    {
        Farmer::factory()->create();

        $this->actingAs($this->actingAsStaff())
            ->get('/reports/farmers/pdf')
            ->assertNotFound();
    }

    public function test_report_title_is_length_limited(): void
    {
        Farmer::factory()->create();

        $this->actingAs($this->actingAsStaff())
            ->get(route('reports.farmers.preview', [
                'title' => str_repeat('A', 121),
            ]))
            ->assertInvalid([
                'title' => 'The title field must not be greater than 120 characters.',
            ]);
    }

    public function test_municipality_is_length_limited(): void
    {
        Farmer::factory()->create();

        $this->actingAs($this->actingAsStaff())
            ->get(route('reports.farmers.preview', [
                'municipality' => str_repeat('B', 121),
            ]))
            ->assertInvalid([
                'municipality' => 'The municipality field must not be greater than 120 characters.',
            ]);
    }

    public function test_report_title_is_escaped_in_preview_and_pdf(): void
    {
        Farmer::factory()->create();
        $payload = '<script>alert(1)</script>';

        $this->actingAs($this->actingAsStaff())
            ->get(route('reports.farmers.preview', ['title' => $payload]))
            ->assertOk()
            ->assertDontSee($payload, false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);

        $html = view('reports.pdf.farmers', [
            'farmers' => collect(),
            'filters' => ['title' => $payload],
        ])->render();

        $this->assertStringNotContainsString($payload, $html);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
    }

    public function test_create_view_and_edit_roundtrip_persists_reference_fields(): void
    {
        $staff = $this->actingAsStaff();
        $barangay = Barangay::factory()->create();

        $this->actingAs($staff)->post(route('farmers.store'), [
            'first_name' => 'Maria',
            'middle_name' => 'Santos',
            'last_name' => 'Reyes',
            'suffix' => 'Jr.',
            'sex' => 'Female',
            'birthdate' => '1990-05-21',
            'contact_number' => '09171234567',
            'barangay_id' => $barangay->id,
            'farm_location' => 'Sitio B',
            'farm_area' => 1.75,
            'fca' => 'Reyes FCA',
            'is_4ps' => '1',
            'is_ip' => '1',
            'is_arb' => '1',
            'is_pwd' => '1',
            'is_sc' => '1',
        ])->assertRedirect(route('farmers.index'));

        $farmer = Farmer::firstWhere('first_name', 'MARIA');

        $this->assertNotNull($farmer);
        $this->assertSame('SANTOS', $farmer->middle_name);
        $this->assertSame('Jr.', $farmer->suffix);
        $this->assertSame('Reyes FCA', $farmer->fca);
        $this->assertTrue(
            $farmer->is_4ps && $farmer->is_ip && $farmer->is_arb
            && $farmer->is_pwd && $farmer->is_sc
        );

        $this->actingAs($staff)
            ->get(route('farmers.show', $farmer))
            ->assertOk()
            ->assertSee('MARIA')
            ->assertSee('REYES')
            ->assertSee('Reyes FCA')
            ->assertSee('4Ps')
            ->assertSee('Senior Citizen')
            ->assertSee('May 21, 1990');

        $this->actingAs($staff)->put(route('farmers.update', $farmer), [
            'first_name' => 'Maria',
            'middle_name' => 'Santos',
            'last_name' => 'Reyes',
            'sex' => 'Female',
            'barangay_id' => $barangay->id,
            'birthdate' => '1990-05-21',
            'fca' => 'Updated FCA',
            'is_4ps' => '0',
        ])->assertRedirect(route('farmers.show', $farmer));

        $farmer->refresh();
        $this->assertSame('Updated FCA', $farmer->fca);
        $this->assertFalse($farmer->is_4ps);
    }

    public function test_masterlist_handles_farmers_without_interventions(): void
    {
        $farmer = Farmer::factory()->create(['farm_area' => null]);

        $this->actingAs($this->actingAsStaff())
            ->get(route('farmers.index'))
            ->assertOk()
            ->assertSee($farmer->rsbsa_number);

        $this->actingAs($this->actingAsStaff())
            ->get(route('reports.farmers.preview'))
            ->assertOk()
            ->assertSee($farmer->rsbsa_number);
    }

    /**
     * Extract the text of every <th> in the first <thead> of the page.
     *
     * @return array<int, string>
     */
    private function tableHeaders(string $html): array
    {
        $html = str_replace(['<br>', '<br/>', '<br />'], ' ', $html);

        if (! preg_match('/<thead.*?<\/thead>/s', $html, $match)) {
            return [];
        }

        preg_match_all('/<th[^>]*>(.*?)<\/th>/s', $match[0], $ths);

        return array_map(
            fn ($th) => trim(preg_replace('/\s+/', ' ', strip_tags($th))),
            $ths[1]
        );
    }
}
