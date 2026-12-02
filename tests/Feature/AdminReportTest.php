<?php

namespace Tests\Feature;

use App\Models\Deposit;
use App\Models\DepositRequest;
use App\Models\User;
use App\Models\WasteType;
use App\Models\Withdrawal;
use App\Models\WithdrawalRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_report_page_renders(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->withHeader('X-Async-Component', 'true')
            ->get(route('admin.reports'))
            ->assertOk()
            ->assertSee('Laporan Transaksi');
    }

    public function test_admin_history_pages_render_transactions_for_soft_deleted_customers(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['name' => 'Deleted History Customer']);
        $wasteType = WasteType::factory()->create(['name' => 'Historical Plastic']);
        $deposit = Deposit::query()->create([
            'transaction_code' => 'DEP-HISTORICAL-001',
            'user_id' => $customer->id,
            'waste_type_id' => $wasteType->id,
            'transaction_date' => '2026-12-01',
            'weight' => '2.00',
            'price_per_kg' => '5000.00',
            'total_amount' => '10000.00',
            'processed_by' => $admin->id,
            'status' => 'berhasil',
        ]);
        $depositRequest = DepositRequest::factory()
            ->for($customer, 'user')
            ->for($wasteType, 'wasteType')
            ->create();
        $withdrawalRequest = WithdrawalRequest::query()->create([
            'request_code' => 'WDR-HISTORICAL-001',
            'user_id' => $customer->id,
            'amount' => '3000.00',
            'request_date' => now(),
            'status' => 'disetujui',
            'processed_by' => $admin->id,
            'processed_at' => now(),
        ]);
        Withdrawal::query()->create([
            'transaction_code' => 'WDR-TRANSACTION-001',
            'withdrawal_request_id' => $withdrawalRequest->id,
            'user_id' => $customer->id,
            'amount' => '3000.00',
            'transaction_date' => now(),
            'processed_by' => $admin->id,
        ]);

        $customer->delete();
        $wasteType->delete();

        $this->actingAs($admin)
            ->withHeader('X-Async-Component', 'true')
            ->get(route('admin.reports'))
            ->assertOk()
            ->assertSee('Setoran')
            ->assertSee('Deleted History Customer')
            ->assertSee('Historical Plastic');

        $this->withHeader('X-Async-Component', 'true')
            ->get(route('admin.deposits'))
            ->assertOk()
            ->assertSee('DEP-HISTORICAL-001')
            ->assertSee('Deleted History Customer')
            ->assertSee('Historical Plastic');

        $this->get(route('admin.withdrawals'))
            ->assertOk()
            ->assertSee('Deleted History Customer');

        $this->get(route('admin.deposit-requests.index'))
            ->assertOk()
            ->assertSee('Deleted History Customer')
            ->assertSee('Historical Plastic');

        $this->get(route('admin.deposit-requests.show', $depositRequest))
            ->assertOk()
            ->assertSee('Deleted History Customer')
            ->assertSee('Historical Plastic');
    }
}
