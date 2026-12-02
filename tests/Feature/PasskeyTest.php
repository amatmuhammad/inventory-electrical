<?php

namespace Tests\Feature;

use App\Http\Middleware\RedirectToHttps;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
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
        $this->withoutMiddleware(RedirectToHttps::class);

        $user = User::factory()->create();
        $user->assignRole('teknisi');

        $this->actingAs($user)
            ->get('http://inventory-electrical.test/security')
            ->assertOk()
            ->assertSee('Passkey memerlukan koneksi aman');
    }

    public function test_http_requests_are_redirected_to_https_when_app_url_is_https(): void
    {
        config(['app.url' => 'https://inventory-electrical.test']);

        $this->get('http://inventory-electrical.test/login')
            ->assertRedirect('https://inventory-electrical.test/login');
    }

    public function test_security_page_manages_passkeys_without_two_factor(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');

        $this->actingAs($admin)
            ->get(route('security.index'))
            ->assertOk()
            ->assertSee('Passkey')
            ->assertDontSee('Verifikasi Dua Langkah');
    }

    public function test_passkey_enrollment_link_is_signed_and_openable_by_guest(): void
    {
        $user = User::factory()->create();
        $user->assignRole('teknisi');

        $url = URL::temporarySignedRoute(
            'passkeys.enroll',
            now()->addMinutes(30),
            ['user' => $user],
        );

        $this->get($url)
            ->assertOk()
            ->assertSee('Daftarkan passkey')
            ->assertSee($user->email);
    }

    public function test_passkey_enrollment_link_requires_a_valid_signature(): void
    {
        $user = User::factory()->create();
        $user->assignRole('teknisi');

        $this->get(route('passkeys.enroll', $user))
            ->assertForbidden();
    }

    public function test_passkey_enrollment_options_are_available_with_a_signed_link(): void
    {
        config([
            'passkeys.relying_party_id' => 'inventory.test',
            'passkeys.allowed_origins' => ['https://inventory.test'],
        ]);

        $user = User::factory()->create();
        $user->assignRole('teknisi');

        $url = URL::temporarySignedRoute(
            'passkeys.enroll.options',
            now()->addMinutes(30),
            ['user' => $user],
        );

        $this->getJson($url)
            ->assertOk()
            ->assertJsonPath('options.rp.id', 'inventory.test')
            ->assertJsonPath('options.user.name', $user->email);
    }
}
