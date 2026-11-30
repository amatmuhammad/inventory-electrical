<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PasskeyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_passkey_registration_options_use_configured_relying_party(): void
    {
        config([
            'passkeys.relying_party_id' => 'inventory.test',
            'passkeys.allowed_origins' => ['https://inventory.test'],
            'passkeys.timeout' => 45000,
        ]);

        $user = User::factory()->create();
        $user->assignRole('teknisi');

        $this->actingAs($user)
            ->getJson(route('passkey.registration-options'))
            ->assertOk()
            ->assertJsonPath('options.rp.id', 'inventory.test')
            ->assertJsonPath('options.timeout', 45000)
            ->assertJsonPath('options.user.name', $user->email);
    }

    public function test_guest_cannot_request_passkey_registration_options(): void
    {
        $this->get(route('passkey.registration-options'))
            ->assertRedirect(route('login'));
    }

    public function test_security_page_warns_that_passkeys_need_https_on_non_local_hosts(): void
    {
        $user = User::factory()->create();
        $user->assignRole('teknisi');

        $this->actingAs($user)
            ->get('http://inventory-electrical.test/security')
            ->assertOk()
            ->assertSee('Passkey memerlukan koneksi aman');
    }

    public function test_security_page_is_accessible_before_two_factor_is_confirmed(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');

        $this->actingAs($admin)
            ->get(route('security.index'))
            ->assertOk()
            ->assertSee('Passkey');
    }
}
