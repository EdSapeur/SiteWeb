<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Marque le moment où la commande a été poussée chez SendCloud (étape
 * "Créer un Order" du back-office) — distinct de tracking_number/label_url
 * qui, eux, ne sont renseignés qu'une fois l'étiquette générée (étape
 * suivante, faite manuellement depuis le tableau de bord SendCloud pour
 * l'instant). Sert à n'afficher le bouton "Créer un Order" qu'une fois.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->timestamp('sendcloud_order_created_at')->nullable()->after('label_url');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('sendcloud_order_created_at');
        });
    }
};
