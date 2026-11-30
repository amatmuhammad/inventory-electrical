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

    public function test_password_update_uses_the_strict_password_policy(): void
    {
        $user = User::factory()->create(['password' => 'OldPassword#123']);
        $user->assignRole('teknisi');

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

    public function test_division_heads_must_confirm_two_factor_before_operational_pages(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertRedirect(route('security.index'));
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
