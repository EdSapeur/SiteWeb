<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Ajoute "cheque" aux modes de paiement possibles pour une commande hors
 * site payée (en plus de "especes" et "cb"). Contrairement à ce que
 * laissait penser le commentaire de 2026_09_23_090000, un enum() crée bien
 * une contrainte CHECK sous SQLite (vérifié empiriquement) — la base de
 * test ne peut donc pas être ignorée comme sur cette migration-là : on y
 * recrée la colonne (DROP puis ADD, sans doctrine/dbal) plutôt que
 * d'élargir la contrainte en place, ce que SQLite ne permet pas.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement("ALTER TABLE offsite_orders MODIFY payment_method ENUM('especes','cb','cheque') NULL");

            return;
        }

        Schema::table('offsite_orders', function (Blueprint $table) {
            $table->dropColumn('payment_method');
        });

        Schema::table('offsite_orders', function (Blueprint $table) {
            $table->enum('payment_method', ['especes', 'cb', 'cheque'])->nullable()->after('nature');
        });
    }

    public function down(): void
    {
        if (in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement("UPDATE offsite_orders SET payment_method = NULL WHERE payment_method = 'cheque'");
            DB::statement("ALTER TABLE offsite_orders MODIFY payment_method ENUM('especes','cb') NULL");

            return;
        }

        DB::table('offsite_orders')->where('payment_method', 'cheque')->update(['payment_method' => null]);

        Schema::table('offsite_orders', function (Blueprint $table) {
            $table->dropColumn('payment_method');
        });

        Schema::table('offsite_orders', function (Blueprint $table) {
            $table->enum('payment_method', ['especes', 'cb'])->nullable()->after('nature');
        });
    }
};
