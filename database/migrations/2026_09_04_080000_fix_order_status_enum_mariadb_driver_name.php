<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The previous migration (2026_09_03_090000) only ran its ALTER TABLE
 * when the driver name was exactly "mysql" — but Laravel 11+ reports a
 * MariaDB connection as driver "mariadb", a distinct value, not an alias
 * of "mysql". On this project's actual MariaDB hosting, that meant the
 * "status" enum was never actually widened to include "terminee", even
 * though the migration itself was recorded as run — "Terminer" then
 * failed with "Data truncated for column 'status'". This migration
 * re-applies the same ALTER, this time matching both driver names.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement("ALTER TABLE orders MODIFY status ENUM('en_attente','payee','expediee','livree','annulee','terminee') NOT NULL DEFAULT 'en_attente'");
        }
    }

    public function down(): void
    {
        if (in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement("UPDATE orders SET status = 'annulee' WHERE status = 'terminee'");
            DB::statement("ALTER TABLE orders MODIFY status ENUM('en_attente','payee','expediee','livree','annulee') NOT NULL DEFAULT 'en_attente'");
        }
    }
};
