<?php

namespace Tests\Feature;

use App\Models\Deposit;
use App\Models\User;
use App\Models\WasteType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDepositListingTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_filter_deposits_and_summary_cards_follow_the_filters(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $siti = User::factory()->create(['name' => 'Siti Rahma']);
        $budi = User::factory()->create(['name' => 'Budi Santoso']);
        $wasteType = WasteType::query()->create([
            'name' => 'Botol Plastik',
            'price_per_kg' => 5000,
            'status' => 'aktif',
        ]);

        $this->createDeposit($admin, $siti, $wasteType, 'DEP-SITI-ONE', '2026-12-01', '2.50', '12500.00', 'berhasil');
        $this->createDeposit($admin, $siti, $wasteType, 'DEP-SITI-TWO', '2026-12-02', '3.00', '15000.00', 'berhasil');
        $this->createDeposit($admin, $siti, $wasteType, 'DEP-SITI-CANCELLED', '2026-12-01', '1.00', '5000.00', 'dibatalkan');
        $this->createDeposit($admin, $budi, $wasteType, 'DEP-BUDI-ONE', '2026-12-01', '4.00', '20000.00', 'berhasil');

        $response = $this->actingAs($admin)
            ->withHeader('X-Async-Component', 'true')
            ->get(route('admin.deposits', [
                'search' => 'Siti',
                'date' => '2026-12-01',
                'status' => 'berhasil',
            ]));

        $response->assertOk()
            ->assertSee('Total Transaksi')
            ->assertSee('Total Berat Sampah')
            ->assertSee('Total Nilai Setoran')
            ->assertSee('Transaksi Berhasil')
            ->assertSee('DEP-SITI-ONE')
            ->assertDontSee('DEP-SITI-TWO')
            ->assertDontSee('DEP-SITI-CANCELLED')
            ->assertDontSee('DEP-BUDI-ONE')
            ->assertSee(route('admin.deposits'));

        $response->assertViewHas('summary', fn (object $summary): bool => (int) $summary->total_transactions === 1
            && (float) $summary->total_weight === 2.5
            && (float) $summary->total_value === 12500.0
            && (int) $summary->successful_transactions === 1);
    }

    private function createDeposit(
        User $admin,
        User $customer,
        WasteType $wasteType,
        string $code,
        string $date,
        string $weight,
        string $amount,
        string $status,
    ): void {
        Deposit::query()->create([
            'transaction_code' => $code,
            'user_id' => $customer->id,
            'waste_type_id' => $wasteType->id,
            'transaction_date' => $date,
            'weight' => $weight,
            'price_per_kg' => 5000,
            'total_amount' => $amount,
            'processed_by' => $admin->id,
            'status' => $status,
        ]);
    }
}
