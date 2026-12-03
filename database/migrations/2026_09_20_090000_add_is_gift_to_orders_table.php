<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * "Pour offrir" : coché par le client au récapitulatif du panier, ce
 * n'est qu'un rappel pour le back-office — il ne modifie ni la facture
 * ni aucun montant. Il indique à l'équipe de coller un autocollant
 * cache-prix sur le livre avant l'envoi, le prix étant imprimé sur la
 * couverture (loi Lang).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->boolean('is_gift')->default(false)->after('payment_method');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('is_gift');
        });
    }
};
