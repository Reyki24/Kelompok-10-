<?php

namespace Tests\Feature;

use App\Models\Deposit;
use App\Models\User;
use App\Models\WasteType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDepositCancellationTest extends TestCase
{
    use RefreshDatabase;

    public function test_cancelling_deposit_for_soft_deleted_customer_restores_balance_once(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['balance' => '10000.00']);
        $wasteType = WasteType::factory()->create();
        $deposit = Deposit::query()->create([
            'transaction_code' => 'DEP-CANCEL-001',
            'user_id' => $customer->id,
            'waste_type_id' => $wasteType->id,
            'transaction_date' => '2026-12-01',
            'weight' => '2.00',
            'price_per_kg' => '5000.00',
            'total_amount' => '10000.00',
            'processed_by' => $admin->id,
            'status' => 'berhasil',
        ]);
        $customer->delete();

        $this->actingAs($admin)
            ->from(route('admin.deposits'))
            ->post(route('admin.deposits.cancel', $deposit), [
                'cancellation_reason' => 'Setoran tercatat ganda.',
            ])
            ->assertRedirect(route('admin.deposits'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('deposits', [
            'id' => $deposit->id,
            'status' => 'dibatalkan',
            'cancellation_reason' => 'Setoran tercatat ganda.',
        ]);
        $this->assertDatabaseHas('balance_transactions', [
            'user_id' => $customer->id,
            'type' => 'adjustment',
            'reference_id' => $deposit->id,
            'reference_type' => Deposit::class,
            'amount' => '-10000.00',
            'balance_before' => '10000.00',
            'balance_after' => '0.00',
            'created_by' => $admin->id,
        ]);
        $this->assertSame('0.00', User::withTrashed()->findOrFail($customer->id)->balance);

        $this->from(route('admin.deposits'))
            ->post(route('admin.deposits.cancel', $deposit), [
                'cancellation_reason' => 'Mencoba membatalkan kembali.',
            ])
            ->assertRedirect(route('admin.deposits'))
            ->assertSessionHasErrors('error');

        $this->assertDatabaseCount('balance_transactions', 1);
        $this->assertSame('0.00', User::withTrashed()->findOrFail($customer->id)->balance);
    }
}
