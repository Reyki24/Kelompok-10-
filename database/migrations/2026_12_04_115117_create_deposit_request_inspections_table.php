<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('deposit_request_inspections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('deposit_request_id')->constrained()->restrictOnDelete();
            $table->foreignId('inspected_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('actual_waste_type_id')->constrained('waste_types')->restrictOnDelete();
            $table->decimal('actual_weight', 10, 2);
            $table->decimal('actual_price_per_kg', 12, 2);
            $table->decimal('actual_total', 15, 2);
            $table->text('inspection_note')->nullable();
            $table->enum('status', [
                'menunggu_verifikasi_admin',
                'disetujui',
                'ditolak',
                'menunggu_revisi',
            ])->default('menunggu_verifikasi_admin');
            $table->dateTime('inspection_started_at');
            $table->dateTime('inspected_at');
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('verified_at')->nullable();
            $table->text('admin_note')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->index(['inspected_by', 'inspected_at']);
            $table->index(['deposit_request_id', 'status']);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('deposit_request_inspections');
    }
};
