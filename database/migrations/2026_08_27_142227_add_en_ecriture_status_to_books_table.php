<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('books', function (Blueprint $table) {
            $table->enum('status', ['disponible', 'a_paraitre', 'epuise', 'en_ecriture'])
                ->default('disponible')
                ->change();
        });
    }

    public function down(): void
    {
        Schema::table('books', function (Blueprint $table) {
            $table->enum('status', ['disponible', 'a_paraitre', 'epuise'])
                ->default('disponible')
                ->change();
        });
    }
};
