<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * "author" existait déjà implicitement (tout le catalogue est écrit par
 * Emeric Salmon, voir pages/apropos.blade.php) mais n'était stocké
 * nulle part — on en fait un vrai champ, en vue de l'ouverture du
 * catalogue à d'autres auteurs annoncée sur cette même page. Les romans
 * déjà en catalogue sont initialisés à "Emeric Salmon" pour rester
 * cohérents avec la page À propos ; "release_date" démarre vide, à
 * saisir au cas par cas.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('books', function (Blueprint $table) {
            $table->string('author')->nullable()->after('title');
            $table->date('release_date')->nullable()->after('status');
        });

        DB::table('books')->update(['author' => 'Emeric Salmon']);
    }

    public function down(): void
    {
        Schema::table('books', function (Blueprint $table) {
            $table->dropColumn(['author', 'release_date']);
        });
    }
};
