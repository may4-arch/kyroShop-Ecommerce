<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('orders') || ! Schema::hasColumn('orders', 'status')) {
            return;
        }

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE orders MODIFY COLUMN status ENUM('pending','process','sent','await','shipped','cancelled','completed') NOT NULL DEFAULT 'pending'");
            DB::table('orders')->where('status', 'sent')->update(['status' => 'await']);
            DB::statement("ALTER TABLE orders MODIFY COLUMN status ENUM('pending','process','await','shipped','cancelled','completed') NOT NULL DEFAULT 'pending'");

            return;
        }

        DB::table('orders')->where('status', 'sent')->update(['status' => 'await']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('orders') || ! Schema::hasColumn('orders', 'status')) {
            return;
        }

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE orders MODIFY COLUMN status ENUM('pending','process','sent','await','shipped','cancelled','completed') NOT NULL DEFAULT 'pending'");
            DB::table('orders')->where('status', 'await')->update(['status' => 'sent']);
            DB::statement("ALTER TABLE orders MODIFY COLUMN status ENUM('pending','process','sent','shipped','cancelled','completed') NOT NULL DEFAULT 'pending'");

            return;
        }

        DB::table('orders')->where('status', 'await')->update(['status' => 'sent']);
    }
};
