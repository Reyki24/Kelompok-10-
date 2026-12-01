<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MotionPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_dashboard_renders_motion_ready_statistics_and_table(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('data-count-up', false)
            ->assertSee('data-motion-table', false);
    }

    public function test_admin_deposit_page_renders_live_total_form(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('admin.deposits'))
            ->assertOk()
            ->assertSee('data-deposit-form', false)
            ->assertSee('data-total-output', false);
    }

    public function test_nasabah_dashboard_renders_empty_state_and_statistics(): void
    {
        $nasabah = User::factory()->create(['role' => 'nasabah']);

        $this->actingAs($nasabah)
            ->get(route('nasabah.dashboard'))
            ->assertOk()
            ->assertSee('Belum ada setoran')
            ->assertSee('data-count-up', false);
    }
}
