<?php

namespace Tests\Feature;

use App\Models\Container;
use App\Models\ContainerItem;
use App\Models\StockMutation;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PhaseTwoWarehouseTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
        Storage::fake('local');
    }

    private function staff(): User
    {
        $user = User::factory()->create();
        $user->assignRole('staf_gudang');

        return $user;
    }

    public function test_container_can_be_created_with_manifest_and_items(): void
    {
        $user = $this->staff();

        $response = $this->actingAs($user)->post(route('warehouse.containers.store'), [
            'container_number' => 'TSTU-123456-7',
            'seal_number' => 'SEAL-001',
            'arrival_date' => now()->toDateTimeString(),
            'supplier_name' => 'PT Uji Coba',
            'delivery_note_number' => 'SJ/TEST/001',
            'status' => 'DRAFT',
            'manifest' => UploadedFile::fake()->create('manifest.pdf', 100, 'application/pdf'),
        ]);

        $container = Container::query()->where('container_number', 'TSTU-123456-7')->firstOrFail();

        $response->assertRedirect(route('warehouse.containers.show', $container));
        $this->assertNotNull($container->manifest_doc_path);
        Storage::disk('local')->assertExists($container->manifest_doc_path);
        $this->assertSame($user->id, $container->created_by);

        $this->actingAs($user)->post(route('warehouse.containers.items.store', $container), [
            'sku_code' => 'SKU-TST-001',
            'item_name' => 'Kabel Uji',
            'category' => 'Kabel',
            'quantity_initial' => 10,
            'unit' => 'roll',
            'rack_location' => 'Rak Z-01',
        ])->assertRedirect();

        $item = $container->items()->where('sku_code', 'SKU-TST-001')->firstOrFail();

        $this->assertSame(10, $item->quantity_current);
        $this->assertDatabaseHas('stock_mutations', [
            'container_item_id' => $item->id,
            'type' => 'IN',
            'quantity' => 10,
        ]);
    }

    public function test_stock_mutations_update_stock_atomically_and_reject_negative_stock(): void
    {
        $user = $this->staff();
        [$container, $item] = $this->seedItem($user, 10);

        $this->actingAs($user)->post(
            route('warehouse.containers.items.mutations.store', [$container, $item]),
            ['type' => 'OUT', 'quantity' => 4, 'purpose' => 'Pekerjaan panel'],
        )->assertRedirect();

        $this->assertSame(6, $item->fresh()->quantity_current);
        $this->assertSame(1, StockMutation::query()->where('type', 'OUT')->count());

        $this->actingAs($user)->post(
            route('warehouse.containers.items.mutations.store', [$container, $item]),
            ['type' => 'OUT', 'quantity' => 99],
        )->assertSessionHasErrors('quantity');

        $this->assertSame(6, $item->fresh()->quantity_current);
    }

    public function test_excel_import_adds_and_merges_items(): void
    {
        $user = $this->staff();
        [$container, $item] = $this->seedItem($user, 5);

        $csv = "\xEF\xBB\xBF".implode("\n", [
            'SKU,Nama Barang,Kategori,Jumlah,Satuan,Rak,Catatan',
            'SKU-TST-001,Kabel Uji,Kabel,7,roll,Rak Z-02,Import',
            'SKU-TST-002,MCB Uji,Protection,3,pcs,Rak Z-03,Baru',
        ]);

        $file = UploadedFile::fake()->createWithContent('items.csv', $csv);

        $this->actingAs($user)
            ->post(route('warehouse.containers.import', $container), ['file' => $file])
            ->assertRedirect(route('warehouse.containers.show', $container));

        $this->assertSame(12, $item->fresh()->quantity_current);
        $this->assertSame(12, $item->fresh()->quantity_initial);
        $this->assertDatabaseHas('container_items', [
            'container_id' => $container->id,
            'sku_code' => 'SKU-TST-002',
            'quantity_current' => 3,
        ]);
    }

    public function test_deleting_a_container_soft_deletes_its_items(): void
    {
        $user = $this->staff();
        $user->givePermissionTo('warehouse.delete');

        [$container, $item] = $this->seedItem($user, 5);

        $this->actingAs($user)
            ->delete(route('warehouse.containers.destroy', $container))
            ->assertRedirect(route('warehouse.containers.index'));

        $this->assertSoftDeleted('containers', ['id' => $container->id]);
        $this->assertSoftDeleted('container_items', ['id' => $item->id]);
    }

    /**
     * @return array{0: Container, 1: ContainerItem}
     */
    private function seedItem(User $user, int $quantity): array
    {
        $container = Container::create([
            'container_number' => 'TSTU-'.fake()->unique()->numerify('######').'-1',
            'seal_number' => 'SEAL-TEST',
            'arrival_date' => now(),
            'supplier_name' => 'PT Uji Coba',
            'status' => 'DRAFT',
            'created_by' => $user->id,
        ]);

        $item = ContainerItem::create([
            'container_id' => $container->id,
            'sku_code' => 'SKU-TST-001',
            'item_name' => 'Kabel Uji',
            'category' => 'Kabel',
            'quantity_initial' => $quantity,
            'quantity_current' => $quantity,
            'unit' => 'roll',
            'rack_location' => 'Rak Z-01',
        ]);

        return [$container, $item];
    }
}
