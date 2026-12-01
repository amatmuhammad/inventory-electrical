<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\User;
use App\Services\AuditLogger;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class PhaseOneSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_password_login_is_disabled(): void
    {
        $user = User::factory()->create(['password' => 'OldPassword#123']);
        $user->assignRole('teknisi');

        $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'OldPassword#123',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_login_page_only_offers_passkey_authentication(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Masuk dengan passkey')
            ->assertSee('Masuk dengan Passkey')
            ->assertDontSee('name="email"', false)
            ->assertDontSee('name="password"', false)
            ->assertDontSee('Lupa password');
    }

    public function test_new_user_can_be_created_without_a_password_field(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');

        $this->actingAs($admin)
            ->post(route('security.users.store'), [
                'name' => 'Pengguna Baru',
                'email' => 'pengguna.baru@example.test',
                'role' => 'teknisi',
                'primary_division' => 'ELEKTRIKAL',
                'is_active' => '1',
            ])
            ->assertRedirect(route('security.users.index'));

        $this->assertDatabaseHas('users', [
            'email' => 'pengguna.baru@example.test',
        ]);
    }

    public function test_cross_division_access_is_tagged_in_the_audit_log(): void
    {
        $kadiv = User::factory()->create(['primary_division' => 'ELEKTRIKAL']);
        $kadiv->assignRole('kadiv_elektrikal');

        $this->actingAs($kadiv);

        app(AuditLogger::class)->record('warehouse', 'container_verified', 'Verifikasi lintas divisi');

        $activity = Activity::query()->latest('id')->firstOrFail();

        $this->assertTrue((bool) $activity->is_cross_division);
        $this->assertSame('warehouse', $activity->module);
    }

    public function test_audit_log_records_cannot_be_updated_or_deleted(): void
    {
        $activity = Activity::create([
            'log_name' => 'audit',
            'event' => 'test_event',
            'description' => 'Catatan audit uji',
        ]);

        try {
            $activity->update(['description' => 'Diubah']);
            $this->fail('Audit log seharusnya tidak dapat diubah.');
        } catch (RuntimeException) {
            $this->assertSame('Catatan audit uji', $activity->fresh()->description);
        }

        $this->expectException(RuntimeException::class);

        $activity->delete();
    }
}
