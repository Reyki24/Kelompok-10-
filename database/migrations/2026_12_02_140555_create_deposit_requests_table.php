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
        Schema::create('deposit_requests', function (Blueprint $table) {
            $table->id();
            $table->string('request_code', 50)->unique();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('waste_type_id')->constrained()->restrictOnDelete();
            $table->decimal('estimated_weight', 10, 2);
            $table->decimal('price_per_kg', 12, 2);
            $table->decimal('estimated_total', 15, 2);
            $table->decimal('actual_weight', 10, 2)->nullable();
            $table->decimal('actual_price_per_kg', 12, 2)->nullable();
            $table->decimal('actual_total', 15, 2)->nullable();
            $table->text('customer_note')->nullable();
            $table->text('admin_note')->nullable();
            $table->enum('status', [
                'menunggu_verifikasi',
                'menunggu_revisi',
                'disetujui',
                'ditolak',
                'selesai',
            ])->default('menunggu_verifikasi');
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('request_date');
            $table->dateTime('verified_at')->nullable();
            $table->foreignId('deposit_id')->nullable()->unique()->constrained('deposits')->restrictOnDelete();
            $table->index(['status', 'request_date']);
            $table->index(['user_id', 'request_date']);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('deposit_requests');
    }
};
