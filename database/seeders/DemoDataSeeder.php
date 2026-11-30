<?php

namespace Database\Seeders;

use App\Enums\ContainerStatusEnum;
use App\Enums\DivisionEnum;
use App\Enums\RoleEnum;
use App\Models\Container;
use App\Models\ContainerItem;
use App\Models\StockMutation;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        if (! config('app.demo_mode')) {
            $this->command?->warn('DemoDataSeeder dilewati karena DEMO_MODE tidak aktif.');

            return;
        }

        $password = (string) config('app.demo_password', 'E-Inventory#2026');

        $users = [
            [
                'employee_id' => 'IT-001',
                'name' => 'Rizky Super Admin',
                'email' => 'admin@e-inventory.local',
                'phone_number' => '081200000001',
                'role' => RoleEnum::SUPER_ADMIN,
                'primary_division' => DivisionEnum::UMUM,
            ],
            [
                'employee_id' => 'ELK-001',
                'name' => 'Budi Santoso',
                'email' => 'kadiv.elektrikal@e-inventory.local',
                'phone_number' => '081200000002',
                'role' => RoleEnum::KADIV_ELEKTRIKAL,
                'primary_division' => DivisionEnum::ELEKTRIKAL,
            ],
            [
                'employee_id' => 'GDG-001',
                'name' => 'Siti Rahmawati',
                'email' => 'kadiv.gudang@e-inventory.local',
                'phone_number' => '081200000003',
                'role' => RoleEnum::KADIV_GUDANG,
                'primary_division' => DivisionEnum::GUDANG,
            ],
            [
                'employee_id' => 'GDG-014',
                'name' => 'Andi Pratama',
                'email' => 'staf.gudang@e-inventory.local',
                'phone_number' => '081200000004',
                'role' => RoleEnum::STAF_GUDANG,
                'primary_division' => DivisionEnum::GUDANG,
            ],
            [
                'employee_id' => 'ELK-027',
                'name' => 'Dewi Lestari',
                'email' => 'teknisi@e-inventory.local',
                'phone_number' => '081200000005',
                'role' => RoleEnum::TEKNISI,
                'primary_division' => DivisionEnum::ELEKTRIKAL,
            ],
        ];

        $createdUsers = [];

        foreach ($users as $data) {
            $role = $data['role'];
            unset($data['role']);

            $user = User::query()->firstOrCreate(
                ['email' => $data['email']],
                [...$data, 'password' => $password, 'is_active' => true],
            );

            $user->syncRoles([$role->value]);
            $createdUsers[$role->value] = $user;
        }

        if (Container::query()->exists()) {
            return;
        }

        $staff = $createdUsers[RoleEnum::STAF_GUDANG->value];
        $kadivGudang = $createdUsers[RoleEnum::KADIV_GUDANG->value];

        $containers = [
            [
                'container_number' => 'MSKU-908214-2',
                'seal_number' => 'SL-882019',
                'arrival_date' => now()->subDays(12),
                'supplier_name' => 'PT Sinergi Daya Nusantara',
                'delivery_note_number' => 'SJ/2026/11/0012',
                'status' => ContainerStatusEnum::COMPLETED,
                'notes' => 'Bongkar selesai, seluruh barang sudah ditempatkan ke rak.',
                'created_by' => $staff->id,
                'verified_by' => $kadivGudang->id,
                'verified_at' => now()->subDays(11),
                'items' => [
                    ['SKU-MCB-001', 'MCB 3 Phase 32A', 'Protection', 24, 'pcs', 'Rak A-01', 'Kondisi baik'],
                    ['SKU-MCB-002', 'MCB 1 Phase 16A', 'Protection', 60, 'pcs', 'Rak A-01', 'Kondisi baik'],
                    ['SKU-CBL-010', 'Kabel NYY 4x10mm', 'Kabel', 8, 'roll', 'Rak B-02', 'Segel pabrik utuh'],
                ],
            ],
            [
                'container_number' => 'TCLU-771203-5',
                'seal_number' => 'SL-771223',
                'arrival_date' => now()->subDays(5),
                'supplier_name' => 'CV Elektrik Mandiri',
                'delivery_note_number' => 'SJ/2026/11/0031',
                'status' => ContainerStatusEnum::VERIFIED,
                'notes' => 'Menunggu pengecekan akhir stok rak B.',
                'created_by' => $staff->id,
                'verified_by' => $kadivGudang->id,
                'verified_at' => now()->subDays(4),
                'items' => [
                    ['SKU-PAN-020', 'Panel Distribusi 12 Way', 'Panel', 6, 'unit', 'Rak C-01', 'Kemasan kayu utuh'],
                    ['SKU-CTR-031', 'Contactor Schneider 25A', 'Kontrol', 30, 'pcs', 'Rak C-02', 'Baik'],
                    ['SKU-TRM-017', 'Terminal Block 10mm', 'Aksesoris', 150, 'pcs', 'Rak B-03', 'Baik'],
                ],
            ],
            [
                'container_number' => 'CAIU-452198-0',
                'seal_number' => 'SL-452199',
                'arrival_date' => now()->subDays(2),
                'supplier_name' => 'PT Global Power Indonesia',
                'delivery_note_number' => 'SJ/2026/11/0044',
                'status' => ContainerStatusEnum::DRAFT,
                'notes' => 'Draft input awal, manifest sedang diunggah.',
                'created_by' => $staff->id,
                'items' => [
                    ['SKU-LMP-045', 'Lampu LED High Bay 150W', 'Lighting', 40, 'pcs', 'Rak D-01', 'Baik'],
                    ['SKU-SNS-006', 'Sensor Photocell 220V', 'Sensor', 18, 'pcs', 'Rak D-02', 'Baik'],
                ],
            ],
        ];

        foreach ($containers as $payload) {
            $items = $payload['items'];
            unset($payload['items']);

            $container = Container::create($payload);

            foreach ($items as [$sku, $name, $category, $quantity, $unit, $rack, $note]) {
                $current = max(0, $quantity - ($sku === 'SKU-MCB-001' ? 4 : ($sku === 'SKU-TRM-017' ? 25 : 0)));

                $item = ContainerItem::create([
                    'container_id' => $container->id,
                    'sku_code' => $sku,
                    'item_name' => $name,
                    'category' => $category,
                    'quantity_initial' => $quantity,
                    'quantity_current' => $current,
                    'unit' => $unit,
                    'rack_location' => $rack,
                    'condition_note' => $note,
                ]);

                StockMutation::create([
                    'container_item_id' => $item->id,
                    'type' => 'IN',
                    'quantity' => $quantity,
                    'before_stock' => 0,
                    'after_stock' => $quantity,
                    'rack_location_to' => $rack,
                    'purpose' => 'Stok awal kontainer',
                    'handled_by' => $staff->id,
                    'created_at' => $container->arrival_date,
                    'updated_at' => $container->arrival_date,
                ]);

                if ($current < $quantity) {
                    StockMutation::create([
                        'container_item_id' => $item->id,
                        'type' => 'OUT',
                        'quantity' => $quantity - $current,
                        'before_stock' => $quantity,
                        'after_stock' => $current,
                        'rack_location_from' => $rack,
                        'purpose' => 'Pengambilan untuk pekerjaan panel LVMDP',
                        'handled_by' => $staff->id,
                        'created_at' => now()->subDay(),
                        'updated_at' => now()->subDay(),
                    ]);
                }
            }
        }
    }
}
