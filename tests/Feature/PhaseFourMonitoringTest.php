<?php

namespace Tests\Feature;

use App\Enums\BorrowStatusEnum;
use App\Models\BorrowTransaction;
use App\Models\Container;
use App\Models\ContainerItem;
use App\Models\ElectricalTool;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class PhaseFourMonitoringTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
        Carbon::setTestNow('2026-11-30 10:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_division_head_can_switch_scope_and_dashboard_follows_it(): void
    {
        $kadiv = $this->userWithRole('kadiv_elektrikal');
        $this->seedWarehouse();
        $this->seedElectrical();

        $this->actingAs($kadiv)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Prioritas Peminjaman')
            ->assertSee('Total Alat Kelistrikan')
            ->assertDontSee('Kontainer Terbaru');

        $this->actingAs($kadiv)
            ->post(route('division-scope.update'), ['scope' => 'all'])
            ->assertRedirect();

        $this->assertSame('all', session('division_scope'));

        $this->actingAs($kadiv)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Prioritas Peminjaman')
            ->assertSee('Kontainer Terbaru')
            ->assertSee('Semua Divisi');

        $this->actingAs($kadiv)
            ->post(route('division-scope.update'), ['scope' => 'GUDANG'])
            ->assertRedirect();

        $this->actingAs($kadiv)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Kontainer Terbaru')
            ->assertSee('Stok Menipis')
            ->assertDontSee('Prioritas Peminjaman');
    }

    public function test_non_head_cannot_switch_to_another_division(): void
    {
        $teknisi = $this->userWithRole('teknisi');

        $this->actingAs($teknisi)
            ->post(route('division-scope.update'), ['scope' => 'GUDANG'])
            ->assertSessionHasErrors('scope');

        $this->assertNull(session('division_scope'));

        $this->actingAs($teknisi)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Elektrikal');
    }

    public function test_report_page_lists_reports_for_assigned_scope(): void
    {
        $kadiv = $this->userWithRole('kadiv_gudang');
        $this->seedWarehouse();
        $this->seedElectrical();

        $this->actingAs($kadiv)
            ->withSession(['division_scope' => 'GUDANG'])
            ->get(route('reports.index'))
            ->assertOk()
            ->assertSee('Inventaris Kontainer')
            ->assertSee('Stok Opname')
            ->assertDontSee('Histori Peminjaman');

        $this->actingAs($kadiv)
            ->withSession(['division_scope' => 'all'])
            ->get(route('reports.index'))
            ->assertOk()
            ->assertSee('Histori Peminjaman');
    }

    public function test_reports_can_be_exported_as_excel_and_pdf(): void
    {
        $kadiv = $this->userWithRole('kadiv_elektrikal');
        $this->seedWarehouse();
        $this->seedElectrical();

        $params = ['from' => '2026-11-01', 'to' => '2026-11-30'];

        foreach (['containers', 'stock', 'borrows'] as $type) {
            $excel = $this->actingAs($kadiv)
                ->withSession(['division_scope' => 'all'])
                ->get(route('reports.export', $params + ['type' => $type, 'format' => 'xlsx']));

            $excel->assertOk();
            $this->assertStringContainsString('spreadsheetml', (string) $excel->headers->get('content-type'));

            $pdf = $this->actingAs($kadiv)
                ->withSession(['division_scope' => 'all'])
                ->get(route('reports.export', $params + ['type' => $type, 'format' => 'pdf']));

            $pdf->assertOk();
            $this->assertStringContainsString('application/pdf', (string) $pdf->headers->get('content-type'));
            $this->assertStringStartsWith('%PDF', $pdf->getContent());
        }

        $this->actingAs($kadiv)
            ->withSession(['division_scope' => 'all'])
            ->get(route('reports.export', $params + ['type' => 'containers', 'format' => 'xlsx']))
            ->assertDownload('laporan-containers-20261101-20261130.xlsx');
    }

    public function test_export_is_forbidden_when_scope_or_permission_does_not_match(): void
    {
        $kadiv = $this->userWithRole('kadiv_elektrikal');
        $teknisi = $this->userWithRole('teknisi');
        $this->seedElectrical();

        $this->actingAs($kadiv)
            ->withSession(['division_scope' => 'GUDANG'])
            ->get(route('reports.export', ['type' => 'borrows', 'format' => 'xlsx']))
            ->assertForbidden();

        $this->actingAs($teknisi)->get(route('reports.index'))->assertForbidden();

        $this->actingAs($teknisi)
            ->get(route('reports.export', ['type' => 'borrows', 'format' => 'pdf']))
            ->assertForbidden();
    }

    private function userWithRole(string $role): User
    {
        $division = match ($role) {
            'kadiv_elektrikal', 'teknisi' => 'ELEKTRIKAL',
            'kadiv_gudang', 'staf_gudang' => 'GUDANG',
            default => 'UMUM',
        };

        $user = User::factory()->create(['primary_division' => $division]);
        $user->assignRole($role);

        if (in_array($role, ['kadiv_elektrikal', 'kadiv_gudang'], true)) {
            $user->forceFill([
                'two_factor_secret' => encrypt('secret'),
                'two_factor_confirmed_at' => now(),
            ])->save();
        }

        return $user;
    }

    private function seedWarehouse(): void
    {
        $container = Container::create([
            'container_number' => 'MSKU-908214-2',
            'seal_number' => 'SL-001',
            'arrival_date' => now()->subDays(2),
            'supplier_name' => 'PT Sumber Listrik',
            'delivery_note_number' => 'SJ-2026-001',
            'status' => 'COMPLETED',
        ]);

        ContainerItem::create([
            'container_id' => $container->id,
            'sku_code' => 'SKU-001',
            'item_name' => 'Kabel NYY 2x1.5',
            'category' => 'Kabel',
            'quantity_initial' => 100,
            'quantity_current' => 80,
            'unit' => 'Roll',
            'rack_location' => 'Rak A-01',
        ]);
    }

    private function seedElectrical(): void
    {
        $tool = ElectricalTool::create([
            'tool_code' => 'ELK-FLK-012',
            'tool_name' => 'Tang Ampere Fluke 376',
            'brand_model' => 'Fluke 376',
            'category' => 'Alat Ukur',
            'total_stock' => 5,
            'available_stock' => 4,
            'status' => 'AVAILABLE',
        ]);

        BorrowTransaction::create([
            'tool_id' => $tool->id,
            'borrower_id' => $this->userWithRole('teknisi')->id,
            'quantity' => 1,
            'purpose_location' => 'Panel LVMDP Gedung B',
            'borrowed_at' => now()->subDay(),
            'return_due_at' => now()->subHour(),
            'status' => BorrowStatusEnum::BORROWED,
        ]);
    }
}
