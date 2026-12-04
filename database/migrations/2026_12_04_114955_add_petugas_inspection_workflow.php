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
        Schema::table('users', function (Blueprint $table): void {
            $table->enum('role', ['admin', 'nasabah', 'petugas'])->default('nasabah')->change();
        });

        Schema::table('deposit_requests', function (Blueprint $table): void {
            $table->enum('status', [
                'menunggu_verifikasi',
                'menunggu_revisi',
                'sedang_diperiksa',
                'menunggu_verifikasi_admin',
                'disetujui',
                'ditolak',
                'selesai',
            ])->default('menunggu_verifikasi')->change();

            $table->foreignId('inspected_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('actual_waste_type_id')->nullable()->constrained('waste_types')->restrictOnDelete();
            $table->dateTime('inspection_started_at')->nullable();
            $table->dateTime('inspected_at')->nullable();
            $table->text('inspection_note')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->index(['inspected_by', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('deposit_requests', function (Blueprint $table): void {
            $table->dropIndex(['inspected_by', 'status']);
            $table->dropForeign(['actual_waste_type_id']);
            $table->dropForeign(['inspected_by']);
            $table->dropColumn([
                'inspected_by',
                'actual_waste_type_id',
                'inspection_started_at',
                'inspected_at',
                'inspection_note',
                'rejection_reason',
            ]);

            $table->enum('status', [
                'menunggu_verifikasi',
                'menunggu_revisi',
                'disetujui',
                'ditolak',
                'selesai',
            ])->default('menunggu_verifikasi')->change();
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->enum('role', ['admin', 'nasabah'])->default('nasabah')->change();
        });
    }
};
