<?php

namespace Tests\Feature;

use App\Enums\BorrowStatusEnum;
use App\Models\BorrowTransaction;
use App\Models\ElectricalTool;
use App\Models\User;
use App\Services\WhatsApp\WhatsAppGateway;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WhatsAppBorrowReminderTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
        Carbon::setTestNow('2026-11-30 10:00:00');

        config([
            'services.whatsapp.enabled' => true,
            'services.whatsapp.driver' => 'generic',
            'services.whatsapp.endpoint' => 'https://gateway.test/send',
            'services.whatsapp.token' => 'rahasia-gateway',
            'services.whatsapp.sender' => 'e-inventory',
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_due_reminders_are_sent_through_whatsapp_gateway(): void
    {
        Http::fake(['https://gateway.test/*' => Http::response(['status' => true])]);

        $borrower = $this->userWithRole('teknisi', '0812-3456-7890');
        $kadiv = $this->userWithRole('kadiv_elektrikal', '0813 9876 5432');
        $tool = $this->tool();

        $this->borrow($borrower, $tool, now()->addHours(12));
        $this->borrow($borrower, $tool, now()->addHour());
        $this->borrow($borrower, $tool, now()->subHour());

        $this->artisan('borrows:check-due-dates')->assertSuccessful();

        Http::assertSentCount(4);

        Http::assertSent(fn ($request) => $request['to'] === '6281234567890'
            && str_contains($request['message'], 'Pengingat H-1'));

        Http::assertSent(fn ($request) => $request['to'] === '6281234567890'
            && str_contains($request['message'], 'Pengingat H-0'));

        Http::assertSent(fn ($request) => $request['to'] === '6281234567890'
            && str_contains($request['message'], 'Peminjaman Terlambat'));

        Http::assertSent(fn ($request) => $request['to'] === '6281398765432'
            && str_contains($request['message'], 'Eskalasi Keterlambatan'));

        Http::assertSent(fn ($request) => $request->hasHeader('Authorization', 'Bearer rahasia-gateway')
            && $request['sender'] === 'e-inventory');
    }

    public function test_whatsapp_channel_is_skipped_when_gateway_is_disabled(): void
    {
        Http::fake();

        config(['services.whatsapp.enabled' => false]);

        $borrower = $this->userWithRole('teknisi', '0812-3456-7890');

        $this->borrow($borrower, $this->tool(), now()->addHours(12));

        $this->artisan('borrows:check-due-dates')->assertSuccessful();

        Http::assertNothingSent();
    }

    public function test_borrower_without_phone_number_does_not_receive_whatsapp(): void
    {
        Http::fake();

        $borrower = $this->userWithRole('teknisi', null);

        $this->borrow($borrower, $this->tool(), now()->addHours(12));

        $this->artisan('borrows:check-due-dates')->assertSuccessful();

        Http::assertNothingSent();
    }

    public function test_phone_numbers_are_normalized_to_international_format(): void
    {
        $gateway = app(WhatsAppGateway::class);

        $this->assertSame('6281234567890', $gateway->normalizePhone('0812-3456-7890'));
        $this->assertSame('6281234567890', $gateway->normalizePhone('+62 812 3456 7890'));
        $this->assertSame('6281234567890', $gateway->normalizePhone('81234567890'));
        $this->assertSame('', $gateway->normalizePhone(null));
    }

    private function userWithRole(string $role, ?string $phone): User
    {
        $user = User::factory()->create(['phone_number' => $phone]);
        $user->assignRole($role);

        return $user;
    }

    private function tool(): ElectricalTool
    {
        return ElectricalTool::create([
            'tool_code' => 'ELK-WA-001',
            'tool_name' => 'Tang Ampere Uji',
            'category' => 'Alat Ukur',
            'total_stock' => 20,
            'available_stock' => 20,
            'status' => 'AVAILABLE',
        ]);
    }

    private function borrow(User $user, ElectricalTool $tool, Carbon $due): BorrowTransaction
    {
        return BorrowTransaction::create([
            'tool_id' => $tool->id,
            'borrower_id' => $user->id,
            'quantity' => 1,
            'purpose_location' => 'Panel LVMDP Gedung B',
            'borrowed_at' => now()->subHour(),
            'return_due_at' => $due,
            'status' => BorrowStatusEnum::BORROWED,
        ]);
    }
}
