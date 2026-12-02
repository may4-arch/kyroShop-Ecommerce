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
        if (! Schema::hasTable('product_vouchers')) {
            Schema::create('product_vouchers', function (Blueprint $table) {
                $table->id();
                $table->foreignId('id_product')->constrained('products')->cascadeOnDelete();
                $table->foreignId('id_voucher')->constrained('vouchers')->cascadeOnDelete();
                $table->integer('qty_min')->default(1);
                $table->integer('qty_max')->default(1);
                $table->decimal('total_price', 12, 2)->default(0);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_vouchers');
    }
};
