<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * PayPal remplace "Carte bancaire" (payment_method "cb", jusqu'ici simulée
 * sans aucun vrai paiement) comme moyen de paiement en ligne — "cb" reste
 * dans l'enum pour ne pas casser les commandes déjà enregistrées avec cette
 * valeur, mais n'est plus proposée au panier. L'élargissement de l'enum ne
 * s'applique qu'à MySQL/MariaDB — sur SQLite (dev/tests), enum() compile en
 * varchar sans CHECK constraint, donc rien à faire là (voir la migration
 * du 2026_09_03 pour le même motif).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement("ALTER TABLE orders MODIFY payment_method ENUM('cb','sur_place','paypal') NOT NULL DEFAULT 'sur_place'");
        }

        Schema::table('orders', function (Blueprint $table) {
            $table->string('paypal_order_id')->nullable()->after('payment_method');
            $table->string('paypal_capture_id')->nullable()->after('paypal_order_id');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['paypal_order_id', 'paypal_capture_id']);
        });

        if (in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement("UPDATE orders SET payment_method = 'cb' WHERE payment_method = 'paypal'");
            DB::statement("ALTER TABLE orders MODIFY payment_method ENUM('cb','sur_place') NOT NULL DEFAULT 'cb'");
        }
    }
};
