<?php

namespace Tests\Feature;

use App\Models\Container;
use App\Models\ContainerItem;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class PhaseFiveDeploymentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_daily_backup_and_queue_worker_are_scheduled(): void
    {
        $this->artisan('schedule:list')
            ->assertSuccessful()
            ->expectsOutputToContain('db:backup')
            ->expectsOutputToContain('queue:work');
    }

    public function test_backup_command_prunes_files_older_than_retention(): void
    {
        $directory = storage_path('app/backups-test-'.uniqid());

        try {
            File::ensureDirectoryExists($directory);

            $old = $directory.DIRECTORY_SEPARATOR.'backup-old.sql';
            $fresh = $directory.DIRECTORY_SEPARATOR.'backup-fresh.sql';

            File::put($old, 'old');
            File::put($fresh, 'fresh');
            touch($old, Carbon::now()->subDays(40)->getTimestamp());

            config([
                'backup.path' => $directory,
                'backup.retention_days' => 30,
            ]);

            $this->artisan('db:backup', ['--prune-only' => true])
                ->assertSuccessful()
                ->expectsOutputToContain('1 file backup lama dihapus');

            $this->assertFileDoesNotExist($old);
            $this->assertFileExists($fresh);
        } finally {
            File::deleteDirectory($directory);
        }
    }

    public function test_backup_command_rejects_non_mysql_connections(): void
    {
        config(['database.default' => 'sqlite']);

        $this->artisan('db:backup')
            ->assertFailed()
            ->expectsOutputToContain('hanya mendukung koneksi database MySQL/MariaDB');
    }

    public function test_demo_credentials_are_hidden_when_demo_mode_is_disabled(): void
    {
        config(['app.demo_mode' => false]);

        $this->get('/login')
            ->assertOk()
            ->assertDontSee('E-Inventory#2026')
            ->assertDontSee('admin@e-inventory.local');
    }

    public function test_demo_credentials_are_visible_only_when_demo_mode_is_enabled(): void
    {
        config(['app.demo_mode' => true, 'app.demo_password' => 'Demo#12345']);

        $this->get('/login')
            ->assertOk()
            ->assertSee('Demo#12345')
            ->assertSee('admin@e-inventory.local');
    }

    public function test_unconfirmed_two_factor_cannot_open_user_management(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');

        $this->actingAs($admin)
            ->get(route('security.users.index'))
            ->assertRedirect(route('security.index'));

        $this->actingAs($admin)
            ->get(route('security.audit.index'))
            ->assertRedirect(route('security.index'));
    }

    public function test_reports_reject_invalid_date_filters(): void
    {
        $kadiv = User::factory()->create(['primary_division' => 'ELEKTRIKAL']);
        $kadiv->forceFill([
            'two_factor_secret' => encrypt('secret'),
            'two_factor_confirmed_at' => now(),
        ])->save();
        $kadiv->assignRole('kadiv_elektrikal');

        $this->actingAs($kadiv)
            ->get(route('reports.index', ['from' => 'bukan-tanggal']))
            ->assertSessionHasErrors('from');
    }

    public function test_soft_deleted_sku_cannot_be_recreated_through_validation(): void
    {
        $staff = User::factory()->create(['primary_division' => 'GUDANG']);
        $staff->assignRole('staf_gudang');

        $container = Container::create([
            'container_number' => 'TEST-001',
            'arrival_date' => now(),
            'status' => 'DRAFT',
        ]);

        ContainerItem::create([
            'container_id' => $container->id,
            'sku_code' => 'SKU-DELETED',
            'item_name' => 'Barang Lama',
            'quantity_initial' => 1,
            'quantity_current' => 1,
            'unit' => 'pcs',
        ])->delete();

        $this->actingAs($staff)
            ->post(route('warehouse.containers.items.store', $container), [
                'sku_code' => 'SKU-DELETED',
                'item_name' => 'Barang Baru',
                'quantity_initial' => 5,
                'unit' => 'pcs',
            ])
            ->assertSessionHasErrors('sku_code');

        $this->assertSame(0, ContainerItem::query()->count());
    }
}
