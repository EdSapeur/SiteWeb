<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * URL de l'étiquette Mondial Relay générée via l'API Connect (création
 * d'expédition). tracking_number existe déjà et est réutilisé tel quel —
 * désormais rempli automatiquement à la création de l'étiquette pour les
 * commandes Mondial Relay, plutôt que saisi à la main.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('label_url')->nullable()->after('tracking_number');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('label_url');
        });
    }
};
