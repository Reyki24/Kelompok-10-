<?php

namespace Tests\Feature;

use App\Models\DepositRequest;
use App\Models\User;
use App\Models\WasteType;
use App\Models\WithdrawalRequest;
use App\Notifications\DepositRequestStatusNotification;
use App\Notifications\WithdrawalRequestStatusNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_users_only_see_and_open_their_own_notifications(): void
    {
        $customer = User::factory()->create(['role' => 'nasabah']);
        $otherCustomer = User::factory()->create(['role' => 'nasabah']);
        $depositRequest = DepositRequest::factory()
            ->for($customer, 'user')
            ->for(WasteType::factory(), 'wasteType')
            ->create();

        $customer->notify(new DepositRequestStatusNotification(
            'Setoran disetujui',
            'Status pengajuan diperbarui.',
            $depositRequest->id,
        ));
        $notification = $customer->notifications()->firstOrFail();

        $this->actingAs($customer)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Setoran disetujui')
            ->assertSee('Status pengajuan diperbarui.');

        $this->actingAs($otherCustomer)
            ->post(route('notifications.open', $notification->id))
            ->assertNotFound();

        $this->actingAs($customer)
            ->post(route('notifications.open', $notification->id))
            ->assertRedirect(route('nasabah.deposit-requests.show', $depositRequest));

        $this->assertNotNull($notification->fresh()->read_at);
    }

    public function test_inactive_accounts_cannot_access_notifications(): void
    {
        $user = User::factory()->create(['role' => 'nasabah', 'status' => 'nonaktif']);

        $this->actingAs($user)
            ->get(route('notifications.index'))
            ->assertForbidden();
    }

    public function test_withdrawal_notifications_open_the_correct_role_page(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['role' => 'nasabah']);
        $withdrawalRequest = WithdrawalRequest::query()->create([
            'request_code' => 'WDR-ACCESS-0001',
            'user_id' => $customer->id,
            'amount' => '200.00',
            'request_date' => now(),
            'status' => 'menunggu',
        ]);

        $admin->notify(new WithdrawalRequestStatusNotification(
            'Pengajuan penarikan baru',
            'Pengajuan penarikan menunggu persetujuan.',
            $withdrawalRequest->id,
        ));
        $customer->notify(new WithdrawalRequestStatusNotification(
            'Penarikan disetujui',
            'Pengajuan penarikan telah diproses.',
            $withdrawalRequest->id,
        ));

        $this->actingAs($admin)
            ->post(route('notifications.open', $admin->notifications()->firstOrFail()->id))
            ->assertRedirect(route('admin.withdrawals'));

        $this->actingAs($customer)
            ->post(route('notifications.open', $customer->notifications()->firstOrFail()->id))
            ->assertRedirect(route('nasabah.withdrawal'));
    }
}
