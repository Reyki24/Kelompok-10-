<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\WasteType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserProfileAccessTest extends TestCase
{
    use RefreshDatabase;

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

        $response = $this->actingAs($admin)->get(route('admin.users'));
        $response->assertOk();

        $html = $response->getContent();
        $tableEnd = strpos($html, '</table>');
        $editModal = strpos($html, 'id="editUser-'.$customer->id.'"');

        $this->assertNotFalse($tableEnd);
        $this->assertNotFalse($editModal);
        $this->assertGreaterThan($tableEnd, $editModal);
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

        $this->get(route('admin.users'))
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

        $response = $this->actingAs($admin)->get(route('admin.wastes'));
        $response->assertOk();

        $html = $response->getContent();
        $tableEnd = strpos($html, '</table>');
        $editModal = strpos($html, 'id="editWaste-'.$waste->id.'"');

        $this->assertNotFalse($tableEnd);
        $this->assertNotFalse($editModal);
        $this->assertGreaterThan($tableEnd, $editModal);
    }
}
