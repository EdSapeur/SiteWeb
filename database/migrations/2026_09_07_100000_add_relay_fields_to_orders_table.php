<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Point Relais Mondial Relay : pour une livraison "mondial", les colonnes
 * address/postal_code/city existantes stockent désormais l'adresse du
 * point relais choisi (et non plus une adresse personnelle du client) —
 * relay_id et relay_name s'y ajoutent pour identifier précisément le point
 * (relay_id nécessaire pour la création d'étiquette, à venir).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('relay_id')->nullable()->after('city');
            $table->string('relay_name')->nullable()->after('relay_id');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['relay_id', 'relay_name']);
        });
    }
};
