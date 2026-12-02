<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminUserListingTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_search_finds_name_username_and_email_but_excludes_deleted_customers(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create([
            'name' => 'Visible Customer',
            'username' => 'visible-handle',
            'email' => 'visible@example.test',
        ]);
        $deletedCustomer = User::factory()->create([
            'name' => 'Deleted Customer',
            'username' => 'deleted-handle',
            'email' => 'deleted@example.test',
        ]);
        $deletedCustomer->delete();

        foreach ([$customer->name, $customer->username, $customer->email] as $searchTerm) {
            $this->actingAs($admin)
                ->withHeader('X-Async-Component', 'true')
                ->get(route('admin.users', ['search' => $searchTerm]))
                ->assertOk()
                ->assertSee($customer->name)
                ->assertViewHas('users', fn ($users): bool => $users->total() === 1);
        }

        foreach ([$deletedCustomer->name, $deletedCustomer->username, $deletedCustomer->email] as $searchTerm) {
            $this->get(route('admin.users', ['search' => $searchTerm]))
                ->assertOk()
                ->assertViewHas('users', fn ($users): bool => $users->total() === 0)
                ->assertDontSee('id="editUser-'.$deletedCustomer->id.'"', false);
        }
    }

    public function test_status_filters_return_only_non_deleted_customers(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $activeCustomer = User::factory()->create(['name' => 'Active Customer', 'status' => 'aktif']);
        $inactiveCustomer = User::factory()->create(['name' => 'Inactive Customer', 'status' => 'nonaktif']);
        $deletedActiveCustomer = User::factory()->create(['name' => 'Deleted Active Customer', 'status' => 'aktif']);
        $deletedInactiveCustomer = User::factory()->create(['name' => 'Deleted Inactive Customer', 'status' => 'nonaktif']);
        $deletedActiveCustomer->delete();
        $deletedInactiveCustomer->delete();

        $this->actingAs($admin)
            ->withHeader('X-Async-Component', 'true')
            ->get(route('admin.users', ['status' => 'aktif']))
            ->assertOk()
            ->assertSee($activeCustomer->name)
            ->assertDontSee($inactiveCustomer->name)
            ->assertDontSee($deletedActiveCustomer->name)
            ->assertViewHas('users', fn ($users): bool => $users->total() === 1);

        $this->get(route('admin.users', ['status' => 'nonaktif']))
            ->assertOk()
            ->assertSee($inactiveCustomer->name)
            ->assertDontSee($activeCustomer->name)
            ->assertDontSee($deletedInactiveCustomer->name)
            ->assertViewHas('users', fn ($users): bool => $users->total() === 1);
    }

    public function test_pagination_counts_only_non_deleted_customers_and_keeps_correct_row_numbers(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        User::factory()->count(12)->create();
        $deletedCustomers = User::factory()->count(2)->create();
        $deletedCustomers->each->delete();

        $response = $this->actingAs($admin)
            ->withHeader('X-Async-Component', 'true')
            ->get(route('admin.users', ['page' => 2]));

        $response->assertOk()
            ->assertSee('<td>11</td>', false)
            ->assertSee('<td>12</td>', false)
            ->assertViewHas('users', fn ($users): bool => $users->total() === 12
                && $users->firstItem() === 11
                && $users->count() === 2);

        foreach ($deletedCustomers as $deletedCustomer) {
            $response->assertDontSee('id="editUser-'.$deletedCustomer->id.'"', false);
        }
    }
}
