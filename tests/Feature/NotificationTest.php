<?php

namespace Tests\Feature;

use App\Models\FarmerNotification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationTest extends TestCase
{
    use RefreshDatabase;

    private function addNotification(User $user, array $attributes = []): FarmerNotification
    {
        return FarmerNotification::create(array_merge([
            'user_id' => $user->id,
            'title' => 'Test Notice',
            'message' => 'A system notice for you.',
            'type' => 'general',
            'is_read' => false,
            'link' => null,
        ], $attributes));
    }

    public function test_notifications_are_scoped_to_the_current_user(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $this->addNotification($user);
        $this->addNotification($other);

        $this->actingAs($user)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('A system notice for you.');
    }

    public function test_viewing_notification_list_marks_them_as_read(): void
    {
        $user = User::factory()->create();
        $this->addNotification($user);

        $this->actingAs($user)->get(route('notifications.index'));

        $this->assertDatabaseHas('farmer_notifications', [
            'user_id' => $user->id,
            'is_read' => true,
        ]);
    }

    public function test_user_cannot_mark_another_users_notification_read(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $notification = $this->addNotification($other);

        $this->actingAs($user)
            ->patch(route('notifications.read', $notification))
            ->assertForbidden();
    }

    public function test_user_cannot_delete_another_users_notification(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $notification = $this->addNotification($other);

        $this->actingAs($user)
            ->delete(route('notifications.destroy', $notification))
            ->assertForbidden();

        $this->assertDatabaseHas('farmer_notifications', ['id' => $notification->id]);
    }

    public function test_mark_all_read_only_affects_current_user(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $mine = $this->addNotification($user);
        $theirs = $this->addNotification($other);

        $this->actingAs($user)
            ->post(route('notifications.mark-all-read'))
            ->assertRedirect(route('notifications.index'));

        $this->assertDatabaseHas('farmer_notifications', [
            'id' => $mine->id,
            'is_read' => true,
        ]);
        $this->assertDatabaseHas('farmer_notifications', [
            'id' => $theirs->id,
            'is_read' => false,
        ]);
    }

    public function test_unread_badge_count_is_per_user(): void
    {
        $user = User::factory()->create();
        $this->addNotification($user);
        $this->addNotification($user);

        $this->assertSame(2, $user->unreadNotificationsCount());
    }

    public function test_unauthorized_user_cannot_view_dashboard_notifications(): void
    {
        $this->get(route('notifications.index'))
            ->assertRedirect(route('login'));
    }
}
