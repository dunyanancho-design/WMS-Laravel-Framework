<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stock_movements', function (Blueprint $table) {
            $table->string('idempotency_key', 120)->nullable()->unique()->after('user_id');
            $table->timestamp('voided_at')->nullable()->after('note');
            $table->foreignId('voided_by')->nullable()->after('voided_at')->constrained('users')->nullOnDelete();
            $table->string('void_reason', 500)->nullable()->after('voided_by');
            $table->foreignId('reversal_of_id')->nullable()->after('void_reason')->constrained('stock_movements')->nullOnDelete();
            $table->foreignId('reversal_movement_id')->nullable()->after('reversal_of_id')->constrained('stock_movements')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('stock_movements', function (Blueprint $table) {
            $table->dropConstrainedForeignId('reversal_movement_id');
            $table->dropConstrainedForeignId('reversal_of_id');
            $table->dropConstrainedForeignId('voided_by');
            $table->dropColumn([
                'idempotency_key',
                'voided_at',
                'void_reason',
            ]);
        });
    }
};