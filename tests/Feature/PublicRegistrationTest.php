<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PublicRegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_and_registration_share_the_existing_branding_and_registration_steps(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Kelola Sampah,')
            ->assertSee('Ciptakan Nilai')
            ->assertSee(route('register'));

        $this->get(route('register'))
            ->assertOk()
            ->assertSee('Kelola Sampah,')
            ->assertSee('Pilih jenis akun')
            ->assertSee('Lengkapi data')
            ->assertSee('Petugas', false)
            ->assertSee('data-registration-steps', false)
            ->assertDontSee('value="admin"', false);
    }

    public function test_nasabah_registration_creates_an_active_nasabah_and_ignores_role_spoofing(): void
    {
        $response = $this->post(route('register'), [
            'account_type' => 'nasabah',
            'name' => 'Dina Nasabah',
            'username' => 'dina-nasabah',
            'email' => 'dina@example.test',
            'phone' => '081234567890',
            'address' => 'Jl. Melati No. 10',
            'password' => 'RecycleHub123!',
            'password_confirmation' => 'RecycleHub123!',
            'role' => 'admin',
            'status' => 'nonaktif',
        ]);

        $user = User::where('email', 'dina@example.test')->firstOrFail();

        $response->assertRedirect(route('nasabah.dashboard'))
            ->assertSessionHas('success');

        $this->assertAuthenticatedAs($user);
        $this->assertSame('nasabah', $user->role);
        $this->assertSame(User::STATUS_ACTIVE, $user->status);
        $this->assertSame('Jl. Melati No. 10', $user->address);
        $this->assertTrue(Hash::check('RecycleHub123!', $user->password));
    }

    public function test_public_registration_rejects_admin_account_type(): void
    {
        $this->from(route('register'))
            ->post(route('register'), [
                'account_type' => 'admin',
                'name' => 'Unauthorized Admin',
                'username' => 'unauthorized-admin',
                'email' => 'unauthorized@example.test',
                'phone' => '081234567890',
                'address' => 'Jl. Melati No. 10',
                'password' => 'RecycleHub123!',
                'password_confirmation' => 'RecycleHub123!',
            ])
            ->assertRedirect(route('register'))
            ->assertSessionHasErrors('account_type');

        $this->assertDatabaseMissing('users', ['email' => 'unauthorized@example.test']);
    }

    public function test_petugas_registration_stays_pending_and_cannot_login_until_admin_approval(): void
    {
        $this->post(route('register'), [
            'account_type' => 'petugas',
            'name' => 'Rudi Petugas',
            'username' => 'rudi-petugas',
            'email' => 'rudi@example.test',
            'phone' => '081234567891',
            'address' => 'Jl. Kenanga No. 4',
            'password' => 'RecycleHub123!',
            'password_confirmation' => 'RecycleHub123!',
            'role' => 'nasabah',
            'status' => 'aktif',
        ])
            ->assertRedirect(route('login'))
            ->assertSessionHas('status');

        $petugas = User::where('email', 'rudi@example.test')->firstOrFail();
        $this->assertSame('petugas', $petugas->role);
        $this->assertSame(User::STATUS_PENDING_APPROVAL, $petugas->status);
        $this->assertGuest();

        $this->from(route('login'))
            ->post(route('login'), [
                'login' => 'rudi@example.test',
                'password' => 'RecycleHub123!',
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors([
                'login' => 'Pendaftaran Petugas Anda sedang menunggu persetujuan Administrator.',
            ]);

        $this->assertGuest();
    }

    public function test_admin_can_approve_pending_petugas_and_the_account_can_then_login(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $petugas = User::factory()->create([
            'role' => 'petugas',
            'status' => User::STATUS_PENDING_APPROVAL,
            'email' => 'approved-petugas@example.test',
            'username' => 'approved-petugas',
            'password' => 'RecycleHub123!',
            'address' => 'Jl. Anggrek No. 1',
        ]);

        $this->actingAs($admin)
            ->withHeader('X-Async-Component', 'true')
            ->get(route('admin.petugas.show', $petugas))
            ->assertOk()
            ->assertSee('Jl. Anggrek No. 1')
            ->assertSee('Menunggu Persetujuan');

        $this->post(route('admin.petugas.approve', $petugas))
            ->assertRedirect(route('admin.petugas.show', $petugas));

        $this->assertDatabaseHas('users', [
            'id' => $petugas->id,
            'status' => User::STATUS_ACTIVE,
        ]);

        $this->post(route('logout'));
        $this->post(route('login'), [
            'login' => 'approved-petugas',
            'password' => 'RecycleHub123!',
        ])->assertRedirect(route('petugas.dashboard'));

        $this->assertAuthenticatedAs($petugas->fresh());
    }

    public function test_admin_can_filter_pending_petugas_in_the_review_list(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $pendingPetugas = User::factory()->create([
            'role' => 'petugas',
            'status' => User::STATUS_PENDING_APPROVAL,
            'email' => 'pending-review@example.test',
        ]);
        $activePetugas = User::factory()->create([
            'role' => 'petugas',
            'status' => User::STATUS_ACTIVE,
            'email' => 'active-review@example.test',
        ]);

        $this->actingAs($admin)
            ->withHeader('X-Async-Component', 'true')
            ->get(route('admin.petugas', ['status' => User::STATUS_PENDING_APPROVAL]))
            ->assertOk()
            ->assertSee($pendingPetugas->email)
            ->assertSee('Setujui')
            ->assertSee('Tolak')
            ->assertDontSee($activePetugas->email);
    }

    public function test_rejecting_petugas_requires_a_reason_and_preserves_pending_status(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $petugas = User::factory()->create([
            'role' => 'petugas',
            'status' => User::STATUS_PENDING_APPROVAL,
        ]);

        $this->actingAs($admin)
            ->from(route('admin.petugas.show', $petugas))
            ->post(route('admin.petugas.reject', $petugas), ['reason' => ''])
            ->assertRedirect(route('admin.petugas.show', $petugas))
            ->assertSessionHasErrors('reason');

        $this->assertDatabaseHas('users', [
            'id' => $petugas->id,
            'status' => User::STATUS_PENDING_APPROVAL,
            'petugas_rejection_reason' => null,
        ]);
    }

    public function test_admin_can_reject_pending_petugas_and_login_remains_blocked(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $petugas = User::factory()->create([
            'role' => 'petugas',
            'status' => User::STATUS_PENDING_APPROVAL,
            'email' => 'rejected-petugas@example.test',
            'username' => 'rejected-petugas',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.petugas.reject', $petugas), [
                'reason' => 'Data alamat perlu diperbaiki.',
            ])
            ->assertRedirect(route('admin.petugas.show', $petugas));

        $this->assertDatabaseHas('users', [
            'id' => $petugas->id,
            'status' => User::STATUS_REJECTED,
            'petugas_rejection_reason' => 'Data alamat perlu diperbaiki.',
        ]);

        $this->post(route('logout'));
        $this->from(route('login'))
            ->post(route('login'), [
                'login' => 'rejected-petugas@example.test',
                'password' => 'password',
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors([
                'login' => 'Pendaftaran Petugas Anda ditolak. Silakan hubungi Administrator.',
            ]);

        $this->assertGuest();
    }

    public function test_non_admin_cannot_review_petugas_registration(): void
    {
        $nasabah = User::factory()->create(['role' => 'nasabah']);
        $petugas = User::factory()->create([
            'role' => 'petugas',
            'status' => User::STATUS_PENDING_APPROVAL,
        ]);

        $this->actingAs($nasabah)
            ->post(route('admin.petugas.approve', $petugas))
            ->assertForbidden();

        $this->assertDatabaseHas('users', [
            'id' => $petugas->id,
            'status' => User::STATUS_PENDING_APPROVAL,
        ]);
    }

    public function test_pending_petugas_cannot_be_activated_through_regular_account_edit(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $petugas = User::factory()->create([
            'role' => 'petugas',
            'status' => User::STATUS_PENDING_APPROVAL,
        ]);

        $this->actingAs($admin)
            ->put(route('admin.petugas.update', $petugas), [
                'name' => $petugas->name,
                'username' => $petugas->username,
                'email' => $petugas->email,
                'phone' => $petugas->phone,
                'status' => User::STATUS_ACTIVE,
            ])
            ->assertForbidden();

        $this->assertDatabaseHas('users', [
            'id' => $petugas->id,
            'status' => User::STATUS_PENDING_APPROVAL,
        ]);
    }

    public function test_admin_and_nasabah_are_redirected_to_their_own_dashboards_after_login(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'username' => 'dashboard-admin',
            'email' => 'dashboard-admin@example.test',
            'password' => 'RecycleHub123!',
        ]);
        $nasabah = User::factory()->create([
            'role' => 'nasabah',
            'username' => 'dashboard-nasabah',
            'email' => 'dashboard-nasabah@example.test',
            'password' => 'RecycleHub123!',
        ]);

        $this->post(route('login'), [
            'login' => 'dashboard-admin',
            'password' => 'RecycleHub123!',
        ])->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin);

        $this->post(route('logout'));
        $this->post(route('login'), [
            'login' => 'dashboard-nasabah@example.test',
            'password' => 'RecycleHub123!',
        ])->assertRedirect(route('nasabah.dashboard'));
        $this->assertAuthenticatedAs($nasabah);
    }
}
