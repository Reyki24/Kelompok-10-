<?php

namespace Tests\Feature;

use App\Models\DepositRequest;
use App\Models\DepositRequestInspection;
use App\Models\User;
use App\Models\WasteType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PetugasDepositRequestTest extends TestCase
{
    use RefreshDatabase;

    public function test_petugas_login_redirects_to_their_dashboard(): void
    {
        $petugas = User::factory()->create([
            'role' => 'petugas',
            'username' => 'petugas01',
            'password' => 'password',
        ]);

        $this->post('/login', [
            'login' => 'petugas01',
            'password' => 'password',
        ])->assertRedirect(route('petugas.dashboard'));

        $this->assertAuthenticatedAs($petugas);
        $this->withHeader('X-Async-Component', 'true')
            ->get(route('petugas.dashboard'))
            ->assertOk();
    }

    public function test_petugas_login_does_not_redirect_to_an_admin_intended_url(): void
    {
        $petugas = User::factory()->create([
            'role' => 'petugas',
            'username' => 'petugas02',
            'password' => 'password',
        ]);

        $this->get(route('admin.dashboard'))
            ->assertRedirect(route('login'));

        $this->post('/login', [
            'login' => 'petugas02',
            'password' => 'password',
        ])->assertRedirect(route('petugas.dashboard'));

        $this->assertAuthenticatedAs($petugas);
    }

    public function test_admin_and_nasabah_cannot_open_the_petugas_dashboard(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['role' => 'nasabah']);

        $this->actingAs($admin)
            ->get(route('petugas.dashboard'))
            ->assertForbidden();

        $this->actingAs($customer)
            ->get(route('petugas.dashboard'))
            ->assertForbidden();
    }

    public function test_petugas_inspection_is_sent_to_admin_without_crediting_customer_balance(): void
    {
        $customer = User::factory()->create(['balance' => '450.00']);
        $admin = User::factory()->create(['role' => 'admin']);
        $petugas = User::factory()->create(['role' => 'petugas']);
        $wasteType = WasteType::factory()->create(['price_per_kg' => '3500.00']);
        $depositRequest = $this->createRequest($customer, $wasteType);

        $this->actingAs($petugas)
            ->post(route('petugas.inspections.start', $depositRequest))
            ->assertRedirect(route('petugas.inspections.show', $depositRequest));

        $this->post(route('petugas.inspections.submit', $depositRequest), [
            'actual_waste_type_id' => $wasteType->id,
            'actual_weight' => '2.25',
            'inspection_note' => 'Berat aktual sudah diperiksa.',
        ])->assertRedirect(route('petugas.requests.index'));

        $this->assertDatabaseHas('deposit_requests', [
            'id' => $depositRequest->id,
            'status' => DepositRequest::STATUS_PENDING_ADMIN,
            'inspected_by' => $petugas->id,
            'actual_waste_type_id' => $wasteType->id,
            'actual_weight' => '2.25',
            'actual_price_per_kg' => '3500.00',
            'actual_total' => '7875.00',
            'inspection_note' => 'Berat aktual sudah diperiksa.',
        ]);
        $this->assertDatabaseHas('deposit_request_inspections', [
            'deposit_request_id' => $depositRequest->id,
            'inspected_by' => $petugas->id,
            'status' => DepositRequestInspection::STATUS_PENDING_ADMIN,
        ]);
        $this->assertDatabaseCount('deposits', 0);
        $this->assertDatabaseCount('balance_transactions', 0);
        $this->assertSame('450.00', $customer->refresh()->balance);
        $this->assertSame(
            'Hasil pemeriksaan menunggu verifikasi',
            $admin->notifications()->firstOrFail()->data['title'],
        );
    }

    public function test_only_the_petugas_who_claimed_a_request_can_submit_its_inspection(): void
    {
        $customer = User::factory()->create();
        $firstPetugas = User::factory()->create(['role' => 'petugas']);
        $otherPetugas = User::factory()->create(['role' => 'petugas']);
        $wasteType = WasteType::factory()->create();
        $depositRequest = $this->createRequest($customer, $wasteType);

        $this->actingAs($firstPetugas)
            ->post(route('petugas.inspections.start', $depositRequest))
            ->assertRedirect(route('petugas.inspections.show', $depositRequest));

        $this->actingAs($otherPetugas)
            ->get(route('petugas.inspections.show', $depositRequest))
            ->assertNotFound();

        $this->post(route('petugas.inspections.submit', $depositRequest), [
            'actual_waste_type_id' => $wasteType->id,
            'actual_weight' => '2.00',
        ])->assertForbidden();

        $this->assertDatabaseCount('deposit_request_inspections', 0);
        $this->assertDatabaseHas('deposit_requests', [
            'id' => $depositRequest->id,
            'status' => DepositRequest::STATUS_INSPECTING,
            'inspected_by' => $firstPetugas->id,
        ]);
    }

    public function test_petugas_history_is_scoped_to_the_inspector(): void
    {
        $customer = User::factory()->create();
        $petugas = User::factory()->create(['role' => 'petugas']);
        $otherPetugas = User::factory()->create(['role' => 'petugas']);
        $wasteType = WasteType::factory()->create();
        $depositRequest = $this->createRequest($customer, $wasteType);

        $this->submitInspection($petugas, $depositRequest, $wasteType);
        $inspection = DepositRequestInspection::query()->firstOrFail();

        $this->actingAs($petugas)
            ->withHeader('X-Async-Component', 'true')
            ->get(route('petugas.history.index'))
            ->assertOk()
            ->assertSee($depositRequest->request_code);

        $this->actingAs($otherPetugas)
            ->get(route('petugas.history.show', $inspection))
            ->assertNotFound();

        $this->actingAs($otherPetugas)
            ->withHeader('X-Async-Component', 'true')
            ->get(route('petugas.history.index'))
            ->assertOk()
            ->assertDontSee($depositRequest->request_code);
    }

    public function test_petugas_cannot_use_admin_approval_action(): void
    {
        $customer = User::factory()->create();
        $petugas = User::factory()->create(['role' => 'petugas']);
        $wasteType = WasteType::factory()->create();
        $depositRequest = $this->createRequest($customer, $wasteType);

        $this->submitInspection($petugas, $depositRequest, $wasteType);

        $this->actingAs($petugas)
            ->post(route('admin.deposit-requests.approve', $depositRequest))
            ->assertForbidden();

        $this->assertDatabaseCount('deposits', 0);
        $this->assertSame('0.00', $customer->refresh()->balance);
    }

    public function test_admin_can_create_and_update_petugas_accounts(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->post(route('admin.petugas.store'), [
                'name' => 'Petugas Baru',
                'username' => 'petugas_baru',
                'email' => 'petugas.baru@example.test',
                'phone' => '08123456789',
                'password' => 'password123',
                'status' => 'aktif',
            ])
            ->assertRedirect(route('admin.petugas'));

        $petugas = User::query()->where('username', 'petugas_baru')->firstOrFail();
        $this->assertSame('petugas', $petugas->role);

        $this->put(route('admin.petugas.update', $petugas), [
            'name' => 'Petugas Nonaktif',
            'username' => 'petugas_baru',
            'email' => 'petugas.baru@example.test',
            'phone' => '08123456789',
            'password' => '',
            'status' => 'nonaktif',
            'role' => 'admin',
        ])->assertRedirect(route('admin.petugas'));

        $this->assertDatabaseHas('users', [
            'id' => $petugas->id,
            'role' => 'petugas',
            'status' => 'nonaktif',
            'name' => 'Petugas Nonaktif',
        ]);
    }

    public function test_admin_cannot_archive_a_petugas_with_an_active_inspection(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $petugas = User::factory()->create(['role' => 'petugas']);
        $customer = User::factory()->create();
        $depositRequest = $this->createRequest($customer, WasteType::factory()->create());

        $this->actingAs($petugas)
            ->post(route('petugas.inspections.start', $depositRequest))
            ->assertRedirect(route('petugas.inspections.show', $depositRequest));

        $this->from(route('admin.petugas'))
            ->actingAs($admin)
            ->delete(route('admin.petugas.delete', $petugas))
            ->assertRedirect(route('admin.petugas'))
            ->assertSessionHasErrors('error');

        $this->assertFalse($petugas->fresh()->trashed());
    }

    public function test_archiving_a_petugas_keeps_their_inspection_history(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $petugas = User::factory()->create(['role' => 'petugas', 'name' => 'Petugas Arsip']);
        $customer = User::factory()->create();
        $wasteType = WasteType::factory()->create();
        $depositRequest = $this->createRequest($customer, $wasteType);

        $this->submitInspection($petugas, $depositRequest, $wasteType);
        $inspection = DepositRequestInspection::query()->firstOrFail();

        $this->actingAs($admin)
            ->delete(route('admin.petugas.delete', $petugas))
            ->assertRedirect(route('admin.petugas'));

        $this->assertSoftDeleted('users', ['id' => $petugas->id]);
        $this->assertModelExists($inspection->fresh());
        $this->assertSame('Petugas Arsip', $inspection->fresh()->inspector->name);
    }

    private function createRequest(User $customer, WasteType $wasteType): DepositRequest
    {
        return DepositRequest::factory()
            ->for($customer, 'user')
            ->for($wasteType, 'wasteType')
            ->create();
    }

    private function submitInspection(User $petugas, DepositRequest $depositRequest, WasteType $wasteType): void
    {
        $this->actingAs($petugas)
            ->post(route('petugas.inspections.start', $depositRequest))
            ->assertRedirect(route('petugas.inspections.show', $depositRequest));

        $this->post(route('petugas.inspections.submit', $depositRequest), [
            'actual_waste_type_id' => $wasteType->id,
            'actual_weight' => '2.00',
            'inspection_note' => 'Pemeriksaan telah selesai.',
        ])->assertRedirect(route('petugas.requests.index'));
    }
}
