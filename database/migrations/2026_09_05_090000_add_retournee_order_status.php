<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Adds the "retournee" order status. See 2026_09_04_080000 for why the
 * driver check must match both "mysql" and "mariadb" — Laravel 11+
 * reports a MariaDB connection as driver "mariadb", a distinct value.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement("ALTER TABLE orders MODIFY status ENUM('en_attente','payee','expediee','livree','annulee','terminee','retournee') NOT NULL DEFAULT 'en_attente'");
        }
    }

    public function down(): void
    {
        if (in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement("UPDATE orders SET status = 'annulee' WHERE status = 'retournee'");
            DB::statement("ALTER TABLE orders MODIFY status ENUM('en_attente','payee','expediee','livree','annulee','terminee') NOT NULL DEFAULT 'en_attente'");
        }
    }
};
