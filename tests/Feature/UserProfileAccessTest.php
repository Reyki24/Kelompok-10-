<?php

namespace Tests\Feature;

use App\Models\BalanceTransaction;
use App\Models\Deposit;
use App\Models\DepositRequest;
use App\Models\User;
use App\Models\WasteType;
use App\Models\WithdrawalRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserProfileAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_customer_accounts(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->from(route('admin.users'))
            ->actingAs($admin)
            ->post(route('admin.users.store'), [
                'name' => 'Nasabah Baru',
                'username' => 'nasabah-baru',
                'email' => 'nasabah-baru@example.test',
                'phone' => '081234567890',
                'password' => 'password-aman',
                'status' => 'aktif',
            ])
            ->assertRedirect(route('admin.users'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('users', [
            'name' => 'Nasabah Baru',
            'username' => 'nasabah-baru',
            'email' => 'nasabah-baru@example.test',
            'role' => 'nasabah',
            'status' => 'aktif',
            'balance' => '0.00',
        ]);
    }

    public function test_admin_can_update_customer_data_without_changing_role_or_balance(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create([
            'name' => 'Nama Lama',
            'username' => 'nasabah-lama',
            'balance' => 18000,
        ]);

        $this->from(route('admin.users'))
            ->actingAs($admin)
            ->put(route('admin.users.update', $customer), [
                'name' => 'Nama Baru',
                'username' => $customer->username,
                'email' => $customer->email,
                'phone' => '081234567890',
                'status' => 'nonaktif',
                'role' => 'admin',
                'balance' => 999999,
            ])
            ->assertRedirect(route('admin.users'))
            ->assertSessionHas('success');

        $customer->refresh();

        $this->assertSame('Nama Baru', $customer->name);
        $this->assertSame('nonaktif', $customer->status);
        $this->assertSame('nasabah', $customer->role);
        $this->assertSame('18000.00', $customer->balance);
    }

    public function test_admin_cannot_update_or_delete_another_admin_account(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $otherAdmin = User::factory()->create(['role' => 'admin']);

        $this->from(route('admin.users'))
            ->actingAs($admin)
            ->put(route('admin.users.update', $otherAdmin), [
                'name' => 'Tidak boleh berubah',
                'username' => $otherAdmin->username,
                'email' => $otherAdmin->email,
                'phone' => '081234567890',
                'status' => 'nonaktif',
            ])
            ->assertNotFound();

        $this->from(route('admin.users'))
            ->actingAs($admin)
            ->delete(route('admin.users.delete', $otherAdmin))
            ->assertNotFound();

        $this->assertSame('admin', $otherAdmin->fresh()->role);
        $this->assertFalse($otherAdmin->fresh()->trashed());
    }

    public function test_nasabah_can_update_own_profile_without_changing_role_or_balance(): void
    {
        $customer = User::factory()->create([
            'username' => 'profil-lama',
            'balance' => 25000,
        ]);

        $this->from(route('nasabah.profile'))
            ->actingAs($customer)
            ->put(route('nasabah.profile.update'), [
                'name' => 'Profil Diperbarui',
                'username' => $customer->username,
                'email' => $customer->email,
                'phone' => '081234567890',
                'role' => 'admin',
                'balance' => 1,
            ])
            ->assertRedirect(route('nasabah.profile'))
            ->assertSessionHas('success');

        $customer->refresh();

        $this->assertSame('Profil Diperbarui', $customer->name);
        $this->assertSame('nasabah', $customer->role);
        $this->assertSame('25000.00', $customer->balance);
    }

    public function test_nasabah_cannot_update_customer_records_through_admin_routes(): void
    {
        $customer = User::factory()->create();
        $anotherCustomer = User::factory()->create();

        $this->actingAs($customer)
            ->put(route('admin.users.update', $anotherCustomer), [
                'name' => 'Tidak boleh berubah',
                'username' => $anotherCustomer->username,
                'email' => $anotherCustomer->email,
                'phone' => '081234567890',
                'status' => 'aktif',
            ])
            ->assertForbidden();

        $this->assertSame($anotherCustomer->name, $anotherCustomer->fresh()->name);
    }

    public function test_customer_edit_modal_is_rendered_outside_the_table(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create();

        $response = $this->actingAs($admin)
            ->withHeader('X-Async-Component', 'true')
            ->get(route('admin.users'));
        $response->assertOk();

        $html = $response->getContent();
        $tableEnd = strpos($html, '</table>');
        $editModal = strpos($html, 'id="editUser-'.$customer->id.'"');

        $this->assertNotFalse($tableEnd);
        $this->assertNotFalse($editModal);
        $this->assertGreaterThan($tableEnd, $editModal);
    }

    public function test_admin_soft_deletes_customer_without_removing_financial_history(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['name' => 'Customer With History', 'balance' => '24500.00']);
        $wasteType = WasteType::factory()->create();
        $deposit = Deposit::query()->create([
            'transaction_code' => 'DEP-HISTORY-001',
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
            'request_code' => 'WDR-HISTORY-001',
            'user_id' => $customer->id,
            'amount' => '3000.00',
            'request_date' => now(),
            'status' => 'menunggu',
        ]);
        $balanceTransaction = BalanceTransaction::query()->create([
            'user_id' => $customer->id,
            'type' => 'deposit',
            'reference_id' => $deposit->id,
            'reference_type' => Deposit::class,
            'amount' => '10000.00',
            'balance_before' => '14500.00',
            'balance_after' => '24500.00',
            'description' => 'Riwayat setoran nasabah.',
            'created_by' => $admin->id,
        ]);

        $this->actingAs($admin)
            ->withHeader('X-Async-Component', 'true')
            ->get(route('admin.users'))
            ->assertOk()
            ->assertSee('data-confirm-message="Hapus nasabah Customer With History?"', false);

        $this->from(route('admin.users'))
            ->actingAs($admin)
            ->delete(route('admin.users.delete', $customer))
            ->assertRedirect(route('admin.users'))
            ->assertSessionHas('success');

        $this->assertSoftDeleted('users', ['id' => $customer->id]);
        $this->assertDatabaseHas('deposits', ['id' => $deposit->id, 'user_id' => $customer->id]);
        $this->assertDatabaseHas('deposit_requests', ['id' => $depositRequest->id, 'user_id' => $customer->id]);
        $this->assertDatabaseHas('withdrawal_requests', ['id' => $withdrawalRequest->id, 'user_id' => $customer->id]);
        $this->assertDatabaseHas('balance_transactions', ['id' => $balanceTransaction->id, 'user_id' => $customer->id]);
        $this->assertSame('24500.00', $customer->fresh()->balance);

        $this->withHeader('X-Async-Component', 'true')
            ->get(route('admin.users'))
            ->assertOk()
            ->assertDontSee($customer->name)
            ->assertDontSee('Dihapus')
            ->assertDontSee('Tidak dapat diedit')
            ->assertViewHas('users', fn ($users): bool => $users->total() === 0);
    }

    public function test_invalid_customer_edit_keeps_the_selected_record_and_submitted_values(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['username' => 'nasabah-edit']);
        $anotherCustomer = User::factory()->create(['email' => 'existing@example.test']);

        $this->from(route('admin.users'))
            ->actingAs($admin)
            ->put(route('admin.users.update', $customer), [
                '_edit_user_id' => $customer->id,
                'name' => 'Nama Baru',
                'username' => 'nasabah-edit',
                'email' => $anotherCustomer->email,
                'phone' => '081234567890',
                'status' => 'aktif',
            ])
            ->assertRedirect(route('admin.users'))
            ->assertSessionHasErrors('email')
            ->assertSessionHas('_old_input._edit_user_id', $customer->id);

        $this->withHeader('X-Async-Component', 'true')
            ->get(route('admin.users'))
            ->assertOk()
            ->assertSee('id="editUser-'.$customer->id.'"', false)
            ->assertSee('value="'.$anotherCustomer->email.'"', false);
    }

    public function test_waste_edit_modal_is_rendered_outside_the_table(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $waste = WasteType::create([
            'name' => 'Kertas',
            'price_per_kg' => 2500,
            'status' => 'aktif',
        ]);

        $response = $this->actingAs($admin)
            ->withHeader('X-Async-Component', 'true')
            ->get(route('admin.wastes'));
        $response->assertOk();

        $html = $response->getContent();
        $tableEnd = strpos($html, '</table>');
        $editModal = strpos($html, 'id="editWaste-'.$waste->id.'"');

        $this->assertNotFalse($tableEnd);
        $this->assertNotFalse($editModal);
        $this->assertGreaterThan($tableEnd, $editModal);
    }
}
