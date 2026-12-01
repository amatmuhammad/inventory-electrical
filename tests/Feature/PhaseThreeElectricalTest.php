<?php

namespace Tests\Feature;

use App\Enums\BorrowStatusEnum;
use App\Models\BorrowTransaction;
use App\Models\ElectricalTool;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class PhaseThreeElectricalTest extends TestCase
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

    public function test_catalog_detail_and_qr_labels_can_be_rendered(): void
    {
        $teknisi = $this->userWithRole('teknisi');
        $tool = $this->tool();

        $this->actingAs($teknisi)->get(route('electrical.tools.index'))->assertOk();
        $this->actingAs($teknisi)->get(route('electrical.tools.show', $tool))->assertOk()->assertSee('ELK-TEST-001');

        $this->actingAs($teknisi)->get(route('electrical.tools.labels'))->assertForbidden();

        $teknisi->givePermissionTo('electrical.manage');
        $this->actingAs($teknisi)->get(route('electrical.tools.labels'))->assertOk()->assertSee('<svg', false);
    }

    public function test_tool_can_be_borrowed_and_stock_cannot_go_negative(): void
    {
        Storage::fake('public');
        $user = $this->userWithRole('teknisi');
        $tool = $this->tool(total: 5);

        $this->actingAs($user)->post(route('electrical.borrows.store'), [
            'tool_id' => $tool->id,
            'quantity' => 2,
            'purpose_location' => 'Panel LVMDP Gedung B',
            'return_due_at' => now()->addDay()->toDateTimeString(),
            'photo' => UploadedFile::fake()->image('alat.jpg'),
        ])->assertRedirect(route('electrical.borrows.mine'));

        $this->assertSame(3, $tool->fresh()->available_stock);
        $this->assertDatabaseHas('borrow_transactions', [
            'tool_id' => $tool->id,
            'borrower_id' => $user->id,
            'quantity' => 2,
            'status' => BorrowStatusEnum::BORROWED->value,
        ]);
        $this->assertTrue(Activity::query()->where('event', 'tool_borrowed')->exists());

        $this->actingAs($user)->post(route('electrical.borrows.store'), [
            'tool_id' => $tool->id,
            'quantity' => 99,
            'purpose_location' => 'Panel LVMDP Gedung B',
            'return_due_at' => now()->addDay()->toDateTimeString(),
            'photo' => UploadedFile::fake()->image('alat.jpg'),
        ])->assertSessionHasErrors('quantity');

        $this->assertSame(3, $tool->fresh()->available_stock);
    }

    public function test_borrow_photo_is_required(): void
    {
        Storage::fake('public');
        $user = $this->userWithRole('teknisi');
        $tool = $this->tool(total: 2);

        $this->actingAs($user)->post(route('electrical.borrows.store'), [
            'tool_id' => $tool->id,
            'quantity' => 1,
            'purpose_location' => 'Panel LVMDP Gedung B',
            'return_due_at' => now()->addDay()->toDateTimeString(),
        ])->assertSessionHasErrors('photo');

        $this->assertSame(2, $tool->fresh()->available_stock);
    }

    public function test_borrow_photo_is_stored_with_the_transaction(): void
    {
        Storage::fake('public');
        $user = $this->userWithRole('teknisi');
        $tool = $this->tool(total: 2);

        $this->actingAs($user)->post(route('electrical.borrows.store'), [
            'tool_id' => $tool->id,
            'quantity' => 1,
            'purpose_location' => 'Panel LVMDP Gedung B',
            'return_due_at' => now()->addDay()->toDateTimeString(),
            'photo' => UploadedFile::fake()->image('alat.jpg'),
        ])->assertRedirect(route('electrical.borrows.mine'));

        $borrow = BorrowTransaction::query()->firstOrFail();

        $this->assertNotNull($borrow->borrow_photo_path);
        Storage::disk('public')->assertExists($borrow->borrow_photo_path);
    }

    public function test_return_restores_stock_only_for_good_condition(): void
    {
        Storage::fake('public');
        $user = $this->userWithRole('teknisi');
        $tool = $this->tool(total: 5, available: 3);

        $good = $this->borrow($user, $tool, now()->addDay(), 2);

        $this->actingAs($user)->post(route('electrical.borrows.return', $good), [
            'condition' => 'GOOD',
            'notes' => 'Kembali lengkap',
            'photo' => UploadedFile::fake()->image('kembali.jpg'),
        ])->assertRedirect(route('electrical.borrows.mine'));

        $this->assertSame(5, $tool->fresh()->available_stock);
        $this->assertSame(BorrowStatusEnum::RETURNED, $good->fresh()->status);
        $this->assertSame('GOOD', $good->fresh()->return_condition?->value);
        $this->assertNotNull($good->fresh()->return_photo_path);
        Storage::disk('public')->assertExists($good->fresh()->return_photo_path);

        $tool->forceFill(['available_stock' => 4])->save();
        $damaged = $this->borrow($user, $tool, now()->addDay(), 1);

        $this->actingAs($user)->post(route('electrical.borrows.return', $damaged), [
            'condition' => 'DAMAGED',
            'notes' => 'Kabel rusak',
            'photo' => UploadedFile::fake()->image('rusak.jpg'),
        ])->assertRedirect(route('electrical.borrows.mine'));

        $this->assertSame(4, $tool->fresh()->available_stock);
        $this->assertSame('DAMAGED', $damaged->fresh()->return_condition?->value);
    }

    public function test_return_photo_is_required(): void
    {
        Storage::fake('public');
        $user = $this->userWithRole('teknisi');
        $tool = $this->tool(total: 5, available: 4);
        $borrow = $this->borrow($user, $tool, now()->addDay(), 1);

        $this->actingAs($user)->post(route('electrical.borrows.return', $borrow), [
            'condition' => 'GOOD',
            'notes' => 'Kembali lengkap',
        ])->assertSessionHasErrors('photo');

        $this->assertSame(BorrowStatusEnum::BORROWED, $borrow->fresh()->status);
    }

    public function test_return_notes_is_required(): void
    {
        Storage::fake('public');
        $user = $this->userWithRole('teknisi');
        $tool = $this->tool(total: 5, available: 4);
        $borrow = $this->borrow($user, $tool, now()->addDay(), 1);

        $this->actingAs($user)->post(route('electrical.borrows.return', $borrow), [
            'condition' => 'GOOD',
            'photo' => UploadedFile::fake()->image('kembali.jpg'),
        ])->assertSessionHasErrors('notes');

        $this->assertSame(BorrowStatusEnum::BORROWED, $borrow->fresh()->status);
    }

    public function test_borrow_due_date_can_be_extended_and_resets_reminders(): void
    {
        $user = $this->userWithRole('teknisi');
        $tool = $this->tool(total: 2, available: 1);
        $borrow = $this->borrow($user, $tool, now()->addDay());
        $borrow->forceFill(['reminded_h1_at' => now(), 'reminded_h0_at' => now()])->save();

        $newDue = now()->addDays(3);

        $this->actingAs($user)->patch(route('electrical.borrows.extend', $borrow), [
            'return_due_at' => $newDue->toDateTimeString(),
        ])->assertRedirect(route('electrical.borrows.mine'));

        $fresh = $borrow->fresh();
        $this->assertTrue($fresh->return_due_at->equalTo($newDue));
        $this->assertNull($fresh->reminded_h1_at);
        $this->assertNull($fresh->reminded_h0_at);
        $this->assertSame(BorrowStatusEnum::BORROWED, $fresh->status);
    }

    public function test_scheduler_sends_h1_h0_and_overdue_escalation(): void
    {
        $borrower = $this->userWithRole('teknisi');
        $kadiv = $this->userWithRole('kadiv_elektrikal');
        $tool = $this->tool(total: 20, available: 20);

        $h1 = $this->borrow($borrower, $tool, now()->addHours(12));
        $h0 = $this->borrow($borrower, $tool, now()->addHour());
        $overdue = $this->borrow($borrower, $tool, now()->subHour());

        $this->artisan('borrows:check-due-dates')->assertSuccessful();

        $this->assertNotNull($h1->fresh()->reminded_h1_at);
        $this->assertNull($h1->fresh()->reminded_h0_at);
        $this->assertNotNull($h0->fresh()->reminded_h0_at);
        $this->assertNull($h0->fresh()->reminded_h1_at);
        $this->assertSame(BorrowStatusEnum::OVERDUE, $overdue->fresh()->status);
        $this->assertNotNull($overdue->fresh()->reminded_overdue_at);

        $this->assertSame(3, $borrower->notifications()->count());
        $this->assertSame(1, $kadiv->notifications()->count());
        $this->assertStringContainsString('Eskalasi', $kadiv->notifications()->first()->data['title']);
    }

    public function test_user_without_manage_permission_cannot_create_tools(): void
    {
        $teknisi = $this->userWithRole('teknisi');

        $this->actingAs($teknisi)->post(route('electrical.tools.store'), [
            'tool_code' => 'ELK-NEW-001',
            'tool_name' => 'Alat Baru',
            'total_stock' => 1,
            'status' => 'AVAILABLE',
        ])->assertForbidden();
    }

    private function userWithRole(string $role): User
    {
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    private function tool(int $total = 5, ?int $available = null): ElectricalTool
    {
        return ElectricalTool::create([
            'tool_code' => 'ELK-TEST-001',
            'tool_name' => 'Tang Ampere Uji',
            'brand_model' => 'Fluke 376',
            'category' => 'Alat Ukur',
            'total_stock' => $total,
            'available_stock' => $available ?? $total,
            'status' => 'AVAILABLE',
        ]);
    }

    private function borrow(User $user, ElectricalTool $tool, Carbon $due, int $quantity = 1): BorrowTransaction
    {
        return BorrowTransaction::create([
            'tool_id' => $tool->id,
            'borrower_id' => $user->id,
            'quantity' => $quantity,
            'purpose_location' => 'Panel LVMDP Gedung B',
            'borrowed_at' => now()->subHour(),
            'return_due_at' => $due,
            'status' => BorrowStatusEnum::BORROWED,
        ]);
    }
}
