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
        if (Schema::hasTable('review_products')) {
            return;
        }

        Schema::create('review_products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_order')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('id_product')->constrained('products')->cascadeOnDelete();
            $table->unsignedTinyInteger('rate');
            $table->text('description');
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['id_order', 'id_product']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('review_products');
    }
};
