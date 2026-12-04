<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->text('address')->nullable();
            $table->text('petugas_rejection_reason')->nullable();
            $table->enum('status', [
                'aktif',
                'nonaktif',
                'menunggu_persetujuan',
                'ditolak',
            ])->default('aktif')->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $hasRegistrationData = DB::table('users')
            ->whereNotNull('address')
            ->orWhereNotNull('petugas_rejection_reason')
            ->orWhereIn('status', ['menunggu_persetujuan', 'ditolak'])
            ->exists();

        if ($hasRegistrationData) {
            throw new LogicException('Cannot roll back Petugas registration fields after they contain data.');
        }

        Schema::table('users', function (Blueprint $table): void {
            $table->enum('status', ['aktif', 'nonaktif'])->default('aktif')->change();
            $table->dropColumn(['address', 'petugas_rejection_reason']);
        });
    }
};
