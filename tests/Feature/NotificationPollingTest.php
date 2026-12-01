<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class NotificationPollingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_poll_returns_unread_count_and_latest_notifications(): void
    {
        $user = User::factory()->create();

        $user->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => 'test.notification',
            'data' => [
                'title' => 'Pengingat Uji',
                'message' => 'Kembalikan alat sebelum tenggat.',
                'level' => 'warning',
                'url' => '/electrical/my-borrows',
            ],
        ]);

        $this->actingAs($user)
            ->getJson(route('notifications.poll'))
            ->assertOk()
            ->assertJsonPath('unread_count', 1)
            ->assertJsonPath('notifications.0.title', 'Pengingat Uji')
            ->assertJsonPath('notifications.0.message', 'Kembalikan alat sebelum tenggat.')
            ->assertJsonPath('notifications.0.level', 'warning')
            ->assertJsonPath('notifications.0.read', false);
    }

    public function test_guest_cannot_poll_notifications(): void
    {
        $this->getJson(route('notifications.poll'))->assertUnauthorized();
    }

    public function test_push_subscription_can_be_registered_and_removed(): void
    {
        $user = User::factory()->create();
        $endpoint = 'https://push.example.com/subscriptions/'.Str::uuid();

        $this->actingAs($user)
            ->postJson(route('push-subscriptions.store'), [
                'endpoint' => $endpoint,
                'keys' => [
                    'p256dh' => 'public-key',
                    'auth' => 'auth-token',
                ],
                'content_encoding' => 'aes128gcm',
            ])
            ->assertOk()
            ->assertJson(['status' => 'subscribed']);

        $this->assertDatabaseHas('push_subscriptions', [
            'subscribable_id' => $user->id,
            'subscribable_type' => $user->getMorphClass(),
            'endpoint' => $endpoint,
            'public_key' => 'public-key',
            'auth_token' => 'auth-token',
        ]);

        $this->actingAs($user)
            ->deleteJson(route('push-subscriptions.destroy'), ['endpoint' => $endpoint])
            ->assertOk()
            ->assertJson(['status' => 'unsubscribed']);

        $this->assertDatabaseMissing('push_subscriptions', ['endpoint' => $endpoint]);
    }
}
