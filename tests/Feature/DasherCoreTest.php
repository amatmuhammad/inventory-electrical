<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Dasher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DasherCoreTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(Dasher::homeUrl())->assertRedirect('/login');
    }

    public function test_login_page_can_be_rendered(): void
    {
        $this->get('/login')->assertOk();
    }

    public function test_theme_toggle_only_offers_light_and_dark_modes(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('data-theme-toggle', false)
            ->assertSee('Ganti ke mode gelap')
            ->assertDontSee('data-bs-theme-value', false)
            ->assertDontSee('>Auto<', false);
    }

    public function test_public_registration_is_disabled(): void
    {
        $this->get('/register')->assertNotFound();
    }

    public function test_authenticated_user_can_open_home_page(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(Dasher::homeUrl())->assertOk();
    }

    public function test_home_page_uses_configured_route_and_path(): void
    {
        $this->assertSame(config('dasher.home.route'), Dasher::homeRoute());
        $this->assertSame(
            url(config('dasher.home.path')),
            Dasher::homeUrl()
        );
    }
}
