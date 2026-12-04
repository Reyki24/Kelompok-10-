<?php

namespace Tests\Feature;

use App\Models\BalanceTransaction;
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

    public function test_async_shell_shows_skeleton_without_loading_messages(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('admin.reports'))
            ->assertOk()
            ->assertSee('data-async-skeleton', false)
            ->assertDontSee('Data sedang disiapkan')
            ->assertDontSee('Halaman tetap memuat data terbaru.')
            ->assertDontSee('bi-hourglass-split');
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

    public function test_report_filters_rows_and_counts_only_successful_deposits(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['name' => 'Report Filter Customer']);
        $plastic = WasteType::factory()->create(['name' => 'Report Plastic']);
        $glass = WasteType::factory()->create(['name' => 'Report Glass']);

        $this->createDeposit($customer, $plastic, [
            'transaction_code' => 'RPT-FILTER-SUCCESS',
            'transaction_date' => '2026-03-10',
            'weight' => '2.40',
            'total_amount' => '12000.00',
            'status' => 'berhasil',
        ]);
        $this->createDeposit($customer, $plastic, [
            'transaction_code' => 'RPT-FILTER-CANCELLED',
            'transaction_date' => '2026-03-10',
            'weight' => '8.00',
            'total_amount' => '40000.00',
            'status' => 'dibatalkan',
        ]);
        $this->createDeposit($customer, $glass, [
            'transaction_code' => 'RPT-FILTER-OTHER-WASTE',
            'transaction_date' => '2026-03-11',
            'weight' => '3.00',
            'total_amount' => '15000.00',
            'status' => 'berhasil',
        ]);

        $this->actingAs($admin)
            ->withHeader('X-Async-Component', 'true')
            ->get(route('admin.reports', [
                'start' => '2026-03-10',
                'end' => '2026-03-10',
                'jenis' => 'setoran',
                'waste_type_id' => $plastic->id,
                'status' => 'berhasil',
                'kategori' => 'setoran',
            ]))
            ->assertOk()
            ->assertSee('RPT-FILTER-SUCCESS')
            ->assertDontSee('RPT-FILTER-CANCELLED')
            ->assertDontSee('RPT-FILTER-OTHER-WASTE')
            ->assertSee('Rp 12.000')
            ->assertSee('2,40 kg');
    }

    public function test_report_validates_that_start_date_does_not_follow_end_date(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->withHeader('X-Async-Component', 'true')
            ->get(route('admin.reports', ['end' => '2026-03-01']))
            ->assertOk();

        $this->actingAs($admin)
            ->get(route('admin.reports', [
                'start' => '2026-03-20',
                'end' => '2026-03-01',
            ]))
            ->assertSessionHasErrors(['end']);
    }

    public function test_withdrawal_report_uses_approved_transactions_not_open_requests(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['name' => 'Report Withdrawal Customer']);
        $approvedRequest = WithdrawalRequest::query()->create([
            'request_code' => 'RPT-WDR-APPROVED',
            'user_id' => $customer->id,
            'amount' => '3000.00',
            'request_date' => '2026-03-10 10:00:00',
            'status' => 'disetujui',
            'processed_by' => $admin->id,
            'processed_at' => '2026-03-10 10:30:00',
        ]);
        Withdrawal::query()->create([
            'transaction_code' => 'RPT-WDR-ACTUAL',
            'withdrawal_request_id' => $approvedRequest->id,
            'user_id' => $customer->id,
            'amount' => '3000.00',
            'transaction_date' => '2026-03-10 10:30:00',
            'processed_by' => $admin->id,
        ]);
        WithdrawalRequest::query()->create([
            'request_code' => 'RPT-WDR-PENDING',
            'user_id' => $customer->id,
            'amount' => '9000.00',
            'request_date' => '2026-03-10 11:00:00',
            'status' => 'menunggu',
        ]);

        $this->actingAs($admin)
            ->withHeader('X-Async-Component', 'true')
            ->get(route('admin.reports', [
                'kategori' => 'penarikan',
                'status' => 'berhasil',
            ]))
            ->assertOk()
            ->assertSee('RPT-WDR-ACTUAL')
            ->assertDontSee('RPT-WDR-PENDING')
            ->assertSee('Rp 3.000');
    }

    public function test_print_report_includes_only_filtered_transactions_and_report_metadata(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create();
        $wasteType = WasteType::factory()->create();
        $this->createDeposit($customer, $wasteType, ['transaction_code' => 'RPT-PRINT-INCLUDED']);
        $this->createDeposit($customer, $wasteType, ['transaction_code' => 'RPT-PRINT-EXCLUDED']);

        $this->actingAs($admin)
            ->get(route('admin.reports', [
                'kategori' => 'setoran',
                'search' => 'RPT-PRINT-INCLUDED',
                'format' => 'print',
            ]))
            ->assertOk()
            ->assertSee('RecycleHub')
            ->assertSee('Dibuat pada')
            ->assertSee('RPT-PRINT-INCLUDED')
            ->assertDontSee('RPT-PRINT-EXCLUDED');
    }

    public function test_report_shows_open_requests_without_counting_them_as_successful_or_duplicating_completed_deposits(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['name' => 'Report Request Customer']);
        $wasteType = WasteType::factory()->create(['name' => 'Report Request Waste']);
        $deposit = $this->createDeposit($customer, $wasteType, [
            'transaction_code' => 'RPT-COMPLETED-DEPOSIT',
            'transaction_date' => '2026-03-10',
            'weight' => '2.00',
            'total_amount' => '10000.00',
        ]);
        $this->createDepositRequest($customer, $wasteType, 'RPT-COMPLETED-REQUEST', 'selesai', $deposit);
        $this->createDepositRequest($customer, $wasteType, 'RPT-OPEN-REQUEST', 'menunggu_verifikasi');

        $this->actingAs($admin)
            ->withHeader('X-Async-Component', 'true')
            ->get(route('admin.reports', ['kategori' => 'setoran']))
            ->assertOk()
            ->assertSee('RPT-COMPLETED-DEPOSIT')
            ->assertDontSee('RPT-COMPLETED-REQUEST')
            ->assertSee('RPT-OPEN-REQUEST')
            ->assertSee('Rp 10.000')
            ->assertSee('Jumlah Transaksi Berhasil');
    }

    public function test_waste_management_category_only_contains_successful_actual_deposits(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create();
        $wasteType = WasteType::factory()->create();
        $this->createDeposit($customer, $wasteType, ['transaction_code' => 'RPT-WASTE-SUCCESS']);
        $this->createDeposit($customer, $wasteType, [
            'transaction_code' => 'RPT-WASTE-CANCELLED',
            'status' => 'dibatalkan',
        ]);
        $this->createDepositRequest($customer, $wasteType, 'RPT-WASTE-REQUEST', 'menunggu_verifikasi');

        $this->actingAs($admin)
            ->withHeader('X-Async-Component', 'true')
            ->get(route('admin.reports', ['kategori' => 'pengelolaan']))
            ->assertOk()
            ->assertSee('RPT-WASTE-SUCCESS')
            ->assertDontSee('RPT-WASTE-CANCELLED')
            ->assertDontSee('RPT-WASTE-REQUEST');
    }

    public function test_balance_mutation_category_uses_ledger_rows_and_matching_summary(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create();
        $wasteType = WasteType::factory()->create();
        $deposit = $this->createDeposit($customer, $wasteType, [
            'transaction_code' => 'RPT-LEDGER-DEPOSIT',
            'weight' => '2.50',
            'total_amount' => '12500.00',
        ]);
        BalanceTransaction::query()->create([
            'user_id' => $customer->id,
            'type' => 'deposit',
            'reference_id' => $deposit->id,
            'reference_type' => Deposit::class,
            'amount' => '12500.00',
            'balance_before' => '0.00',
            'balance_after' => '12500.00',
            'description' => 'Setoran laporan',
            'created_by' => $admin->id,
        ]);

        $this->actingAs($admin)
            ->withHeader('X-Async-Component', 'true')
            ->get(route('admin.reports', ['kategori' => 'mutasi']))
            ->assertOk()
            ->assertSee('RPT-LEDGER-DEPOSIT')
            ->assertSee('Rp 12.500')
            ->assertSee('2,50 kg');
    }

    public function test_report_pagination_keeps_filtered_rows_on_the_requested_page(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create();
        $wasteType = WasteType::factory()->create();

        for ($number = 1; $number <= 16; $number++) {
            $this->createDeposit($customer, $wasteType, [
                'transaction_code' => sprintf('RPT-PAGE-%02d', $number),
                'transaction_date' => sprintf('2026-03-%02d', $number),
            ]);
        }

        $this->actingAs($admin)
            ->withHeader('X-Async-Component', 'true')
            ->get(route('admin.reports', ['kategori' => 'setoran', 'page' => 2]))
            ->assertOk()
            ->assertSee('RPT-PAGE-01')
            ->assertDontSee('RPT-PAGE-02');
    }

    public function test_report_csv_export_uses_filters_and_sanitizes_spreadsheet_formulas(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['name' => '=HYPERLINK("https://example.test")']);
        $wasteType = WasteType::factory()->create();
        $this->createDeposit($customer, $wasteType, ['transaction_code' => 'RPT-EXPORT-INCLUDED']);
        $this->createDeposit($customer, $wasteType, ['transaction_code' => 'RPT-EXPORT-EXCLUDED']);

        $response = $this->actingAs($admin)
            ->get(route('admin.reports', [
                'kategori' => 'setoran',
                'search' => 'RPT-EXPORT-INCLUDED',
                'format' => 'excel',
            ]));

        $response->assertOk()
            ->assertDownload('recyclehub-laporan-setoran.csv');

        $content = $response->streamedContent();
        $this->assertStringContainsString('RecycleHub', $content);
        $this->assertStringContainsString('Periode', $content);
        $this->assertStringContainsString('RPT-EXPORT-INCLUDED', $content);
        $this->assertStringNotContainsString('RPT-EXPORT-EXCLUDED', $content);
        $this->assertStringContainsString('\'=HYPERLINK', $content);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createDeposit(User $customer, WasteType $wasteType, array $attributes = []): Deposit
    {
        return Deposit::query()->create(array_replace([
            'transaction_code' => 'RPT-DEFAULT',
            'user_id' => $customer->id,
            'waste_type_id' => $wasteType->id,
            'transaction_date' => '2026-03-10',
            'weight' => '1.00',
            'price_per_kg' => '5000.00',
            'total_amount' => '5000.00',
            'status' => 'berhasil',
        ], $attributes));
    }

    private function createDepositRequest(
        User $customer,
        WasteType $wasteType,
        string $code,
        string $status,
        ?Deposit $deposit = null,
    ): DepositRequest {
        return DepositRequest::query()->create([
            'request_code' => $code,
            'user_id' => $customer->id,
            'waste_type_id' => $wasteType->id,
            'estimated_weight' => '2.00',
            'price_per_kg' => '5000.00',
            'estimated_total' => '10000.00',
            'status' => $status,
            'request_date' => '2026-03-10 10:00:00',
            'deposit_id' => $deposit?->id,
        ]);
    }
}
