<?php

namespace Database\Factories;

use App\Models\DepositRequest;
use App\Models\DepositRequestInspection;
use App\Models\User;
use App\Models\WasteType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DepositRequestInspection>
 */
class DepositRequestInspectionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $actualWeight = fake()->randomFloat(2, 0.5, 20);
        $actualPricePerKg = fake()->randomFloat(2, 1500, 10000);

        return [
            'deposit_request_id' => DepositRequest::factory(),
            'inspected_by' => User::factory()->state(['role' => 'petugas']),
            'actual_waste_type_id' => WasteType::factory(),
            'actual_weight' => $actualWeight,
            'actual_price_per_kg' => $actualPricePerKg,
            'actual_total' => round($actualWeight * $actualPricePerKg, 2),
            'inspection_note' => fake()->optional()->sentence(),
            'status' => DepositRequestInspection::STATUS_PENDING_ADMIN,
            'inspection_started_at' => now()->subMinutes(10),
            'inspected_at' => now(),
            'verified_by' => null,
            'verified_at' => null,
            'admin_note' => null,
            'rejection_reason' => null,
        ];
    }
}
