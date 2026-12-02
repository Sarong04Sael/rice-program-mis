<?php

namespace Tests\Feature;

use App\Models\Barangay;
use App\Models\Farmer;
use App\Models\User;
use App\Services\RsbsaNumberGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AddFarmerExcelMasterlistRedesignTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsStaff(): User
    {
        return User::factory()->create(['role' => 'staff']);
    }

    public function test_add_farmer_form_contains_the_nine_masterlist_fields_in_order(): void
    {
        $barangay = Barangay::factory()->create(['name' => 'El Salvador']);

        $response = $this->actingAs($this->actingAsStaff())
            ->get(route('farmers.create'))
            ->assertOk();

        $content = $response->getContent();

        $this->assertStringNotContainsString('Carmen RSBSA Format', $content);
        $this->assertStringContainsString('Add New Farmer Record', $content);
        $this->assertStringContainsString('Structured to match the official Carmen RSBSA Masterlist format.', $content);

        // 1. First Name
        $this->assertStringContainsString('1. First Name', $content);
        $this->assertMatchesRegularExpression('/<input[^>]*name="first_name"/', $content);

        // 2. Middle Name
        $this->assertStringContainsString('2. Middle Name', $content);
        $this->assertMatchesRegularExpression('/<input[^>]*name="middle_name"/', $content);

        // 3. Last Name
        $this->assertStringContainsString('3. Last Name', $content);
        $this->assertMatchesRegularExpression('/<input[^>]*name="last_name"/', $content);

        // 4. RSBSA Number / System-generated RSBSA Number
        $this->assertStringContainsString('4. RSBSA Number / System-generated RSBSA Number', $content);
        $this->assertMatchesRegularExpression('/<input[^>]*name="rsbsa_number"[^>]*placeholder="07-12-12-007-000000"/', $content);
        $this->assertStringNotContainsString('Format: 07-12-12-BBB-SSSSSS', $content);
        $this->assertStringNotContainsString('Generate RSBSA', $content);
        $this->assertStringNotContainsString('btn-generate-rsbsa', $content);
        $this->assertStringNotContainsString('e.g. JUAN', $content);
        $this->assertStringNotContainsString('e.g. LOREMIA', $content);
        $this->assertStringNotContainsString('e.g. DELA CRUZ', $content);
        $this->assertMatchesRegularExpression('/<input[^>]*name="first_name"[^>]*placeholder=""/', $content);
        $this->assertMatchesRegularExpression('/<input[^>]*name="middle_name"[^>]*placeholder=""/', $content);
        $this->assertMatchesRegularExpression('/<input[^>]*name="last_name"[^>]*placeholder=""/', $content);

        // 5. Farmer Address
        $this->assertStringContainsString('5. Farmer Address', $content);
        $this->assertMatchesRegularExpression('/<select[^>]*name="barangay_id"/', $content);

        // 6. Farm Address
        $this->assertStringContainsString('6. Farm Address', $content);
        $this->assertMatchesRegularExpression('/<input[^>]*name="farm_location"[^>]*placeholder=""/', $content);
        $this->assertStringNotContainsString('e.g. EL SALVADOR or Sitio / Barangay', $content);

        // 7. Birthdate (date picker)
        $this->assertStringContainsString('7. Birthdate', $content);
        $this->assertMatchesRegularExpression('/<input[^>]*type="date"[^>]*name="birthdate"/', $content);

        // 8. Farm Area (hectares - decimal input)
        $this->assertStringContainsString('8. Farm Area (hectares)', $content);
        $this->assertMatchesRegularExpression('/<input[^>]*type="number"[^>]*name="farm_area"/', $content);

        // 9. Geotag
        $this->assertStringContainsString('9. Geotag', $content);
        $this->assertMatchesRegularExpression('/<input[^>]*name="geotag"/', $content);

        // Verify order of appearance in HTML
        $posFirstName = strpos($content, '1. First Name');
        $posMiddleName = strpos($content, '2. Middle Name');
        $posLastName = strpos($content, '3. Last Name');
        $posRsbsa = strpos($content, '4. RSBSA Number');
        $posFarmerAddr = strpos($content, '5. Farmer Address');
        $posFarmAddr = strpos($content, '6. Farm Address');
        $posBirthdate = strpos($content, '7. Birthdate');
        $posFarmArea = strpos($content, '8. Farm Area');
        $posGeotag = strpos($content, '9. Geotag');

        $this->assertTrue($posFirstName < $posMiddleName, 'Middle Name must appear after First Name');
        $this->assertTrue($posMiddleName < $posLastName, 'Last Name must appear after Middle Name');
        $this->assertTrue($posLastName < $posRsbsa, 'RSBSA must appear after Last Name');
        $this->assertTrue($posRsbsa < $posFarmerAddr, 'Farmer Address must appear after RSBSA');
        $this->assertTrue($posFarmerAddr < $posFarmAddr, 'Farm Address must appear after Farmer Address');
        $this->assertTrue($posFarmAddr < $posBirthdate, 'Birthdate must appear after Farm Address');
        $this->assertTrue($posBirthdate < $posFarmArea, 'Farm Area must appear after Birthdate');
        $this->assertTrue($posFarmArea < $posGeotag, 'Geotag must appear after Farm Area');

        // Excludes additional beneficiary section completely
        $this->assertStringNotContainsString('Name of FCA', $content);
        $this->assertStringNotContainsString('Beneficiary Classification', $content);
        $this->assertStringNotContainsString('Additional / Beneficiary Information', $content);
        $this->assertStringNotContainsString('name="is_4ps"', $content);
        $this->assertStringNotContainsString('name="is_ip"', $content);
        $this->assertStringNotContainsString('name="is_arb"', $content);
        $this->assertStringNotContainsString('name="is_pwd"', $content);
        $this->assertStringNotContainsString('name="is_sc"', $content);
        $this->assertStringNotContainsString('name="contact_number"', $content);
        $this->assertStringNotContainsString('name="suffix"', $content);
    }

    public function test_rsbsa_generation_endpoint_returns_valid_format(): void
    {
        $barangay = Barangay::factory()->create(['id' => 7, 'name' => 'El Salvador']);

        $response = $this->actingAs($this->actingAsStaff())
            ->getJson(route('farmers.generate-rsbsa', ['barangay_id' => 7]))
            ->assertOk();

        $data = $response->json();
        $this->assertArrayHasKey('rsbsa_number', $data);
        $this->assertMatchesRegularExpression('/^07-12-12-007-\d{6}$/', $data['rsbsa_number']);
    }

    public function test_rsbsa_generator_service_increments_sequence(): void
    {
        Farmer::factory()->create(['rsbsa_number' => '07-12-12-007-000049']);

        $next = RsbsaNumberGenerator::generate(7);
        $this->assertSame('07-12-12-007-000050', $next);
    }

    public function test_add_farmer_saves_to_database_and_displays_in_farmer_records(): void
    {
        $barangay = Barangay::factory()->create(['id' => 7, 'name' => 'El Salvador']);

        $payload = [
            'first_name' => 'Almerto',
            'middle_name' => 'Merto',
            'last_name' => 'Abella',
            'rsbsa_number' => '07-12-12-007-000049',
            'barangay_id' => $barangay->id,
            'farm_location' => 'EL SALVADOR',
            'birthdate' => '1976-10-25',
            'farm_area' => '0.25',
            'geotag' => '9.832145, 124.198754',
        ];

        // 1. Submit Add Farmer form
        $response = $this->actingAs($this->actingAsStaff())
            ->post(route('farmers.store'), $payload)
            ->assertRedirect(route('farmers.index'))
            ->assertSessionHas('success');

        // 2. Verify stored in database
        $this->assertDatabaseHas('farmers', [
            'first_name' => 'ALMERTO',
            'middle_name' => 'MERTO',
            'last_name' => 'ABELLA',
            'rsbsa_number' => '07-12-12-007-000049',
            'barangay_id' => $barangay->id,
            'farm_location' => 'EL SALVADOR',
            'farm_area' => 0.2500,
            'geotag' => '9.832145, 124.198754',
        ]);

        $farmer = Farmer::firstWhere('rsbsa_number', '07-12-12-007-000049');
        $this->assertNotNull($farmer);
        $this->assertSame('1976-10-25', $farmer->birthdate->format('Y-m-d'));
        $this->assertSame('El Salvador', $farmer->farmer_address);
        $this->assertSame('EL SALVADOR', $farmer->farm_address);

        // 3. Verify displayed in Farmer Records table
        $indexResponse = $this->actingAs($this->actingAsStaff())
            ->get(route('farmers.index'))
            ->assertOk();

        $indexResponse->assertSee('ALMERTO')
            ->assertSee('MERTO')
            ->assertSee('ABELLA')
            ->assertSee('07-12-12-007-000049')
            ->assertSee('El Salvador')
            ->assertSee('EL SALVADOR')
            ->assertSee('10/25/76')
            ->assertSee('0.25 ha')
            ->assertSee('9.832145, 124.198754')
            ->assertSee('Farmer Address')
            ->assertSee('Farm Address')
            ->assertSee('Geotag');
    }

    public function test_saving_farmer_with_address_alias_fields(): void
    {
        $barangay = Barangay::factory()->create(['name' => 'Katipunan']);

        $payload = [
            'first_name' => 'Ronald',
            'middle_name' => 'Loremia',
            'last_name' => 'Agura',
            'rsbsa_number' => '07-12-12-009-000086',
            'farmer_address' => $barangay->id,
            'farm_address' => 'Katipunan Sitio Upper',
            'birthdate' => '1970-01-11',
            'farm_area' => '1.25',
            'geotag' => 'KAT-001',
        ];

        $this->actingAs($this->actingAsStaff())
            ->post(route('farmers.store'), $payload)
            ->assertRedirect(route('farmers.index'));

        $this->assertDatabaseHas('farmers', [
            'first_name' => 'RONALD',
            'middle_name' => 'LOREMIA',
            'last_name' => 'AGURA',
            'rsbsa_number' => '07-12-12-009-000086',
            'barangay_id' => $barangay->id,
            'farm_location' => 'Katipunan Sitio Upper',
            'farm_area' => 1.25,
            'geotag' => 'KAT-001',
        ]);
    }

    public function test_decimal_farm_area_values_are_supported(): void
    {
        $barangay = Barangay::factory()->create();

        foreach ([0.10, 0.25, 0.125, 1.50] as $area) {
            $this->actingAs($this->actingAsStaff())
                ->post(route('farmers.store'), [
                    'first_name' => 'Farmer',
                    'last_name' => 'AreaTest' . (int) ($area * 1000),
                    'barangay_id' => $barangay->id,
                    'farm_area' => $area,
                ])
                ->assertRedirect(route('farmers.index'))
                ->assertSessionHasNoErrors();
        }

        $this->assertDatabaseHas('farmers', ['farm_area' => 0.10]);
        $this->assertDatabaseHas('farmers', ['farm_area' => 0.25]);
        $this->assertDatabaseHas('farmers', ['farm_area' => 0.125]);
        $this->assertDatabaseHas('farmers', ['farm_area' => 1.50]);
    }

    public function test_edit_farmer_roundtrip_preserves_all_fields_including_geotag(): void
    {
        $barangay1 = Barangay::factory()->create(['name' => 'Barangay A']);
        $barangay2 = Barangay::factory()->create(['name' => 'Barangay B']);

        $farmer = Farmer::factory()->create([
            'first_name' => 'MARIA',
            'middle_name' => 'TORAJA',
            'last_name' => 'ALCANO',
            'rsbsa_number' => '07-12-12-007-000059',
            'barangay_id' => $barangay1->id,
            'farm_location' => 'Barangay A Farm',
            'birthdate' => '1964-05-25',
            'farm_area' => 0.50,
            'geotag' => 'OLD-TAG',
        ]);

        // 1. Visit Edit Form
        $this->actingAs($this->actingAsStaff())
            ->get(route('farmers.edit', $farmer))
            ->assertOk()
            ->assertSee('07-12-12-007-000059')
            ->assertSee('OLD-TAG')
            ->assertSee('Farmer Address')
            ->assertSee('Farm Address');

        // 2. Submit Update
        $this->actingAs($this->actingAsStaff())
            ->put(route('farmers.update', $farmer), [
                'first_name' => 'Maria',
                'middle_name' => 'Toraja',
                'last_name' => 'Alcano',
                'rsbsa_number' => '07-12-12-007-000059',
                'barangay_id' => $barangay2->id,
                'farm_location' => 'Barangay B Farm Updated',
                'birthdate' => '1964-05-25',
                'farm_area' => 0.75,
                'geotag' => 'NEW-TAG-123',
            ])
            ->assertRedirect(route('farmers.show', $farmer));

        // 3. Verify Database
        $farmer->refresh();
        $this->assertSame($barangay2->id, $farmer->barangay_id);
        $this->assertSame('Barangay B Farm Updated', $farmer->farm_location);
        $this->assertEquals(0.75, (float) $farmer->farm_area);
        $this->assertSame('NEW-TAG-123', $farmer->geotag);

        // 4. View Show Page
        $this->actingAs($this->actingAsStaff())
            ->get(route('farmers.show', $farmer))
            ->assertOk()
            ->assertSee('Farmer Address')
            ->assertSee('Farm Address')
            ->assertSee('Barangay B')
            ->assertSee('Barangay B Farm Updated')
            ->assertSee('NEW-TAG-123');
    }

    public function test_edit_form_contains_only_the_nine_core_fields(): void
    {
        $farmer = Farmer::factory()->create();

        $response = $this->actingAs($this->actingAsStaff())
            ->get(route('farmers.edit', $farmer))
            ->assertOk();

        $content = $response->getContent();

        // 9 core fields present
        $this->assertStringContainsString('1. First Name', $content);
        $this->assertStringContainsString('2. Middle Name', $content);
        $this->assertStringContainsString('3. Last Name', $content);
        $this->assertStringContainsString('4. RSBSA Number', $content);
        $this->assertStringContainsString('5. Farmer Address', $content);
        $this->assertStringContainsString('6. Farm Address', $content);
        $this->assertStringContainsString('7. Birthdate', $content);
        $this->assertStringContainsString('8. Farm Area', $content);
        $this->assertStringContainsString('9. Geotag', $content);

        // Beneficiary fields excluded
        $this->assertStringNotContainsString('Name of FCA', $content);
        $this->assertStringNotContainsString('Beneficiary Classification', $content);
        $this->assertStringNotContainsString('name="is_4ps"', $content);
        $this->assertStringNotContainsString('name="is_ip"', $content);
        $this->assertStringNotContainsString('name="is_arb"', $content);
        $this->assertStringNotContainsString('name="is_pwd"', $content);
        $this->assertStringNotContainsString('name="is_sc"', $content);
        $this->assertStringNotContainsString('name="contact_number"', $content);
        $this->assertStringNotContainsString('name="suffix"', $content);
    }

    public function test_farmer_records_table_excludes_removed_columns_and_keeps_actions(): void
    {
        $farmer = Farmer::factory()->create([
            'farm_area' => 0.125,
            'fca' => 'Hidden FCA',
        ]);

        $response = $this->actingAs($this->actingAsStaff())
            ->get(route('farmers.index'))
            ->assertOk();

        // Kept columns in header
        $response->assertSee('No.')
            ->assertSee('First Name')
            ->assertSee('Middle Name')
            ->assertSee('Last Name')
            ->assertSee('RSBSA No.')
            ->assertSee('Farmer Address')
            ->assertSee('Farm Address')
            ->assertSee('Birthdate')
            ->assertSee('Farm Area')
            ->assertSee('Geotag')
            ->assertSee('Actions');

        // Functional action buttons present
        $response->assertSee(route('farmers.show', $farmer))
            ->assertSee(route('farmers.edit', $farmer))
            ->assertSee('Move Farmer to Trash?');

        // Removed columns excluded from table
        $content = $response->getContent();
        $this->assertStringNotContainsString('<th>Name of FCA</th>', $content);
        $this->assertStringNotContainsString('<th>Sex</th>', $content);
        $this->assertStringNotContainsString('<th>4Ps</th>', $content);
        $this->assertStringNotContainsString('<th>IP</th>', $content);
        $this->assertStringNotContainsString('<th>ARB</th>', $content);
        $this->assertStringNotContainsString('<th>PWD</th>', $content);
        $this->assertStringNotContainsString('<th>SC</th>', $content);
        $this->assertStringNotContainsString('<th>Quantity</th>', $content);
        $this->assertStringNotContainsString('<th>Date Received</th>', $content);
        $this->assertStringNotContainsString('<th>Status</th>', $content);
    }

    public function test_decimal_farm_area_precision_displayed_in_index_and_show(): void
    {
        $farmer = Farmer::factory()->create([
            'first_name' => 'BENITA',
            'last_name' => 'ARCENO',
            'farm_area' => 0.125,
        ]);

        // Retains 0.125 ha precision in index table
        $this->actingAs($this->actingAsStaff())
            ->get(route('farmers.index'))
            ->assertOk()
            ->assertSee('0.125 ha')
            ->assertDontSee('0.13 ha');

        // Retains 0.125 ha precision in show page
        $this->actingAs($this->actingAsStaff())
            ->get(route('farmers.show', $farmer))
            ->assertOk()
            ->assertSee('0.125 ha')
            ->assertDontSee('0.13 ha');
    }

    public function test_rsbsa_generation_maps_carmen_bohol_barangays_accurately(): void
    {
        $norte = Barangay::factory()->create(['id' => 21, 'name' => 'Nueva Vida Norte']);
        $sur = Barangay::factory()->create(['id' => 22, 'name' => 'Nueva Vida Sur']);

        $this->assertSame('022', RsbsaNumberGenerator::resolveBarangayCode($norte->id));
        $this->assertSame('021', RsbsaNumberGenerator::resolveBarangayCode($sur->id));
    }
}
