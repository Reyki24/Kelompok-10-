<?php

namespace Tests\Feature;

use App\Models\Deposit;
use App\Models\User;
use App\Models\WasteType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_chart_period_uses_successful_deposits_and_renders_transaction_details(): void
    {
        $this->travelTo('2026-12-02 12:00:00');
        $admin = User::factory()->create(['role' => 'admin']);
        User::factory()->create(['role' => 'petugas']);
        $customer = User::factory()->create([
            'name' => 'Dashboard Test Customer',
            'role' => 'nasabah',
        ]);
        $wasteType = WasteType::factory()->create(['name' => 'Botol Plastik']);

        $this->createDeposit($admin, $customer, $wasteType, 'DEP-DASH-OCT', '2026-10-15', '2.00', '10000.00');
        $this->createDeposit($admin, $customer, $wasteType, 'DEP-DASH-NOV', '2026-11-20', '2.00', '90000.00', 'dibatalkan');
        $this->createDeposit($admin, $customer, $wasteType, 'DEP-DASH-DEC', '2026-12-01', '5.00', '25000.00');
        $this->createDeposit($admin, $customer, $wasteType, 'DEP-DASH-SEP', '2026-09-30', '1.00', '5000.00');

        $response = $this->actingAs($admin)
            ->withHeader('X-Async-Component', 'true')
            ->get(route('admin.dashboard', ['period' => 'three_months']));

        $response->assertOk()
            ->assertViewHas('period', 'three_months')
            ->assertViewHas('totalPetugas', 1)
            ->assertViewHas('totalTransactions', 4)
            ->assertViewHas('chartData', [10000.0, 0.0, 25000.0])
            ->assertSee('DEP-DASH-DEC')
            ->assertSee('DEP-DASH-NOV')
            ->assertSee('Dashboard Test Customer')
            ->assertSee('Botol Plastik')
            ->assertSee('01/12/2026')
            ->assertSee('Dibatalkan')
            ->assertSee('Lihat semua transaksi');
    }

    public function test_dashboard_shell_shows_skeleton_until_authenticated_content_is_loaded(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['role' => 'nasabah']);
        $wasteType = WasteType::factory()->create(['name' => 'Botol Asinkron']);
        $this->createDeposit($admin, $customer, $wasteType, 'DEP-ASYNC-1', '2026-12-01', '1.00', '5000.00');

        $shellResponse = $this->actingAs($admin)->get(route('admin.dashboard'));

        $shellResponse->assertOk()
            ->assertSee('data-async-region')
            ->assertSee('data-async-skeleton')
            ->assertSee('Coba lagi')
            ->assertDontSee('DEP-ASYNC-1');

        $this->withHeader('X-Async-Component', 'true')
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('DEP-ASYNC-1')
            ->assertSee('Botol Asinkron');
    }

    public function test_async_dashboard_content_remains_restricted_to_admins(): void
    {
        $customer = User::factory()->create(['role' => 'nasabah']);

        $this->actingAs($customer)
            ->withHeader('X-Async-Component', 'true')
            ->get(route('admin.dashboard'))
            ->assertForbidden();
    }

    public function test_dashboard_rejects_an_unsupported_chart_period(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->from(route('admin.dashboard'))
            ->actingAs($admin)
            ->get(route('admin.dashboard', ['period' => 'all_time']))
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionHasErrors('period');
    }

    private function createDeposit(
        User $admin,
        User $customer,
        WasteType $wasteType,
        string $transactionCode,
        string $transactionDate,
        string $weight,
        string $totalAmount,
        string $status = 'berhasil',
    ): void {
        Deposit::query()->create([
            'transaction_code' => $transactionCode,
            'user_id' => $customer->id,
            'waste_type_id' => $wasteType->id,
            'transaction_date' => $transactionDate,
            'weight' => $weight,
            'price_per_kg' => '5000.00',
            'total_amount' => $totalAmount,
            'processed_by' => $admin->id,
            'status' => $status,
        ]);
    }
}
