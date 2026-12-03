<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * "type" (Livraison/Facturation) becomes a free-text "label" so a customer
 * can save several addresses (Maison, Bureau, chez mes parents…) instead of
 * being limited to one shipping and one billing address.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('addresses', function (Blueprint $table) {
            $table->renameColumn('type', 'label');
        });

        Schema::table('addresses', function (Blueprint $table) {
            $table->string('label', 100)->default('Adresse')->change();
        });
    }

    public function down(): void
    {
        Schema::table('addresses', function (Blueprint $table) {
            $table->renameColumn('label', 'type');
        });
    }
};
