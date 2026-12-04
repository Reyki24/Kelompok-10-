<?php

namespace Tests\Feature;

use App\Models\BalanceTransaction;
use App\Models\User;
use App\Models\WithdrawalRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WithdrawalAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_nasabah_cannot_reserve_more_than_unreserved_balance(): void
    {
        $customer = User::factory()->create(['balance' => '1000.00']);
        $this->createRequest($customer, '700.00', 'menunggu');

        $this->actingAs($customer)
            ->from(route('nasabah.withdrawal'))
            ->post(route('nasabah.withdrawal.store'), ['amount' => '400.00'])
            ->assertRedirect(route('nasabah.withdrawal'))
            ->assertSessionHasErrors('amount');

        $this->assertSame(1, WithdrawalRequest::query()->where('user_id', $customer->id)->count());
        $this->assertSame('1000.00', $customer->refresh()->balance);
        $this->assertDatabaseCount('balance_transactions', 0);
    }

    public function test_nasabah_can_view_only_their_own_balance_and_transaction_history(): void
    {
        $customer = User::factory()->create(['balance' => '500.00']);
        $otherCustomer = User::factory()->create(['balance' => '900.00']);
        $this->createBalanceTransaction($customer, 'Setoran milik saya');
        $this->createBalanceTransaction($otherCustomer, 'Transaksi milik orang lain');

        $this->actingAs($customer)
            ->withHeader('X-Async-Component', 'true')
            ->get(route('nasabah.balance'))
            ->assertOk()
            ->assertSee('500');

        $this->withHeader('X-Async-Component', 'true')
            ->get(route('nasabah.transactions'))
            ->assertOk()
            ->assertSee('Setoran milik saya')
            ->assertDontSee('Transaksi milik orang lain');
    }

    public function test_admin_approval_debits_balance_once_and_records_one_withdrawal(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['balance' => '1000.00']);
        $withdrawalRequest = $this->createRequest($customer, '350.00', 'menunggu');

        $this->from(route('admin.withdrawals'))
            ->actingAs($admin)
            ->post(route('admin.withdrawals.approve', $withdrawalRequest))
            ->assertRedirect(route('admin.withdrawals'));

        $this->assertSame('650.00', $customer->refresh()->balance);
        $this->assertDatabaseHas('withdrawal_requests', [
            'id' => $withdrawalRequest->id,
            'status' => 'disetujui',
            'processed_by' => $admin->id,
        ]);
        $this->assertDatabaseCount('withdrawals', 1);
        $balanceTransaction = BalanceTransaction::query()->firstOrFail();
        $this->assertSame('withdrawal', $balanceTransaction->type);
        $this->assertSame('350.00', $balanceTransaction->amount);

        $this->from(route('admin.withdrawals'))
            ->post(route('admin.withdrawals.approve', $withdrawalRequest))
            ->assertRedirect(route('admin.withdrawals'))
            ->assertSessionHasErrors('status');

        $this->assertDatabaseCount('withdrawals', 1);
        $this->assertSame('650.00', $customer->refresh()->balance);
    }

    public function test_withdrawal_submission_notifies_admin_and_approval_notifies_customer(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['balance' => '500.00']);

        $this->actingAs($customer)
            ->from(route('nasabah.withdrawal'))
            ->post(route('nasabah.withdrawal.store'), ['amount' => '200.00'])
            ->assertRedirect(route('nasabah.withdrawal'));

        $withdrawalRequest = WithdrawalRequest::query()->firstOrFail();
        $adminNotification = $admin->notifications()->firstOrFail();

        $this->assertSame($withdrawalRequest->id, $adminNotification->data['withdrawal_request_id']);
        $this->assertSame('Pengajuan penarikan baru', $adminNotification->data['title']);
        $this->assertSame('500.00', $customer->refresh()->balance);

        $this->actingAs($admin)
            ->from(route('admin.withdrawals'))
            ->post(route('admin.withdrawals.approve', $withdrawalRequest))
            ->assertRedirect(route('admin.withdrawals'));

        $customerNotification = $customer->notifications()->firstOrFail();
        $this->assertSame($withdrawalRequest->id, $customerNotification->data['withdrawal_request_id']);
        $this->assertSame('Penarikan disetujui', $customerNotification->data['title']);
    }

    public function test_admin_rejection_keeps_balance_and_notifies_customer(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['balance' => '800.00']);
        $withdrawalRequest = $this->createRequest($customer, '150.00', 'menunggu');

        $this->actingAs($admin)
            ->from(route('admin.withdrawals'))
            ->post(route('admin.withdrawals.reject', $withdrawalRequest), [
                'rejection_reason' => 'Data rekening perlu diperiksa.',
            ])
            ->assertRedirect(route('admin.withdrawals'));

        $this->assertDatabaseHas('withdrawal_requests', [
            'id' => $withdrawalRequest->id,
            'status' => 'ditolak',
            'rejection_reason' => 'Data rekening perlu diperiksa.',
        ]);
        $this->assertSame('800.00', $customer->refresh()->balance);
        $this->assertDatabaseCount('withdrawals', 0);

        $notification = $customer->notifications()->firstOrFail();
        $this->assertSame($withdrawalRequest->id, $notification->data['withdrawal_request_id']);
        $this->assertSame('Penarikan ditolak', $notification->data['title']);
    }

    public function test_petugas_cannot_access_nasabah_or_admin_withdrawal_routes(): void
    {
        $petugas = User::factory()->create(['role' => 'petugas']);
        $customer = User::factory()->create(['balance' => '500.00']);
        $withdrawalRequest = $this->createRequest($customer, '100.00', 'menunggu');

        $this->actingAs($petugas)
            ->get(route('nasabah.withdrawal'))
            ->assertForbidden();

        $this->post(route('admin.withdrawals.approve', $withdrawalRequest))
            ->assertForbidden();

        $this->assertSame('500.00', $customer->refresh()->balance);
        $this->assertDatabaseCount('withdrawals', 0);
    }

    private function createRequest(User $customer, string $amount, string $status): WithdrawalRequest
    {
        return WithdrawalRequest::query()->create([
            'request_code' => 'WDR-TEST-0001',
            'user_id' => $customer->id,
            'amount' => $amount,
            'request_date' => now(),
            'status' => $status,
        ]);
    }

    private function createBalanceTransaction(User $customer, string $description): BalanceTransaction
    {
        return BalanceTransaction::query()->create([
            'user_id' => $customer->id,
            'type' => 'deposit',
            'amount' => '100.00',
            'balance_before' => '0.00',
            'balance_after' => '100.00',
            'description' => $description,
        ]);
    }
}
