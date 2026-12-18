<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->string('document_no', 50)->index();
            $table->enum('type', ['in', 'out', 'transfer_in', 'transfer_out', 'adjust']);
            $table->foreignId('warehouse_id')->constrained();
            $table->foreignId('location_id')->nullable()->constrained();
            $table->foreignId('product_id')->constrained();
            $table->foreignId('product_lot_id')->nullable()->constrained();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->integer('quantity_delta');
            $table->integer('balance_before');
            $table->integer('balance_after');
            $table->decimal('unit_cost', 12, 2)->default(0);
            $table->string('reference')->nullable();
            $table->text('note')->nullable();
            $table->timestamps();

            $table->index(['type', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
    }
};