<?php

namespace Database\Factories;

use App\Models\DepositRequest;
use App\Models\User;
use App\Models\WasteType;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<DepositRequest>
 */
class DepositRequestFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $estimatedWeight = fake()->randomFloat(2, 0.5, 20);
        $pricePerKg = fake()->randomFloat(2, 1500, 10000);

        return [
            'request_code' => 'REQ-'.Str::upper(Str::random(12)),
            'user_id' => User::factory(),
            'waste_type_id' => WasteType::factory(),
            'estimated_weight' => $estimatedWeight,
            'price_per_kg' => $pricePerKg,
            'estimated_total' => round($estimatedWeight * $pricePerKg, 2),
            'actual_weight' => null,
            'actual_price_per_kg' => null,
            'actual_total' => null,
            'customer_note' => fake()->optional()->sentence(),
            'admin_note' => null,
            'status' => DepositRequest::STATUS_WAITING,
            'verified_by' => null,
            'request_date' => now(),
            'verified_at' => null,
            'deposit_id' => null,
        ];
    }

    public function needsRevision(string $note = 'Mohon perbaiki informasi setoran.'): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => DepositRequest::STATUS_REVISION,
            'admin_note' => $note,
        ]);
    }
}
