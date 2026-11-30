<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class DasherDemoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        if (! Route::has('analytics')) {
            $this->markTestSkipped('Route demo tidak dimuat, tidak ada halaman demo.');
        }
    }

    /**
     * @return array<int, string>
     */
    public static function authenticatedPages(): array
    {
        return [
            '/analytics',
            '/ecommerce',
            '/crm',
            '/finance',
            '/blog',
            '/file',
            '/apps/calendar',
            '/apps/chat',
            '/apps/kanban',
            '/blank',
        ];
    }

    public function test_authenticated_user_can_open_every_demo_page(): void
    {
        $user = User::factory()->create();

        foreach (self::authenticatedPages() as $uri) {
            $this->actingAs($user)->get($uri)->assertOk();
        }
    }

    public function test_404_page_is_rendered(): void
    {
        $this->get('/404')->assertNotFound();
    }
}
