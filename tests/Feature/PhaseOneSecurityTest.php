<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\User;
use App\Services\AuditLogger;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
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

    public function test_password_login_works_and_passkey_stays_optional(): void
    {
        $user = User::factory()->create([
            'password' => 'OldPassword#123',
            'is_active' => true,
        ]);
        $user->assignRole('teknisi');

        $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'OldPassword#123',
        ])->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($user);
    }

    public function test_login_page_offers_password_and_passkey_authentication(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Selamat datang kembali')
            ->assertSee('name="email"', false)
            ->assertSee('name="password"', false)
            ->assertSee('data-password-toggle', false)
            ->assertSee('data-passkey-autofill', false)
            ->assertSee('Lupa password?')
            ->assertSee('Masuk dengan Passkey');
    }

    public function test_password_reset_pages_are_available(): void
    {
        $this->get(route('password.request'))
            ->assertOk()
            ->assertSee('Lupa password?');

        $this->get(route('password.reset', [
            'token' => 'test-token',
            'email' => 'pengguna@example.test',
        ]))
            ->assertOk()
            ->assertSee('Buat password baru')
            ->assertSee(route('password.update'));
    }

    public function test_new_user_can_be_created_with_a_password(): void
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
                'password' => 'NewPassword#456',
                'password_confirmation' => 'NewPassword#456',
            ])
            ->assertRedirect(route('security.users.index'));

        $user = User::query()->where('email', 'pengguna.baru@example.test')->firstOrFail();

        $this->assertTrue(Hash::check('NewPassword#456', $user->password));
    }

    public function test_password_update_uses_the_strict_password_policy(): void
    {
        $user = User::factory()->create(['password' => 'OldPassword#123']);

        $this->actingAs($user)
            ->put(route('user-password.update'), [
                'current_password' => 'OldPassword#123',
                'password' => 'weakpass',
                'password_confirmation' => 'weakpass',
            ])
            ->assertSessionHasErrors('password', null, 'updatePassword');

        $this->actingAs($user)
            ->put(route('user-password.update'), [
                'current_password' => 'OldPassword#123',
                'password' => 'NewPassword#456',
                'password_confirmation' => 'NewPassword#456',
            ])
            ->assertRedirect();

        $this->assertTrue(Hash::check('NewPassword#456', $user->fresh()->password));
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
