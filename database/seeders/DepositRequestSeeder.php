<?php

namespace Database\Seeders;

use App\Models\DepositRequest;
use App\Models\User;
use App\Models\WasteType;
use Illuminate\Database\Seeder;

class DepositRequestSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $customer = User::query()->where('role', 'nasabah')->oldest('id')->firstOrFail();
        $wasteType = WasteType::query()->where('status', 'aktif')->oldest('id')->firstOrFail();
        $estimatedWeight = 3.5;

        DepositRequest::query()->firstOrCreate(
            ['request_code' => 'REQ-DEMO-001'],
            [
                'user_id' => $customer->id,
                'waste_type_id' => $wasteType->id,
                'estimated_weight' => $estimatedWeight,
                'price_per_kg' => $wasteType->price_per_kg,
                'estimated_total' => round($estimatedWeight * (float) $wasteType->price_per_kg, 2),
                'customer_note' => 'Contoh pengajuan yang menunggu verifikasi admin.',
                'status' => DepositRequest::STATUS_WAITING,
                'request_date' => now(),
            ],
        );
    }
}
