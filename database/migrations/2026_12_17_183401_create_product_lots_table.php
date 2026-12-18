<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_lots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('lot_number', 60);
            $table->date('manufactured_at')->nullable();
            $table->date('received_at');
            $table->date('expired_at')->nullable();
            $table->decimal('unit_cost', 12, 2)->default(0);
            $table->timestamps();

            $table->unique(['product_id', 'lot_number']);
            $table->index(['expired_at', 'received_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_lots');
    }
};