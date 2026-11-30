<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaginationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
    }

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->assignRole('super_admin');
        $user->forceFill([
            'two_factor_secret' => 'test-secret',
            'two_factor_confirmed_at' => now(),
        ])->saveQuietly();

        return $user;
    }

    public function test_per_page_selector_is_above_the_table_and_respects_requested_size(): void
    {
        User::factory()->count(15)->create();

        $response = $this->actingAs($this->admin())
            ->get(route('security.users.index', ['per_page' => 50]));

        $response->assertOk();
        $response->assertViewHas('users', fn ($users): bool => $users->perPage() === 50);

        $html = $response->getContent();
        $selectorPosition = strpos($html, 'Tampilkan');
        $tablePosition = strpos($html, '<table');

        $this->assertNotFalse($selectorPosition);
        $this->assertNotFalse($tablePosition);
        $this->assertLessThan($tablePosition, $selectorPosition);
    }

    public function test_invalid_per_page_falls_back_to_the_default_size(): void
    {
        $response = $this->actingAs($this->admin())
            ->get(route('security.users.index', ['per_page' => 999]));

        $response->assertOk();
        $response->assertViewHas('users', fn ($users): bool => $users->perPage() === 12);
    }

    public function test_pagination_uses_previous_next_and_page_numbers(): void
    {
        User::factory()->count(15)->create();

        $response = $this->actingAs($this->admin())
            ->get(route('security.users.index', ['per_page' => 10]));

        $response->assertOk();
        $response->assertSee('Previous');
        $response->assertSee('Next');
        $response->assertSee('aria-label="Navigasi halaman"', false);
    }
}
