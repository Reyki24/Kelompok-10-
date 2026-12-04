<?php

namespace Tests\Feature;

use App\Models\DepositRequest;
use App\Models\User;
use App\Models\WasteType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NasabahDepositRequestTest extends TestCase
{
    use RefreshDatabase;

    public function test_nasabah_submission_uses_current_price_and_does_not_change_balance(): void
    {
        $customer = User::factory()->create(['balance' => '450.00']);
        $otherCustomer = User::factory()->create();
        $wasteType = WasteType::factory()->create(['price_per_kg' => '3000.00']);

        $response = $this->actingAs($customer)
            ->post(route('nasabah.deposit-requests.store'), [
                'waste_type_id' => $wasteType->id,
                'estimated_weight' => '2.50',
                'customer_note' => 'Botol sudah dibersihkan.',
                'user_id' => $otherCustomer->id,
                'price_per_kg' => '999999.00',
                'estimated_total' => '999999.00',
                'status' => 'selesai',
                'actual_weight' => '99.00',
            ]);

        $response->assertRedirect(route('nasabah.deposit-requests.index'));
        $this->assertDatabaseHas('deposit_requests', [
            'user_id' => $customer->id,
            'waste_type_id' => $wasteType->id,
            'estimated_weight' => '2.50',
            'price_per_kg' => '3000.00',
            'estimated_total' => '7500.00',
            'customer_note' => 'Botol sudah dibersihkan.',
            'status' => DepositRequest::STATUS_WAITING,
            'actual_weight' => null,
            'deposit_id' => null,
        ]);
        $this->assertDatabaseCount('deposits', 0);
        $this->assertDatabaseCount('balance_transactions', 0);
        $this->assertSame('450.00', $customer->refresh()->balance);
    }

    public function test_nasabah_submission_requires_a_valid_waste_type_and_weight(): void
    {
        $customer = User::factory()->create();

        $this->actingAs($customer)
            ->from(route('nasabah.deposit-requests.create'))
            ->post(route('nasabah.deposit-requests.store'), [
                'waste_type_id' => '',
                'estimated_weight' => '',
            ])
            ->assertRedirect(route('nasabah.deposit-requests.create'))
            ->assertSessionHasErrors(['waste_type_id', 'estimated_weight']);

        $this->assertDatabaseCount('deposit_requests', 0);
    }

    public function test_nasabah_submission_notifies_active_petugas_only(): void
    {
        $customer = User::factory()->create();
        $activePetugas = User::factory()->create(['role' => 'petugas', 'status' => 'aktif']);
        $inactivePetugas = User::factory()->create(['role' => 'petugas', 'status' => 'nonaktif']);
        $wasteType = WasteType::factory()->create();

        $this->actingAs($customer)
            ->post(route('nasabah.deposit-requests.store'), [
                'waste_type_id' => $wasteType->id,
                'estimated_weight' => '1.50',
            ])
            ->assertRedirect(route('nasabah.deposit-requests.index'));

        $depositRequest = DepositRequest::query()->firstOrFail();
        $this->assertSame(1, $activePetugas->notifications()->count());
        $this->assertSame(0, $inactivePetugas->notifications()->count());
        $this->assertSame(
            $depositRequest->id,
            $activePetugas->notifications()->firstOrFail()->data['deposit_request_id'],
        );
    }

    public function test_nasabah_cannot_view_another_customers_request(): void
    {
        $customer = User::factory()->create();
        $owner = User::factory()->create();
        $wasteType = WasteType::factory()->create();
        $depositRequest = $this->createRequest($owner, $wasteType);

        $this->actingAs($customer)
            ->get(route('nasabah.deposit-requests.show', $depositRequest))
            ->assertNotFound();
    }

    public function test_nasabah_dashboard_shows_only_their_own_recent_requests(): void
    {
        $customer = User::factory()->create();
        $otherCustomer = User::factory()->create();
        $wasteType = WasteType::factory()->create();
        $ownRequest = $this->createRequest($customer, $wasteType);
        $otherRequest = $this->createRequest($otherCustomer, $wasteType);

        $this->actingAs($customer)
            ->withHeader('X-Async-Component', 'true')
            ->get(route('nasabah.dashboard'))
            ->assertOk()
            ->assertSee('Riwayat Pengajuan')
            ->assertSee($ownRequest->request_code)
            ->assertDontSee($otherRequest->request_code);
    }

    public function test_nasabah_can_edit_a_revision_request_and_resubmits_it_for_review(): void
    {
        $customer = User::factory()->create();
        $wasteType = WasteType::factory()->create(['price_per_kg' => '3000.00']);
        $updatedWasteType = WasteType::factory()->create(['price_per_kg' => '4200.00']);
        $depositRequest = $this->createRequest($customer, $wasteType, [
            'status' => DepositRequest::STATUS_REVISION,
            'admin_note' => 'Mohon perjelas berat sampah.',
        ]);

        $this->actingAs($customer)
            ->put(route('nasabah.deposit-requests.update', $depositRequest), [
                'waste_type_id' => $updatedWasteType->id,
                'estimated_weight' => '1.75',
                'customer_note' => 'Berat sudah ditimbang ulang.',
                'status' => DepositRequest::STATUS_COMPLETED,
                'price_per_kg' => '1.00',
            ])
            ->assertRedirect(route('nasabah.deposit-requests.show', $depositRequest));

        $this->assertDatabaseHas('deposit_requests', [
            'id' => $depositRequest->id,
            'waste_type_id' => $updatedWasteType->id,
            'estimated_weight' => '1.75',
            'price_per_kg' => '4200.00',
            'estimated_total' => '7350.00',
            'customer_note' => 'Berat sudah ditimbang ulang.',
            'admin_note' => 'Mohon perjelas berat sampah.',
            'status' => DepositRequest::STATUS_WAITING,
            'verified_by' => null,
            'verified_at' => null,
        ]);
    }

    public function test_nasabah_cannot_edit_a_request_that_is_not_waiting_for_revision(): void
    {
        $customer = User::factory()->create();
        $wasteType = WasteType::factory()->create();
        $depositRequest = $this->createRequest($customer, $wasteType);

        $this->actingAs($customer)
            ->put(route('nasabah.deposit-requests.update', $depositRequest), [
                'waste_type_id' => $wasteType->id,
                'estimated_weight' => '2.00',
            ])
            ->assertForbidden();

        $this->assertDatabaseHas('deposit_requests', [
            'id' => $depositRequest->id,
            'status' => DepositRequest::STATUS_WAITING,
        ]);
    }

    private function createRequest(User $customer, WasteType $wasteType, array $attributes = []): DepositRequest
    {
        return DepositRequest::factory()
            ->for($customer, 'user')
            ->for($wasteType, 'wasteType')
            ->create($attributes);
    }
}
