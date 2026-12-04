<?php

namespace Tests\Feature;

use App\Models\Deposit;
use App\Models\DepositRequest;
use App\Models\DepositRequestInspection;
use App\Models\User;
use App\Models\WasteType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDepositRequestTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_filter_requests_by_customer_code_date_and_status(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $siti = User::factory()->create(['name' => 'Siti Rahma']);
        $budi = User::factory()->create(['name' => 'Budi Santoso']);
        $wasteType = WasteType::factory()->create();

        $matchingRequest = $this->createRequest($siti, $wasteType, [
            'request_code' => 'REQ-SITI-MATCH',
            'request_date' => '2026-12-01 09:00:00',
        ]);
        $this->createRequest($siti, $wasteType, [
            'request_code' => 'REQ-SITI-OTHER-DATE',
            'request_date' => '2026-12-02 09:00:00',
        ]);
        $this->createRequest($siti, $wasteType, [
            'request_code' => 'REQ-SITI-OTHER-STATUS',
            'request_date' => '2026-12-01 10:00:00',
            'status' => DepositRequest::STATUS_REVISION,
        ]);
        $this->createRequest($budi, $wasteType, [
            'request_code' => 'REQ-BUDI-OTHER-CUSTOMER',
            'request_date' => '2026-12-01 11:00:00',
        ]);

        $response = $this->actingAs($admin)
            ->withHeader('X-Async-Component', 'true')
            ->get(route('admin.deposit-requests.index', [
                'search' => 'Siti',
                'date' => '2026-12-01',
                'status' => DepositRequest::STATUS_WAITING,
            ]));

        $response->assertOk()
            ->assertSee($matchingRequest->request_code)
            ->assertDontSee('REQ-SITI-OTHER-DATE')
            ->assertDontSee('REQ-SITI-OTHER-STATUS')
            ->assertDontSee('REQ-BUDI-OTHER-CUSTOMER');

        $this->actingAs($admin)
            ->withHeader('X-Async-Component', 'true')
            ->get(route('admin.deposit-requests.index', ['search' => 'REQ-SITI-MATCH']))
            ->assertOk()
            ->assertSee('REQ-SITI-MATCH');
    }

    public function test_admin_approval_creates_one_official_deposit_and_credits_balance_once(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['balance' => '450.00']);
        $wasteType = WasteType::factory()->create([
            'name' => 'Botol Plastik',
            'price_per_kg' => '3500.00',
        ]);
        $depositRequest = $this->createRequest($customer, $wasteType);
        $petugas = User::factory()->create(['role' => 'petugas']);
        $this->submitInspection($petugas, $depositRequest, $wasteType, '2.25');

        $response = $this->actingAs($admin)
            ->post(route('admin.deposit-requests.approve', $depositRequest), [
                'admin_note' => 'Berat dan harga sudah diverifikasi.',
            ]);

        $response->assertRedirect(route('admin.deposit-requests.show', $depositRequest));
        $depositRequest->refresh();
        $customer->refresh();

        $this->assertSame(DepositRequest::STATUS_COMPLETED, $depositRequest->status);
        $this->assertSame('2.25', $depositRequest->actual_weight);
        $this->assertSame('3500.00', $depositRequest->actual_price_per_kg);
        $this->assertSame('7875.00', $depositRequest->actual_total);
        $this->assertSame('Berat dan harga sudah diverifikasi.', $depositRequest->admin_note);
        $this->assertSame($petugas->id, $depositRequest->inspected_by);
        $this->assertSame($wasteType->id, $depositRequest->actual_waste_type_id);
        $this->assertSame($admin->id, $depositRequest->verified_by);
        $this->assertNotNull($depositRequest->verified_at);
        $this->assertNotNull($depositRequest->deposit_id);
        $this->assertSame('8325.00', $customer->balance);
        $this->assertDatabaseCount('deposits', 1);
        $this->assertDatabaseHas('deposits', [
            'id' => $depositRequest->deposit_id,
            'user_id' => $customer->id,
            'waste_type_id' => $wasteType->id,
            'weight' => '2.25',
            'price_per_kg' => '3500.00',
            'total_amount' => '7875.00',
            'processed_by' => $admin->id,
            'status' => 'berhasil',
        ]);
        $this->assertDatabaseHas('balance_transactions', [
            'user_id' => $customer->id,
            'type' => 'deposit',
            'reference_id' => $depositRequest->deposit_id,
            'reference_type' => Deposit::class,
            'amount' => '7875.00',
            'created_by' => $admin->id,
        ]);
        $this->assertDatabaseHas('deposit_request_inspections', [
            'deposit_request_id' => $depositRequest->id,
            'inspected_by' => $petugas->id,
            'actual_waste_type_id' => $wasteType->id,
            'actual_weight' => '2.25',
            'actual_price_per_kg' => '3500.00',
            'actual_total' => '7875.00',
            'status' => DepositRequestInspection::STATUS_APPROVED,
            'verified_by' => $admin->id,
        ]);
        $this->assertSame(
            'Setoran disetujui',
            $customer->notifications()->firstOrFail()->data['title'],
        );
        $this->assertSame(
            'Hasil pemeriksaan disetujui',
            $petugas->notifications()->firstOrFail()->data['title'],
        );

        $this->from(route('admin.deposit-requests.show', $depositRequest))
            ->post(route('admin.deposit-requests.approve', $depositRequest), [])
            ->assertRedirect(route('admin.deposit-requests.show', $depositRequest))
            ->assertSessionHasErrors('status');

        $this->assertDatabaseCount('deposits', 1);
        $this->assertDatabaseCount('balance_transactions', 1);
        $this->assertSame('8325.00', $customer->refresh()->balance);
    }

    public function test_admin_rejection_requires_a_reason_and_does_not_change_balance(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['balance' => '450.00']);
        $wasteType = WasteType::factory()->create();
        $depositRequest = $this->createRequest($customer, $wasteType);

        $this->actingAs($admin)
            ->from(route('admin.deposit-requests.show', $depositRequest))
            ->post(route('admin.deposit-requests.reject', $depositRequest), [])
            ->assertRedirect(route('admin.deposit-requests.show', $depositRequest))
            ->assertSessionHasErrors('rejection_reason');

        $this->submitInspection(User::factory()->create(['role' => 'petugas']), $depositRequest, $wasteType, '2.00');
        $this->actingAs($admin)
            ->post(route('admin.deposit-requests.reject', $depositRequest), [
                'rejection_reason' => 'Jenis sampah tidak sesuai.',
            ])->assertRedirect(route('admin.deposit-requests.show', $depositRequest));

        $this->assertDatabaseHas('deposit_requests', [
            'id' => $depositRequest->id,
            'status' => DepositRequest::STATUS_REJECTED,
            'admin_note' => 'Jenis sampah tidak sesuai.',
            'rejection_reason' => 'Jenis sampah tidak sesuai.',
            'verified_by' => $admin->id,
        ]);
        $this->assertDatabaseCount('deposits', 0);
        $this->assertDatabaseCount('balance_transactions', 0);
        $this->assertSame('450.00', $customer->refresh()->balance);
    }

    public function test_admin_can_request_revision_with_a_required_note_without_creating_a_deposit(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['balance' => '450.00']);
        $wasteType = WasteType::factory()->create();
        $depositRequest = $this->createRequest($customer, $wasteType);

        $this->actingAs($admin)
            ->from(route('admin.deposit-requests.show', $depositRequest))
            ->post(route('admin.deposit-requests.revision', $depositRequest), [])
            ->assertRedirect(route('admin.deposit-requests.show', $depositRequest))
            ->assertSessionHasErrors('admin_note');

        $this->submitInspection(User::factory()->create(['role' => 'petugas']), $depositRequest, $wasteType, '1.50');
        $this->actingAs($admin)
            ->post(route('admin.deposit-requests.revision', $depositRequest), [
                'admin_note' => 'Mohon timbang ulang sebelum diproses.',
            ])->assertRedirect(route('admin.deposit-requests.show', $depositRequest));

        $this->assertDatabaseHas('deposit_requests', [
            'id' => $depositRequest->id,
            'status' => DepositRequest::STATUS_REVISION,
            'admin_note' => 'Mohon timbang ulang sebelum diproses.',
            'verified_by' => $admin->id,
        ]);
        $this->assertDatabaseHas('deposit_request_inspections', [
            'deposit_request_id' => $depositRequest->id,
            'status' => DepositRequestInspection::STATUS_REVISION,
            'verified_by' => $admin->id,
            'admin_note' => 'Mohon timbang ulang sebelum diproses.',
        ]);
        $this->assertDatabaseCount('deposits', 0);
        $this->assertDatabaseCount('balance_transactions', 0);
        $this->assertSame('450.00', $customer->refresh()->balance);
    }

    public function test_non_admin_cannot_access_verification_actions(): void
    {
        $customer = User::factory()->create(['role' => 'nasabah']);
        $depositRequest = $this->createRequest($customer, WasteType::factory()->create());

        $this->actingAs($customer)
            ->get(route('admin.deposit-requests.index'))
            ->assertForbidden();

        $this->post(route('admin.deposit-requests.approve', $depositRequest), [
            'actual_weight' => '2.00',
            'actual_price_per_kg' => '3000.00',
        ])->assertForbidden();

        $this->assertDatabaseCount('deposits', 0);
        $this->assertSame('0.00', $customer->refresh()->balance);
    }

    public function test_admin_cannot_approve_a_request_without_a_pending_inspection(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['balance' => '450.00']);
        $depositRequest = $this->createRequest($customer, WasteType::factory()->create());

        $this->actingAs($admin)
            ->from(route('admin.deposit-requests.show', $depositRequest))
            ->post(route('admin.deposit-requests.approve', $depositRequest))
            ->assertRedirect(route('admin.deposit-requests.show', $depositRequest))
            ->assertSessionHasErrors('status');

        $this->assertDatabaseCount('deposits', 0);
        $this->assertDatabaseCount('balance_transactions', 0);
        $this->assertSame('450.00', $customer->refresh()->balance);
    }

    public function test_admin_detail_escapes_customer_notes(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create();
        $depositRequest = $this->createRequest($customer, WasteType::factory()->create(), [
            'customer_note' => '<script>alert(1)</script>',
        ]);

        $this->actingAs($admin)
            ->withHeader('X-Async-Component', 'true')
            ->get(route('admin.deposit-requests.show', $depositRequest))
            ->assertOk()
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    private function createRequest(User $customer, WasteType $wasteType, array $attributes = []): DepositRequest
    {
        return DepositRequest::factory()
            ->for($customer, 'user')
            ->for($wasteType, 'wasteType')
            ->create($attributes);
    }

    private function submitInspection(
        User $petugas,
        DepositRequest $depositRequest,
        WasteType $wasteType,
        string $actualWeight,
    ): void {
        $this->actingAs($petugas)
            ->post(route('petugas.inspections.start', $depositRequest))
            ->assertRedirect(route('petugas.inspections.show', $depositRequest));

        $this->post(route('petugas.inspections.submit', $depositRequest), [
            'actual_waste_type_id' => $wasteType->id,
            'actual_weight' => $actualWeight,
            'inspection_note' => 'Hasil pemeriksaan fisik.',
        ])->assertRedirect(route('petugas.requests.index'));
    }
}
