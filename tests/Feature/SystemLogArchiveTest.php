<?php

namespace Tests\Feature;

use App\Models\Farmer;
use App\Models\SystemLog;
use App\Models\User;
use App\Services\DashboardService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SystemLogArchiveTest extends TestCase
{
    use RefreshDatabase;

    private function admin(array $attributes = []): User
    {
        return User::factory()->admin()->create($attributes);
    }

    private function staff(): User
    {
        return User::factory()->create(['role' => 'staff']);
    }

    private function makeLog(array $attributes = []): SystemLog
    {
        $createdAt = $attributes['created_at'] ?? null;
        unset($attributes['created_at']);

        $log = SystemLog::create(array_merge([
            'user_id' => $this->admin()->id,
            'action' => 'Added a new farmer record.',
            'module' => 'Farmers',
            'description' => 'Registered a new farmer in the system.',
            'ip_address' => '127.0.0.1',
        ], $attributes));

        if ($createdAt) {
            $log->forceFill(['created_at' => $createdAt])->save();
        }

        return $log;
    }

    public function test_admin_can_open_archived_logs_page(): void
    {
        $this->actingAs($this->admin())
            ->get(route('system-logs.archived'))
            ->assertOk()
            ->assertSee('Archived System Logs');
    }

    public function test_staff_is_forbidden_from_archiving_logs(): void
    {
        $this->actingAs($this->staff())
            ->post(route('system-logs.archive'))
            ->assertForbidden();

        $this->actingAs($this->staff())
            ->get(route('system-logs.archived'))
            ->assertForbidden();
    }

    public function test_archive_marks_only_old_logs_and_preserves_audit_fields(): void
    {
        $user = $this->admin();
        $createdAt = Carbon::create(2026, 5, 15, 9, 30, 0);

        $old = $this->makeLog([
            'user_id' => $user->id,
            'action' => 'Updated farmer record.',
            'module' => 'Farmers',
            'description' => 'Modified information for a registered farmer.',
            'ip_address' => '192.168.1.50',
            'created_at' => $createdAt,
        ]);

        $recent = $this->makeLog([
            'user_id' => $user->id,
            'action' => 'Logged in successfully.',
            'module' => 'General',
            'created_at' => now()->subDays(2),
        ]);

        $this->actingAs($user)
            ->post(route('system-logs.archive'))
            ->assertRedirect(route('system-logs.index'))
            ->assertSessionHas('success');

        $archived = $old->fresh();
        $active = $recent->fresh();

        $this->assertNotNull($archived->archived_at);
        $this->assertNull($active->archived_at);

        // Original audit fields are preserved verbatim.
        $this->assertSame($user->id, $archived->user_id);
        $this->assertSame('Updated farmer record.', $archived->action);
        $this->assertSame('Farmers', $archived->module);
        $this->assertSame('Modified information for a registered farmer.', $archived->description);
        $this->assertSame('192.168.1.50', $archived->ip_address);
        $this->assertTrue($archived->created_at->equalTo($createdAt));
    }

    public function test_archiving_logs_does_not_affect_farmer_data(): void
    {
        $admin = $this->admin();
        Farmer::factory()->count(3)->create();
        $this->makeLog(['created_at' => now()->subDays(120)]);

        $before = Farmer::count();

        $this->actingAs($admin)
            ->post(route('system-logs.archive'))
            ->assertRedirect(route('system-logs.index'));

        $this->assertSame($before, Farmer::count());
        $this->assertSame(3, Farmer::withTrashed()->count());
    }

    public function test_active_queries_exclude_archived_logs(): void
    {
        $admin = $this->admin();
        $old = $this->makeLog([
            'action' => 'Logged in successfully.',
            'module' => 'General',
            'created_at' => now()->subDays(120),
        ]);
        $recent = $this->makeLog([
            'action' => 'Added a new farmer record.',
            'module' => 'Farmers',
        ]);

        $this->actingAs($admin)
            ->post(route('system-logs.archive'));

        // Default model queries no longer return archived entries.
        $this->assertNull(SystemLog::find($old->id));

        // Dashboard activity queries exclude archived logs.
        $recentIds = app(DashboardService::class)
            ->recentActivities(50)
            ->pluck('id');

        $this->assertFalse($recentIds->contains($old->id));
        $this->assertTrue($recentIds->contains($recent->id));

        $summary = app(DashboardService::class)->systemLogSummary(30);
        $this->assertSame(0, $summary['logins']);
        $this->assertSame(1, $summary['farmers_created']);
    }

    public function test_archived_logs_remain_retrievable_and_searchable(): void
    {
        $alpha = $this->admin(['name' => 'Alpha Admin']);
        $beta = $this->admin(['name' => 'Beta Admin']);

        $oldFarmers = $this->makeLog([
            'user_id' => $alpha->id,
            'action' => 'Added a new farmer record.',
            'module' => 'Farmers',
            'created_at' => now()->subDays(120),
        ]);
        $oldInterventions = $this->makeLog([
            'user_id' => $beta->id,
            'action' => 'Added an intervention distribution.',
            'module' => 'Interventions',
            'created_at' => now()->subDays(200),
        ]);

        $this->actingAs($alpha)
            ->post(route('system-logs.archive'));

        // Archived records are still readable through the archived scope.
        $this->assertSame(2, SystemLog::archivedOnly()->count());

        // Active list no longer shows them and the archived page does.
        $this->get(route('system-logs.index'))
            ->assertOk()
            ->assertDontSee('Added an intervention distribution.');

        $this->get(route('system-logs.archived'))
            ->assertOk()
            ->assertSee('Alpha Admin')
            ->assertSee('Beta Admin');

        // Searching archived logs by module keeps the archive separate.
        $this->get(route('system-logs.archived', ['module' => 'Farmers']))
            ->assertOk()
            ->assertSee('Alpha Admin')
            ->assertSee('Added a new farmer record.')
            ->assertDontSee('Added an intervention distribution.');

        $this->get(route('system-logs.archived', ['user_id' => $beta->id]))
            ->assertOk()
            ->assertSee('Beta Admin')
            ->assertDontSee('Added a new farmer record.');
    }
}