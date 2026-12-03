<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Adds the "terminee" order status and a tracking number field for the
 * shipping workflow. The enum widening only applies to MySQL/MariaDB —
 * on SQLite (local dev/tests), Laravel's enum() compiles to a plain
 * varchar with no CHECK constraint, so any string is already accepted
 * there and there is nothing to alter.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement("ALTER TABLE orders MODIFY status ENUM('en_attente','payee','expediee','livree','annulee','terminee') NOT NULL DEFAULT 'en_attente'");
        }

        Schema::table('orders', function (Blueprint $table) {
            $table->string('tracking_number', 50)->nullable()->after('shipping_method');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('tracking_number');
        });

        if (in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement("UPDATE orders SET status = 'annulee' WHERE status = 'terminee'");
            DB::statement("ALTER TABLE orders MODIFY status ENUM('en_attente','payee','expediee','livree','annulee') NOT NULL DEFAULT 'en_attente'");
        }
    }
};
