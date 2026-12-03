<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Adds the "precommande" book status. Uses ->change() rather than a
 * driver-guarded raw ALTER (unlike the orders-table enum migrations):
 * this mirrors 2026_08_27_142227_add_en_ecriture_status_to_books_table,
 * the previous migration to widen this same column, which needed
 * ->change() to also update SQLite's CHECK constraint on "books.status"
 * (SQLite does enforce it here, unlike on "orders.status").
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('books', function (Blueprint $table) {
            $table->enum('status', ['disponible', 'a_paraitre', 'epuise', 'en_ecriture', 'precommande'])
                ->default('disponible')
                ->change();
        });
    }

    public function down(): void
    {
        Schema::table('books', function (Blueprint $table) {
            $table->enum('status', ['disponible', 'a_paraitre', 'epuise', 'en_ecriture'])
                ->default('disponible')
                ->change();
        });
    }
};
