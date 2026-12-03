<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Adds the "cheque" payment method and its own order status
 * ("en_attente_cheque" — waiting for the check to arrive and be cashed).
 * See 2026_09_04_080000 for why the driver check must match both "mysql"
 * and "mariadb"; see 2026_09_09_090000 for why "orders.status"/
 * "payment_method" need no SQLite branch (no CHECK constraint there,
 * unlike "books.status").
 */
return new class extends Migration
{
    public function up(): void
    {
        if (in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement("ALTER TABLE orders MODIFY status ENUM('en_attente','payee','expediee','livree','annulee','terminee','retournee','en_attente_cheque') NOT NULL DEFAULT 'en_attente'");
            DB::statement("ALTER TABLE orders MODIFY payment_method ENUM('cb','sur_place','paypal','cheque') NOT NULL DEFAULT 'sur_place'");
        }
    }

    public function down(): void
    {
        if (in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement("UPDATE orders SET status = 'annulee' WHERE status = 'en_attente_cheque'");
            DB::statement("UPDATE orders SET payment_method = 'sur_place' WHERE payment_method = 'cheque'");
            DB::statement("ALTER TABLE orders MODIFY status ENUM('en_attente','payee','expediee','livree','annulee','terminee','retournee') NOT NULL DEFAULT 'en_attente'");
            DB::statement("ALTER TABLE orders MODIFY payment_method ENUM('cb','sur_place','paypal') NOT NULL DEFAULT 'sur_place'");
        }
    }
};
