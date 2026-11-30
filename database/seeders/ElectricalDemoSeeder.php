<?php

namespace Database\Seeders;

use App\Enums\BorrowStatusEnum;
use App\Enums\ToolStatusEnum;
use App\Models\BorrowTransaction;
use App\Models\ElectricalTool;
use App\Models\User;
use Illuminate\Database\Seeder;

class ElectricalDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (ElectricalTool::query()->exists()) {
            return;
        }

        $users = User::query()
            ->whereIn('email', [
                'kadiv.elektrikal@e-inventory.local',
                'kadiv.gudang@e-inventory.local',
                'staf.gudang@e-inventory.local',
                'teknisi@e-inventory.local',
            ])
            ->get()
            ->keyBy('email');

        $tools = [
            ['ELK-FLK-001', 'Tang Ampere Fluke 376', 'Fluke', 'Alat Ukur', 5, 'FLK-376-8821', 'Rak E-01', now()->addMonths(3)],
            ['ELK-FLK-002', 'Multimeter Digital Fluke 117', 'Fluke', 'Alat Ukur', 8, 'FLK-117-4410', 'Rak E-01', now()->addMonths(5)],
            ['ELK-MEG-001', 'Megger Tester MIT400', 'Megger', 'Alat Ukur', 3, 'MEG-400-2231', 'Rak E-02', now()->addMonths(2)],
            ['ELK-THM-001', 'Thermal Imager Fluke TiS', 'Fluke', 'Alat Inspeksi', 2, 'FLK-TIS-9912', 'Rak E-03', now()->addMonths(4)],
            ['ELK-TST-001', 'Test Pen Tegangan 1000V', 'Krisbow', 'Alat Keselamatan', 20, 'KRB-TP-1000', 'Rak E-04', null],
            ['ELK-GRD-001', 'Ground Tester Kyoritsu 4105A', 'Kyoritsu', 'Alat Ukur', 2, 'KYO-4105-771', 'Rak E-02', now()->addMonths(1)],
            ['ELK-CLM-001', 'Clamp Meter Hioki 3280', 'Hioki', 'Alat Ukur', 4, 'HIO-3280-335', 'Rak E-01', now()->addMonths(6)],
            ['ELK-INS-001', 'Insulation Tester Kyoritsu 3005A', 'Kyoritsu', 'Alat Ukur', 3, 'KYO-3005-118', 'Rak E-02', now()->subMonth()],
        ];

        $created = [];

        foreach ($tools as [$code, $name, $brand, $category, $total, $serial, $rack, $calibration]) {
            $created[$code] = ElectricalTool::create([
                'tool_code' => $code,
                'tool_name' => $name,
                'brand_model' => "{$brand} · {$rack}",
                'serial_number' => $serial,
                'category' => $category,
                'total_stock' => $total,
                'available_stock' => $total,
                'status' => ToolStatusEnum::AVAILABLE,
                'next_calibration_date' => $calibration,
                'notes' => "Disimpan di {$rack}.",
            ]);
        }

        $teknisi = $users->get('teknisi@e-inventory.local');
        $staf = $users->get('staf.gudang@e-inventory.local');
        $kadivElektrikal = $users->get('kadiv.elektrikal@e-inventory.local');

        if (! $teknisi || ! $staf) {
            return;
        }

        $borrows = [
            ['ELK-FLK-001', $teknisi, 1, 'Panel LVMDP Gedung B', now()->subHours(6), now()->addDays(2), BorrowStatusEnum::BORROWED],
            ['ELK-FLK-002', $staf, 2, 'Maintenance Gardu Induk', now()->subHours(10), now()->addHours(10), BorrowStatusEnum::BORROWED],
            ['ELK-MEG-001', $teknisi, 1, 'Inspeksi Kabel Feeder 20kV', now()->subDay(), now()->addHour(), BorrowStatusEnum::BORROWED],
            ['ELK-THM-001', $kadivElektrikal ?? $teknisi, 1, 'Audit Panel Trafo 2', now()->subDays(2), now()->subHours(5), BorrowStatusEnum::OVERDUE],
            ['ELK-CLM-001', $staf, 1, 'Pengukuran Beban Panel Distribusi', now()->subDays(3), now()->subHours(2), BorrowStatusEnum::RETURNED],
        ];

        foreach ($borrows as [$code, $borrower, $quantity, $purpose, $borrowedAt, $dueAt, $status]) {
            $tool = $created[$code];

            BorrowTransaction::create([
                'tool_id' => $tool->id,
                'borrower_id' => $borrower->id,
                'quantity' => $quantity,
                'purpose_location' => $purpose,
                'borrowed_at' => $borrowedAt,
                'return_due_at' => $dueAt,
                'returned_at' => $status === BorrowStatusEnum::RETURNED ? $dueAt->copy()->subMinutes(30) : null,
                'status' => $status,
                'return_condition' => $status === BorrowStatusEnum::RETURNED ? 'GOOD' : null,
                'returned_to' => $status === BorrowStatusEnum::RETURNED ? $staf->id : null,
            ]);

            if ($status !== BorrowStatusEnum::RETURNED) {
                $tool->decrement('available_stock', $quantity);
            }
        }
    }
}
